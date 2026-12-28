<?php

namespace App\Livewire\Eventos;

use App\Livewire\Compartido\ClubPage;
use App\Services\EventoService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ListEventos extends ClubPage
{
    #[Locked]
    public array $events = [];

    public function mount(EventoService $events): void
    {
        $this->initializeSession();
        $this->refreshData($events);
    }

    public function refreshData(EventoService $events): void
    {
        $this->run(function () use ($events): void {
            $this->events = $events->upcoming();
        });
    }

    public function render(): View
    {
        return view('livewire.eventos.list-eventos');
    }
}
