<?php

namespace App\Livewire;

use App\Services\ClubReservations;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubPrivateSpaces extends ClubPage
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

    public function mount(): void
    {
        $this->initializeSession();
        $this->resultsPage = request()->routeIs('club.spaces.available');
        $search = session('club.private_search', []);
        $this->date = $search['date'] ?? '';
        $this->start = $search['start'] ?? '';
        $this->end = $search['end'] ?? '';
        if ($this->resultsPage && $search !== []) {
            $this->search();
        }
    }

    public function search(): void
    {
        $this->spaces = [];
        $this->searched = false;
        $this->run(function (): void {
            $parameters = app(ClubReservations::class)->interval($this->date, $this->start, $this->end);
            $this->spaces = $this->api->data('spaces/private', $parameters);
            session()->put('club.private_search', [
                'date' => $this->date, 'start' => $this->start, 'end' => $this->end,
            ]);
            $this->searched = true;
            if (! $this->resultsPage && $this->spaces !== []) {
                $this->redirectRoute('club.spaces.available', absolute: false, navigate: true);
            }
        });
    }

    public function refreshData(): void
    {
        if ($this->searched || $this->resultsPage) {
            $this->search();
        }
    }

    public function render(): View
    {
        return view('livewire.club-private-spaces');
    }
}
