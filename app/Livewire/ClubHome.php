<?php

namespace App\Livewire;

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

    public function refreshData(): void
    {
        $this->run(function (): void {
            $this->partner = $this->api->data($this->clubSession->isDaypass() ? 'partner/daypass' : 'partner/profile');
            $this->clubSession->qrToken('profile', $this->partner);
            $this->partner = $this->clubSession->profile($this->partner);
        });
    }

    public function render(): View
    {
        return view('livewire.club-home', ['daypass' => $this->clubSession->isDaypass()]);
    }
}
