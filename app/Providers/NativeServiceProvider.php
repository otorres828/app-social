<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Lumi\NativePush\PushServiceProvider;
use SocialClub\Biometrics\BiometricsServiceProvider;

class NativeServiceProvider extends ServiceProvider
{
    public function plugins(): array
    {
        return [
            BiometricsServiceProvider::class,
            PushServiceProvider::class,
        ];
    }
}
