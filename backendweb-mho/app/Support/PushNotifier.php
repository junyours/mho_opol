<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Sends a push notification to one account's registered device.
 *
 * Push is a best-effort extra on top of the in-app notification, so every
 * failure is swallowed: recording a payment or calling the next patient must
 * never fail because Firebase or the network was unavailable.
 */
class PushNotifier
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function send(int $userId, string $title, string $body, array $data = []): void
    {
        try {
            $firebase = new FirebaseCloudMessaging();

            if (! $firebase->isConfigured()) {
                return;
            }

            $user = User::query()->select(['user_id', 'fcm_token'])->find($userId);

            $token = $user && is_string($user->fcm_token) ? trim($user->fcm_token) : '';

            if ($token === '') {
                return;
            }

            $result = $firebase->sendToToken($token, $title, $body, $data);

            // The app was uninstalled or the token was rotated, so stop pushing
            // to it. Only fcm_token is dirty on this partial model.
            if ($result['unregistered']) {
                $user->forceFill(['fcm_token' => null])->saveQuietly();
            }
        } catch (\Throwable $e) {
            Log::warning('Push notification skipped', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
