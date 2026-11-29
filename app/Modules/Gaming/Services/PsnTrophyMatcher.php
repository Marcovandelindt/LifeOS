<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Services;

use App\Modules\Gaming\Models\Game;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use RuntimeException;

/**
 * Finds a game's np_communication_id by matching its name against the user's
 * full PSN trophy title list. Stores the match back on the Game model.
 */
final readonly class PsnTrophyMatcher
{
    private const string TROPHY_BASE = 'https://m.np.playstation.com/api/trophy/v1';

    private const string USER_AGENT = 'PlayStation/23.4.0 CFNetwork/1410.0.3 Darwin/22.6.0';

    public function __construct(
        private Http $http,
        private Cache $cache,
        private PsnAuthService $auth,
    ) {}

    /**
     * Matches the game against PSN trophy titles and updates the model with
     * np_communication_id, np_service_name, and aggregated trophy counts.
     *
     * @return array{total: int, earned: int, progress: int}
     */
    public function matchAndStore(Game $game): array
    {
        $titles = $this->fetchAllTrophyTitles();
        $searchName = $game->trophy_search_name ?? $game->name;
        $localNorm = $this->normalizeTitle($searchName);

        $entry = $this->findMatch($titles, $searchName, $localNorm);

        if (! $entry) {
            $hint = $game->trophy_search_name ? " (searched as \"{$game->trophy_search_name}\")" : '';
            throw new RuntimeException(
                "Could not find \"{$game->name}\"{$hint} in your PSN trophy list."
            );
        }

        $npCommunicationId = $entry['npCommunicationId'] ?? null;
        $npServiceName = $entry['npServiceName'] ?? null;
        $earned = $entry['earnedTrophies'] ?? null;
        $defined = $entry['definedTrophies'] ?? null;
        $rawProgress = $entry['progress'] ?? null;

        if (! is_string($npCommunicationId)) {
            throw new RuntimeException("PSN entry for \"{$game->name}\" is missing npCommunicationId.");
        }

        $earnedArray = $this->toStringKeyArray($earned);
        $definedArray = $this->toStringKeyArray($defined);
        $progress = is_int($rawProgress) ? $rawProgress : 0;

        $game->np_communication_id = $npCommunicationId;
        $game->np_service_name = is_string($npServiceName) ? $npServiceName : 'trophy';
        $game->trophy_count = (int) array_sum($definedArray);
        $game->trophy_earned_count = (int) array_sum($earnedArray);
        $game->trophy_earned = $earnedArray;
        $game->trophy_defined = $definedArray;
        $game->trophies_synced_at = now();
        $game->save();

        return [
            'total' => (int) array_sum($definedArray),
            'earned' => (int) array_sum($earnedArray),
            'progress' => $progress,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function fetchAllTrophyTitles(): array
    {
        /** @var list<array<string, mixed>> */
        return $this->cache->remember('psn_trophy_titles', 3600, function (): array {
            $token = $this->auth->getAccessToken();
            $titles = [];
            $offset = 0;
            $limit = 800;

            do {
                $response = $this->http
                    ->withToken($token)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'Accept-Language' => 'en-US',
                        'User-Agent' => self::USER_AGENT,
                    ])
                    ->get(self::TROPHY_BASE.'/users/me/trophyTitles', [
                        'limit' => $limit,
                        'offset' => $offset,
                    ]);

                if (! $response->successful()) {
                    throw new RuntimeException('Failed to fetch PSN trophy titles: '.$response->body());
                }

                $data = $response->json();

                if (! is_array($data)) {
                    break;
                }

                $batch = $data['trophyTitles'] ?? [];

                if (! is_array($batch)) {
                    break;
                }

                foreach ($batch as $item) {
                    if (is_array($item)) {
                        $titles[] = $item;
                    }
                }

                $total = is_int($data['totalItemCount'] ?? null) ? $data['totalItemCount'] : 0;
                $offset += count($batch);
            } while ($offset < $total && count($batch) > 0);

            return $titles;
        });
    }

    /**
     * @param  list<array<string, mixed>>  $titles
     * @return array<string, mixed>|null
     */
    private function findMatch(array $titles, string $name, string $normalizedName): ?array
    {
        // Sort longest titles first so more specific matches win
        $collection = collect($titles)
            ->sortByDesc(fn (array $t): int => strlen($this->titleName($t)));

        // 1. Exact case-insensitive match
        $match = $collection->first(
            fn (array $t): bool => strcasecmp($this->titleName($t), $name) === 0
        );

        // 2. Normalised match (strips punctuation, platform suffixes, NBSP)
        if (! $match) {
            $match = $collection->first(
                fn (array $t): bool => $this->normalizeTitle($this->titleName($t)) === $normalizedName
            );
        }

        // 3. All PSN words present in local name AND ≥70% word coverage
        //    (prevents "Dying Light" matching "Dying Light 2")
        if (! $match) {
            $localWords = array_filter((array) preg_split('/[\s\x{00A0}]+/u', strtolower($name)));
            $match = $collection->first(function (array $t) use ($localWords): bool {
                $raw = str_replace("\u{00A0}", ' ', $this->titleName($t));
                $psnWords = array_filter((array) preg_split('/\s+/', strtolower($raw)));

                if (count($psnWords) === 0) {
                    return false;
                }

                $allPresent = count(array_diff($psnWords, $localWords)) === 0;
                $coverage = count($psnWords) / max(1, count($localWords));

                return $allPresent && $coverage >= 0.70;
            });
        }

        // 4. Local name contained in PSN title
        if (! $match) {
            $match = $collection->first(function (array $t) use ($name): bool {
                $raw = str_replace("\u{00A0}", ' ', $this->titleName($t));

                return str_contains(strtolower($raw), strtolower($name));
            });
        }

        // 5. Normalised PSN title is a suffix of local name (handles brand prefixes PSN omits)
        if (! $match) {
            $match = $collection->first(function (array $t) use ($normalizedName): bool {
                $psnNorm = $this->normalizeTitle($this->titleName($t));

                return strlen($psnNorm) >= 4 && str_ends_with($normalizedName, $psnNorm);
            });
        }

        return $match;
    }

    /** @param array<string, mixed> $t */
    private function titleName(array $t): string
    {
        $name = $t['trophyTitleName'] ?? null;

        return is_string($name) ? $name : '';
    }

    /** @return array<string, mixed> */
    private function toStringKeyArray(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $k => $v) {
            if (is_string($k)) {
                $result[$k] = $v;
            }
        }

        return $result;
    }

    private function normalizeTitle(string $title): string
    {
        $title = (string) preg_replace('/\s*\(PlayStation[®™]?\d?\)/i', '', $title);
        $title = (string) preg_replace('/\s*\(PS[345]\)/i', '', $title);
        $title = (string) preg_replace('/\s+Trophies\s*$/i', '', $title);
        $title = str_replace("\u{00A0}", ' ', $title);
        $title = (string) preg_replace('/[^\p{L}\p{N}\s]/u', '', $title);

        return strtolower(trim((string) preg_replace('/\s+/', ' ', $title)));
    }
}
