<?php

namespace App\Livewire\MisEventos;

use App\Exceptions\ClubException;
use App\Livewire\Compartido\ClubPage;
use App\Services\EventoService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class Calificar extends ClubPage
{
    #[Locked]
    public int $recordId = 0;

    #[Locked]
    public array $event = [];

    public int $rating = 0;

    public string $comments = '';

    public function mount(int $id, EventoService $events): void
    {
        $this->initializeSession();
        $this->recordId = $id;
        $this->run(function () use ($events): void {
            $this->eligible($events);
            $this->event = $events->detail($this->recordId);
        });
    }

    public function save(EventoService $events): void
    {
        $this->run(function () use ($events): void {
            $this->eligible($events);
            $this->validate([
                'rating' => ['required', 'integer', 'between:1,5'],
                'comments' => ['nullable', 'string', 'max:5000'],
            ]);
            $events->rate($this->recordId, $this->rating, $this->comments);
            session()->flash('club_success', 'Gracias por calificar el evento.');
            $this->redirectRoute('club.events.mine', absolute: false, navigate: true);
        });
    }

    private function eligible(EventoService $events): void
    {
        $event = $events->mine($this->recordId);
        if ((int) $event['status'] !== 5 || ($event['calificacion'] ?? null) !== null) {
            throw new ClubException('Este evento no está pendiente de calificación.');
        }
    }

    public function render(): View
    {
        return view('livewire.mis-eventos.calificar');
    }
}
