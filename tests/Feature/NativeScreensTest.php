<?php

namespace Tests\Feature;

use App\Livewire\Autenticacion\Login;
use Native\Mobile\Edge\NativeRouter;
use Tests\TestCase;

class NativeScreensTest extends TestCase
{
    public function test_start_page_uses_livewire_login(): void
    {
        $startUrl = config('nativephp.start_url');

        $this->assertFalse(NativeRouter::isNativeRoute($startUrl));
        $this->withoutVite()->get($startUrl)->assertOk()->assertSeeLivewire(Login::class);
    }

    public function test_the_obsolete_native_shell_route_is_not_registered(): void
    {
        $this->assertFalse(NativeRouter::isNativeRoute('/app'));
        $this->get('/app')->assertNotFound();
    }
}
