<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubSpaces extends ClubPage
{
    #[Locked]
    public array $spaces = [];

    public function mount(): void
    {
        $this->initializeSession();
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->run(function (): void {
            $this->spaces = $this->api->data('spaces/common');
        });
    }

    public function render(): View
    {
        $splitAt = (int) ceil(count($this->spaces) / 2);

        return view('livewire.club-spaces', ['columns' => [
            array_slice($this->spaces, 0, $splitAt),
            array_slice($this->spaces, $splitAt),
        ]]);
    }
}
