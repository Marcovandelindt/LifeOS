<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Actions;

use App\Core\Import\Actions\CompleteImportBatch;
use App\Core\Import\Actions\CreateImportBatch;
use App\Core\Import\ExternalIdentifier;
use App\Core\Import\ImportBatch;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Events\GameStarted;
use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Models\PlaySession;
use App\Modules\Gaming\Services\PsTimeTrackerScraper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final readonly class SyncSessions
{
    public function __construct(
        private PsTimeTrackerScraper $scraper,
        private CreateImportBatch $createBatch,
        private CompleteImportBatch $completeBatch,
    ) {}

    public function handle(string $cookie): ImportBatch
    {
        $username = config('services.playstation.username');

        if (! is_string($username) || $username === '') {
            throw new RuntimeException('PLAYSTATION_USERNAME is not configured.');
        }

        $batch = $this->createBatch->handle('ps-timetracker-sessions');
        $received = $created = $updated = $skipped = $failed = 0;

        try {
            $allSessions = $this->fetchAllSessions($username, $cookie !== '' ? $cookie : null);
            $received = count($allSessions);

            // Group by game key to minimise DB lookups
            /** @var array<string, list<array{gameName: string, platform: string, startedAt: string, endedAt: string|null, durationMinutes: int}>> $grouped */
            $grouped = [];

            foreach ($allSessions as $session) {
                $key = $this->scraper->normalizeGameName($session['gameName']).':'.$session['platform'];
                $grouped[$key][] = $session;
            }

            foreach ($grouped as $externalId => $gameSessions) {
                try {
                    $identifier = ExternalIdentifier::query()
                        ->where('source', 'ps-timetracker')
                        ->where('external_id', $externalId)
                        ->first();

                    if (! $identifier instanceof ExternalIdentifier) {
                        $skipped += count($gameSessions);

                        continue;
                    }

                    $game = Game::find($identifier->identifiable_id);

                    if (! $game instanceof Game) {
                        $skipped += count($gameSessions);

                        continue;
                    }

                    $existingCount = $game->sessions()->count();
                    $rows = $this->buildRows($game, $gameSessions);

                    if ($rows === []) {
                        continue;
                    }

                    $inserted = DB::table('gaming_sessions')->insertOrIgnore($rows);
                    $created += $inserted;
                    $skipped += count($rows) - $inserted;

                    if ($inserted > 0) {
                        $maxStartedAt = $game->sessions()->max('started_at');
                        $game->last_session_at = is_string($maxStartedAt) ? CarbonImmutable::parse($maxStartedAt) : null;
                        $game->save();
                    }

                    if ($existingCount === 0 && $inserted > 0) {
                        $firstSession = $game->sessions()->oldest('started_at')->first();

                        if ($firstSession instanceof PlaySession) {
                            GameStarted::dispatch($game, $firstSession);
                        }
                    }
                } catch (Throwable) {
                    $failed += count($gameSessions);
                }
            }
        } catch (Throwable $e) {
            return $this->completeBatch->handle($batch, $received, $created, $updated, $skipped, $failed, $e->getMessage());
        }

        return $this->completeBatch->handle($batch, $received, $created, $updated, $skipped, $failed);
    }

    /**
     * @return list<array{gameName: string, platform: string, startedAt: string, endedAt: string|null, durationMinutes: int}>
     */
    private function fetchAllSessions(string $username, ?string $cookie): array
    {
        $all = [];
        $page = 1;

        do {
            $result = $this->scraper->scrapeSessionsPage($username, $page, $cookie);

            foreach ($result['sessions'] as $session) {
                $all[] = $session;
            }

            $hasMore = $result['hasMore'];
            $page++;
        } while ($hasMore && $result['sessions'] !== []);

        return $all;
    }

    /**
     * @param  list<array{gameName: string, platform: string, startedAt: string, endedAt: string|null, durationMinutes: int}>  $sessions
     * @return list<array{gaming_game_id: string, started_at: string, ended_at: string|null, duration_minutes: int, platform: string}>
     */
    private function buildRows(Game $game, array $sessions): array
    {
        $rows = [];

        foreach ($sessions as $session) {
            $rows[] = [
                'gaming_game_id' => $game->id,
                'started_at' => $session['startedAt'],
                'ended_at' => $session['endedAt'],
                'duration_minutes' => $session['durationMinutes'],
                'platform' => Platform::fromTrackerString($session['platform'])->value,
            ];
        }

        return $rows;
    }
}
