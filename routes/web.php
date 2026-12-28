<?php

/**
 * Define las rutas, los prefijos y las restricciones de acceso de Social Club.
 */

use App\Http\Controllers\ClubSessionController;
use App\Http\Middleware\EnsureClubSession;
use App\Livewire\ClubDaypass;
use App\Livewire\ClubEvent;
use App\Livewire\ClubEvents;
use App\Livewire\ClubHome;
use App\Livewire\ClubLogin;
use App\Livewire\ClubMyEvents;
use App\Livewire\ClubMyReservations;
use App\Livewire\ClubNotifications;
use App\Livewire\ClubPassword;
use App\Livewire\ClubPrivateSpaces;
use App\Livewire\ClubRating;
use App\Livewire\ClubRegulation;
use App\Livewire\ClubReservation;
use App\Livewire\ClubSpaces;
use App\Livewire\ClubWallet;
use App\Livewire\Eventos\Qr as EventQr;
use App\Livewire\Perfil\Qr as ProfileQr;
use App\Livewire\Reservas\Qr as ReservationQr;
use App\Livewire\Wallets\Qr as WalletQr;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Support\Facades\Route;

Route::middleware(SetCacheHeaders::using(['private' => true, 'no_store' => true]))->group(function (): void {
    Route::livewire('/login', ClubLogin::class)->name('login');

    Route::middleware(EnsureClubSession::class)->group(function (): void {

        Route::livewire('/', ClubHome::class)->name('home');

        Route::livewire('/contrasena', ClubPassword::class)->name('club.password');

        Route::post('/salir', [ClubSessionController::class, 'destroy'])->name('club.logout');

        Route::livewire('/perfil/qr', ProfileQr::class)->name('club.profile.qr');

        Route::prefix('monedero')->group(function (): void {

            Route::livewire('/', ClubWallet::class)->name('club.wallet');
            Route::livewire('/qr', WalletQr::class)->name('club.wallet.qr');

        });

        Route::prefix('eventos')->group(function (): void {

            Route::livewire('/', ClubEvents::class)->name('club.events');
            Route::livewire('/{id}', ClubEvent::class)->whereNumber('id')->name('club.events.show');

        });

        Route::prefix('mis-eventos')->group(function (): void {

            Route::livewire('/', ClubMyEvents::class)->name('club.events.mine');
            Route::livewire('/{id}/qr', EventQr::class)->whereNumber('id')->name('club.events.qr');
            Route::livewire('/{id}/calificar', ClubRating::class)->whereNumber('id')->name('club.events.rate');

        });

        Route::prefix('reservar')->group(function (): void {

            Route::livewire('/', ClubSpaces::class)->name('club.spaces');

            Route::livewire('/comunes/{id}', ClubReservation::class)->whereNumber('id')->name('club.spaces.common.show');

            Route::prefix('privados')->group(function (): void {

                Route::livewire('/', ClubPrivateSpaces::class)->name('club.spaces.private');
                Route::livewire('/disponibles', ClubPrivateSpaces::class)->name('club.spaces.available');
                Route::livewire('/{id}', ClubReservation::class)->defaults('mode', 'private')->whereNumber('id')->name('club.spaces.private.show');

            });
        });

        Route::prefix('mis-reservaciones')->group(function (): void {

            Route::livewire('/', ClubMyReservations::class)->name('club.reservations');
            Route::livewire('/{id}/editar', ClubReservation::class)->defaults('mode', 'edit')->whereNumber('id')->name('club.reservations.edit');
            Route::livewire('/{id}/qr', ReservationQr::class)->whereNumber('id')->name('club.reservations.qr');

        });

        Route::livewire('/daypass', ClubDaypass::class)->name('club.daypass');

        Route::livewire('/notificaciones', ClubNotifications::class)->name('club.notifications');

        Route::livewire('/reglamento', ClubRegulation::class)->name('club.regulation');

        Route::redirect('/regulation', '/reglamento')->name('club.regulation.deep-link');

    });
});
