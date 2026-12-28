<?php

namespace App\Livewire;

use App\Exceptions\ClubException;
use App\Services\ClubEvents;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubRating extends ClubPage
{
    #[Locked]
    public int $recordId = 0;

    #[Locked]
    public array $event = [];

    public int $rating = 0;

    public string $comments = '';

    public function mount(int $id): void
    {
        $this->initializeSession();
        $this->recordId = $id;
        $this->run(function (): void {
            $this->eligible();
            $this->event = $this->api->data('events/detail/'.$this->recordId);
        });
    }

    public function save(): void
    {
        $this->run(function (): void {
            $this->eligible();
            $this->validate([
                'rating' => ['required', 'integer', 'between:1,5'],
                'comments' => ['nullable', 'string', 'max:5000'],
            ]);
            $this->api->mutate('PUT', 'events/rate', [
                'id' => $this->recordId, 'calificacion' => $this->rating, 'comentarios' => $this->comments,
            ]);
            session()->flash('club_success', 'Gracias por calificar el evento.');
            $this->redirectRoute('club.events.mine', absolute: false, navigate: true);
        });
    }

    private function eligible(): void
    {
        $event = app(ClubEvents::class)->mine($this->recordId);
        if ((int) $event['status'] !== 5 || ($event['calificacion'] ?? null) !== null) {
            throw new ClubException('Este evento no está pendiente de calificación.');
        }
    }

    public function render(): View
    {
        return view('livewire.club-rating');
    }
}
