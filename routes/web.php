<?php

/**
 * Define las rutas, los prefijos y las restricciones de acceso de Social Club.
 */

use App\Http\Controllers\ClubSessionController;
use App\Http\Middleware\EnsureClubSession;
use App\Livewire\Autenticacion\Contrasena;
use App\Livewire\Autenticacion\Login;
use App\Livewire\Daypass\Index as Daypass;
use App\Livewire\Eventos\Detalle as DetalleEvento;
use App\Livewire\Eventos\Index as Eventos;
use App\Livewire\MisEventos\Calificar as CalificarEvento;
use App\Livewire\MisEventos\Index as MisEventos;
use App\Livewire\MisEventos\Qr as EventQr;
use App\Livewire\MisReservas\Index as MisReservas;
use App\Livewire\MisReservas\Qr as ReservationQr;
use App\Livewire\Notificaciones\Index as Notificaciones;
use App\Livewire\Perfil\Index as Perfil;
use App\Livewire\Perfil\Qr as ProfileQr;
use App\Livewire\Perfil\Reglamento;
use App\Livewire\Reservas\Formulario as FormularioReserva;
use App\Livewire\Reservas\Index as Reservas;
use App\Livewire\Reservas\Privados as ReservasPrivadas;
use App\Livewire\Wallets\Movimientos\Index as Movimientos;
use App\Livewire\Wallets\Qr as WalletQr;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Support\Facades\Route;

Route::middleware(SetCacheHeaders::using(['private' => true, 'no_store' => true]))->group(function (): void {

    Route::livewire('/login', Login::class)->name('login');

    Route::middleware(EnsureClubSession::class)->group(function (): void {

        Route::livewire('/', Perfil::class)->name('home');

        Route::livewire('/contrasena', Contrasena::class)->name('club.password');

        Route::post('/salir', [ClubSessionController::class, 'destroy'])->name('club.logout');

        Route::livewire('/perfil/qr', ProfileQr::class)->name('club.profile.qr');

        Route::prefix('monedero')->group(function (): void {

            Route::livewire('/', Movimientos::class)->name('club.wallet');

            Route::livewire('/qr', WalletQr::class)->name('club.wallet.qr');

        });

        Route::prefix('eventos')->group(function (): void {

            Route::livewire('/', Eventos::class)->name('club.events');

            Route::livewire('/{id}', DetalleEvento::class)->whereNumber('id')->name('club.events.show');

        });

        Route::prefix('mis-eventos')->group(function (): void {

            Route::livewire('/', MisEventos::class)->name('club.events.mine');

            Route::livewire('/{id}/qr', EventQr::class)->whereNumber('id')->name('club.events.qr');

            Route::livewire('/{id}/calificar', CalificarEvento::class)->whereNumber('id')->name('club.events.rate');

        });

        Route::prefix('reservar')->group(function (): void {

            Route::livewire('/', Reservas::class)->name('club.spaces');

            Route::livewire('/comunes/{id}', FormularioReserva::class)->whereNumber('id')->name('club.spaces.common.show');

            Route::prefix('privados')->group(function (): void {

                Route::livewire('/', ReservasPrivadas::class)->name('club.spaces.private');

                Route::livewire('/disponibles', ReservasPrivadas::class)->name('club.spaces.available');

                Route::livewire('/{id}', FormularioReserva::class)->defaults('mode', 'private')->whereNumber('id')->name('club.spaces.private.show');

            });
        });

        Route::prefix('mis-reservaciones')->group(function (): void {

            Route::livewire('/', MisReservas::class)->name('club.reservations');

            Route::livewire('/{id}/editar', FormularioReserva::class)->defaults('mode', 'edit')->whereNumber('id')->name('club.reservations.edit');

            Route::livewire('/{id}/qr', ReservationQr::class)->whereNumber('id')->name('club.reservations.qr');

        });

        Route::livewire('/daypass', Daypass::class)->name('club.daypass');

        Route::livewire('/notificaciones', Notificaciones::class)->name('club.notifications');

        Route::livewire('/reglamento', Reglamento::class)->name('club.regulation');

        Route::redirect('/regulation', '/reglamento')->name('club.regulation.deep-link');

    });
});
