<?php

namespace App\Livewire;

use App\Services\ClubReservations;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubMyReservations extends ClubPage
{
    #[Locked]
    public array $reservations = [];

    public function mount(): void
    {
        $this->initializeSession();
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->run(function (): void {
            $this->reservations = $this->api->data('reservation/list');
        });
    }

    public function cancel(int $id): void
    {
        $this->run(function () use ($id): void {
            app(ClubReservations::class)->cancel($id);
            $this->reservations = $this->api->data('reservation/list');
            $this->success('Reservación cancelada.');
        });
    }

    public function render(): View
    {
        return view('livewire.club-my-reservations');
    }
}
