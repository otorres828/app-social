<?php

namespace Tests\Feature;

use App\Livewire\Autenticacion\Login;
use App\Services\ClubOfflineStore;
use App\Services\ClubSession;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Native\Mobile\Plugins\PluginRegistry;
use Native\Mobile\Testing\FakeBridge;
use Native\Mobile\Testing\Native;
use PHPUnit\Framework\Attributes\TestWith;
use SocialClub\Biometrics\Events\Completed;
use Tests\TestCase;

class ClubBiometricLoginTest extends TestCase
{
    private string|false $originalSignedEvents;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalSignedEvents = getenv('NATIVEPHP_EVENTS_SIGNED');
        putenv('NATIVEPHP_EVENTS_SIGNED=1');
        config(['nativephp-internal.running' => true, 'nativephp-internal.platform' => 'ios',
            'socialclub.api_url' => 'https://club.test/api']);
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        putenv($this->originalSignedEvents === false ? 'NATIVEPHP_EVENTS_SIGNED' : 'NATIVEPHP_EVENTS_SIGNED='.$this->originalSignedEvents);
        parent::tearDown();
    }

    private function identify(bool $updated = true): void
    {
        app(ClubSession::class)->establish([
            'id' => 72, 'username' => 'socia', 'api_token' => 'private-native-token',
            'partner_type' => 1, 'password_updated' => $updated,
            'token_wallet' => '0000123456', 'name' => 'Socia',
        ]);
    }

    private function allowBiometrics(): FakeBridge
    {
        $this->mock(PluginRegistry::class)->shouldReceive('isRegistered')
            ->with('socialclub/biometrics')->andReturn(true);

        return Native::fakeBridge()
            ->respondTo('SocialClubBiometrics.Available', ['available' => true, 'type' => 'face'])
            ->respondTo('SocialClubBiometrics.Prompt', ['launched' => true]);
    }

    private function completeNativeBiometric(string $id, bool $success): void
    {
        $body = json_encode(['event' => Completed::class, 'payload' => compact('id', 'success')]);
        $nonce = (string) Str::uuid();
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', "nativephp.native-event\n".$nonce."\n".$timestamp."\n".$body, app('encrypter')->getKey());

        $this->call('POST', '/_native/api/events', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_NATIVE_EVENT_NONCE' => $nonce,
            'HTTP_X_NATIVE_EVENT_TIMESTAMP' => $timestamp,
            'HTTP_X_NATIVE_EVENT_SIGNATURE' => $signature,
        ], $body)->assertOk()->assertJson(['success' => true]);
    }

    public function test_native_start_shows_login_and_locks_the_saved_account(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        $this->identify();
        $bridge = $this->allowBiometrics();

        $this->get(config('nativephp.start_url'))->assertOk()
            ->assertSee('Ingresar con Face ID')->assertSee('Iniciando Social Club')
            ->assertDontSee('private-native-token');
        $this->assertFalse(app(ClubSession::class)->authenticated());
        $this->get('/')->assertRedirect('/login');
        $bridge->assertNotCalled('SocialClubBiometrics.Prompt');
        Http::assertNothingSent();
    }

    #[TestWith([true, '/'])]
    #[TestWith([false, '/contrasena'])]
    public function test_verified_biometrics_unlocks_without_an_api_call_and_preserves_offline_data(bool $updated, string $destination): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        $this->identify($updated);
        app(ClubOfflineStore::class)->put('qr/reservation/81', ['qr' => '00005678']);
        $context = session('club.context');
        $bridge = $this->allowBiometrics();
        session()->invalidate();
        $this->get('/login')->assertOk();
        $login = Livewire::test(Login::class)->assertSet('username', 'socia')->call('signInWithBiometrics');
        $id = session('club.biometric_challenge');
        $this->assertIsString($id);
        $bridge->assertCalled('SocialClubBiometrics.Prompt', fn (array $parameters): bool => $parameters['id'] === $id);

        $this->completeNativeBiometric($id, true);
        $login->dispatch('club:biometric-completed')->assertRedirect($destination);

        $this->assertTrue(app(ClubSession::class)->authenticated());
        $this->assertSame($context, session('club.context'));
        $this->assertSame(['qr' => '00005678'], app(ClubOfflineStore::class)->get('qr/reservation/81'));
        Http::assertNothingSent();
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_cancelled_or_forged_biometric_completion_keeps_the_account_locked(bool $forged): void
    {
        Storage::fake('local');
        $this->identify();
        $this->allowBiometrics();
        $login = Livewire::test(Login::class)->call('signInWithBiometrics');
        $id = session('club.biometric_challenge');
        if (! $forged) {
            $this->completeNativeBiometric($id, false);
        }

        $login->dispatch('club:biometric-completed')->assertNoRedirect()->assertSee('No se confirmó tu identidad.');

        $this->assertFalse(app(ClubSession::class)->authenticated());
        $this->get('/monedero/qr')->assertRedirect('/login');
    }

    public function test_unsigned_native_events_cannot_unlock_a_session(): void
    {
        Storage::fake('local');
        $this->identify();
        $this->allowBiometrics();
        $login = Livewire::test(Login::class)->call('signInWithBiometrics');

        $this->postJson('/_native/api/events', [
            'event' => Completed::class,
            'payload' => ['id' => session('club.biometric_challenge'), 'success' => true],
        ])->assertForbidden();
        $login->dispatch('club:biometric-completed')->assertNoRedirect();
        $this->assertFalse(app(ClubSession::class)->authenticated());
    }

    #[TestWith(['ios', 'face', 'Ingresar con Face ID'])]
    #[TestWith(['ios', 'touch', 'Ingresar con Touch ID'])]
    #[TestWith(['android', 'biometric', 'Ingresar con biometría'])]
    public function test_local_plugin_shows_the_available_device_method(string $platform, string $type, string $label): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['nativephp-internal.platform' => $platform]);
        $this->identify();
        $bridge = Native::fakeBridge()->respondTo('SocialClubBiometrics.Available', [
            'available' => true, 'type' => $type,
        ]);

        $this->get('/login')->assertOk()->assertSee($label);

        $bridge->assertCalled('SocialClubBiometrics.Available');
        Http::assertNothingSent();
    }

    public function test_device_without_enrolled_biometrics_keeps_password_access(): void
    {
        Storage::fake('local');
        $this->identify();
        $bridge = Native::fakeBridge()->respondTo('SocialClubBiometrics.Available', [
            'available' => false, 'type' => 'biometric',
        ]);

        Livewire::test(Login::class)->assertDontSee('Ingresar con biometría')
            ->call('signInWithBiometrics')->assertNoRedirect()
            ->assertSee('El acceso biométrico no está disponible.');

        $bridge->assertNotCalled('SocialClubBiometrics.Prompt');
        $this->assertFalse(app(ClubSession::class)->authenticated());
    }

    public function test_native_prompt_error_clears_the_pending_challenge(): void
    {
        Storage::fake('local');
        $this->identify();
        $bridge = $this->allowBiometrics()->respondTo('SocialClubBiometrics.Prompt', [
            'status' => 'error', 'code' => 'UNAVAILABLE',
        ]);

        Livewire::test(Login::class)->call('signInWithBiometrics')->assertNoRedirect()
            ->assertSee('No pudimos abrir la autenticación biométrica.');

        $this->assertNull(session('club.biometric_challenge'));
        $this->assertFalse(app(ClubSession::class)->authenticated());
        $bridge->assertCalled('SocialClubBiometrics.Prompt');
    }

    public function test_missing_plugin_keeps_password_login_available(): void
    {
        Storage::fake('local');
        $this->identify();
        $this->mock(PluginRegistry::class)->shouldReceive('isRegistered')->andReturn(false);
        Http::fake(['https://club.test/api/login' => Http::response([
            'id' => 72, 'username' => 'socia', 'api_token' => 'new-token',
            'partner_type' => 1, 'password_updated' => true,
        ])]);

        Livewire::test(Login::class)->assertDontSee('Ingresar con Face ID')
            ->set('password', 'test-password')->call('signIn')->assertRedirect('/');

        $this->assertTrue(app(ClubSession::class)->authenticated());
        Http::assertSentCount(1);
    }

    public function test_an_expired_challenge_does_not_unlock_the_saved_account(): void
    {
        Storage::fake('local');
        $this->identify();
        $this->allowBiometrics();
        $login = Livewire::test(Login::class)->call('signInWithBiometrics');
        $id = session('club.biometric_challenge');
        $this->travel(121)->seconds();
        $this->completeNativeBiometric($id, true);

        $login->dispatch('club:biometric-completed')->assertNoRedirect();
        $this->assertFalse(app(ClubSession::class)->authenticated());
    }
}
