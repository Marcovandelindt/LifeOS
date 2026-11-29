<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use RuntimeException;

final readonly class IgdbService
{
    private const string TOKEN_URL = 'https://id.twitch.tv/oauth2/token';

    private const string API_BASE = 'https://api.igdb.com/v4';

    public function __construct(
        private Http $http,
        private Cache $cache,
    ) {}

    public function getCoverForGame(string $gameName): ?string
    {
        return $this->cache->remember(
            'igdb_cover_'.md5($gameName),
            now()->addDays(30),
            fn (): ?string => $this->fetchCover($gameName),
        );
    }

    /** @return list<string> */
    public function getGenresForGame(string $gameName): array
    {
        /** @var list<string> */
        return $this->cache->remember(
            'igdb_genres_'.md5($gameName),
            now()->addDays(30),
            fn (): array => $this->fetchGenres($gameName),
        );
    }

    private function fetchCover(string $gameName): ?string
    {
        $token = $this->getAccessToken();
        $clientId = config('services.igdb.client_id');

        if (! is_string($clientId)) {
            throw new RuntimeException('IGDB_CLIENT_ID is not configured in .env');
        }

        $safe = addslashes($gameName);

        $response = $this->http
            ->withHeaders([
                'Client-ID' => $clientId,
                'Authorization' => "Bearer {$token}",
            ])
            ->withBody("search \"{$safe}\"; fields name,cover.image_id; limit 5;", 'text/plain')
            ->post(self::API_BASE.'/games');

        if (! $response->successful()) {
            throw new RuntimeException('IGDB API error ('.$response->status().'): '.$response->body());
        }

        $games = $response->json();

        if (! is_array($games) || $games === []) {
            return null;
        }

        foreach ($games as $game) {
            if (! is_array($game)) {
                continue;
            }

            $cover = $game['cover'] ?? null;

            if (is_array($cover) && is_string($cover['image_id'] ?? null)) {
                return 'https://images.igdb.com/igdb/image/upload/t_cover_big/'.$cover['image_id'].'.jpg';
            }
        }

        return null;
    }

    /** @return list<string> */
    private function fetchGenres(string $gameName): array
    {
        $token = $this->getAccessToken();
        $clientId = config('services.igdb.client_id');

        if (! is_string($clientId)) {
            throw new RuntimeException('IGDB_CLIENT_ID is not configured in .env');
        }

        $safe = addslashes($gameName);

        $response = $this->http
            ->withHeaders([
                'Client-ID' => $clientId,
                'Authorization' => "Bearer {$token}",
            ])
            ->withBody("search \"{$safe}\"; fields name,genres.name; limit 5;", 'text/plain')
            ->post(self::API_BASE.'/games');

        if (! $response->successful()) {
            throw new RuntimeException('IGDB API error ('.$response->status().'): '.$response->body());
        }

        $games = $response->json();

        if (! is_array($games) || $games === []) {
            return [];
        }

        $first = $games[0];

        if (! is_array($first)) {
            return [];
        }

        $genres = $first['genres'] ?? [];

        if (! is_array($genres)) {
            return [];
        }

        $result = [];
        foreach ($genres as $genre) {
            if (is_array($genre) && is_string($genre['name'] ?? null)) {
                $result[] = $genre['name'];
            }
        }

        return $result;
    }

    private function getAccessToken(): string
    {
        /** @var string */
        return $this->cache->remember('igdb_access_token', now()->addDays(50), function (): string {
            $response = $this->http->post(self::TOKEN_URL, [
                'client_id' => config('services.igdb.client_id'),
                'client_secret' => config('services.igdb.client_secret'),
                'grant_type' => 'client_credentials',
            ]);

            if (! $response->successful()) {
                throw new RuntimeException('Failed to get IGDB access token: '.$response->body());
            }

            $data = $response->json();
            $token = is_array($data) ? ($data['access_token'] ?? null) : null;

            if (! is_string($token) || $token === '') {
                throw new RuntimeException('IGDB access token missing from response.');
            }

            return $token;
        });
    }
}
