<?php

namespace App\Livewire\Reservas;

use App\Livewire\Compartido\ClubPage;
use App\Services\EspacioService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ListReservas extends ClubPage
{
    #[Locked]
    public array $spaces = [];

    public function mount(EspacioService $spaces): void
    {
        $this->initializeSession();
        $this->refreshData($spaces);
    }

    public function refreshData(EspacioService $spaces): void
    {
        $this->run(function () use ($spaces): void {
            $this->spaces = $spaces->common(ttl: 3600);
        });
    }

    public function render(): View
    {
        $splitAt = (int) ceil(count($this->spaces) / 2);

        return view('livewire.reservas.list-reservas', ['columns' => [
            array_slice($this->spaces, 0, $splitAt),
            array_slice($this->spaces, $splitAt),
        ]]);
    }
}
