<?php

namespace App\Livewire\Wallets;

use App\Exceptions\ClubException;
use App\Livewire\Compartido\ClubPage;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class Qr extends ClubPage
{
    #[Locked]
    public array $card = [];

    public function mount(): void
    {
        $this->initializeSession();
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->card = [];
        $this->run(function (): void {
            $this->clubSession->token();
            if ($this->clubSession->qrToken('wallet') === null) {
                throw new ClubException('Vuelve a iniciar sesión para cargar tu código QR.');
            }
            $this->card = $this->clubSession->qrIdentity() + ['name' => '', 'email' => ''];
        });
    }

    public function render(): View
    {
        return view('livewire.wallets.qr');
    }
}
