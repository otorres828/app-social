<?php

namespace App\Livewire\Eventos;

use App\Exceptions\ClubException;
use App\Livewire\Compartido\ClubPage;
use App\Services\EventoService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class Detalle extends ClubPage
{
    #[Locked]
    public int $recordId = 0;

    #[Locked]
    public array $event = [];

    #[Locked]
    public ?bool $confirmed = null;

    public int $guests = 0;

    public function mount(int $id, EventoService $events): void
    {
        $this->initializeSession();
        $this->recordId = $id;
        $this->refreshData($events);
    }

    public function refreshData(EventoService $events): void
    {
        $this->run(function () use ($events): void {
            $this->event = $events->detail($this->recordId);
        });
    }

    public function reserve(EventoService $events): void
    {
        $this->run(function () use ($events): void {
            if ($this->confirmed !== null) {
                throw new ClubException('Resuelve la confirmación pendiente antes de volver a reservar.');
            }
            $event = $events->detail($this->recordId);
            if (($event['past'] ?? false) || ($event['agotado'] ?? false)
                || in_array((int) ($event['status'] ?? 0), [1, 3, 4, 5], true)) {
                throw new ClubException('Este evento ya no permite una nueva reservación.');
            }
            $this->validate(['guests' => ['required', 'integer', 'min:0', 'max:'.(int) ($event['maximo_acompanantes'] ?? 0)]]);
            $response = $events->reserve($this->recordId, $this->guests);
            if (! array_key_exists('confirmado', $response)) {
                throw new ClubException('Revisa Mis eventos para consultar el estado de tu reservación antes de repetirla.');
            }
            $this->confirmed = (bool) $response['confirmado'];
        });
    }

    public function confirm(EventoService $events): void
    {
        $this->run(function () use ($events): void {
            if ($this->confirmed === null) {
                throw new ClubException('Primero reserva tu lugar en el evento.');
            }
            if ($this->confirmed) {
                $events->confirmPending($this->recordId);
            }
            $this->confirmed = null;
            $this->redirectRoute('club.events.mine', absolute: false, navigate: true);
        });
    }

    public function discard(EventoService $events): void
    {
        $this->run(function () use ($events): void {
            if ($this->confirmed === null) {
                throw new ClubException('No hay una reservación pendiente de confirmación.');
            }
            $events->discard($this->recordId);
            $this->confirmed = null;
            $this->redirectRoute('club.events', absolute: false, navigate: true);
        });
    }

    public function cancel(EventoService $events): void
    {
        $this->run(function () use ($events): void {
            $events->cancel($this->recordId);
            $this->redirectRoute('club.events.mine', absolute: false, navigate: true);
        });
    }

    public function render(): View
    {
        return view('livewire.eventos.detalle');
    }
}
