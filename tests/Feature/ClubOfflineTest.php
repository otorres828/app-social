<?php

namespace Tests\Feature;

use App\Exceptions\ClubOfflineException;
use App\Services\ClubApi;
use App\Services\ClubOfflineStore;
use App\Services\ClubSession;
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

    #[TestWith(['e-wallet/detail'])]
    #[TestWith(['reservation/list'])]
    #[TestWith(['events/my-list'])]
    #[TestWith(['events/upcoming'])]
    public function test_last_loaded_data_survives_cache_expiry_without_an_api_request(string $path): void
    {
        Http::fake(['https://club.test/api/*' => Http::response(['data' => []])]);
        $expected = app(ClubApi::class)->get($path);
        session()->forget('club.cache');
        $this->travel(2)->days();
        request()->headers->set('X-Club-Offline', '1');

        $this->assertSame($expected, app(ClubApi::class)->get($path));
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
        $api = app(ClubApi::class);
        $expected = $api->get('e-wallet/detail');
        $fail = true;

        $this->assertSame($expected, $api->get('e-wallet/detail'));
        $this->assertTrue(app(ClubOfflineStore::class)->offline());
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

    #[TestWith(['reservation/cancel'])]
    #[TestWith(['events/cancel'])]
    #[TestWith(['events/reserve'])]
    public function test_offline_mutations_never_reach_the_api(string $path): void
    {
        request()->headers->set('X-Club-Offline', '1');
        try {
            app(ClubApi::class)->mutate('POST', $path, ['id' => 81]);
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
        Http::fake(['https://club.test/api/reservation/cancel' => Http::response([], 204)]);

        app(ClubApi::class)->mutate('PUT', 'reservation/cancel', ['id' => 81]);

        $this->assertNull($store->get('qr/reservation/81'));
        $this->assertSame(['qr' => '00005678'], $store->get('qr/reservation/82'));
        $this->assertSame([['id' => 82, 'status' => 1]], $store->get($key)['data']);
    }
}
