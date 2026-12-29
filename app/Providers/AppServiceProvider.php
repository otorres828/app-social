<?php

namespace App\Providers;

use App\Http\Middleware\EnsureClubSession;
use App\Services\AutenticacionService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Native\Mobile\Events\Biometric\Completed;
use Native\Mobile\JumpBridge;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! $this->app->runningInConsole()
            && ! $this->app->runningUnitTests()
            && ! config('nativephp-internal.running')
            && ! in_array(config('nativephp-internal.platform'), ['ios', 'android'], true)
            && config('nativephp.jump_bridge_port') === null) {
            JumpBridge::instance()->mute();
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Livewire::addPersistentMiddleware([EnsureClubSession::class]);
        Event::listen(Completed::class, [AutenticacionService::class, 'recordBiometric']);
    }
}
