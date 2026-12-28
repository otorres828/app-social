<?php

namespace App\Livewire;

use App\Services\ReservaService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubMyReservations extends ClubPage
{
    #[Locked]
    public array $reservations = [];

    public function mount(ReservaService $reservas): void
    {
        $this->initializeSession();
        $this->refreshData($reservas);
    }

    public function refreshData(ReservaService $reservas): void
    {
        $this->run(function () use ($reservas): void {
            $this->reservations = $reservas->all();
        });
    }

    public function cancel(int $id, ReservaService $reservas): void
    {
        $this->run(function () use ($id, $reservas): void {
            $reservas->cancel($id);
            $this->reservations = $reservas->all();
            $this->success('Reservación cancelada.');
        });
    }

    public function render(): View
    {
        return view('livewire.club-my-reservations');
    }
}
