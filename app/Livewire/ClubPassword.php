<?php

namespace App\Livewire;

use Illuminate\View\View;

class ClubPassword extends ClubPage
{
    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->initializeSession();
    }

    public function save(): void
    {
        $this->validate([
            'password' => ['required', 'string', 'confirmed', 'max:255'],
        ]);
        try {
            $this->run(function (): void {
                $this->api->changePassword($this->password, $this->password_confirmation);
                $this->redirect($this->clubSession->intendedDestination(), navigate: true);
            });
        } finally {
            $this->reset('password', 'password_confirmation');
        }
    }

    public function render(): View
    {
        return view('livewire.club-password');
    }
}
