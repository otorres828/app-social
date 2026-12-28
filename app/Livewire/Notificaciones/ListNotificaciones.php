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

    public function mount(NotificacionService $notifications): void
    {
        $this->initializeSession();
        $this->refreshData($notifications);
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
        return view('livewire.notificaciones.list-notificaciones', ['registered' => is_string(session('club.fcm_token'))]);
    }
}
