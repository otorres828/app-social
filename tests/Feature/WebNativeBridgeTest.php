<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Application;
use Mockery;
use Native\Mobile\JumpBridge;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class WebNativeBridgeTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_browser_requests_do_not_attempt_native_device_connections(): void
    {
        config([
            'nativephp-internal.running' => false,
            'nativephp-internal.platform' => null,
            'nativephp.jump_bridge_port' => null,
        ]);
        $webRuntime = Mockery::mock(Application::class);
        $webRuntime->shouldReceive('runningInConsole')->once()->andReturn(false);
        $webRuntime->shouldReceive('runningUnitTests')->once()->andReturn(false);

        (new AppServiceProvider($webRuntime))->register();

        $this->assertSame([], json_decode(JumpBridge::instance()->call('Perf.SetFpsOverlayEnabled', '{"enabled":false}'), true));
        $this->assertSame([], json_decode(JumpBridge::instance()->call('NativeUI.Theme.Set'), true));
        $this->withoutVite()->get('/login')->assertOk();
    }
}
