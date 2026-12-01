<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $timezone = (string) config('app.timezone', 'UTC');
        date_default_timezone_set($timezone);

        Carbon::serializeUsing(function (Carbon $carbon) use ($timezone) {
            return $carbon->copy()->setTimezone($timezone)->format('Y-m-d H:i:s');
        });

        // API rate limit: 400 req/min per authenticated user, per IP for anonymous callers.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(400)->by($request->user()?->getKey() ?: $request->ip()));

    
        RateLimiter::for('patient-verifications', function (Request $request) {
            $user = $request->user();

            if ($user && strtolower((string) $user->role) !== 'patient') {
                return Limit::perMinute(400)->by($user->getKey());
            }

            return Limit::perMinute(10)
                ->by($user?->getKey() ?: $request->ip())
                ->response(fn () => response()->json([
                    'message' => 'Please wait a moment before refreshing again.',
                ], 429));
        });

     
        // Level 2 - operational staff.
        Gate::define('staff', function (User $user): bool {
            return in_array(strtolower((string) $user->role), [
                'admin',
                'doctor',
                'receptionist',
                'triage_staff',
                'laboratory_personnel',
                'laboratory',
            ], true);
        });

        // Level 3 - administrative functions (users/accounts, catalog, finance).
        Gate::define('admin', function (User $user): bool {
            return strtolower((string) $user->role) === 'admin';
        });

        // Self-service guard: anyone may edit their own record, only admins may
        // edit somebody else's (used by the shared PUT /api/users/{user} route).
        Gate::define('self-or-admin', function (User $user, $target): bool {
            $targetId = $target instanceof User ? (int) $target->getKey() : (int) $target;

            return (int) $user->getKey() === $targetId
                || strtolower((string) $user->role) === 'admin';
        });
    }
}
