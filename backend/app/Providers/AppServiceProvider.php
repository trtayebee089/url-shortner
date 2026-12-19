<?php

namespace App\Providers;

use App\Models\BioPage;
use App\Models\User;
use App\Services\Abuse\ConfiguredUrlSafetyProvider;
use App\Services\Abuse\UrlSafetyProvider;
use App\Services\BioPages;
use App\Services\PlatformSettings;
use App\Services\RolePermissions;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Apple\Provider as AppleProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PlatformSettings::class);
        $this->app->scoped(RolePermissions::class);
        $this->app->bind(UrlSafetyProvider::class, ConfiguredUrlSafetyProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pages shown on customers' own domains call this API from the browser, so those origins are allowed too.
        try {
            $origins = Cache::remember('bio-domain-origins', 300, fn () => Schema::hasTable('bio_domains') ? DB::table('bio_domains')->where('status', 'active')->pluck('domain')->map(fn ($domain) => 'https://'.$domain)->all() : []);
            config(['cors.allowed_origins' => array_values(array_unique([...config('cors.allowed_origins', []), ...$origins]))]);
        } catch (\Throwable) {
            // The database is not reachable yet (first install, or a console command without it).
        }
        Queue::before(function () {
            app(PlatformSettings::class)->applyRuntime();
        });
        User::updated(function (User $user) {
            if ($user->wasChanged(['status', 'email_verified_at']) && Schema::hasTable('bio_pages')) {
                $page = BioPage::where('user_id', $user->id)->first();
                if ($page) {
                    app(BioPages::class)->invalidate($page);
                }
            }
        });
        Event::listen(function (SocialiteWasCalled $event) {
            $event->extendSocialite('apple', AppleProvider::class);
        });
        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim((string) config('shortener.frontend_url'), '/').'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset()));

        RateLimiter::for('bio-username', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('bio-subscribe', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('bio-view', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('bio-outbound', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('bio-write', fn (Request $request) => Limit::perMinute(10)->by($request->user()->id));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(config('shortener.rate_limits.api'))->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(config('shortener.rate_limits.auth'))->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('social-auth', fn (Request $request) => Limit::perMinute(config('shortener.rate_limits.social_auth'))->by($request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(config('shortener.rate_limits.password_reset'))->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('link-create', fn (Request $request) => Limit::perMinute(config($request->user() ? 'shortener.rate_limits.authenticated_create' : 'shortener.rate_limits.anonymous_create'))->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('analytics', fn (Request $request) => Limit::perMinute(config('shortener.rate_limits.analytics'))->by($request->user()->id));
        RateLimiter::for('abuse-reports', fn (Request $request) => Limit::perMinute(config('shortener.rate_limits.abuse_reports'))->by($request->ip()));
        RateLimiter::for('verification', fn (Request $request) => Limit::perMinute(config('shortener.rate_limits.verification'))->by($request->user()->id));
    }
}
