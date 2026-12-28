<?php

namespace App\Livewire\MisEventos;

use App\Livewire\Compartido\ClubPage;
use App\Services\EventoService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class Qr extends ClubPage
{
    #[Locked]
    public int $recordId = 0;

    #[Locked]
    public array $card = [];

    public function mount(int $id, EventoService $events): void
    {
        $this->initializeSession();
        $this->recordId = $id;
        $this->loadQr($events);
    }

    public function refreshData(EventoService $events): void
    {
        $this->loadQr($events, true);
    }

    private function loadQr(EventoService $events, bool $force = false): void
    {
        $this->card = [];
        $this->run(function () use ($events, $force): void {
            $this->card = $events->accessQr($this->recordId, $force);
        });
    }

    public function render(): View
    {
        return view('livewire.mis-eventos.qr');
    }
}
