<?php

namespace App\Livewire\Reservas;

use App\Livewire\Compartido\ClubPage;
use App\Services\EspacioService;
use App\Services\ReservaService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ListReservasPrivadas extends ClubPage
{
    public string $date = '';

    public string $start = '';

    public string $end = '';

    #[Locked]
    public array $spaces = [];

    #[Locked]
    public bool $searched = false;

    #[Locked]
    public bool $resultsPage = false;

    public function mount(ReservaService $reservas, EspacioService $spaces): void
    {
        $this->initializeSession();
        $this->resultsPage = request()->routeIs('club.spaces.available');
        $search = session('club.private_search', []);
        $this->date = $search['date'] ?? '';
        $this->start = $search['start'] ?? '';
        $this->end = $search['end'] ?? '';
        if ($this->resultsPage && $search !== []) {
            $this->search($reservas, $spaces);
        }
    }

    public function search(ReservaService $reservas, EspacioService $spaces): void
    {
        $this->spaces = [];
        $this->searched = false;
        $this->run(function () use ($reservas, $spaces): void {
            $parameters = $reservas->interval($this->date, $this->start, $this->end);
            $this->spaces = $spaces->available($parameters);
            session()->put('club.private_search', [
                'date' => $this->date, 'start' => $this->start, 'end' => $this->end,
            ]);
            $this->searched = true;
            if (! $this->resultsPage && $this->spaces !== []) {
                $this->redirectRoute('club.spaces.available', absolute: false, navigate: true);
            }
        });
    }

    public function refreshData(ReservaService $reservas, EspacioService $spaces): void
    {
        if ($this->searched || $this->resultsPage) {
            $this->search($reservas, $spaces);
        }
    }

    public function render(): View
    {
        return view('livewire.reservas.list-reservas-privadas');
    }
}
