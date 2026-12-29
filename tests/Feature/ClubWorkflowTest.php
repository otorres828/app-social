<?php

namespace Tests\Feature;

use App\Exceptions\ClubException;
use App\Livewire\Autenticacion\Contrasena as ClubPassword;
use App\Livewire\Autenticacion\Login as ClubLogin;
use App\Livewire\Daypass\Index as ClubDaypass;
use App\Livewire\Eventos\Calificar as ClubRating;
use App\Livewire\Eventos\Detalle as ClubEvent;
use App\Livewire\Eventos\ListMisEventos as ClubMyEvents;
use App\Livewire\Eventos\Qr as EventQr;
use App\Livewire\Notificaciones\ListNotificaciones as ClubNotifications;
use App\Livewire\Perfil\Index as ClubHome;
use App\Livewire\Perfil\Qr as ProfileQr;
use App\Livewire\Reservas\Formulario as ClubReservation;
use App\Livewire\Reservas\ListMisReservas as ClubMyReservations;
use App\Livewire\Reservas\ListReservasPrivadas as ClubPrivateSpaces;
use App\Livewire\Reservas\Qr as ReservationQr;
use App\Livewire\Wallets\ListMovimientos as ClubWallet;
use App\Livewire\Wallets\Qr as WalletQr;
use App\Services\ClubSession;
use App\Services\EspacioService;
use App\Services\EventoService;
use App\Services\ReservaService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ClubWorkflowTest extends TestCase
{
    private const QR_IMAGE = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1cAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        config(['socialclub.api_url' => 'https://club.test/api', 'app.url' => 'http://localhost']);
        $this->withoutVite();
        $this->freezeTime();
        Storage::fake('local');
        Http::preventStrayRequests();
    }

    private function identify(int $type = 1, bool $updated = true): void
    {
        app(ClubSession::class)->establish([
            'id' => 72, 'api_token' => 'test-club-token', 'partner_type' => $type,
            'password_updated' => $updated, 'name' => 'Socia de prueba', 'email' => 'socia@example.test',
            'token_profile' => '00001234005678', 'token_wallet' => '98765000123456',
        ]);
    }

    #[TestWith(['/perfil/qr', 'profile', '00001234005678'])]
    #[TestWith(['/monedero/qr', 'wallet', '98765000123456'])]
    public function test_access_qr_is_generated_from_the_correct_login_token(string $path, string $kind, string $expectedToken): void
    {
        app(ClubSession::class)->establish([
            'id' => 72, 'api_token' => 'test-club-token', 'partner_type' => 1,
            'password_updated' => true, 'token_profile' => '00001234005678',
            'token_wallet' => '98765000123456',
        ]);
        $this->fakeApi();
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(256, 4),
            new SvgImageBackEnd,
        ));
        $expectedImage = 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($expectedToken));

        $this->get($path)->assertOk()->assertSee($expectedImage, escape: false);

        Http::assertNothingSent();

        $this->assertNotSame($expectedToken, session('club.token_'.$kind));
        $this->assertSame($expectedToken, Crypt::decryptString(session('club.token_'.$kind)));
    }

    public function test_wallet_uses_the_stored_qr_token_and_clears_it_at_logout(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/e-wallet/qr-no-update' => Http::response(['data' => [
                'name' => 'Socia', 'token_wallet' => '00009876543210',
                'card_key_black' => 'https://club.test/old-wallet.png',
            ]]),
        ]);

        app(ClubSession::class)->qrToken('wallet', ['token_wallet' => '00009876543210']);
        $this->get('/monedero/qr')->assertOk()->assertSee('data:image/svg+xml;base64,', escape: false)
            ->assertDontSee('https://club.test/old-wallet.png', escape: false);

        $this->assertSame('00009876543210', app(ClubSession::class)->qrToken('wallet'));
        $this->post('/salir')->assertRedirect('/login');
        $this->assertNull(app(ClubSession::class)->qrToken('wallet'));
    }

    private function event(array $changes = []): array
    {
        return array_replace([
            'id' => 31, 'nombre' => 'Cena del club', 'lugar' => 'Terraza', 'participantes' => 12,
            'fecha' => '28 diciembre', 'horario' => '18:00', 'imagenes' => [],
            'descripcion' => 'Cena de socios', 'maximo_acompanantes' => 3,
            'status' => 0, 'past' => false, 'agotado' => false, 'lista_espera' => false,
        ], $changes);
    }

    private function inscription(array $changes = []): array
    {
        return array_replace([
            'id' => 71, 'evento_id' => 31, 'nombre' => 'Cena del club', 'status' => 1,
            'confirmado' => true, 'participantes' => 3, 'calificacion' => null,
        ], $changes);
    }

    private function reservation(array $changes = []): array
    {
        return array_replace([
            'id' => 81, 'space_id' => 21, 'space_name' => 'Terraza', 'status' => 1,
            'guests' => 3, 'capacity' => 4, 'date_original' => '2027-01-05',
            'date' => '5 enero', 'hour' => '18:00 - 20:00', 'available' => 2, 'private' => 0,
        ], $changes);
    }

    private function fakeApi(array $overrides = []): void
    {
        $partner = ['name' => 'Socia de prueba', 'email' => 'socia@example.test', 'clave' => 'SOC-72',
            'status' => 'Activa', 'member_since' => '2024', 'member_until' => '2027'];
        $space = ['id' => 21, 'name' => 'Terraza', 'capacity' => 4, 'description' => 'Espacio del club'];
        Http::fake(array_replace([
            'https://club.test/api/partner/profile' => Http::response(['data' => $partner]),
            'https://club.test/api/partner/daypass' => Http::response(['data' => $partner + ['canGenerate' => true, 'available' => 2]]),
            'https://club.test/api/events/upcoming' => Http::response(['data' => [$this->event()]]),
            'https://club.test/api/events/detail/31' => Http::response(['data' => $this->event()]),
            'https://club.test/api/events/my-list' => Http::response(['data' => [$this->inscription()]]),
            'https://club.test/api/events/qr*' => Http::response(['data' => ['name' => 'Socia de prueba', 'qr' => 'https://club.test/qr.png']]),
            'https://club.test/api/reservation/list' => Http::response(['data' => [$this->reservation()]]),
            'https://club.test/api/reservation/qr*' => Http::response(['data' => ['name' => 'Socia de prueba', 'qr' => 'https://club.test/qr.png']]),
            'https://club.test/api/spaces/common' => Http::response(['data' => [$space]]),
            'https://club.test/api/spaces/detail/21' => Http::response(['data' => $space]),
            'https://club.test/api/spaces/private*' => Http::response(['data' => [$space]]),
            'https://club.test/api/e-wallet/detail' => Http::response(['data' => ['available' => 100, 'movements' => []]]),
            'https://club.test/api/e-wallet/qr-no-update' => Http::response(['data' => $partner]),
            'https://club.test/api/e-wallet/qr' => Http::response(['data' => $partner + ['card_key_black' => 'https://club.test/pay.png']]),
            'https://club.test/api/partner/registers' => Http::response([]),
            'https://club.test/api/partner/daypass-categories' => Http::response([]),
            'https://club.test/*.png' => Http::response(base64_decode(self::QR_IMAGE), 200, ['Content-Type' => 'image/png']),
        ], $overrides));
    }

    public function test_guest_cannot_enter_any_club_screen(): void
    {
        foreach (['/', '/eventos', '/eventos/31', '/mis-eventos', '/mis-eventos/71/qr',
            '/mis-eventos/31/calificar', '/reservar', '/reservar/comunes/21', '/reservar/privados',
            '/reservar/privados/disponibles', '/reservar/privados/21', '/mis-reservaciones',
            '/mis-reservaciones/81/editar', '/mis-reservaciones/81/qr', '/monedero', '/monedero/qr',
            '/perfil/qr', '/daypass', '/notificaciones', '/reglamento', '/contrasena'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
        Http::assertNothingSent();
    }

    public function test_login_preserves_the_contract_and_keeps_token_out_of_component_state(): void
    {
        Http::fake(['https://club.test/api/login' => Http::response([
            'id' => 72, 'username' => 'socia', 'api_token' => 'private-token', 'partner_type' => 2, 'password_updated' => true,
        ])]);

        Livewire::test(ClubLogin::class)->set('username', ' socia ')->set('password', 'test-password')
            ->call('signIn')->assertSet('password', '')->assertRedirect('/')->assertDontSee('private-token');

        $this->assertSame(2, session('club.partner_type'));
        $this->assertSame('private-token', Crypt::decryptString(session('club.token')));
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request['username'] === 'socia' && $request['password'] === 'test-password'
            && $request->header('Authorization') === []);
    }

    public function test_incomplete_login_does_not_create_a_session(): void
    {
        Http::fake(['https://club.test/api/login' => Http::response(['api_token' => 'incomplete'])]);

        Livewire::test(ClubLogin::class)->set('username', 'socia')->set('password', 'test-password')
            ->call('signIn')->assertSee('La respuesta de inicio de sesión está incompleta.')->assertSet('password', '');

        $this->assertFalse(app(ClubSession::class)->authenticated());
        Http::assertSentCount(1);
    }

    public function test_login_with_null_password_updated_requires_password_change(): void
    {
        Http::fake(['https://club.test/api/login' => Http::response([
            'id' => 72, 'api_token' => 'test-token', 'partner_type' => 1, 'password_updated' => null,
        ])]);

        Livewire::test(ClubLogin::class)->set('username', 'socia')->set('password', 'test-password')
            ->call('signIn')->assertSet('password', '')->assertRedirect('/contrasena');

        $this->assertTrue(app(ClubSession::class)->authenticated());
        $this->assertFalse(session('club.password_updated'));
        $this->get('/eventos')->assertRedirect('/contrasena');
        Http::assertSentCount(1);
    }

    public function test_login_without_password_updated_does_not_create_a_session(): void
    {
        Http::fake(['https://club.test/api/login' => Http::response([
            'id' => 72, 'api_token' => 'test-token', 'partner_type' => 1,
        ])]);

        Livewire::test(ClubLogin::class)->set('username', 'socia')->set('password', 'test-password')
            ->call('signIn')->assertSee('La respuesta de inicio de sesión está incompleta.');

        $this->assertFalse(app(ClubSession::class)->authenticated());
        Http::assertSentCount(1);
    }

    public function test_first_login_forces_password_change_and_blocks_direct_api_actions(): void
    {
        $this->identify(updated: false);

        $this->get('/eventos')->assertRedirect('/contrasena');
        Livewire::test(ClubMyEvents::class)->assertRedirect('/contrasena');

        Http::assertNothingSent();
    }

    public function test_password_change_unlocks_the_account_and_clears_inputs(): void
    {
        $this->identify(updated: false);
        Http::fake(['https://club.test/api/partner/password' => Http::response([])]);

        Livewire::test(ClubPassword::class)->set('password', 'new-test-password')
            ->set('password_confirmation', 'new-test-password')->call('save')
            ->assertSet('password', '')->assertSet('password_confirmation', '')->assertRedirect('/');

        $this->assertTrue(session('club.password_updated'));
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && $request['password_confirmation'] === 'new-test-password'
            && $request->hasHeader('Authorization', 'Bearer test-club-token'));
    }

    public function test_all_main_screens_render_their_livewire_views(): void
    {
        $this->identify(2);
        $this->fakeApi([
            'https://club.test/api/events/my-list' => Http::response(['data' => [$this->inscription(['status' => 5])]]),
        ]);
        session()->put('club.private_search', ['date' => '2027-01-05', 'start' => '18:00', 'end' => '20:00']);

        foreach (['/', '/eventos', '/eventos/31', '/mis-eventos', '/mis-eventos/31/calificar',
            '/reservar', '/reservar/comunes/21', '/reservar/privados', '/reservar/privados/disponibles',
            '/reservar/privados/21', '/mis-reservaciones', '/mis-reservaciones/81/editar',
            '/mis-reservaciones/81/qr', '/perfil/qr', '/monedero', '/monedero/qr', '/daypass',
            '/notificaciones', '/reglamento', '/contrasena'] as $path) {
            $response = $this->get($path)->assertOk()->assertSee('1824 Social Club')->assertDontSee('Zarpi Scanner');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $document = new \DOMDocument;
            @$document->loadHTML($response->getContent(), LIBXML_NONET);
            $links = (new \DOMXPath($document))->query('//a[starts-with(@href, "/") and not(@*[name()="wire:navigate"])]');
            $this->assertSame(0, $links->length, 'Los enlaces internos deben usar wire:navigate en '.$path);
            $refreshButtons = (new \DOMXPath($document))->query('//button[contains(@*[name()="wire:click"], "refreshData")]');
            $this->assertSame(0, $refreshButtons->length, 'No debe haber botones para recargar datos en '.$path);
            foreach ($document->getElementsByTagName('img') as $image) {
                $imagePath = parse_url($image->getAttribute('src'), PHP_URL_PATH);
                if (is_string($imagePath) && str_starts_with($imagePath, '/assets/socialclub/')) {
                    $this->assertFileExists(public_path(ltrim($imagePath, '/')));
                }
            }
        }

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://club.test/api/partner/daypass');
    }

    public function test_spaces_catalog_does_not_refresh_by_gesture_but_reservation_history_does(): void
    {
        $this->identify();
        $this->fakeApi();

        $this->get('/reservar')->assertOk()->assertSee('Reservar espacios')
            ->assertDontSee('x-data="clubPullRefresh"', false);
        $this->get('/mis-reservaciones')->assertOk()->assertSee('x-data="clubPullRefresh"', false)
            ->assertSee('Suelta para actualizar')->assertDontSee('Actualizando…');

        Http::assertSentCount(2);
    }

    public function test_event_reservation_and_confirmation_use_event_id(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/events/reserve' => Http::response(['confirmado' => true]),
            'https://club.test/api/events/confirm' => Http::response('', 200, ['Content-Type' => 'text/plain']),
        ]);

        Livewire::test(ClubEvent::class, ['id' => 31])->set('guests', 2)->call('reserve')
            ->assertSet('confirmed', true)->call('confirm')->assertRedirect('/mis-eventos');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/events/reserve') && $request['id'] === 31 && $request['participantes'] === 2);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/events/confirm') && $request['id'] === 31);
    }

    #[TestWith([1, 8, '8 invitados'])]
    #[TestWith([4, 1, '1 invitado'])]
    #[TestWith([4, 0, '0 invitados'])]
    public function test_registered_event_shows_its_actual_guests_and_return_button(int $status, int $guests, string $label): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/detail/31' => Http::response(['data' => $this->event([
            'status' => $status, 'asistentes' => $guests, 'participantes' => 12,
        ])])]);

        $this->get('/eventos/31')->assertOk()->assertSee('Invitados')->assertSee('value="'.$label.'"', false)
            ->assertSee('data-club-back="/eventos"', false)->assertSee('>Regresar</button>', false)
            ->assertSee('Cancelar participación')->assertDontSee('value="12 invitados"', false)
            ->assertDontSee('wire:model="guests"', false);

        Http::assertSentCount(1);
    }

    public function test_waiting_list_does_not_confirm_an_unavailable_place(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/reserve' => Http::response(['confirmado' => false])]);

        Livewire::test(ClubEvent::class, ['id' => 31])->call('reserve')
            ->assertSet('confirmed', false)->call('confirm')->assertRedirect('/mis-eventos');

        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/events/confirm'));
    }

    public function test_pending_event_confirmation_does_not_depend_on_the_my_events_list(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/events/reserve' => Http::response(['confirmado' => true]),
            'https://club.test/api/events/my-list' => Http::response(['data' => []]),
            'https://club.test/api/events/confirm' => Http::response('Confirmado', 200, ['Content-Type' => 'text/plain']),
        ]);

        Livewire::test(ClubEvent::class, ['id' => 31])->call('reserve')->assertSet('confirmed', true)
            ->call('confirm')->assertSet('confirmed', null)->assertRedirect('/mis-eventos');

        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/events/my-list'));
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/events/confirm') && $request['id'] === 31);
    }

    #[TestWith(['1'])]
    #[TestWith(['Confirmado'])]
    #[TestWith(['"Confirmado"'])]
    public function test_my_events_confirmation_accepts_text_returned_with_an_html_content_type(string $body): void
    {
        $this->identify();
        $pending = $this->inscription(['status' => 1, 'confirmado' => true]);
        $this->fakeApi([
            'https://club.test/api/events/my-list' => Http::sequence()
                ->push(['data' => [$pending]])
                ->push(['data' => [$pending]])
                ->push(['data' => [$this->inscription(['status' => 4])]]),
            'https://club.test/api/events/confirm' => Http::response($body, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
        ]);

        Livewire::test(ClubMyEvents::class)->call('confirm', 31)->assertSet('noticeTone', 'success')
            ->assertSee('Asistencia confirmada')->assertSee('Acceder')
            ->assertDontSee('El servicio devolvió una respuesta incompleta.');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/events/confirm') && $request['id'] === 31
            && $request->hasHeader('Accept', 'text/plain'));
        Http::assertSentCount(4);
    }

    public function test_pending_event_confirmation_accepts_the_legacy_numeric_text_response(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/events/reserve' => Http::response(['confirmado' => true]),
            'https://club.test/api/events/confirm' => Http::response('1', 200, ['Content-Type' => 'text/html; charset=UTF-8']),
        ]);

        Livewire::test(ClubEvent::class, ['id' => 31])->call('reserve')->call('confirm')
            ->assertSet('confirmed', null)->assertRedirect('/mis-eventos');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/events/confirm') && $request['id'] === 31);
    }

    #[TestWith([200, 'El servicio devolvió una respuesta incompleta.'])]
    #[TestWith([503, 'El servicio no pudo completar la operación.'])]
    public function test_confirmation_does_not_accept_an_html_error_document_as_success(int $status, string $message): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/events/confirm' => Http::response('<html><body>Unexpected upstream error</body></html>', $status,
                ['Content-Type' => 'text/html; charset=UTF-8']),
        ]);

        Livewire::test(ClubMyEvents::class)->call('confirm', 31)->assertSet('noticeTone', 'error')
            ->assertSee($message)->assertDontSee('Se ha confirmado tu asistencia')
            ->assertDontSee('Unexpected upstream error');
    }

    public function test_event_confirmation_requires_a_successful_pending_reservation(): void
    {
        $this->identify();
        $this->fakeApi();

        Livewire::test(ClubEvent::class, ['id' => 31])->call('confirm')
            ->assertSee('Primero reserva tu lugar en el evento.')->assertNoRedirect();

        Http::assertNotSent(fn (Request $request): bool => $request->method() !== 'GET');
    }

    public function test_confirmation_error_stays_visible_inside_the_pending_confirmation_panel(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/events/reserve' => Http::response(['confirmado' => true]),
            'https://club.test/api/events/confirm' => Http::response([], 503),
        ]);

        $component = Livewire::test(ClubEvent::class, ['id' => 31])->call('reserve')->call('confirm')
            ->assertSet('confirmed', true)->assertNoRedirect()
            ->assertSee('El servicio no pudo completar la operación.');
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$component->html());
        $alerts = (new \DOMXPath($document))->query('//section[@aria-label="Confirmar reservación"]//p[@role="alert"]');

        $this->assertSame(1, $alerts->length);
        $this->assertStringContainsString('El servicio no pudo completar la operación.', $alerts->item(0)->textContent);
    }

    public function test_sold_out_event_cannot_be_reserved(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/detail/31' => Http::response(['data' => $this->event(['agotado' => true])])]);

        Livewire::test(ClubEvent::class, ['id' => 31])->call('reserve')->assertSee('ya no permite una nueva reservación');

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
    }

    public function test_foreign_event_cannot_be_cancelled(): void
    {
        $this->identify();
        $this->fakeApi();

        Livewire::test(ClubMyEvents::class)->call('cancel', 999)->assertSee('No encontramos este evento');

        Http::assertNotSent(fn (Request $request): bool => $request->method() !== 'GET');
    }

    public function test_event_rating_requires_a_closed_unrated_inscription(): void
    {
        $this->identify();
        $this->fakeApi();

        Livewire::test(ClubRating::class, ['id' => 31])->set('rating', 5)->call('save')
            ->assertSee('no está pendiente de calificación');

        Http::assertNotSent(fn (Request $request): bool => $request->method() !== 'GET');
    }

    public function test_rating_sends_the_original_fields(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/events/my-list' => Http::response(['data' => [$this->inscription(['status' => 5])]]),
            'https://club.test/api/events/rate' => Http::response([]),
        ]);

        Livewire::test(ClubRating::class, ['id' => 31])->set('rating', 4)->set('comments', 'Buen servicio')
            ->call('save')->assertRedirect('/mis-eventos');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && $request['id'] === 31 && $request['calificacion'] === 4 && $request['comentarios'] === 'Buen servicio');
    }

    public function test_common_reservation_sends_guests_and_the_complete_interval(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/reservation/reserve' => Http::response(['id' => 82])]);

        Livewire::test(ClubReservation::class, ['id' => 21])->set('date', '2027-01-05')
            ->set('start', '18:00')->set('end', '20:10')->set('guests', 2)->call('save')->assertSet('createdId', 82);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request['space_id'] === 21 && $request['guests'] === 2
            && $request['start'] === '2027-01-05 18:00' && $request['end'] === '2027-01-05 20:10');
    }

    #[TestWith(['18:05', '20:00', 'start'])]
    #[TestWith(['18:00', '17:00', 'end'])]
    #[TestWith(['18:00', '23:10', 'end'])]
    public function test_invalid_reservation_hours_are_not_sent(string $start, string $end, string $field): void
    {
        $this->identify();
        $this->fakeApi();

        Livewire::test(ClubReservation::class, ['id' => 21])->set('date', '2027-01-05')
            ->set('start', $start)->set('end', $end)->call('save')->assertHasErrors([$field]);

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
    }

    public function test_private_search_keeps_user_scoped_interval_and_handles_empty_result(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/spaces/private*' => Http::response(['data' => []])]);

        Livewire::test(ClubPrivateSpaces::class)->set('date', '2027-01-05')->set('start', '18:00')
            ->set('end', '20:00')->call('search')->assertSet('searched', true)->assertSee('No hay salones privados disponibles');

        $this->assertSame('2027-01-05', session('club.private_search.date'));
        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET' && $request['start'] === '2027-01-05 18:00');
    }

    public function test_foreign_reservation_cannot_be_cancelled(): void
    {
        $this->identify();
        $this->fakeApi();

        Livewire::test(ClubMyReservations::class)->call('cancel', 999)->assertSee('No encontramos esta reservación');

        Http::assertNotSent(fn (Request $request): bool => $request->method() !== 'GET');
    }

    public function test_daypass_requires_a_daypass_account(): void
    {
        $this->identify();
        $this->fakeApi();

        Livewire::test(ClubDaypass::class)->call('save')->assertSee('requiere una cuenta Daypass');

        Http::assertNothingSent();
    }

    public function test_daypass_sends_guest_fields_against_a_confirmed_reservation(): void
    {
        $this->identify(2);
        $this->fakeApi(['https://club.test/api/partner/daypass-register' => Http::response([])]);

        Livewire::test(ClubDaypass::class)->set('reservation', '81')->set('name', 'Invitada de prueba')
            ->set('phone_number', '+525500000000')->set('email', 'invitada@example.test')->call('save')->assertRedirect('/');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request['reservation'] === '81' && $request['phone_number'] === '+525500000000'
            && $request['email'] === 'invitada@example.test');
    }

    public function test_account_switch_invalidates_an_old_livewire_screen(): void
    {
        $this->identify();
        $this->fakeApi();
        $screen = Livewire::test(ClubMyReservations::class);
        $this->identify(2);

        $screen->call('cancel', 81)->assertRedirect('/login');

        Http::assertNotSent(fn (Request $request): bool => $request->method() !== 'GET');
    }

    public function test_401_clears_session_and_redirects_to_login(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/partner/profile' => Http::response([], 401)]);

        Livewire::test(ClubHome::class)->call('refreshData')->assertRedirect('/login');

        $this->assertFalse(app(ClubSession::class)->authenticated());
        Http::assertSentCount(1);
    }

    public function test_connection_failure_is_visible_without_exposing_the_exception(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/partner/profile' => Http::failedConnection()]);

        Livewire::test(ClubHome::class)->call('refreshData')->assertSee('No pudimos conectar con Social Club')
            ->assertDontSee('cURL')->assertDontSee('test-club-token');

        Http::assertSentCount(1);
    }

    public function test_catalog_cache_expires_and_is_removed_at_logout(): void
    {
        $this->identify();
        $this->fakeApi();
        $spaces = app(EspacioService::class);
        $spaces->common(ttl: 300);
        $spaces->common(ttl: 300);
        Http::assertSentCount(1);

        $this->travel(301)->seconds();
        $spaces->common(ttl: 300);
        Http::assertSentCount(2);

        $this->post('/salir')->assertRedirect('/login')->assertSessionMissing('club');
    }

    public function test_spaces_catalog_reuses_the_response_for_one_hour(): void
    {
        $this->identify();
        $this->fakeApi();

        $this->get('/reservar')->assertOk()->assertSee('Terraza');
        $this->travel(3599)->seconds();
        $this->get('/reservar')->assertOk()->assertSee('Terraza');
        Http::assertSentCount(1);

        $this->travel(1)->seconds();
        $this->get('/reservar')->assertOk()->assertSee('Terraza');
        Http::assertSentCount(2);
    }

    public function test_space_details_are_cached_for_one_hour_and_isolated_by_space(): void
    {
        $this->identify();
        $space = ['id' => 21, 'name' => 'Terraza', 'capacity' => 4, 'description' => 'Espacio original'];
        $this->fakeApi([
            'https://club.test/api/spaces/detail/21' => Http::sequence()
                ->push(['data' => $space])
                ->push(['data' => array_replace($space, ['description' => 'Espacio actualizado'])]),
            'https://club.test/api/spaces/detail/22' => Http::response(['data' => array_replace($space, ['id' => 22, 'name' => 'Rooftop'])]),
        ]);

        $this->get('/reservar/comunes/21')->assertOk()->assertSee('Espacio original');
        $this->get('/reservar/comunes/22')->assertOk()->assertSee('Rooftop');
        $this->travel(3599)->seconds();
        $this->get('/reservar/comunes/21')->assertOk()->assertSee('Terraza')->assertSee('Espacio original');
        Http::assertSentCount(2);

        $this->travel(1)->seconds();
        $this->get('/reservar/comunes/21')->assertOk()->assertSee('Espacio actualizado');
        Http::assertSentCount(3);
    }

    public function test_reservation_submission_rechecks_capacity_even_when_the_detail_is_cached(): void
    {
        $this->identify();
        $space = ['id' => 21, 'name' => 'Terraza', 'capacity' => 4];
        $this->fakeApi([
            'https://club.test/api/spaces/detail/21' => Http::sequence()
                ->push(['data' => $space])
                ->push(['data' => array_replace($space, ['capacity' => 2])]),
        ]);

        Livewire::test(ClubReservation::class, ['id' => 21])->set('guests', 3)
            ->call('save')->assertHasErrors(['guests']);

        Http::assertSentCount(2);
        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
    }

    public function test_mutations_invalidate_the_session_catalog_cache(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/reservation/cancel' => Http::response([])]);
        $spaces = app(EspacioService::class);
        $spaces->common(ttl: 300);

        app(ReservaService::class)->cancel(81);
        $spaces->common(ttl: 300);

        Http::assertSentCount(4);
    }

    public function test_profile_escapes_external_names_and_does_not_expose_session_token(): void
    {
        $this->identify();
        app(ClubSession::class)->profile([
            'name' => '<script>alert(1)</script>', 'email' => 'socia@example.test',
        ]);

        $this->get('/')->assertOk()->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('test-club-token');

        Http::assertNothingSent();
    }

    public function test_changing_api_origin_requires_a_new_login(): void
    {
        $this->identify();
        config(['socialclub.api_url' => 'https://different.test/api']);

        $this->get('/')->assertRedirect('/login');

        Http::assertNothingSent();
    }

    public function test_profile_navigation_uses_login_data_without_api_requests(): void
    {
        app(ClubSession::class)->establish([
            'id' => 72, 'api_token' => 'test-club-token', 'partner_type' => 1, 'password_updated' => true,
            'name' => 'Socia desde login', 'email' => 'socia@example.test', 'clave' => 'SOC-72',
            'member_since' => '2024-01-01', 'member_until' => '2029-01-01',
        ]);

        $this->get('/')->assertOk()->assertSee('Socia desde login')->assertSee('SOC-72')->assertSee('2029-01-01');
        $this->get('/')->assertOk()->assertSee('Socia desde login')->assertDontSee('test-club-token');

        Http::assertNothingSent();
    }

    #[TestWith([4, ['Espacio 1', 'Espacio 2', 'Salones Privados', 'Espacio 3', 'Espacio 4']])]
    #[TestWith([5, ['Espacio 1', 'Espacio 2', 'Espacio 3', 'Salones Privados', 'Espacio 4', 'Espacio 5']])]
    public function test_spaces_keep_every_destination_in_two_columns_with_private_rooms_first_on_the_right(int $count, array $order): void
    {
        $this->identify();
        $spaces = [];
        for ($index = 1; $index <= $count; $index++) {
            $spaces[] = ['id' => $index, 'name' => 'Espacio '.$index, 'main_photo' => 'https://club.test/space-'.$index.'.png'];
        }
        $this->fakeApi(['https://club.test/api/spaces/common' => Http::response(['data' => $spaces])]);

        $response = $this->get('/reservar')->assertOk()->assertSee('Reservar espacios')->assertSee('Mis reservas');
        $response->assertSeeInOrder($order);
        foreach ($spaces as $space) {
            $response->assertSee('/reservar/comunes/'.$space['id'], false);
        }
        $response->assertSee('/reservar/privados', false);

        Http::assertSentCount(1);
    }

    public function test_pulling_to_refresh_updates_the_cached_profile_for_the_next_visit(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/partner/profile' => Http::response(['data' => [
            'name' => 'Socia actualizada', 'email' => 'socia@example.test', 'member_until' => '2030-01-01',
        ]])]);

        Livewire::test(ClubHome::class)->assertSee('Socia de prueba')
            ->call('refreshData')->assertSee('Socia actualizada');
        $this->get('/')->assertOk()->assertSee('Socia actualizada')->assertSee('2030-01-01');

        Http::assertSentCount(1);
    }

    public function test_scanner_routes_are_not_exposed_in_social_club(): void
    {
        $this->get('/salidas')->assertNotFound();
        $this->get('/sincronizar')->assertNotFound();
    }

    #[TestWith([403, [], 'No tienes permiso para realizar esta operación.'])]
    #[TestWith([422, ['errors' => ['guests' => ['El cupo cambió.']]], 'El cupo cambió.'])]
    #[TestWith([429, [], 'Hay demasiadas solicitudes.'])]
    #[TestWith([503, [], 'El servicio no pudo completar la operación.'])]
    #[TestWith([400, ['message' => 'No se puede completar esta solicitud.'], 'No se puede completar esta solicitud.'])]
    #[TestWith([403, ['error' => 'Tu membresía está suspendida.'], 'Tu membresía está suspendida.'])]
    #[TestWith([422, ['message' => 'Selecciona otro horario.'], 'Selecciona otro horario.'])]
    #[TestWith([422, ['message' => 'The given data was invalid.', 'errors' => ['guests' => ['El cupo cambió.']]], 'El cupo cambió.'])]
    #[TestWith([429, ['message' => 'Intenta nuevamente en dos minutos.'], 'Intenta nuevamente en dos minutos.'])]
    #[TestWith([503, ['message' => 'El club está en mantenimiento.'], 'El club está en mantenimiento.'])]
    #[TestWith([503, ['message' => ' ', 'error' => 'Servicio temporalmente cerrado.'], 'Servicio temporalmente cerrado.'])]
    #[TestWith([503, ['errors' => ['Servicio no disponible.']], 'Servicio no disponible.'])]
    #[TestWith([503, ['message' => '<b>Servicio no disponible.</b>'], 'Servicio no disponible.'])]
    #[TestWith([503, ['message' => [], 'error' => false, 'errors' => [null, 123]], 'El servicio no pudo completar la operación.'])]
    #[TestWith([503, ['message' => '<br>   '], 'El servicio no pudo completar la operación.'])]
    public function test_api_failures_have_visible_safe_messages(int $status, array $body, string $message): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/partner/profile' => Http::response($body, $status)]);

        Livewire::test(ClubHome::class)->call('refreshData')->assertSee($message)->assertDontSee('test-club-token');

        Http::assertSentCount(1);
    }

    #[TestWith([401, ['message' => 'Tu cuenta todavía no está activa.'], 'Tu cuenta todavía no está activa.'])]
    #[TestWith([500, ['error' => 'No fue posible validar tu membresía.'], 'No fue posible validar tu membresía.'])]
    #[TestWith([500, ['message' => 'Internal private detail', 'exception' => 'RuntimeException', 'trace' => []], 'El servicio no pudo completar la operación.'])]
    #[TestWith([500, ['message' => 'Contraseña recibida: test-password'], 'El servicio no pudo completar la operación.'])]
    #[TestWith([401, 'Estas credenciales no coinciden con nuestros registros.', 'Estas credenciales no coinciden con nuestros registros.'])]
    #[TestWith([500, 'Servicio temporalmente no disponible.', 'Servicio temporalmente no disponible.'])]
    #[TestWith([500, '<html>Internal private detail</html>', 'El servicio no pudo completar la operación.'])]
    #[TestWith([500, 'Contraseña recibida: test-password', 'El servicio no pudo completar la operación.'])]
    #[TestWith([500, '   ', 'El servicio no pudo completar la operación.'])]
    #[TestWith([500, '{"message": "Internal private detail"', 'El servicio no pudo completar la operación.'])]
    #[TestWith([500, 'null', 'El servicio no pudo completar la operación.'])]
    public function test_login_shows_the_api_error_without_exposing_credentials(int $status, array|string $body, string $expected): void
    {
        Http::fake(['https://club.test/api/login' => Http::response($body, $status)]);

        Livewire::test(ClubLogin::class)->set('username', 'socia')->set('password', 'test-password')
            ->call('signIn')->assertSee($expected)->assertSet('password', '')
            ->assertDontSee('Internal private detail')->assertDontSee('test-password');

        $this->assertFalse(app(ClubSession::class)->authenticated());
        Http::assertSentCount(1);
    }

    public function test_api_error_never_exposes_the_session_token(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/partner/profile' => Http::response([
            'message' => 'Token rechazado: test-club-token',
        ], 503)]);

        Livewire::test(ClubHome::class)->call('refreshData')->assertSee('El servicio no pudo completar la operación.')
            ->assertDontSee('test-club-token');

        Http::assertSentCount(1);
    }

    public function test_custom_unauthorized_error_still_clears_the_session(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/partner/profile' => Http::response([
            'message' => 'El acceso a esta cuenta fue revocado.',
        ], 401)]);

        Livewire::test(ClubHome::class)->call('refreshData')
            ->assertSet('notice', 'El acceso a esta cuenta fue revocado.')->assertRedirect('/login');

        $this->assertFalse(app(ClubSession::class)->authenticated());
        Http::assertSentCount(1);
    }

    public function test_api_error_messages_are_limited_to_seven_hundred_characters(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/partner/profile' => Http::response([
            'message' => str_repeat('x', 1000),
        ], 503)]);

        Livewire::test(ClubHome::class)->call('refreshData')->assertSet('notice', str_repeat('x', 700));

        Http::assertSentCount(1);
    }

    public function test_malformed_api_response_is_not_rendered_as_html(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/partner/profile' => Http::response('<html>Internal service detail</html>')]);

        Livewire::test(ClubHome::class)->call('refreshData')->assertSee('El servicio devolvió una respuesta incompleta.')
            ->assertDontSee('Internal service detail');

        Http::assertSentCount(1);
    }

    public function test_login_limits_repeated_failed_attempts(): void
    {
        Http::fake(['https://club.test/api/login' => Http::response([], 401)]);
        $login = Livewire::test(ClubLogin::class)->set('username', 'socia');

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $login->set('password', 'test-password')->call('signIn');
        }

        $login->assertSee('Demasiados intentos.')->assertSet('password', '');
        $this->assertFalse(app(ClubSession::class)->authenticated());
        Http::assertSentCount(5);
    }

    public function test_discarding_a_new_event_reservation_uses_delete(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/events/reserve' => Http::response(['confirmado' => true]),
            'https://club.test/api/events/delete' => Http::response('', 204),
        ]);

        Livewire::test(ClubEvent::class, ['id' => 31])->call('reserve')->call('discard')->assertRedirect('/eventos');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
            && str_ends_with($request->url(), '/events/delete') && $request['id'] === 31);
    }

    public function test_editing_a_reservation_changes_guests_without_changing_the_interval(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/reservation/reserve' => Http::response(['id' => 81])]);

        Livewire::test(ClubReservation::class, ['id' => 81, 'mode' => 'edit'])
            ->set('guests', 1)->set('date', '1999-01-01')->set('start', '01:00')->set('end', '02:00')
            ->call('save')->assertRedirect('/mis-reservaciones');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && $request['reservation_id'] === 81 && $request['space_id'] === 21 && $request['guests'] === 1
            && ! isset($request['start']) && ! isset($request['end']));
    }

    public function test_private_reservation_rechecks_availability_before_sending(): void
    {
        $this->identify();
        session()->put('club.private_search', ['date' => '2027-01-05', 'start' => '18:00', 'end' => '20:00']);
        $this->fakeApi(['https://club.test/api/spaces/private*' => Http::response(['data' => []])]);

        Livewire::test(ClubReservation::class, ['id' => 21, 'mode' => 'private'])
            ->call('save')->assertSee('El salón ya no está disponible en ese horario.');

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
    }

    public function test_reservation_guests_cannot_exceed_space_capacity(): void
    {
        $this->identify();
        $this->fakeApi();

        Livewire::test(ClubReservation::class, ['id' => 21])->set('guests', 4)
            ->call('save')->assertHasErrors(['guests']);

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
    }

    public function test_wallet_qr_is_loaded_from_the_session_without_external_requests(): void
    {
        $this->identify();
        $this->fakeApi();

        $this->get('/monedero/qr')->assertOk()->assertSee('para pagar');
        $this->get('/monedero/qr')->assertOk()->assertSee('para pagar');

        Http::assertNothingSent();
    }

    public function test_missing_login_qr_token_requests_login_without_fetching_an_image(): void
    {
        $this->identify();
        session()->forget('club.token_wallet');

        $this->get('/monedero/qr')->assertOk()->assertSee('Vuelve a iniciar sesión para cargar tu código QR.')
            ->assertDontSee('data:image/svg+xml;base64,', false);

        Http::assertNothingSent();
    }

    public function test_wallet_formats_the_api_balance_with_superscript_cents(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/e-wallet/detail' => Http::response([
            'data' => ['available' => '3,000<sup>00</sup>', 'movements' => []],
        ])]);

        $this->get('/monedero')->assertOk()->assertSeeHtml('<div class="club-balance">3,000')
            ->assertSeeHtml('<sup>00</sup>');

        Http::assertSentCount(1);
    }

    public function test_wallet_refresh_loads_fresh_data_without_a_refresh_button(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/e-wallet/detail' => Http::sequence()
            ->push(['data' => ['available' => 100, 'movements' => []]])
            ->push(['data' => ['available' => 250, 'movements' => []]])]);

        Livewire::test(ClubWallet::class)->assertSet('wallet.available', 100)
            ->assertDontSee('Actualizar saldo y movimientos')
            ->call('refreshData')->assertSet('wallet.available', 250);

        Http::assertSentCount(2);
    }

    public function test_wallet_does_not_render_arbitrary_html_in_the_balance(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/e-wallet/detail' => Http::response([
            'data' => ['available' => '<img src=x onerror=alert(1)>', 'movements' => []],
        ])]);

        $this->get('/monedero')->assertOk()->assertSee('<img src=x onerror=alert(1)>')
            ->assertDontSee('<img src=x onerror=alert(1)>', false);

        Http::assertSentCount(1);
    }

    public function test_event_access_qr_uses_the_confirmed_inscription_id(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::response([
            'data' => [$this->inscription(['status' => 4])],
        ])]);

        $this->get('/mis-eventos/71/qr')->assertOk()->assertSee('al entrar');

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/events/qr')
            && (int) $request['id'] === 71);
    }

    public function test_reservation_access_uses_the_api_qr_for_the_selected_reservation(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/reservation/qr*' => Http::response(['data' => [
                'name' => 'Socia de prueba', 'email' => 'socia@example.test',
                'qr' => 'https://club.test/current-reservation.png',
                'qrOld' => 'https://club.test/previous-reservation.png',
            ]]),
        ]);

        $this->get('/mis-reservaciones')->assertOk()->assertSee('/mis-reservaciones/81/qr', false);
        $this->get('/mis-reservaciones/81/qr')->assertOk()
            ->assertSee('src="data:image/png;base64,'.self::QR_IMAGE.'"', false)
            ->assertDontSee('https://club.test/previous-reservation.png', false)
            ->assertSee('Muestra tu código QR al entrar');

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/reservation/qr')
            && (int) $request['id'] === 81);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://club.test/current-reservation.png');
    }

    public function test_reservation_qr_renders_image_urls_containing_spaces(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/reservation/qr*' => Http::response(['data' => [
                'name' => 'Socia de prueba', 'qr' => 'https://club.test/partners/access.123 1700000000.png',
                'qrOld' => 'https://club.test/previous-reservation.png',
            ]]),
        ]);

        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSeeLivewire(ReservationQr::class)
            ->assertSee('src="data:image/png;base64,'.self::QR_IMAGE.'"', false)
            ->assertDontSee('src="https://club.test/previous-reservation.png"', false);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/reservation/qr')
            && (int) $request['id'] === 81);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://club.test/partners/access.123%201700000000.png');
    }

    #[TestWith(['000012345678'])]
    #[TestWith([0])]
    #[TestWith(['https://club.test/partners/access.123 1700000000.png'])]
    public function test_reservation_list_provides_qr_without_another_request_when_access_is_opened(string|int $qr): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/reservation/list' => Http::response(['data' => [
            $this->reservation(['qr' => $qr]),
        ]])]);

        $this->get('/mis-reservaciones')->assertOk();
        $requests = is_string($qr) && str_starts_with($qr, 'https:') ? 2 : 1;
        Http::assertSentCount($requests);
        $this->travel(2)->days();
        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('Muestra tu código QR al entrar')
            ->assertSee('Socia de prueba')->assertSee('src="data:image/', false);
        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('src="data:image/', false);

        Http::assertSentCount($requests);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/reservation/qr'));
    }

    public function test_direct_reservation_qr_loads_only_the_list_when_it_contains_a_code(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/reservation/list' => Http::response(['data' => [
            $this->reservation(['qr' => '000012345678']),
        ]])]);

        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('src="data:image/svg+xml;base64,', false);

        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/reservation/qr'));
    }

    #[TestWith(['000012345678'])]
    #[TestWith([0])]
    #[TestWith(['https://club.test/partners/access.123 1700000000.png'])]
    public function test_my_events_list_provides_qr_without_another_request_on_access(string|int $qr): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::response(['data' => [
            $this->inscription(['status' => 4, 'qr' => $qr]),
        ]])]);

        $this->get('/mis-eventos')->assertOk()->assertSee('/mis-eventos/71/qr', false);
        $requests = is_string($qr) && str_starts_with($qr, 'https:') ? 2 : 1;
        Http::assertSentCount($requests);
        $this->travel(2)->days();
        $this->get('/mis-eventos/71/qr')->assertOk()->assertSee('Muestra tu código QR al entrar')
            ->assertSee('Socia de prueba')->assertSee('src="data:image/', false);
        $this->get('/mis-eventos/71/qr')->assertOk()->assertSee('src="data:image/', false);

        Http::assertSentCount($requests);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/events/qr'));
    }

    public function test_my_event_cards_keep_the_actions_for_each_attendance_state(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::response(['data' => [
            $this->inscription(['id' => 71, 'status' => 1, 'confirmado' => true]),
            $this->inscription(['id' => 72, 'status' => 1, 'confirmado' => false]),
            $this->inscription(['id' => 73, 'status' => 3]),
            $this->inscription(['id' => 74, 'status' => 4]),
            $this->inscription(['id' => 75, 'status' => 5, 'calificacion' => null]),
            $this->inscription(['id' => 76, 'status' => 5, 'calificacion' => 4]),
        ]])]);

        $response = $this->get('/mis-eventos')->assertOk()->assertSee('Por confirmar')
            ->assertSee('Lista de espera')->assertSee('Asistencia cancelada')->assertSee('Confirmada')
            ->assertSee('Por calificar')->assertSee('Evento cerrado')->assertSee('/mis-eventos/74/qr', false)
            ->assertDontSee('/mis-eventos/73/qr', false)->assertSee('Calificación: 4')
            ->assertSee('alt="Personas"', false)->assertSee('alt="Fecha"', false)->assertSee('alt="Horario"', false);
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());
        $xpath = new \DOMXPath($document);

        $this->assertSame(1, $xpath->query('//article[2]//span[@aria-disabled="true"]')->length);
        $this->assertSame(2, $xpath->query('//article//div[contains(@class, "is-closed")]')->length);
        Http::assertSentCount(1);
    }

    public function test_direct_event_qr_loads_only_my_list_and_uses_the_inscription_id(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::response(['data' => [
            $this->inscription(['status' => 4, 'qr' => '000012345678']),
        ]])]);

        $this->get('/mis-eventos/71/qr')->assertOk()->assertSee('src="data:image/svg+xml;base64,', false);

        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/events/qr'));
    }

    public function test_refreshing_my_events_updates_inline_qr_and_revokes_cancelled_access(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::sequence()
            ->push(['data' => [$this->inscription(['status' => 4, 'qr' => 'FIRST-QR'])]])
            ->push(['data' => [$this->inscription(['status' => 4, 'qr' => 'SECOND-QR'])]])
            ->push(['data' => [$this->inscription(['status' => 3, 'qr' => 'SECOND-QR'])]])]);
        $this->get('/mis-eventos')->assertOk();

        Livewire::test(EventQr::class, ['id' => 71])->assertSet('card.qr', 'FIRST-QR')
            ->call('refreshData')->assertSet('card.qr', 'SECOND-QR');
        $this->get('/mis-eventos')->assertOk();
        $this->get('/mis-eventos/71/qr')->assertOk()->assertSee('Necesitas una inscripción confirmada')
            ->assertDontSee('src="data:image/', false);

        Http::assertSentCount(3);
    }

    public function test_invalid_inline_event_qr_is_not_replaced_by_an_extra_api_call(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::response(['data' => [
            $this->inscription(['status' => 4, 'qr' => 'javascript:alert(1)']),
        ]])]);
        $this->get('/mis-eventos')->assertOk();

        $this->get('/mis-eventos/71/qr')->assertOk()->assertSee('No pudimos obtener un código QR válido.')
            ->assertDontSee('src="data:image/', false);

        Http::assertSentCount(1);
    }

    public function test_refreshing_reservations_updates_inline_qr_and_revokes_cancelled_access(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/reservation/list' => Http::sequence()
            ->push(['data' => [$this->reservation(['qr' => 'FIRST-QR'])]])
            ->push(['data' => [$this->reservation(['qr' => 'SECOND-QR'])]])
            ->push(['data' => [$this->reservation(['qr' => 'SECOND-QR', 'status' => 3])]])]);
        $this->get('/mis-reservaciones')->assertOk();

        Livewire::test(ReservationQr::class, ['id' => 81])->assertSet('card.qr', 'FIRST-QR')
            ->call('refreshData')->assertSet('card.qr', 'SECOND-QR');
        $this->get('/mis-reservaciones')->assertOk();
        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('Esta reservación ya no permite acceso.')
            ->assertDontSee('src="data:image/', false);

        Http::assertSentCount(3);
    }

    public function test_invalid_inline_qr_is_not_replaced_with_an_old_cached_access_or_an_extra_api_call(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/reservation/list' => Http::sequence()
            ->push(['data' => [$this->reservation(['qr' => 'FIRST-QR'])]])
            ->push(['data' => [$this->reservation(['qr' => 'javascript:alert(1)'])]])]);
        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('src="data:image/', false);
        $this->get('/mis-reservaciones')->assertOk();
        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('No pudimos obtener un código QR válido.')
            ->assertDontSee('src="data:image/', false);

        Http::assertSentCount(2);
    }

    #[TestWith(['/mis-reservaciones/81/qr'])]
    #[TestWith(['/mis-eventos/71/qr'])]
    public function test_reopening_an_access_qr_uses_the_cached_image_without_external_requests(string $path): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::response(['data' => [
            $this->inscription(['status' => 4]),
        ]])]);

        $this->get($path)->assertOk()->assertSee('src="data:image/png;base64,'.self::QR_IMAGE.'"', false);
        Http::assertSentCount(3);

        $this->get($path)->assertOk()->assertSee('src="data:image/png;base64,'.self::QR_IMAGE.'"', false);
        Http::assertSentCount(3);
    }

    #[TestWith(['/mis-reservaciones/81/qr', 'reservation/qr', 'reservation', 81, '000012345678'])]
    #[TestWith(['/mis-eventos/71/qr', 'events/qr', 'event', 71, 'EVENT-AB12_34'])]
    #[TestWith(['/mis-reservaciones/81/qr', 'reservation/qr', 'reservation', 81, 0])]
    public function test_access_codes_are_rendered_locally_without_downloading_or_caching_a_generated_image(string $path, string $endpoint, string $kind, int $id, string|int $code): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/events/my-list' => Http::response(['data' => [$this->inscription(['status' => 4])]]),
            'https://club.test/api/'.$endpoint.'*' => Http::response(['data' => ['name' => 'Socia', 'qr' => $code]]),
        ]);
        $writer = new Writer(new ImageRenderer(new RendererStyle(256, 4), new SvgImageBackEnd));
        $expectedImage = 'data:image/svg+xml;base64,'.base64_encode($writer->writeString((string) $code));

        $this->get($path)->assertOk()->assertSee('src="'.$expectedImage.'"', false);
        $cached = Crypt::decrypt(session('club.qr_cache.'.$kind.'.'.$id.'.value'));
        $this->assertSame((string) $code, $cached['qr']);
        $this->get($path)->assertOk()->assertSee('src="'.$expectedImage.'"', false);

        Http::assertSentCount(2);
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '.png'));
    }

    #[TestWith(['/mis-reservaciones/81/qr', ReservationQr::class, 81])]
    #[TestWith(['/mis-eventos/71/qr', EventQr::class, 71])]
    public function test_access_qr_expires_and_pulling_to_refresh_forces_a_new_load(string $path, string $component, int $id): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::response(['data' => [
            $this->inscription(['status' => 4]),
        ]])]);

        $this->get($path)->assertOk();
        $this->travel(301)->seconds();
        $this->get($path)->assertOk();
        Http::assertSentCount(6);

        Livewire::test($component, ['id' => $id])->call('refreshData')->assertSee('Muestra tu código QR al entrar');
        Http::assertSentCount(9);
    }

    public function test_access_qr_cache_is_encrypted_and_isolated_by_record_and_account(): void
    {
        $this->identify();
        $this->fakeApi();

        $this->get('/mis-reservaciones/81/qr')->assertOk();
        $encrypted = session('club.qr_cache.reservation.81.value');
        $this->assertIsString($encrypted);
        $this->assertStringNotContainsString(self::QR_IMAGE, $encrypted);
        $this->assertSame('data:image/png;base64,'.self::QR_IMAGE, Crypt::decrypt($encrypted)['qr']);
        $this->get('/mis-reservaciones/999/qr')->assertOk()->assertSee('No encontramos esta reservación');
        Http::assertSentCount(4);

        app(ClubSession::class)->establish([
            'id' => 73, 'api_token' => 'another-test-token', 'partner_type' => 1, 'password_updated' => true,
        ]);
        $this->assertNull(session('club.qr_cache'));
        $this->get('/mis-reservaciones/81/qr')->assertOk();
        Http::assertSentCount(7);

        $this->post('/salir')->assertRedirect('/login')->assertSessionMissing('club');
    }

    public function test_cancelling_a_reservation_removes_its_cached_qr_and_rechecks_access(): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/reservation/list' => Http::sequence()
                ->push(['data' => [$this->reservation()]])
                ->push(['data' => [$this->reservation()]])
                ->push(['data' => [$this->reservation(['status' => 3])]]),
            'https://club.test/api/reservation/cancel' => Http::response([]),
        ]);

        $this->get('/mis-reservaciones/81/qr')->assertOk();
        app(ReservaService::class)->cancel(81);
        $this->assertNull(session('club.qr_cache'));
        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('Esta reservación ya no permite acceso.')
            ->assertDontSee('src="data:image/png', false);

        Http::assertSentCount(6);
    }

    public function test_a_fresh_event_list_removes_cached_access_when_confirmation_is_revoked(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::sequence()
            ->push(['data' => [$this->inscription(['status' => 4])]])
            ->push(['data' => [$this->inscription(['status' => 3])]])
            ->push(['data' => [$this->inscription(['status' => 3])]])]);

        $this->get('/mis-eventos/71/qr')->assertOk();
        app(EventoService::class)->getList();
        $this->assertNull(session('club.qr_cache.event.71'));
        $this->get('/mis-eventos/71/qr')->assertOk()->assertSee('Necesitas una inscripción confirmada');

        Http::assertSentCount(5);
    }

    public function test_access_qr_keeps_the_remote_image_when_download_fails(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/*.png' => Http::response('', 503)]);

        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('src="https://club.test/qr.png"', false);
        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('src="https://club.test/qr.png"', false);

        Http::assertSentCount(3);
    }

    public function test_access_qr_does_not_download_images_from_unexpected_hosts(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/reservation/qr*' => Http::response(['data' => [
            'name' => 'Socia', 'qr' => 'https://images.example.test/access.png',
        ]])]);

        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('src="https://images.example.test/access.png"', false);

        Http::assertSentCount(2);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'images.example.test'));
    }

    public function test_access_qr_reloads_when_the_cached_value_cannot_be_decrypted(): void
    {
        $this->identify();
        $this->fakeApi();
        session()->put('club.qr_cache.reservation.81', ['expires' => now()->addMinute()->timestamp, 'value' => 'invalid-cache']);

        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('src="data:image/png;base64,'.self::QR_IMAGE.'"', false);

        Http::assertSentCount(3);
    }

    public function test_invalid_qr_responses_are_not_cached(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/reservation/qr*' => Http::response(['data' => [
            'name' => 'Socia', 'qr' => 'javascript:alert(1)',
        ]])]);

        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('No pudimos obtener un código QR válido.')
            ->assertDontSee('src="javascript:', false);

        $this->assertNull(session('club.qr_cache.reservation.81'));
        Http::assertSentCount(2);
    }

    public function test_each_qr_detail_uses_its_own_class_and_view(): void
    {
        $this->identify();
        $this->fakeApi(['https://club.test/api/events/my-list' => Http::response(['data' => [
            $this->inscription(['status' => 4]),
        ]])]);

        Livewire::test(ReservationQr::class, ['id' => 81])->assertViewIs('livewire.reservas.qr');
        Livewire::test(EventQr::class, ['id' => 71])->assertViewIs('livewire.eventos.qr');
        Livewire::test(ProfileQr::class)->assertViewIs('livewire.perfil.qr');
        Livewire::test(WalletQr::class)->assertViewIs('livewire.wallets.qr');
    }

    #[TestWith([3, 'Cancelada'])]
    #[TestWith([6, 'Anterior'])]
    #[TestWith([11, 'Anterior'])]
    #[TestWith([7, 'Asistió'])]
    public function test_inactive_reservations_do_not_offer_access_or_cancellation(int $status, string $label): void
    {
        $this->identify();
        $this->fakeApi([
            'https://club.test/api/reservation/list' => Http::response(['data' => [
                $this->reservation(['status' => $status]),
            ]]),
        ]);

        $this->get('/mis-reservaciones')->assertOk()->assertSee($label)
            ->assertDontSee('/mis-reservaciones/81/qr', false)->assertDontSee('wire:click="cancel(', false);
        $this->get('/mis-reservaciones/81/qr')->assertOk()->assertSee('Esta reservación ya no permite acceso.');

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/reservation/qr'));
    }

    public function test_unconfirmed_event_access_does_not_request_a_qr(): void
    {
        $this->identify();
        $this->fakeApi();

        $this->get('/mis-eventos/71/qr')->assertOk()->assertSee('Necesitas una inscripción confirmada');

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/events/qr'));
    }

    public function test_reading_a_notification_opens_only_its_known_destination(): void
    {
        $this->identify();
        session()->put('club.fcm_token', 'test-device-token');
        $this->fakeApi([
            'https://club.test/api/badges/list*' => Http::response(['data' => [[
                'id' => 91, 'title' => 'Evento', 'section' => 'events/home', 'register' => '{"id":31}',
            ]]]),
            'https://club.test/api/badges/read' => Http::response([]),
        ]);

        Livewire::test(ClubNotifications::class)->call('read', 91, true)->assertRedirect('/eventos/31');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/badges/read') && $request['id'] === 91);
    }

    public function test_daypass_with_no_remaining_quota_cannot_be_sent(): void
    {
        $this->identify(2);
        $this->fakeApi(['https://club.test/api/partner/daypass' => Http::response(['data' => ['canGenerate' => false]])]);

        Livewire::test(ClubDaypass::class)->call('save')->assertSee('No tienes Daypass disponibles');

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
    }

    public function test_changing_password_is_the_only_allowed_api_write_until_first_password_is_updated(): void
    {
        $this->identify(updated: false);

        try {
            app(EventoService::class)->confirmPending(31);
            $this->fail('An account with its initial password must not confirm events.');
        } catch (ClubException $exception) {
            $this->assertTrue($exception->changePassword);
        }

        Http::assertNothingSent();
    }

    public function test_html_error_page_is_not_treated_as_a_successful_daypass_submission(): void
    {
        $this->identify(2);
        $this->fakeApi(['https://club.test/api/partner/daypass-register' => Http::response(
            '<html>Unexpected upstream page</html>', 200, ['Content-Type' => 'text/html'],
        )]);

        Livewire::test(ClubDaypass::class)->set('reservation', '81')->set('name', 'Invitada de prueba')
            ->set('phone_number', '+525500000000')->set('email', 'invitada@example.test')->call('save')
            ->assertNoRedirect()->assertSee('El servicio devolvió una respuesta incompleta.')
            ->assertDontSee('Unexpected upstream page');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST');
    }

    public function test_login_resumes_a_regulation_deep_link(): void
    {
        $this->get('/regulation')->assertRedirect('/login');
        Http::fake(['https://club.test/api/login' => Http::response([
            'id' => 72, 'api_token' => 'test-token', 'partner_type' => 1, 'password_updated' => true,
        ])]);

        Livewire::test(ClubLogin::class)->set('username', 'socia')->set('password', 'test-password')
            ->call('signIn')->assertRedirect('/regulation');

        $this->get('/regulation')->assertRedirect('/reglamento');
        Http::assertSentCount(1);
    }

    public function test_password_change_preserves_the_pending_deep_link(): void
    {
        $this->identify(updated: false);
        session()->put('url.intended', 'http://localhost/reglamento');
        Http::fake(['https://club.test/api/partner/password' => Http::response([])]);

        Livewire::test(ClubPassword::class)->set('password', 'new-test-password')
            ->set('password_confirmation', 'new-test-password')->call('save')->assertRedirect('/reglamento');

        Http::assertSentCount(1);
    }

    public function test_external_intended_destination_is_never_used_as_an_external_redirect(): void
    {
        $this->identify();
        session()->put('url.intended', 'https://unrelated.test/unknown');

        $this->assertSame('/', app(ClubSession::class)->intendedDestination());
    }

    public function test_successful_private_search_opens_the_available_rooms_screen(): void
    {
        $this->identify();
        $this->fakeApi();

        Livewire::test(ClubPrivateSpaces::class)->set('date', '2027-01-05')->set('start', '18:00')
            ->set('end', '20:00')->call('search')->assertRedirect('/reservar/privados/disponibles');

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/spaces/private'));
    }
}
