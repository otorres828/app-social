<?php

namespace App\Livewire;

use Illuminate\View\View;

class ClubRegulation extends ClubPage
{
    public function mount(): void
    {
        $this->initializeSession();
    }

    public function render(): View
    {
        return view('livewire.club-regulation', ['daypass' => $this->clubSession->isDaypass()]);
    }
}
