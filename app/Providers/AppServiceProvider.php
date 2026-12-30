<?php

namespace App\Providers;

use App\Listeners\LogJobHistory;
use App\Listeners\LogSuccessfulLogin;
use App\Listeners\LogSuccessfulLogout;
use App\Services\TurnstileService;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\MediaLibrary\Conversions\Events\ConversionWillStartEvent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TurnstileService::class, fn ($app) => new TurnstileService(
            siteKey: $app['config']['turnstile.site_key'],
            secretKey: $app['config']['turnstile.secret_key'],
            enabled: (bool) $app['config']['turnstile.enabled'],
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, LogSuccessfulLogin::class);
        Event::listen(Logout::class, LogSuccessfulLogout::class);

        $jobListener = new LogJobHistory;
        Event::listen(JobProcessing::class, [$jobListener, 'handleProcessing']);
        Event::listen(JobProcessed::class, [$jobListener, 'handleProcessed']);
        Event::listen(JobFailed::class, [$jobListener, 'handleFailed']);

        Event::listen(ConversionWillStartEvent::class, fn () => $this->raiseMemoryLimitForImages());

        $this->throttleLivewireUpdates();
    }

    /**
     * Resizing one 12-megapixel phone photo takes over 100 MB, which kills a
     * request running on PHP's usual 128 MB. Never lowers a higher limit.
     */
    protected function raiseMemoryLimitForImages(): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit > 0 && $limit < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }
    }

    /**
     * Cap the volume of POST /livewire/update requests per IP.
     *
     * Bots replaying malformed Livewire snapshots have hammered this endpoint
     * (thousands of 422/500s from a single IP). The limit is generous enough
     * for legitimate pages with several interactive components, but cuts off
     * abusive volume at the application layer.
     */
    protected function throttleLivewireUpdates(): void
    {
        RateLimiter::for('livewire-update', function ($request) {
            return Limit::perMinute(300)->by($request->ip());
        });

        Livewire::setUpdateRoute(function ($handle) {
            return $this->app['router']
                ->post('/livewire/update', $handle)
                ->middleware(['web', 'throttle:livewire-update']);
        });
    }
}
