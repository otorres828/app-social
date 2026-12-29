<?php

namespace Tests\Feature;

use App\Livewire\Notificaciones\ListNotificaciones;
use App\Services\ClubSession;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Native\Mobile\Plugins\PluginRegistry;
use Native\Mobile\Testing\FakeBridge;
use Native\Mobile\Testing\Native;
use Tests\TestCase;

class ClubPushNotificationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['socialclub.api_url' => 'https://club.test/api', 'nativephp-internal.running' => true]);
        $this->withoutVite();
        Storage::fake('local');
        Http::preventStrayRequests();
        app(ClubSession::class)->establish([
            'id' => 72, 'api_token' => 'test-club-token', 'partner_type' => 1,
            'password_updated' => true,
        ]);
    }

    private function device(string $permission = 'granted', string $token = 'device-token'): FakeBridge
    {
        $this->mock(PluginRegistry::class)->shouldReceive('isRegistered')
            ->with('fatlum/nativephp-push')->andReturn(true);

        return Native::fakeBridge()
            ->respondTo('PushNotification.CheckPermission', ['status' => $permission])
            ->respondTo('PushNotification.GetToken', ['token' => $token]);
    }

    public function test_device_is_registered_with_the_existing_api_before_loading_notifications(): void
    {
        $this->device();
        Http::fake([
            'https://club.test/api/partner/device' => Http::response(['token' => 'device-token']),
            'https://club.test/api/badges/list*' => Http::response(['data' => [['id' => 91, 'title' => 'Aviso del club']]]),
        ]);

        Livewire::test(ListNotificaciones::class)->call('enablePush')->assertSee('Aviso del club')
            ->assertSet('waitingForToken', false)->assertSet('notice', '')->call('enablePush');

        $this->assertSame('device-token', session('club.fcm_token'));
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/partner/device') && $request['token'] === 'device-token'
            && $request->hasHeader('Authorization', 'Bearer test-club-token'));
        Http::assertSentCount(3);
        $this->assertCount(1, Http::recorded(fn (Request $request): bool => $request->method() === 'POST'));
    }

    public function test_first_permission_request_waits_for_the_native_token_then_registers_it(): void
    {
        $bridge = $this->device('not_determined', '');
        Http::fake([
            'https://club.test/api/partner/device' => Http::response(['token' => 'fresh-token']),
            'https://club.test/api/badges/list*' => Http::response(['data' => []]),
        ]);
        $page = Livewire::test(ListNotificaciones::class)->call('enablePush')
            ->assertSet('waitingForToken', true)->call('checkDeviceToken')->assertSet('waitingForToken', true);
        $bridge->assertCalledTimes('PushNotification.RequestPermission', 1);
        Http::assertNothingSent();

        $bridge->respondTo('PushNotification.CheckPermission', ['status' => 'granted'])
            ->respondTo('PushNotification.GetToken', ['token' => 'fresh-token']);
        $page->call('checkDeviceToken')->assertSet('waitingForToken', false)->assertSee('No hay notificaciones pendientes.');

        $this->assertSame('fresh-token', session('club.fcm_token'));
        Http::assertSentCount(2);
    }

    public function test_denied_permission_explains_how_to_enable_notifications_without_registering(): void
    {
        $bridge = $this->device('denied');

        Livewire::test(ListNotificaciones::class)->call('enablePush')->assertSet('waitingForToken', false)
            ->assertSee('Activa las notificaciones de Social Club en los ajustes');

        $bridge->assertNotCalled('PushNotification.GetToken')->assertNotCalled('PushNotification.RequestPermission');
        Http::assertNothingSent();
        $this->assertNull(session('club.fcm_token'));
    }

    public function test_failed_device_registration_can_be_retried_without_saving_an_unregistered_token(): void
    {
        $this->device();
        Http::fake([
            'https://club.test/api/partner/device' => Http::sequence()->push([], 500)->push(['token' => 'device-token']),
            'https://club.test/api/badges/list*' => Http::response(['data' => []]),
        ]);
        $page = Livewire::test(ListNotificaciones::class)->call('enablePush')
            ->assertSee('El servicio no pudo completar la operación.')->assertSet('waitingForToken', false);
        $this->assertNull(session('club.fcm_token'));

        $page->call('enablePush')->assertSet('notice', '');

        $this->assertSame('device-token', session('club.fcm_token'));
        Http::assertSentCount(3);
    }

    public function test_rotated_native_token_replaces_the_registered_token(): void
    {
        session()->put('club.fcm_token', 'old-token');
        $this->device(token: 'rotated-token');
        Http::fake([
            'https://club.test/api/partner/device' => Http::response(['token' => 'rotated-token']),
            'https://club.test/api/badges/list*' => Http::response(['data' => []]),
        ]);

        Livewire::test(ListNotificaciones::class)->call('enablePush')->assertSet('notice', '');

        $this->assertSame('rotated-token', session('club.fcm_token'));
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/partner/device')
            && $request['token'] === 'rotated-token');
    }

    public function test_waiting_for_a_token_stops_after_one_minute_and_allows_retrying(): void
    {
        $bridge = $this->device(token: '');
        $page = Livewire::test(ListNotificaciones::class)->call('enablePush')->assertSet('waitingForToken', true);

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $page->call('checkDeviceToken');
        }

        $page->assertSet('waitingForToken', false)->assertSee('No recibimos el token de notificaciones.');
        $bridge->assertCalledTimes('PushNotification.RequestPermission', 1);
        Http::assertNothingSent();
    }

    public function test_browser_does_not_attempt_to_use_the_native_bridge(): void
    {
        config(['nativephp-internal.running' => false]);
        $bridge = Native::fakeBridge();

        Livewire::test(ListNotificaciones::class)->assertSet('deviceAvailable', false)
            ->assertSee('abre la app instalada con la integración de Firebase.');

        $bridge->assertNothingCalled();
        Http::assertNothingSent();
    }
}
