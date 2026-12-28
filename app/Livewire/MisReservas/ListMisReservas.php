<?php

namespace App\Livewire\MisReservas;

use App\Livewire\Compartido\ClubPage;
use App\Services\ReservaService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ListMisReservas extends ClubPage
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
            $this->reservations = $reservas->getList();
        });
    }

    public function cancel(int $id, ReservaService $reservas): void
    {
        $this->run(function () use ($id, $reservas): void {
            $reservas->cancel($id);
            $this->reservations = $reservas->getList();
            $this->success('Reservación cancelada.');
        });
    }

    public function render(): View
    {
        return view('livewire.mis-reservas.list-mis-reservas');
    }
}
