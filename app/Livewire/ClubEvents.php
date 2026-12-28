<?php

namespace App\Livewire;

use App\Services\EventoService;

use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubEvents extends ClubPage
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
        return view('livewire.club-events');
    }
}
