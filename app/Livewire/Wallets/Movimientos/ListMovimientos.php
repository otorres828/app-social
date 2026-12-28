<?php

namespace App\Livewire\Wallets\Movimientos;

use App\Livewire\Compartido\ClubPage;
use App\Services\WalletService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ListMovimientos extends ClubPage
{
    #[Locked]
    public array $wallet = [];

    #[Locked]
    public array $card = [];

    public function mount(WalletService $wallet): void
    {
        $this->initializeSession();
        $this->refreshData($wallet);
    }

    public function refreshData(WalletService $wallet): void
    {
        $this->run(function () use ($wallet): void {
            $this->wallet = $wallet->detail();
            $this->card = $this->clubSession->qrIdentity();
        });
    }

    public function render(): View
    {
        $value = $this->wallet['available'] ?? '—';
        $balance = is_scalar($value) ? (string) $value : '—';
        $cents = null;
        if (preg_match('/\A([+-]?[0-9][0-9,]*)<sup>([0-9]{2})<\/sup>\z/', $balance, $matches) === 1) {
            $balance = $matches[1];
            $cents = $matches[2];
        }

        return view('livewire.wallets.movimientos.list-movimientos', compact('balance', 'cents'));
    }
}
