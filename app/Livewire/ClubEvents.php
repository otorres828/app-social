<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubEvents extends ClubPage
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
            $this->events = $this->api->data('events/upcoming');
        });
    }

    public function render(): View
    {
        return view('livewire.club-events');
    }
}
