<?php

namespace App\Livewire;

use App\Exceptions\ClubException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubNotifications extends ClubPage
{
    #[Locked]
    public array $notifications = [];

    public function mount(): void
    {
        $this->initializeSession();
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->run(function (): void {
            $token = session('club.fcm_token');
            $this->notifications = is_string($token) && $token !== ''
                ? $this->api->data('badges/list', ['token' => $token]) : [];
        });
    }

    public function read(int $id, bool $open = false): void
    {
        $this->run(function () use ($id, $open): void {
            $token = session('club.fcm_token');
            if (! is_string($token) || $token === '') {
                throw new ClubException('Activa las notificaciones del dispositivo para consultar esta sección.');
            }
            $notification = collect($this->api->data('badges/list', ['token' => $token]))->firstWhere('id', $id);
            if (! $notification) {
                throw new ClubException('No encontramos esta notificación en tu cuenta.');
            }
            $this->api->mutate('PUT', 'badges/read', ['id' => $id]);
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
            $this->notifications = $this->api->data('badges/list', ['token' => $token]);
        });
    }

    public function render(): View
    {
        return view('livewire.club-notifications', ['registered' => is_string(session('club.fcm_token'))]);
    }
}
