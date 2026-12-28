<?php

namespace App\Livewire\MisReservas;

use App\Livewire\Compartido\ClubPage;
use App\Services\ReservaService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class Qr extends ClubPage
{
    #[Locked]
    public int $recordId = 0;

    #[Locked]
    public array $card = [];

    public function mount(int $id, ReservaService $reservas): void
    {
        $this->initializeSession();
        $this->recordId = $id;
        $this->loadQr($reservas);
    }

    public function refreshData(ReservaService $reservas): void
    {
        $this->loadQr($reservas, true);
    }

    private function loadQr(ReservaService $reservas, bool $force = false): void
    {
        $this->card = [];
        $this->run(function () use ($reservas, $force): void {
            $this->card = $reservas->accessQr($this->recordId, $force);
        });
    }

    public function render(): View
    {
        return view('livewire.mis-reservas.qr');
    }
}
