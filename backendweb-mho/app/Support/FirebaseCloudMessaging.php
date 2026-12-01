<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Minimal Firebase Cloud Messaging (HTTP v1) client.
 *
 * There is no firebase-admin equivalent for PHP, so the OAuth2 access token is
 * minted here: a self-signed RS256 JWT is exchanged for an access token, which
 * is then reused until it nears expiry.
 */
class FirebaseCloudMessaging
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const CACHE_KEY = 'firebase.access_token';

    /** @var array{client_email: string, private_key: string, project_id: string}|null */
    private ?array $account = null;

    private bool $accountLoaded = false;

    /**
     * True when a usable service account file is configured, so callers can
     * skip the whole push path on an install without Firebase.
     */
    public function isConfigured(): bool
    {
        return $this->serviceAccount() !== null;
    }

    /**
     * Send one notification to one device token.
     *
     * @param  array<string, mixed>  $data  extra payload values (sent as strings)
     * @return array{ok: bool, unregistered: bool, error: string|null}
     */
    public function sendToToken(string $deviceToken, string $title, string $body, array $data = []): array
    {
        $account = $this->serviceAccount();

        if (! $account) {
            return ['ok' => false, 'unregistered' => false, 'error' => 'Firebase is not configured.'];
        }

        $accessToken = $this->accessToken($account);

        if (! $accessToken) {
            return ['ok' => false, 'unregistered' => false, 'error' => 'Unable to obtain a Firebase access token.'];
        }

        // FCM data values must be flat strings.
        $data = array_map(
            fn ($value) => is_scalar($value) ? (string) $value : json_encode($value),
            $data
        );

        $message = [
            'token' => $deviceToken,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'android' => [
                'priority' => 'high',
                'notification' => [
                    'channel_id' => 'default',
                    'sound' => 'default',
                ],
            ],
            'apns' => [
                'headers' => ['apns-priority' => '10'],
                'payload' => ['aps' => ['sound' => 'default']],
            ],
        ];

        if ($data !== []) {
            $message['data'] = $data;
        }

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(5)
                ->post('https://fcm.googleapis.com/v1/projects/'.$account['project_id'].'/messages:send', [
                    'message' => $message,
                ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'unregistered' => false, 'error' => $e->getMessage()];
        }

        if ($response->successful()) {
            return ['ok' => true, 'unregistered' => false, 'error' => null];
        }

        $error = (string) ($response->json('error.status') ?: $response->body());

        Log::warning('Firebase push failed', [
            'status' => $response->status(),
            'error' => $error,
        ]);

        return [
            'ok' => false,
            // FCM answers 404 / UNREGISTERED once the app was uninstalled or the
            // token was rotated. Any other error may be our own payload, so the
            // token is kept.
            'unregistered' => $response->status() === 404 || str_contains($error, 'UNREGISTERED'),
            'error' => $error,
        ];
    }

    /**
     * @return array{client_email: string, private_key: string, project_id: string}|null
     */
    private function serviceAccount(): ?array
    {
        if ($this->accountLoaded) {
            return $this->account;
        }

        $this->accountLoaded = true;

        $path = trim((string) config('services.firebase.credentials', ''));

        if ($path === '') {
            return $this->account = null;
        }

        // A relative path is resolved from the application root, so the value in
        // .env can stay portable.
        $isAbsolute = str_starts_with($path, '/') || str_starts_with($path, '\\') || (bool) preg_match('/^[A-Za-z]:[\\\\\\/]/', $path);

        if (! $isAbsolute) {
            $path = base_path($path);
        }

        if (! is_readable($path)) {
            Log::warning('Firebase service account file is missing', ['path' => $path]);

            return $this->account = null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded) || ! isset($decoded['client_email'], $decoded['private_key'])) {
            Log::warning('Firebase service account file is not a valid key', ['path' => $path]);

            return $this->account = null;
        }

        return $this->account = [
            'client_email' => (string) $decoded['client_email'],
            'private_key' => (string) $decoded['private_key'],
            'project_id' => (string) (config('services.firebase.project_id') ?: ($decoded['project_id'] ?? '')),
        ];
    }

    /**
     * @param  array{client_email: string, private_key: string, project_id: string}  $account
     */
    private function accessToken(array $account): ?string
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $assertion = $this->signedAssertion($account);

        if (! $assertion) {
            return null;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(5)
                ->post(self::TOKEN_URL, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $assertion,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Firebase token exchange failed', ['error' => $e->getMessage()]);

            return null;
        }

        $token = $response->successful() ? (string) $response->json('access_token') : '';

        if ($token === '') {
            Log::warning('Firebase token exchange rejected', ['status' => $response->status()]);

            return null;
        }

        // Google issues these for an hour; refresh a little early.
        Cache::put(self::CACHE_KEY, $token, now()->addMinutes(55));

        return $token;
    }

    /**
     * @param  array{client_email: string, private_key: string, project_id: string}  $account
     */
    private function signedAssertion(array $account): ?string
    {
        $privateKey = openssl_pkey_get_private($account['private_key']);

        if (! $privateKey) {
            Log::warning('Firebase private key could not be read');

            return null;
        }

        $issuedAt = time();

        $header = $this->base64Url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64Url((string) json_encode([
            'iss' => $account['client_email'],
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $issuedAt,
            'exp' => $issuedAt + 3600,
        ]));

        $signature = '';

        if (! openssl_sign($header.'.'.$claims, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            return null;
        }

        return $header.'.'.$claims.'.'.$this->base64Url($signature);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
