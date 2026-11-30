<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Services;

use App\Modules\Gaming\Models\Game;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory as Http;
use RuntimeException;

/**
 * Fetches trophy definitions and earned status from the PSN API and
 * writes them to gaming_trophies. Requires np_communication_id on the game.
 */
final readonly class PsnTrophyDetailService
{
    private const string TROPHY_BASE = 'https://m.np.playstation.com/api/trophy/v1';

    private const string USER_AGENT = 'PlayStation/23.4.0 CFNetwork/1410.0.3 Darwin/22.6.0';

    public function __construct(
        private Http $http,
        private PsnAuthService $auth,
        private PsnTrophyMatcher $matcher,
    ) {}

    /**
     * Fetches and stores all trophies for a game. Returns the number of trophies stored.
     */
    public function fetchAndStore(Game $game): int
    {
        if (! $game->np_communication_id) {
            $this->matcher->matchAndStore($game);
            $game->refresh();
        }

        if (! $game->np_communication_id) {
            throw new RuntimeException(
                "Could not find \"{$game->name}\" in your PSN trophy list."
            );
        }

        $definitions = $this->fetchDefinitions($game);
        $earnedMap = collect($this->fetchEarned($game))->keyBy(function (array $t): string {
            $id = $t['trophyId'] ?? '';

            return is_string($id) ? $id : (is_int($id) ? (string) $id : '');
        });

        // Wipe existing trophies so stale rows from a previous wrong match cannot linger
        $game->trophies()->delete();

        $completedAt = null;
        $earnedCount = 0;

        foreach ($definitions as $def) {
            $rawTrophyId = $def['trophyId'] ?? null;
            $trophyId = is_int($rawTrophyId) ? (string) $rawTrophyId : (is_string($rawTrophyId) ? $rawTrophyId : '');

            /** @var array<string, mixed>|null $earnedEntry */
            $earnedEntry = $earnedMap->get($trophyId);

            $rawEarned = is_array($earnedEntry) ? ($earnedEntry['earned'] ?? null) : null;
            $isEarned = $rawEarned === true;

            $rawEarnedAt = is_array($earnedEntry) ? ($earnedEntry['earnedDateTime'] ?? null) : null;
            $earnedAt = is_string($rawEarnedAt) ? CarbonImmutable::parse($rawEarnedAt) : null;

            $rawRarity = is_array($earnedEntry) ? ($earnedEntry['trophyRare'] ?? null) : null;
            $rarity = is_int($rawRarity) ? $rawRarity : null;

            $rawEarnedRate = is_array($earnedEntry) ? ($earnedEntry['trophyEarnedRate'] ?? null) : null;
            $earnedRate = is_numeric($rawEarnedRate) ? (float) $rawEarnedRate : null;

            $rawProgress = is_array($earnedEntry) ? ($earnedEntry['progress'] ?? null) : null;
            $progressValue = is_int($rawProgress) ? $rawProgress : (is_numeric($rawProgress) ? (int) $rawProgress : null);

            $rawProgressTarget = $def['trophyProgressTargetValue'] ?? null;
            $progressTarget = is_int($rawProgressTarget) ? $rawProgressTarget : (is_numeric($rawProgressTarget) ? (int) $rawProgressTarget : null);

            $rawType = $def['trophyType'] ?? null;
            $type = is_string($rawType) ? strtolower($rawType) : 'bronze';

            $game->trophies()->create([
                'trophy_id' => $trophyId,
                'trophy_group_id' => $def['trophyGroupId'] ?? 'default',
                'name' => $def['trophyName'] ?? '',
                'detail' => $def['trophyDetail'] ?? null,
                'icon_url' => $def['trophyIconUrl'] ?? null,
                'type' => $type,
                'is_earned' => $isEarned,
                'earned_at' => $earnedAt,
                'rarity' => $rarity,
                'earned_rate' => $earnedRate,
                'progress_value' => $progressValue,
                'progress_target' => $progressTarget,
            ]);

            if ($isEarned) {
                $earnedCount++;
            }

            if ($isEarned && $type === 'platinum') {
                $completedAt = $earnedAt;
            }
        }

        $trophyCount = count($definitions);

        $game->trophy_count = $trophyCount;
        $game->trophy_earned_count = $earnedCount;
        $game->completion_percentage = $trophyCount > 0
            ? (int) round($earnedCount / $trophyCount * 100)
            : 0;
        $game->completed_at = $completedAt;
        $game->trophies_synced_at = now();
        $game->save();

        return count($definitions);
    }

    /** @return list<array<string, mixed>> */
    private function fetchDefinitions(Game $game): array
    {
        $response = $this->http
            ->withToken($this->auth->getAccessToken())
            ->withHeaders([
                'Accept' => 'application/json',
                'Accept-Language' => 'en-US',
                'User-Agent' => self::USER_AGENT,
            ])
            ->get(
                self::TROPHY_BASE."/npCommunicationIds/{$game->np_communication_id}/trophyGroups/all/trophies",
                $this->serviceNameParam($game),
            );

        if (! $response->successful()) {
            throw new RuntimeException(
                "PSN API {$response->status()} fetching trophy definitions for \"{$game->name}\"."
            );
        }

        return $this->extractTrophyList($response->json());
    }

    /** @return list<array<string, mixed>> */
    private function fetchEarned(Game $game): array
    {
        $response = $this->http
            ->withToken($this->auth->getAccessToken())
            ->withHeaders([
                'Accept' => 'application/json',
                'Accept-Language' => 'en-US',
                'User-Agent' => self::USER_AGENT,
            ])
            ->get(
                self::TROPHY_BASE."/users/me/npCommunicationIds/{$game->np_communication_id}/trophyGroups/all/trophies",
                $this->serviceNameParam($game),
            );

        if (! $response->successful()) {
            throw new RuntimeException(
                "PSN API {$response->status()} fetching earned trophies for \"{$game->name}\"."
            );
        }

        return $this->extractTrophyList($response->json());
    }

    /** @return list<array<string, mixed>> */
    private function extractTrophyList(mixed $json): array
    {
        if (! is_array($json)) {
            return [];
        }

        $trophies = $json['trophies'] ?? [];

        if (! is_array($trophies)) {
            return [];
        }

        $result = [];
        foreach ($trophies as $item) {
            if (is_array($item)) {
                $result[] = $this->toStringKeyArray($item);
            }
        }

        return $result;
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

    /** @return array<string, string> */
    private function serviceNameParam(Game $game): array
    {
        // PS3/PS4/PSVITA use the legacy 'trophy' service; PS5 uses 'trophy2' (no param needed)
        return $game->np_service_name === 'trophy' ? ['npServiceName' => 'trophy'] : [];
    }
}
