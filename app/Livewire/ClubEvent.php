<?php

namespace App\Livewire;

use App\Exceptions\ClubException;
use App\Services\ClubEvents;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ClubEvent extends ClubPage
{
    #[Locked]
    public int $recordId = 0;

    #[Locked]
    public array $event = [];

    #[Locked]
    public ?bool $confirmed = null;

    public int $guests = 0;

    public function mount(int $id): void
    {
        $this->initializeSession();
        $this->recordId = $id;
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->run(function (): void {
            $this->event = $this->api->data('events/detail/'.$this->recordId);
        });
    }

    public function reserve(): void
    {
        $this->run(function (): void {
            if ($this->confirmed !== null) {
                throw new ClubException('Resuelve la confirmación pendiente antes de volver a reservar.');
            }
            $event = $this->api->data('events/detail/'.$this->recordId);
            if (($event['past'] ?? false) || ($event['agotado'] ?? false)
                || in_array((int) ($event['status'] ?? 0), [1, 3, 4, 5], true)) {
                throw new ClubException('Este evento ya no permite una nueva reservación.');
            }
            $this->validate(['guests' => ['required', 'integer', 'min:0', 'max:'.(int) ($event['maximo_acompanantes'] ?? 0)]]);
            $response = $this->api->mutate('POST', 'events/reserve', [
                'id' => $this->recordId, 'participantes' => $this->guests,
            ]);
            if (! array_key_exists('confirmado', $response)) {
                throw new ClubException('Revisa Mis eventos para consultar el estado de tu reservación antes de repetirla.');
            }
            $this->confirmed = (bool) $response['confirmado'];
        });
    }

    public function confirm(): void
    {
        $this->run(function (): void {
            if ($this->confirmed === null) {
                throw new ClubException('Primero reserva tu lugar en el evento.');
            }
            if ($this->confirmed) {
                app(ClubEvents::class)->confirm($this->recordId);
            }
            $this->confirmed = null;
            $this->redirectRoute('club.events.mine', absolute: false, navigate: true);
        });
    }

    public function discard(): void
    {
        $this->run(function (): void {
            if ($this->confirmed === null) {
                throw new ClubException('No hay una reservación pendiente de confirmación.');
            }
            $this->api->mutate('DELETE', 'events/delete', ['id' => $this->recordId]);
            $this->confirmed = null;
            $this->redirectRoute('club.events', absolute: false, navigate: true);
        });
    }

    public function cancel(): void
    {
        $this->run(function (): void {
            app(ClubEvents::class)->cancel($this->recordId);
            $this->redirectRoute('club.events.mine', absolute: false, navigate: true);
        });
    }

    public function render(): View
    {
        return view('livewire.club-event');
    }
}
