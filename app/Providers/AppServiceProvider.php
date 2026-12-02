<?php

namespace App\Providers;

use App\Models\Property;
use App\Models\RoomType;
use App\Support\Brand;
use App\View\Composers\NotificationComposer;
use App\View\Composers\OwnerNavComposer;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Resolved once per request (and reset between Octane requests).
        $this->app->scoped(Brand::KEY, fn () => Brand::compute());
    }

    public function boot(): void
    {
        $this->configureModels();
        $this->configureUrls();
        $this->configureAuthorization();
        $this->configurePasswordPolicy();
        $this->configureSecurityLogging();
        $this->configureRateLimiting();
        $this->shareBranding();
    }

    /**
     * Ketatkan Eloquent di luar production (N+1 & mass assignment langsung
     * ketahuan saat development) dan pakai alias morph yang stabil.
     */
    private function configureModels(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Relation::morphMap([
            'property' => Property::class,
            'room_type' => RoomType::class,
        ]);

        // Sitemap ikut diperbarui saat data kos berubah.
        $forgetSitemap = fn () => Cache::forget('seo.sitemap');
        Property::saved($forgetSitemap);
        Property::deleted($forgetSitemap);
    }

    /** Force canonical absolute URLs behind TLS in production. */
    private function configureUrls(): void
    {
        if (config('app.env') === 'production') {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
    }

    private function configureAuthorization(): void
    {
        // Superadmin implicitly holds every permission.
        Gate::before(function ($user, $ability) {
            return $user->hasRole(['Superadmin', 'superadmin']) ? true : null;
        });

        // Panel "Kelola Kos" terbuka untuk pengelola kos atau pemesanan.
        Gate::define('owner.access', fn ($user) => $user->can('kos.manage') || $user->can('booking.manage'));
    }

    /** One password policy for registration, reset and change-password. */
    private function configurePasswordPolicy(): void
    {
        Password::defaults(function () {
            $rule = Password::min(8)->letters()->mixedCase()->numbers();

            // Cek kebocoran (haveibeenpwned) hanya di production agar dev/test tetap offline.
            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }

    /**
     * Catat event keamanan ke channel "security" (retensi 30 hari).
     * Yang dicatat hanya identitas minimal — tidak pernah password/token.
     */
    private function configureSecurityLogging(): void
    {
        $context = fn (): array => ['ip' => request()->ip(), 'ua' => substr((string) request()->userAgent(), 0, 120)];

        Event::listen(Login::class, fn (Login $e) => Log::channel('security')->info('Login berhasil', ['user_id' => $e->user->getAuthIdentifier()] + $context()));
        Event::listen(Failed::class, fn (Failed $e) => Log::channel('security')->warning('Login gagal', [
            'login' => Str::mask((string) ($e->credentials['email'] ?? $e->credentials['username'] ?? ''), '*', 3),
        ] + $context()));
        Event::listen(Lockout::class, fn () => Log::channel('security')->warning('Login dikunci sementara (throttle)', $context()));
        Event::listen(Logout::class, fn (Logout $e) => Log::channel('security')->info('Logout', ['user_id' => $e->user?->getAuthIdentifier()] + $context()));
        Event::listen(PasswordReset::class, fn (PasswordReset $e) => Log::channel('security')->notice('Password direset', ['user_id' => $e->user->getAuthIdentifier()] + $context()));
    }

    /**
     * Named limiters used across web.php, auth.php and api.php.
     *
     * Authenticated users are keyed by id so several people behind one office
     * NAT never throttle each other.
     */
    private function configureRateLimiting(): void
    {
        $limits = config('security.rate_limits');

        RateLimiter::for('web', fn (Request $request) => Limit::perMinute($limits['web'])
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute($limits['api'])
            ->by($request->user()?->id ?: $request->ip()));

        // Writes are cheap to abuse and expensive to serve — keep them tighter.
        RateLimiter::for('write', fn (Request $request) => Limit::perMinute($limits['write'])
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute($limits['login'])
                ->by(strtolower((string) $request->input('email')) . '|' . $request->ip()),
            Limit::perMinute($limits['login'] * 4)->by($request->ip()),
        ]);

        RateLimiter::for('password', fn (Request $request) => Limit::perMinute($limits['password'])
            ->by(strtolower((string) $request->input('email')) . '|' . $request->ip()));

        // Form publik (pengajuan sewa, konfirmasi bayar, cek pesanan): per IP.
        RateLimiter::for('booking', fn (Request $request) => [
            Limit::perMinute($limits['booking'])->by('booking|' . $request->ip()),
            Limit::perDay($limits['booking'] * 10)->by('booking-day|' . $request->ip()),
        ]);
    }

    /** Expose settings + resolved brand identity to every view. */
    private function shareBranding(): void
    {
        View::composer('*', function ($view) {
            $view->with('brand', Brand::all());

            // Kept for backwards compatibility with existing templates.
            $view->with('appSettings', $this->legacySettings());
        });

        View::composer('backend.layout.navbar', NotificationComposer::class);
        View::composer('owner.layout', OwnerNavComposer::class);
    }

    /** @return array<string,string> */
    private function legacySettings(): array
    {
        try {
            return \App\Models\Setting::allCached();
        } catch (\Throwable) {
            return [];
        }
    }
}
