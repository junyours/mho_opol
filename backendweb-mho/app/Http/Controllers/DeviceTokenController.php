<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stores the FCM device token of the phone the account is signed in on, which
 * is what lets the backend push notifications to it.
 */
class DeviceTokenController extends Controller
{
    /**
     * Register (or replace) the current device's token.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
        ]);

        $user = $request->user();
        $token = trim($data['token']);

        // A phone can only be signed in as one account at a time, so the token
        // is released by whoever used this device before.
        User::query()
            ->where('fcm_token', $token)
            ->where('user_id', '!=', $user->user_id)
            ->update(['fcm_token' => null]);

        $user->forceFill(['fcm_token' => $token])->save();

        return response()->json(['message' => 'Device registered for push notifications.']);
    }

    /**
     * Drop the token on sign-out so this device stops receiving the account's
     * notifications.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->fcm_token) {
            $user->forceFill(['fcm_token' => null])->save();
        }

        return response()->json(['message' => 'Device unregistered.']);
    }
}
