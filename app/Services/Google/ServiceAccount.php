<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Read-only access to Google APIs with a service account key file
 * (GOOGLE_SERVICE_ACCOUNT_JSON = absolute path, kept outside the web root).
 * Signs a JWT with the key and swaps it for a short-lived access token.
 */
class ServiceAccount
{
    public const SCOPES = [
        'https://www.googleapis.com/auth/analytics.readonly',
        'https://www.googleapis.com/auth/webmasters.readonly',
    ];

    private ?array $key = null;

    public function configured(): bool
    {
        $path = config('services.google_data.credentials');

        return filled($path) && is_file($path) && is_readable($path);
    }

    /** The service account's email, to show where access must be granted. Not secret. */
    public function email(): ?string
    {
        if (! $this->configured()) {
            return null;
        }

        try {
            return $this->key()['client_email'];
        } catch (GoogleDataException) {
            return null;
        }
    }

    public function token(): string
    {
        $key = $this->key();

        return Cache::remember('google-data-token:'.md5($key['client_email']), now()->addMinutes(50), function () use ($key) {
            $now = time();
            $tokenUri = $key['token_uri'] ?? 'https://oauth2.googleapis.com/token';
            $jwt = $this->jwt([
                'iss' => $key['client_email'],
                'scope' => implode(' ', self::SCOPES),
                'aud' => $tokenUri,
                'iat' => $now,
                'exp' => $now + 3600,
            ], $key['private_key']);

            $response = Http::asForm()->timeout(15)->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (! $response->ok() || blank($response->json('access_token'))) {
                throw new GoogleDataException('Google did not accept the service account key. Check that the key file is current and not deleted in Google Cloud.');
            }

            return $response->json('access_token');
        });
    }

    private function key(): array
    {
        if ($this->key !== null) {
            return $this->key;
        }

        $data = json_decode((string) @file_get_contents((string) config('services.google_data.credentials')), true);
        if (! is_array($data) || blank($data['client_email'] ?? null) || blank($data['private_key'] ?? null)) {
            throw new GoogleDataException('The service account key file could not be read. Upload the JSON key again.');
        }

        return $this->key = $data;
    }

    private function jwt(array $claims, string $privateKey): string
    {
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $input = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode($claims));

        if (! openssl_sign($input, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new GoogleDataException('The service account key file could not be used. Upload the JSON key again.');
        }

        return $input.'.'.$b64($signature);
    }
}
