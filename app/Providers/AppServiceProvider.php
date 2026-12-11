<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Cache\RateLimiting\Limit;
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
        URL::forceScheme('http');
        // URL::forceScheme('https');

        $limit = function (string $key, int $default, string $category) {
            $envKeys = [
                'public_api_limit' => 'RATE_LIMIT_PUBLIC_API',
                'authenticated_api_limit' => 'RATE_LIMIT_AUTHENTICATED_API',
                'search_api_limit' => 'RATE_LIMIT_SEARCH_API',
                'metadata_api_limit' => 'RATE_LIMIT_METADATA_API',
                'login_limit' => 'RATE_LIMIT_LOGIN',
                'otp_limit' => 'RATE_LIMIT_OTP',
                'password_recovery_limit' => 'RATE_LIMIT_PASSWORD_RECOVERY',
                'upload_limit' => 'RATE_LIMIT_UPLOAD',
                'streaming_limit' => 'RATE_LIMIT_STREAMING',
            ];
            return function ($request) use ($key, $default, $category, $envKeys) {
                $configured = (int) env($envKeys[$key] ?? 'NO_SUCH_RATE_LIMIT', $default);
                $enabled = true;
                try {
                    $configured = (int) Setting::getValue($key, $configured);
                    $enabled = (bool) (int) Setting::getValue('enabled', 1);
                } catch (\Throwable) {
                    $enabled = true;
                }
                $limit = $enabled ? max(1, $configured ?: $default) : 1000000;
                $identifier = $request->user()?->getAuthIdentifier()
                    ? 'user:'.$request->user()->getAuthIdentifier()
                    : 'ip:'.$request->ip();

                return Limit::perMinute($limit)->by($category.':'.$identifier);
            };
        };

        RateLimiter::for('public-api', $limit('public_api_limit', 400, 'public-api'));
        RateLimiter::for('authenticated-api', $limit('authenticated_api_limit', 800, 'authenticated-api'));
        RateLimiter::for('search-api', $limit('search_api_limit', 400, 'search-api'));
        RateLimiter::for('metadata-api', $limit('metadata_api_limit', 800, 'metadata-api'));
        RateLimiter::for('login', $limit('login_limit', 5, 'login'));
        RateLimiter::for('otp', $limit('otp_limit', 5, 'otp'));
        RateLimiter::for('password-recovery', $limit('password_recovery_limit', 3, 'password-recovery'));
        RateLimiter::for('upload', $limit('upload_limit', 10, 'upload'));
        RateLimiter::for('streaming', $limit('streaming_limit', 120, 'streaming'));
    }
}
