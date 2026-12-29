<?php

namespace App\Livewire\Notificaciones;

use App\Exceptions\ClubException;
use App\Livewire\Compartido\ClubPage;
use App\Services\NotificacionService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ListNotificaciones extends ClubPage
{
    #[Locked]
    public array $notifications = [];

    #[Locked]
    public bool $deviceAvailable = false;

    #[Locked]
    public bool $waitingForToken = false;

    #[Locked]
    public int $tokenAttempts = 0;

    public function mount(NotificacionService $notifications): void
    {
        $this->initializeSession();
        $this->deviceAvailable = $notifications->deviceAvailable();
        $this->refreshData($notifications);
    }

    public function enablePush(NotificacionService $notifications): void
    {
        $this->tokenAttempts = 0;
        $this->waitingForToken = false;
        $this->run(function () use ($notifications): void {
            $this->waitingForToken = ! $notifications->registerDevice(requestPermission: true);
            if (! $this->waitingForToken) {
                $this->refreshData($notifications);
            }
        });
    }

    public function checkDeviceToken(NotificacionService $notifications): void
    {
        if (! $this->waitingForToken) {
            return;
        }

        $this->run(function () use ($notifications): void {
            $this->waitingForToken = false;
            if ($notifications->registerDevice()) {
                $this->refreshData($notifications);

                return;
            }

            $this->tokenAttempts++;
            if ($this->tokenAttempts >= 20) {
                throw new ClubException('No recibimos el token de notificaciones. Comprueba tu conexión y vuelve a intentar.');
            }
            $this->waitingForToken = true;
        });
    }

    public function refreshData(NotificacionService $notifications): void
    {
        $this->run(function () use ($notifications): void {
            $token = session('club.fcm_token');
            $this->notifications = is_string($token) && $token !== ''
                ? $notifications->getList($token) : [];
        });
    }

    public function read(int $id, NotificacionService $notifications, bool $open = false): void
    {
        $this->run(function () use ($id, $open, $notifications): void {
            $token = session('club.fcm_token');
            if (! is_string($token) || $token === '') {
                throw new ClubException('Activa las notificaciones del dispositivo para consultar esta sección.');
            }
            $notification = collect($notifications->getList($token))->firstWhere('id', $id);
            if (! $notification) {
                throw new ClubException('No encontramos esta notificación en tu cuenta.');
            }
            $notifications->read($id);
            if ($open) {
                $register = json_decode($notification['register'] ?? '{}', true);
                $target = match ($notification['section'] ?? '') {
                    'events/home' => isset($register['id']) && filter_var($register['id'], FILTER_VALIDATE_INT)
                        ? route('club.events.show', ['id' => (int) $register['id']], false) : null,
                    'events/my-events' => route('club.events.mine', absolute: false),
                    'reserve/my-reservations' => route('club.reservations', absolute: false),
                    default => null,
                };
                if ($target !== null) {
                    $this->redirect($target, navigate: true);
                }
            }
            $this->notifications = $notifications->getList($token);
        });
    }

    public function render(): View
    {
        $token = session('club.fcm_token');

        return view('livewire.notificaciones.list-notificaciones', ['registered' => is_string($token) && $token !== '']);
    }
}
