<?php

namespace App\Livewire;

use App\Services\ClubEvents;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubMyEvents extends ClubPage
{
    #[Locked]
    public array $events = [];

    public function mount(): void
    {
        $this->initializeSession();
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->run(function (): void {
            $this->events = $this->api->data('events/my-list');
        });
    }

    public function confirm(int $id): void
    {
        $this->run(function () use ($id): void {
            app(ClubEvents::class)->confirm($id);
            $this->events = $this->api->data('events/my-list');
            $this->success('Se ha confirmado tu asistencia al evento. Recuerda llevar a tus invitados.');
        });
    }

    public function cancel(int $id): void
    {
        $this->run(function () use ($id): void {
            app(ClubEvents::class)->cancel($id);
            $this->events = $this->api->data('events/my-list');
            $this->success('Se ha cancelado tu asistencia y el acceso de tus invitados.');
        });
    }

    public function render(): View
    {
        return view('livewire.club-my-events');
    }
}
