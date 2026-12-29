<?php

namespace Tests\Feature;

use App\Exceptions\ClubException;
use App\Exceptions\ClubOfflineException;
use App\Services\ClubOfflineStore;
use App\Services\ClubSession;
use App\Services\EventoService;
use App\Services\ReservaService;
use App\Services\WalletService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ClubOfflineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['socialclub.api_url' => 'https://club.test/api', 'app.url' => 'http://localhost']);
        Storage::fake('local');
        Http::preventStrayRequests();
        $this->withoutVite();
        $this->freezeTime();
        $this->identify();
    }

    private function identify(int $id = 72): void
    {
        app(ClubSession::class)->establish([
            'id' => $id, 'api_token' => 'offline-test-token', 'partner_type' => 1,
            'password_updated' => true, 'name' => 'Socia', 'email' => 'socia@example.test',
            'token_profile' => '0000123456', 'token_wallet' => '987654321',
        ]);
    }

    private function restoreUnlockedSession(): void
    {
        app(ClubOfflineStore::class)->restoreSession();
        $this->assertTrue(app(ClubSession::class)->canUnlock());
        $this->assertFalse(app(ClubSession::class)->authenticated());
        session()->forget('club.locked');
    }

    #[TestWith([WalletService::class, 'detail'])]
    #[TestWith([ReservaService::class, 'getList'])]
    #[TestWith([EventoService::class, 'getList'])]
    #[TestWith([EventoService::class, 'upcoming'])]
    public function test_last_loaded_data_survives_cache_expiry_without_an_api_request(string $service, string $method): void
    {
        Http::fake(['https://club.test/api/*' => Http::response(['data' => []])]);
        $expected = app($service)->{$method}();
        session()->forget('club.cache');
        $this->travel(2)->days();
        request()->headers->set('X-Club-Offline', '1');

        $this->assertSame($expected, app($service)->{$method}());
        Http::assertSentCount(1);
    }

    public function test_connection_failure_uses_the_last_successful_response(): void
    {
        $fail = false;
        Http::fake(function () use (&$fail) {
            if ($fail) {
                throw new ConnectionException;
            }

            return Http::response(['data' => ['available' => '900']]);
        });
        $wallet = app(WalletService::class);
        $expected = $wallet->detail();
        $fail = true;

        $this->assertSame($expected, $wallet->detail());
        $this->assertTrue(app(ClubOfflineStore::class)->offline());
    }

    #[TestWith(['/monedero', 'e-wallet/detail', ['available' => '900', 'movements' => [['concept' => 'Movimiento guardado']]], 'Movimiento guardado'])]
    #[TestWith(['/mis-reservaciones', 'reservation/list', [['id' => 81, 'status' => 1, 'space_name' => 'Reserva guardada']], 'Reserva guardada'])]
    #[TestWith(['/mis-eventos', 'events/my-list', [['id' => 71, 'evento_id' => 91, 'status' => 4, 'nombre' => 'Inscripción guardada']], 'Inscripción guardada'])]
    #[TestWith(['/eventos', 'events/upcoming', [['id' => 91, 'status' => 1, 'nombre' => 'Evento guardado']], 'Evento guardado'])]
    public function test_offline_screens_render_the_last_loaded_history(string $route, string $endpoint, array $data, string $text): void
    {
        Http::fake(['https://club.test/api/'.$endpoint => Http::response(['data' => $data])]);
        $this->get($route)->assertOk()->assertSee($text);
        session()->forget('club.cache');

        $this->withHeader('X-Club-Offline', '1')->get($route)->assertOk()->assertSee($text)
            ->assertHeader('X-Club-Connection', 'offline')->assertSee('Solo ves lo último guardado');

        Http::assertSentCount(1);
    }

    #[TestWith([401])]
    #[TestWith([403])]
    public function test_authentication_and_permission_errors_are_not_hidden_by_saved_data(int $status): void
    {
        $failure = false;
        Http::fake(function () use (&$failure, $status) {
            return $failure ? Http::response([], $status) : Http::response(['data' => ['available' => '900']]);
        });
        app(WalletService::class)->detail();
        $failure = true;

        try {
            app(WalletService::class)->detail();
            $this->fail('An API authorization error was hidden by the offline copy.');
        } catch (ClubException $exception) {
            $this->assertSame($status === 401, $exception->reauthenticate);
            $this->assertFalse(app(ClubOfflineStore::class)->offline());
        }
        if ($status === 401) {
            $this->assertSame([], Storage::disk('local')->allFiles());
            $this->assertFalse(app(ClubSession::class)->authenticated());
        }
        Http::assertSentCount(2);
    }

    #[TestWith(['/mis-reservaciones/81/qr', 'reservation/list', 'reservation/qr', ['id' => 81, 'status' => 1]])]
    #[TestWith(['/mis-eventos/71/qr', 'events/my-list', 'events/qr', ['id' => 71, 'evento_id' => 91, 'status' => 4]])]
    public function test_downloaded_qr_survives_reopening_the_native_app_offline(string $route, string $list, string $qr, array $record): void
    {
        config(['nativephp-internal.running' => true]);
        $this->identify();
        $image = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1cAAAAASUVORK5CYII=';
        Http::fake([
            'https://club.test/api/'.$list => Http::response(['data' => [$record]]),
            'https://club.test/api/'.$qr.'*' => Http::response(['data' => ['name' => 'Socia', 'qr' => 'https://club.test/access.png']]),
            'https://club.test/access.png' => Http::response(base64_decode($image), 200, ['Content-Type' => 'image/png']),
        ]);
        $this->get($route)->assertOk()->assertSee('data:image/png;base64,'.$image, false);
        $context = session('club.context');
        session()->invalidate();
        $this->travel(3)->days();
        $this->restoreUnlockedSession();

        $this->withHeader('X-Club-Offline', '1')->get($route)->assertOk()
            ->assertHeader('X-Club-Connection', 'offline')->assertSee('data:image/png;base64,'.$image, false);

        $this->assertSame($context, session('club.context'));
        Http::assertSentCount(3);
        foreach (Storage::disk('local')->allFiles() as $file) {
            $ciphertext = Storage::disk('local')->get($file);
            $this->assertStringNotContainsString('socia@example.test', $ciphertext);
            $this->assertStringNotContainsString('offline-test-token', $ciphertext);
            $this->assertStringNotContainsString($image, $ciphertext);
        }
    }

    public function test_raw_qr_codes_work_offline_and_unseen_qr_has_a_clear_message(): void
    {
        Http::fake([
            'https://club.test/api/reservation/list' => Http::response(['data' => [['id' => 81, 'status' => 1]]]),
            'https://club.test/api/reservation/qr*' => Http::response(['data' => ['qr' => '00001234']]),
        ]);
        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('data:image/svg+xml;base64,', false);
        session()->forget(['club.cache', 'club.qr_cache']);

        $this->withHeader('X-Club-Offline', '1')->get('/mis-reservaciones/81/qr')
            ->assertOk()->assertSee('data:image/svg+xml;base64,', false);
        $this->get('/mis-reservaciones/82/qr')->assertOk()->assertSee('Este QR no está guardado');
        Http::assertSentCount(2);
    }

    #[TestWith(['000012345678'])]
    #[TestWith(['https://club.test/access.png'])]
    public function test_loading_reservation_history_is_enough_to_open_its_qr_offline_after_restart(string $qr): void
    {
        config(['nativephp-internal.running' => true]);
        $this->identify();
        $image = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1cAAAAASUVORK5CYII=';
        Http::fake([
            'https://club.test/api/reservation/list' => Http::response(['data' => [
                ['id' => 81, 'status' => 1, 'space_name' => 'Reserva guardada', 'qr' => $qr],
            ]]),
            'https://club.test/access.png' => Http::response(base64_decode($image), 200, ['Content-Type' => 'image/png']),
        ]);
        $this->get('/mis-reservaciones')->assertOk();
        session()->invalidate();
        $this->travel(3)->days();
        $this->restoreUnlockedSession();

        $this->withHeader('X-Club-Offline', '1')->get('/mis-reservaciones/81/qr')->assertOk()
            ->assertSee('src="data:image/', false)->assertSee('Muestra tu código QR al entrar');

        Http::assertSentCount(str_starts_with($qr, 'https:') ? 2 : 1);
    }

    #[TestWith(['000012345678'])]
    #[TestWith(['https://club.test/access.png'])]
    public function test_loading_my_events_is_enough_to_open_its_qr_offline_after_restart(string $qr): void
    {
        config(['nativephp-internal.running' => true]);
        $this->identify();
        $image = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1cAAAAASUVORK5CYII=';
        Http::fake([
            'https://club.test/api/events/my-list' => Http::response(['data' => [
                ['id' => 71, 'evento_id' => 91, 'status' => 4, 'nombre' => 'Evento guardado', 'qr' => $qr],
            ]]),
            'https://club.test/access.png' => Http::response(base64_decode($image), 200, ['Content-Type' => 'image/png']),
        ]);
        $this->get('/mis-eventos')->assertOk();
        session()->invalidate();
        $this->travel(3)->days();
        $this->restoreUnlockedSession();

        $this->withHeader('X-Club-Offline', '1')->get('/mis-eventos/71/qr')->assertOk()
            ->assertSee('src="data:image/', false)->assertSee('Muestra tu código QR al entrar');

        Http::assertSentCount(str_starts_with($qr, 'https:') ? 2 : 1);
    }

    #[TestWith([ReservaService::class, 'cancel', [81]])]
    #[TestWith([EventoService::class, 'cancel', [31]])]
    #[TestWith([EventoService::class, 'reserve', [31, 0]])]
    public function test_offline_mutations_never_reach_the_api(string $service, string $method, array $parameters): void
    {
        request()->headers->set('X-Club-Offline', '1');
        try {
            app($service)->{$method}(...$parameters);
            $this->fail('Offline mutation was accepted.');
        } catch (ClubOfflineException $exception) {
            $this->assertStringContainsString('necesita internet', $exception->getMessage());
        }
        Http::assertNothingSent();
    }

    #[TestWith(['/eventos/91', '/mis-eventos'])]
    #[TestWith(['/reservar/comunes/1', '/mis-reservaciones'])]
    #[TestWith(['/mis-reservaciones/81/editar', '/mis-reservaciones'])]
    public function test_registration_and_booking_details_are_blocked_offline(string $path, string $destination): void
    {
        $this->withHeader('X-Club-Offline', '1')->get($path)->assertRedirect($destination);
        Http::assertNothingSent();
    }

    public function test_logout_erases_offline_data_and_native_credentials(): void
    {
        config(['nativephp-internal.running' => true]);
        $this->identify();
        app(ClubOfflineStore::class)->put('qr/reservation/81', ['qr' => '00001234']);
        app(ClubSession::class)->logout();

        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->withHeader('X-Club-Offline', '1')->get('/')->assertRedirect('/login');
    }

    public function test_switching_accounts_clears_data_and_web_never_restores_native_credentials(): void
    {
        $store = app(ClubOfflineStore::class);
        $store->put('qr/reservation/81', ['qr' => '00001234']);
        $this->identify(73);
        $this->assertNull($store->get('qr/reservation/81'));
        $this->assertSame([], Storage::disk('local')->allFiles());

        config(['nativephp-internal.running' => true]);
        $store->persistSession();
        session()->invalidate();
        config(['nativephp-internal.running' => false]);
        $this->get('/')->assertRedirect('/login');
    }

    public function test_successful_cancellation_removes_only_the_affected_offline_access(): void
    {
        $store = app(ClubOfflineStore::class);
        $key = $store->responseKey('reservation/list');
        $store->put($key, ['data' => [['id' => 81, 'status' => 1], ['id' => 82, 'status' => 1]]]);
        $store->put('qr/reservation/81', ['qr' => '00001234']);
        $store->put('qr/reservation/82', ['qr' => '00005678']);
        Http::fake([
            'https://club.test/api/reservation/list' => Http::response(['data' => [['id' => 81, 'status' => 1], ['id' => 82, 'status' => 1]]]),
            'https://club.test/api/reservation/cancel' => Http::response([], 204),
        ]);

        app(ReservaService::class)->cancel(81);

        $this->assertNull($store->get('qr/reservation/81'));
        $this->assertSame(['qr' => '00005678'], $store->get('qr/reservation/82'));
        $this->assertSame([['id' => 82, 'status' => 1]], $store->get($key)['data']);
    }
}
