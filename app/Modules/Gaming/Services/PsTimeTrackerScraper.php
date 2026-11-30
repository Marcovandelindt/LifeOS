<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Services;

use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Http\Client\Factory as Http;
use Symfony\Component\DomCrawler\Crawler;

final readonly class PsTimeTrackerScraper
{
    private const string BASE_URL = 'https://ps-timetracker.com';

    public function __construct(private Http $http) {}

    /**
     * @return list<array{name: string, platform: string, imageUrl: string|null, hours: float, sessions: int, avgMinutes: int|null, lastPlayedOn: string|null, trophies: int|null, completion: float|null, psnUrl: string|null}>
     */
    public function scrapeGames(string $username, ?string $cookie = null): array
    {
        $response = $this->http
            ->withoutVerifying()
            ->withHeaders($this->headers($cookie))
            ->get(self::BASE_URL."/profile/{$username}");

        if (! $response->successful()) {
            return [];
        }

        $crawler = new Crawler($response->body());
        $games = [];

        // Columns: #, Image, Name, Platform, Hours, Sessions, Avg, Last Played, Trophies, %
        $crawler->filter('table tbody tr')->each(function (Crawler $row) use (&$games): void {
            $cells = $row->filter('td');

            if ($cells->count() < 8) {
                return;
            }

            $imageUrl = null;
            $img = $cells->eq(1)->filter('img');
            if ($img->count()) {
                $src = $img->attr('data-src') ?? $img->attr('src');
                if ($src) {
                    $imageUrl = str_starts_with($src, 'http') ? $src : self::BASE_URL.$src;
                }
            }

            $name = trim($cells->eq(2)->text(''));
            $platform = trim($cells->eq(3)->text(''));
            $hours = $this->parsePlaytime(trim($cells->eq(4)->text('')));
            $sessions = (int) preg_replace('/[^0-9]/', '', $cells->eq(5)->text('0'));
            $avgMinutes = $this->parseAvgSession(trim($cells->eq(6)->text('')));
            $lastPlayedOn = $this->parseLastPlayed(trim($cells->eq(7)->text('')));

            $trophies = null;
            $completion = null;
            if ($cells->count() >= 10) {
                $raw = (int) preg_replace('/[^0-9]/', '', $cells->eq(8)->text(''));
                $trophies = $raw > 0 ? $raw : null;
                $rawComp = (float) preg_replace('/[^0-9.]/', '', $cells->eq(9)->text(''));
                $completion = $rawComp > 0 ? $rawComp : null;
            }

            $psnUrl = null;
            $link = $cells->eq(2)->filter('a');
            if ($link->count()) {
                $psnUrl = self::BASE_URL.$link->attr('href');
            }

            if ($name !== '') {
                $games[] = ['name' => $name, 'platform' => $platform, 'imageUrl' => $imageUrl, 'hours' => $hours, 'sessions' => $sessions, 'avgMinutes' => $avgMinutes, 'lastPlayedOn' => $lastPlayedOn, 'trophies' => $trophies, 'completion' => $completion, 'psnUrl' => $psnUrl];
            }
        });

        return $games;
    }

    /**
     * @return array{sessions: list<array{gameName: string, platform: string, startedAt: string, endedAt: string|null, durationMinutes: int}>, hasMore: bool}
     */
    public function scrapeSessionsPage(string $username, int $page, ?string $cookie = null): array
    {
        $response = $this->http
            ->withoutVerifying()
            ->withHeaders($this->headers($cookie))
            ->get(self::BASE_URL."/profile/{$username}/playtimes?page={$page}");

        if (! $response->successful()) {
            return ['sessions' => [], 'hasMore' => false];
        }

        $html = $response->body();

        // Not authenticated — tracker returned the login form
        if (str_contains($html, 'Your PSN-Name') && str_contains($html, 'Your Code')) {
            return ['sessions' => [], 'hasMore' => false];
        }

        $crawler = new Crawler($html);
        $sessions = [];

        // Columns: empty, Game, Platform, Duration, Start, End, Edit
        $crawler->filter('table tbody tr')->each(function (Crawler $row) use (&$sessions): void {
            $cells = $row->filter('td');

            if ($cells->count() < 6) {
                return;
            }

            $gameName = trim($cells->eq(1)->text(''));
            $platform = trim($cells->eq(2)->text(''));
            $durationText = trim($cells->eq(3)->text(''));
            $startText = trim($cells->eq(4)->text(''));
            $endText = trim($cells->eq(5)->text(''));

            $startedAt = $this->parseSessionDateTime($startText);
            $endedAt = $this->parseSessionDateTime($endText);
            $durationMinutes = $this->parseSessionDuration($durationText);

            if ($gameName !== '' && $startedAt !== null && $durationMinutes > 0) {
                $sessions[] = [
                    'gameName' => $gameName,
                    'platform' => $platform,
                    'startedAt' => $startedAt,
                    'endedAt' => $endedAt,
                    'durationMinutes' => $durationMinutes,
                ];
            }
        });

        $hasMore = $crawler->filter('a[rel="next"]')->count() > 0;

        return ['sessions' => $sessions, 'hasMore' => $hasMore];
    }

    public function normalizeGameName(string $name): string
    {
        return trim(str_replace(['®', '™', '©'], '', $name));
    }

    private function parsePlaytime(string $text): float
    {
        if ($text === '' || $text === '-') {
            return 0.0;
        }

        $text = str_replace(',', '', trim($text));
        $hours = 0.0;
        $matched = false;

        if (preg_match('/(\d+)\s*d/i', $text, $m)) {
            $hours += (float) $m[1] * 24;
            $matched = true;
        }
        if (preg_match('/(\d+)\s*h/i', $text, $m)) {
            $hours += (float) $m[1];
            $matched = true;
        }
        if (preg_match('/(\d+)\s*m/i', $text, $m)) {
            $hours += (float) $m[1] / 60;
            $matched = true;
        }

        if (! $matched && preg_match('/^[\d.]+$/', $text)) {
            $hours = (float) $text;
        }

        return round($hours, 1);
    }

    private function parseAvgSession(string $text): ?int
    {
        if ($text === '' || $text === '-') {
            return null;
        }

        $text = str_replace(',', '', trim($text));
        $minutes = 0;

        if (preg_match('/(\d+)\s*h/i', $text, $m)) {
            $minutes += (int) $m[1] * 60;
        }
        if (preg_match('/(\d+)\s*m/i', $text, $m)) {
            $minutes += (int) $m[1];
        }
        if ($minutes === 0 && preg_match('/^[\d.]+$/', $text)) {
            $minutes = (int) $text;
        }

        return $minutes > 0 ? $minutes : null;
    }

    private function parseLastPlayed(string $text): ?string
    {
        if ($text === '' || $text === '-') {
            return null;
        }

        try {
            if (stripos($text, 'today') !== false) {
                return CarbonImmutable::today()->toDateString();
            }
            if (stripos($text, 'yesterday') !== false) {
                return CarbonImmutable::yesterday()->toDateString();
            }

            return CarbonImmutable::parse($text)->toDateString();
        } catch (Exception) {
            return null;
        }
    }

    private function parseSessionDateTime(string $text): ?string
    {
        if ($text === '' || $text === '-') {
            return null;
        }

        try {
            return CarbonImmutable::parse($text, 'Europe/Amsterdam')->toIso8601String();
        } catch (Exception) {
            return null;
        }
    }

    private function parseSessionDuration(string $text): int
    {
        if ($text === '' || $text === '-') {
            return 0;
        }

        if (preg_match('/(\d+):(\d+)\s*hours?/i', $text, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }

        $minutes = 0;

        if (preg_match('/(\d+)\s*hours?/i', $text, $m)) {
            $minutes += (int) $m[1] * 60;
        }
        if (preg_match('/(\d+)\s*minutes?/i', $text, $m)) {
            $minutes += (int) $m[1];
        }
        if (preg_match('/(\d+)\s*h\b/i', $text, $m)) {
            $minutes += (int) $m[1] * 60;
        }
        if (preg_match('/(\d+)\s*m\b/i', $text, $m)) {
            $minutes += (int) $m[1];
        }

        return $minutes;
    }

    /** @return array<string, string> */
    private function headers(?string $cookie): array
    {
        return $cookie !== null ? ['Cookie' => "_my_app_session={$cookie}"] : [];
    }
}
