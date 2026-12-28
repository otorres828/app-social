<?php

namespace App\Livewire\Perfil;

use App\Livewire\Compartido\ClubPage;
use Illuminate\View\View;

class Reglamento extends ClubPage
{
    public function mount(): void
    {
        $this->initializeSession();
    }

    public function render(): View
    {
        return view('livewire.perfil.reglamento', ['daypass' => $this->clubSession->isDaypass()]);
    }
}
