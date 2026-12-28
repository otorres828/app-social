<?php

namespace App\Livewire\Autenticacion;

use App\Livewire\Compartido\ClubPage;
use App\Services\PerfilService;
use Illuminate\View\View;

class Contrasena extends ClubPage
{
    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->initializeSession();
    }

    public function save(PerfilService $profile): void
    {
        $this->validate([
            'password' => ['required', 'string', 'confirmed', 'max:255'],
        ]);
        try {
            $this->run(function () use ($profile): void {
                $profile->changePassword($this->password, $this->password_confirmation);
                $this->redirect($this->clubSession->intendedDestination(), navigate: true);
            });
        } finally {
            $this->reset('password', 'password_confirmation');
        }
    }

    public function render(): View
    {
        return view('livewire.autenticacion.contrasena');
    }
}
