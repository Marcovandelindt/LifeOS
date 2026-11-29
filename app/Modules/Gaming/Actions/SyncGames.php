<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Actions;

use App\Core\Import\Actions\CompleteImportBatch;
use App\Core\Import\Actions\CreateImportBatch;
use App\Core\Import\ExternalIdentifier;
use App\Core\Import\ImportBatch;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Services\PsTimeTrackerScraper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final readonly class SyncGames
{
    public function __construct(
        private PsTimeTrackerScraper $scraper,
        private CreateImportBatch $createBatch,
        private CompleteImportBatch $completeBatch,
    ) {}

    public function handle(): ImportBatch
    {
        $username = config('services.playstation.username');
        $cookie = config('services.playstation.cookie');

        if (! is_string($username) || $username === '') {
            throw new RuntimeException('PLAYSTATION_USERNAME is not configured.');
        }

        $batch = $this->createBatch->handle('ps-timetracker');
        $received = $created = $updated = $skipped = $failed = 0;

        try {
            $scraped = $this->scraper->scrapeGames($username, is_string($cookie) ? $cookie : null);
            $received = count($scraped);

            foreach ($scraped as $data) {
                try {
                    $externalId = $this->scraper->normalizeGameName($data['name']).':'.$data['platform'];

                    $identifier = ExternalIdentifier::query()
                        ->where('source', 'ps-timetracker')
                        ->where('external_id', $externalId)
                        ->first();

                    if ($identifier instanceof ExternalIdentifier) {
                        $game = Game::find($identifier->identifiable_id);

                        if ($game instanceof Game) {
                            $this->applyStats($game, $data);
                            $game->save();
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        DB::transaction(function () use ($data, $externalId): void {
                            $game = $this->buildGame($data);

                            $ext = new ExternalIdentifier;
                            $ext->source = 'ps-timetracker';
                            $ext->external_id = $externalId;
                            $ext->identifiable_type = Game::class;
                            $ext->identifiable_id = $game->id;
                            $ext->save();
                        });
                        $created++;
                    }
                } catch (Throwable) {
                    $failed++;
                }
            }
        } catch (Throwable $e) {
            return $this->completeBatch->handle($batch, $received, $created, $updated, $skipped, $failed, $e->getMessage());
        }

        return $this->completeBatch->handle($batch, $received, $created, $updated, $skipped, $failed);
    }

    /**
     * @param  array{name: string, platform: string, imageUrl: string|null, hours: float, sessions: int, avgMinutes: int|null, lastPlayedOn: string|null, trophies: int|null, completion: float|null, psnUrl: string|null}  $data
     */
    private function buildGame(array $data): Game
    {
        $game = new Game;
        $game->name = $this->scraper->normalizeGameName($data['name']);
        $game->tracker_name = $data['name'] !== '' ? $data['name'] : null;
        $game->platform = Platform::fromTrackerString($data['platform']);
        $game->image_url = $data['imageUrl'];
        $game->psn_url = $data['psnUrl'];
        $game->save();

        $this->applyStats($game, $data);
        $game->save();

        return $game;
    }

    /**
     * @param  array{name: string, platform: string, imageUrl: string|null, hours: float, sessions: int, avgMinutes: int|null, lastPlayedOn: string|null, trophies: int|null, completion: float|null, psnUrl: string|null}  $data
     */
    private function applyStats(Game $game, array $data): void
    {
        $game->hours = $data['hours'];
        $game->session_count = $data['sessions'];
        $game->avg_session_minutes = $data['avgMinutes'];
        $game->last_played_on = $data['lastPlayedOn'] !== null ? CarbonImmutable::parse($data['lastPlayedOn']) : null;

        if ($data['imageUrl'] !== null) {
            $game->image_url = $data['imageUrl'];
        }
    }
}
