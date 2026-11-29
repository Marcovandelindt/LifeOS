<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use RuntimeException;

final readonly class PsnAuthService
{
    private const string AUTH_BASE = 'https://ca.account.sony.com/api/authz/v3/oauth';

    private const string CLIENT_ID = '09515159-7237-4370-9b40-3806e67c0891';

    private const string CLIENT_SECRET = 'ucPjka5tntB2KqsP';

    private const string REDIRECT_URI = 'com.scee.psxandroid.scecompcall://redirect';

    private const string SCOPE = 'psn:mobile.v2.core psn:clientapp';

    public function __construct(
        private Http $http,
        private Cache $cache,
    ) {}

    public function getAccessToken(): string
    {
        /** @var string */
        return $this->cache->remember('psn_access_token', 3000, function (): string {
            $refreshToken = $this->cache->get('psn_refresh_token');

            if (is_string($refreshToken) && $refreshToken !== '') {
                return $this->refreshAccessToken($refreshToken);
            }

            return $this->exchangeNpsso();
        });
    }

    private function exchangeNpsso(): string
    {
        $npsso = config('services.playstation.npsso');

        if (! is_string($npsso) || $npsso === '') {
            throw new RuntimeException('PSN_NPSSO is not configured in .env');
        }

        // Sony requires RFC 3986 encoding (%20, not +) and no Guzzle re-encoding
        $queryString = http_build_query([
            'access_type' => 'offline',
            'client_id' => self::CLIENT_ID,
            'redirect_uri' => self::REDIRECT_URI,
            'response_type' => 'code',
            'scope' => self::SCOPE,
        ], '', '&', PHP_QUERY_RFC3986);

        $response = $this->http
            ->withoutRedirecting()
            ->withHeaders([
                'Cookie' => "npsso={$npsso}",
                'User-Agent' => 'com.scee.psxandroid.scearp/1.0',
                'Accept' => 'application/json',
            ])
            ->get(self::AUTH_BASE.'/authorize?'.$queryString);

        $location = $response->header('Location');

        // str_contains would also match "error_code=", so use regex for the exact OAuth param
        if (! preg_match('/[?&]code=/', $location)) {
            $hint = str_contains($location, 'login_required') || str_contains($location, 'User+is+not+authenticated')
                ? ' The NPSSO cookie is expired — refresh PSN_NPSSO in .env.'
                : ' Status: '.$response->status().'.';

            throw new RuntimeException('Failed to get PSN authorization code.'.$hint);
        }

        parse_str((string) parse_url($location, PHP_URL_QUERY), $params);
        $code = $params['code'] ?? null;

        if (! is_string($code) || $code === '') {
            throw new RuntimeException('PSN authorization code not found in redirect. Location: '.$location);
        }

        $tokenResponse = $this->http
            ->withBasicAuth(self::CLIENT_ID, self::CLIENT_SECRET)
            ->withHeaders(['User-Agent' => 'com.scee.psxandroid.scearp/1.0'])
            ->asForm()
            ->post(self::AUTH_BASE.'/token', [
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => self::REDIRECT_URI,
                'token_format' => 'jwt',
            ]);

        if (! $tokenResponse->successful()) {
            throw new RuntimeException('Failed to exchange PSN code for tokens: '.$tokenResponse->body());
        }

        return $this->extractTokens($tokenResponse->json());
    }

    private function refreshAccessToken(string $refreshToken): string
    {
        $response = $this->http
            ->withoutVerifying()
            ->withBasicAuth(self::CLIENT_ID, self::CLIENT_SECRET)
            ->asForm()
            ->post(self::AUTH_BASE.'/token', [
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
                'scope' => self::SCOPE,
                'token_format' => 'jwt',
            ]);

        if (! $response->successful()) {
            // Refresh token expired — clear and re-exchange NPSSO
            $this->cache->forget('psn_refresh_token');
            $this->cache->forget('psn_access_token');

            return $this->exchangeNpsso();
        }

        return $this->extractTokens($response->json());
    }

    private function extractTokens(mixed $data): string
    {
        if (! is_array($data)) {
            throw new RuntimeException('PSN token response was not a JSON object.');
        }

        $accessToken = $data['access_token'] ?? null;
        $refreshToken = $data['refresh_token'] ?? null;

        if (! is_string($accessToken) || $accessToken === '') {
            throw new RuntimeException('PSN access_token missing from token response.');
        }

        if (is_string($refreshToken) && $refreshToken !== '') {
            $this->cache->forever('psn_refresh_token', $refreshToken);
        }

        return $accessToken;
    }
}
