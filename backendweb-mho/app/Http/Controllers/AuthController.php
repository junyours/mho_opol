<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetMail;
use App\Models\LogEntry;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    private function rateKey(string $prefix, string $identifier, string $ip): string
    {
        $cleanId = trim(strtolower($identifier));
        $cleanIp = trim(strtolower($ip));
        return $prefix.':'.$cleanId.':ip:'.$cleanIp;
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string'],
        ]);

        $email = strtolower(trim((string) $credentials['email']));
        $ip = (string) ($request->ip() ?? '');

        $user = User::where('email', $email)->first();
        $identifier = $user ? ('uid:'.$user->user_id) : ('email:'.$email);
        $rateKey = $this->rateKey('auth_login', $identifier, $ip);
        $slowKey = $this->rateKey('auth_login_slow', $identifier, $ip);

        if (RateLimiter::tooManyAttempts($rateKey, 9)) {
            $retryAfter = RateLimiter::availableIn($rateKey);

            LogEntry::write(
                $user ? (int) $user->user_id : null,
                'auth_login_attempt',
                'users',
                $user ? (int) $user->user_id : null,
                [
                    'success' => false,
                    'reason' => 'RATE_LIMITED_MAX_ATTEMPTS',
                    'email' => $email,
                    'ip' => $ip,
                    'retry_after' => $retryAfter,
                ]
            );

            return response()->json([
                'message' => 'Too many login attempts. Please try again later.',
                'code' => 'LOGIN_RATE_LIMITED',
                'retry_after' => $retryAfter,
            ], 429);
        }

        $failures = RateLimiter::attempts($rateKey);
        if ($failures >= 3 && RateLimiter::tooManyAttempts($slowKey, 1)) {
            $retryAfterSlow = RateLimiter::availableIn($slowKey);

            LogEntry::write(
                $user ? (int) $user->user_id : null,
                'auth_login_attempt',
                'users',
                $user ? (int) $user->user_id : null,
                [
                    'success' => false,
                    'reason' => 'RATE_LIMITED_BACKOFF',
                    'email' => $email,
                    'ip' => $ip,
                    'retry_after' => $retryAfterSlow,
                ]
            );

            return response()->json([
                'message' => 'Too many login attempts. Please try again shortly.',
                'code' => 'LOGIN_RATE_LIMITED',
                'retry_after' => $retryAfterSlow,
            ], 429);
        }

        $passwordOk = $user && Hash::check($credentials['password'], $user->password_hash);
        if (! $passwordOk) {
            RateLimiter::hit($rateKey, 300);
            $after = RateLimiter::attempts($rateKey);
            if ($after >= 3 && $after < 9) {
                RateLimiter::hit($slowKey, 5);
            }

            if ($after === 3) {
                Notification::notifyAdmins('[Failed Login Attempts] Multiple failed login attempts detected.');
            }

            LogEntry::write(
                $user ? (int) $user->user_id : null,
                'auth_login_attempt',
                'users',
                $user ? (int) $user->user_id : null,
                [
                    'success' => false,
                    'reason' => 'INVALID_CREDENTIALS',
                    'email' => $email,
                    'ip' => $ip,
                    'failed_attempts' => $after,
                ]
            );

            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        if ($user->status !== 'active') {
            RateLimiter::hit($rateKey, 300);
            $after2 = RateLimiter::attempts($rateKey);
            if ($after2 >= 3 && $after2 < 9) {
                RateLimiter::hit($slowKey, 5);
            }

            if ($after2 === 3) {
                Notification::notifyAdmins('[Failed Login Attempts] Multiple failed login attempts detected.');
            }

            LogEntry::write(
                (int) $user->user_id,
                'auth_login_attempt',
                'users',
                (int) $user->user_id,
                [
                    'success' => false,
                    'reason' => 'ACCOUNT_NOT_ACTIVE',
                    'email' => $email,
                    'ip' => $ip,
                    'failed_attempts' => $after2,
                ]
            );

            return response()->json([
                'message' => $user->status === 'suspended'
                    ? 'Your account has been suspended'
                    : 'Account is not active',
            ], 403);
        }

        RateLimiter::clear($rateKey);
        RateLimiter::clear($slowKey);

        if (! is_string($user->uuid ?? null) || trim((string) $user->uuid) === '') {
            $user->uuid = (string) Str::uuid();
            $user->save();
        }

        LogEntry::write(
            (int) $user->user_id,
            'auth_login_attempt',
            'users',
            (int) $user->user_id,
            [
                'success' => true,
                'email' => $email,
                'ip' => $ip,
            ],
            10
        );

        // Signing in ends every session that came before it. When that actually
        // took something down it is recorded with its reason, so the killed
        // device's app can be told "someone signed in as you" instead of
        // inferring it from the audit trail.
        $revokedSessions = $user->tokens()->count();
        if ($revokedSessions > 0) {
            LogEntry::write(
                (int) $user->user_id,
                'sessions_revoked',
                'users',
                (int) $user->user_id,
                ['reason' => 'login', 'revoked' => $revokedSessions]
            );
        }

        $user->tokens()->delete();

        $token = $user->createToken($credentials['device_name'] ?? 'api')->plainTextToken;

        // Establish the web session cookie at login so navigation-based requests
        // (print iframes/tabs, signatures, profiles) authenticate via the cookie.
        // Done here (not only in dashboard.data) so the cookie exists immediately.
        Auth::guard('web')->login($user);

        LogEntry::write(
            (int) $user->user_id,
            'auth_login',
            'users',
            (int) $user->user_id,
            [
                'device_name' => $credentials['device_name'] ?? 'api',
            ],
            60
        );

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        // Revoke the API token by value rather than through currentAccessToken().
        // This route carries the session middleware, so a request that arrives
        // with the session cookie is resolved by the session guard and Sanctum
        // hands back a TransientToken - which has no delete() - even though the
        // client is still holding a real bearer token that has to be revoked.
        $plainToken = $request->bearerToken();
        if ($plainToken) {
            $accessToken = PersonalAccessToken::findToken($plainToken);
            if ($accessToken
                && (! $user || (int) $accessToken->tokenable_id === (int) $user->user_id)) {
                $accessToken->delete();
            }
        }

        // The phone stops being a push target the moment the account signs
        // out; otherwise notifications keep arriving for a session that has
        // ended. The token is per-device, so it belongs to whoever is signed
        // in on it.
        if ($user && $user->fcm_token) {
            $user->forceFill(['fcm_token' => null])->saveQuietly();
        }

        if ($user) {
            LogEntry::write(
                (int) $user->user_id,
                'auth_logout',
                'users',
                (int) $user->user_id,
                [],
                60
            );
        }

        // Revoke the session-bridge cookie (set by dashboard.data) too.
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'Logged out',
        ]);
    }

    
    public function sessionStatus(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'uuid' => ['nullable', 'string'],
        ]);

        $user = isset($data['user_id'])
            ? User::query()->where('user_id', $data['user_id'])->first()
            : null;

        $uuid = isset($data['uuid']) ? (string) $data['uuid'] : '';
        if (! $user || $uuid === '' || ! hash_equals((string) $user->uuid, $uuid)) {
            return response()->json(['reason' => 'taken_over']);
        }

        // The exact signal: whichever event cut the asking session off recorded
        // whether it was a new sign-in or a credential change. It is exact where
        // the audit comparison below can only infer, so it wins when present.
        $lastRevocation = LogEntry::query()
            ->where('record_id', $user->user_id)
            ->where('action', 'sessions_revoked')
            ->orderByDesc('created_at')
            ->orderByDesc('log_id')
            ->value('details');

        $revocationReason = null;
        if (is_string($lastRevocation) && $lastRevocation !== '') {
            $decoded = json_decode($lastRevocation, true);
            if (is_array($decoded) && isset($decoded['reason'])) {
                $revocationReason = (string) $decoded['reason'];
            }
        }

        if ($revocationReason !== null) {
            $public = match ($revocationReason) {
                'password' => 'password_changed',
                'credentials_resent' => 'credentials_resent',
                'deactivated' => 'account_deactivated',
                default => 'taken_over',
            };

            return response()->json(['reason' => $public]);
        }

        // Sessions that died before the reason was recorded have no revocation
        // row, so fall back to comparing the last credential change with the
        // last sign-in.
        $passwordChangedAt = LogEntry::query()
            ->where('record_id', $user->user_id)
            ->where(function ($query) {
                $query->where(function ($inner) {
                    $inner->where('action', 'user_updated')
                        ->where('details', 'like', '%password_hash%');
                })
                    ->orWhere('action', 'user_credentials_resent')
                    ->orWhere(function ($inner) {
                        // The app's "Forgot password" flow replaces the password
                        // too. Only a successful attempt counts - a failed guess
                        // must not look like a credential change.
                        $inner->where('action', 'password_reset_attempt')
                            ->where('details', 'like', '%"success":true%');
                    });
            })
            ->max('created_at');

        $lastLoginAt = LogEntry::query()
            ->where('user_id', $user->user_id)
            ->where('action', 'auth_login')
            ->max('created_at');

        $passwordIsLatest = $passwordChangedAt !== null
            && ($lastLoginAt === null
                || strtotime((string) $passwordChangedAt) >= strtotime((string) $lastLoginAt));

        return response()->json([
            'reason' => $passwordIsLatest ? 'password_changed' : 'taken_over',
        ]);
    }

    public function requestPasswordReset(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim((string) $data['email']));
        $ip = (string) ($request->ip() ?? '');

        $user = User::where('email', $email)->first();
        $identifier = $user ? ('uid:'.$user->user_id) : ('email:'.$email);
        $rateKey = $this->rateKey('password_reset_request', $identifier, $ip);

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $retryAfter = RateLimiter::availableIn($rateKey);

            LogEntry::write(
                $user ? (int) $user->user_id : null,
                'password_reset_request',
                'users',
                $user ? (int) $user->user_id : null,
                [
                    'success' => false,
                    'reason' => 'RATE_LIMITED',
                    'email' => $email,
                    'ip' => $ip,
                    'retry_after' => $retryAfter,
                ]
            );

            return response()->json([
                'message' => 'Too many reset requests. Please try again later.',
                'code' => 'PASSWORD_RESET_REQUEST_RATE_LIMITED',
                'retry_after' => $retryAfter,
            ], 429);
        }

        RateLimiter::hit($rateKey, 600);

        if (! $user) {
            LogEntry::write(
                null,
                'password_reset_request',
                'users',
                null,
                [
                    'success' => true,
                    'email' => $email,
                    'ip' => $ip,
                    'note' => 'user_not_found',
                ],
                10
            );

            return response()->json([
                'message' => 'If the email exists, a one-time code has been sent to it',
            ]);
        }

        $code = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);

        $user->password_reset_token = Hash::make($code);
        $user->password_reset_expires_at = now()->addMinutes(15);
        $user->save();

        Mail::to($user->email)->queue(new PasswordResetMail($user, $code));

        LogEntry::write(
            (int) $user->user_id,
            'password_reset_request',
            'users',
            (int) $user->user_id,
            [
                'success' => true,
                'email' => $email,
                'ip' => $ip,
            ],
            10
        );

        return response()->json([
            'message' => 'If the email exists, a one-time code has been sent to it',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = strtolower(trim((string) $data['email']));
        $ip = (string) ($request->ip() ?? '');

        $user = User::where('email', $email)->first();
        $identifier = $user ? ('uid:'.$user->user_id) : ('email:'.$email);
        $rateKey = $this->rateKey('password_reset_attempt', $identifier, $ip);

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $retryAfter = RateLimiter::availableIn($rateKey);

            LogEntry::write(
                $user ? (int) $user->user_id : null,
                'password_reset_attempt',
                'users',
                $user ? (int) $user->user_id : null,
                [
                    'success' => false,
                    'reason' => 'RATE_LIMITED',
                    'email' => $email,
                    'ip' => $ip,
                    'retry_after' => $retryAfter,
                ]
            );

            return response()->json([
                'message' => 'Too many reset attempts. Please try again later.',
                'code' => 'PASSWORD_RESET_RATE_LIMITED',
                'retry_after' => $retryAfter,
            ], 429);
        }

        if (! $user || ! $user->password_reset_token || ! Hash::check($data['token'], $user->password_reset_token)) {
            RateLimiter::hit($rateKey, 300);
            $attempts = RateLimiter::attempts($rateKey);

            LogEntry::write(
                $user ? (int) $user->user_id : null,
                'password_reset_attempt',
                'users',
                $user ? (int) $user->user_id : null,
                [
                    'success' => false,
                    'reason' => $user ? 'INVALID_TOKEN' : 'USER_NOT_FOUND',
                    'email' => $email,
                    'ip' => $ip,
                    'attempts' => $attempts,
                ]
            );

            return response()->json([
                'message' => 'Invalid token or email',
            ], 422);
        }

        if (! $user->password_reset_expires_at || $user->password_reset_expires_at->isPast()) {
            RateLimiter::hit($rateKey, 300);
            $attempts2 = RateLimiter::attempts($rateKey);

            LogEntry::write(
                (int) $user->user_id,
                'password_reset_attempt',
                'users',
                (int) $user->user_id,
                [
                    'success' => false,
                    'reason' => 'TOKEN_EXPIRED',
                    'email' => $email,
                    'ip' => $ip,
                    'attempts' => $attempts2,
                ]
            );

            return response()->json([
                'message' => 'Token has expired',
            ], 422);
        }

        $user->password_hash = Hash::make($data['password']);
        $user->password_reset_token = null;
        $user->password_reset_expires_at = null;
        $user->save();

        // Invalidate any existing API sessions so a stolen token cannot survive
        // a reset. The reason is recorded so those devices are told the password
        // changed instead of being accused of a takeover.
        $revokedSessions = $user->tokens()->count();
        if ($revokedSessions > 0) {
            LogEntry::write(
                (int) $user->user_id,
                'sessions_revoked',
                'users',
                (int) $user->user_id,
                ['reason' => 'password', 'revoked' => $revokedSessions]
            );
        }

        $user->tokens()->delete();

        RateLimiter::clear($rateKey);

        LogEntry::write(
            (int) $user->user_id,
            'password_reset_attempt',
            'users',
            (int) $user->user_id,
            [
                'success' => true,
                'email' => $email,
                'ip' => $ip,
            ]
        );

        return response()->json([
            'message' => 'Password reset successful',
        ]);
    }
}
