<?php

namespace App\Livewire;

use App\Services\DaypassService;

use App\Services\PerfilService;

use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubHome extends ClubPage
{
    #[Locked]
    public array $partner = [];

    public function mount(): void
    {
        $this->initializeSession();
        $this->run(function (): void {
            $this->clubSession->token();
            $this->partner = $this->clubSession->profile();
        });
    }

    public function refreshData(PerfilService $profile, DaypassService $daypass): void
    {
        $this->run(function () use ($profile, $daypass): void {
            $this->partner = ($this->clubSession->isDaypass() ? $daypass->profile() : $profile->profile());
            $this->clubSession->qrToken('profile', $this->partner);
            $this->partner = $this->clubSession->profile($this->partner);
        });
    }

    public function render(): View
    {
        return view('livewire.club-home', ['daypass' => $this->clubSession->isDaypass()]);
    }
}
