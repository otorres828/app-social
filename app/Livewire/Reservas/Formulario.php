<?php

namespace App\Livewire\Reservas;

use App\Exceptions\ClubException;
use App\Livewire\Compartido\ClubPage;
use App\Services\EspacioService;
use App\Services\ReservaService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class Formulario extends ClubPage
{
    #[Locked]
    public int $recordId = 0;

    #[Locked]
    public bool $editing = false;

    #[Locked]
    public bool $privateSpace = false;

    #[Locked]
    public array $space = [];

    #[Locked]
    public array $reservation = [];

    #[Locked]
    public ?int $createdId = null;

    public int $guests = 0;

    public string $date = '';

    public string $start = '';

    public string $end = '';

    public function mount(int $id, ReservaService $reservas, EspacioService $spaces, string $mode = 'common'): void
    {
        abort_unless(in_array($mode, ['common', 'private', 'edit'], true), 404);
        $this->initializeSession();
        $this->recordId = $id;
        $this->editing = $mode === 'edit';
        $this->privateSpace = $mode === 'private';
        $this->run(function () use ($reservas, $spaces): void {
            if ($this->editing) {
                $this->reservation = $reservas->mine($this->recordId);
                $this->privateSpace = (bool) ($this->reservation['private'] ?? false);
                $this->guests = max(0, (int) $this->reservation['guests'] - 1);
                $this->date = $this->reservation['date_original'] ?? '';
                $spaceId = (int) $this->reservation['space_id'];
            } else {
                $spaceId = $this->recordId;
                if ($this->privateSpace) {
                    $search = session('club.private_search', []);
                    if ($search === []) {
                        throw new ClubException('Selecciona primero el día y horario de tu reservación privada.');
                    }
                    $this->date = $search['date'];
                    $this->start = $search['start'];
                    $this->end = $search['end'];
                }
            }
            $this->space = $spaces->detail($spaceId, ttl: 3600);
        });
    }

    public function save(ReservaService $reservas, EspacioService $spaces): void
    {
        $this->run(function () use ($reservas, $spaces): void {
            if ($this->createdId !== null) {
                throw new ClubException('Ya se creó tu reservación. Confírmala o cancélala.');
            }
            $reservation = $this->editing ? $reservas->mine($this->recordId) : null;
            if ($reservation !== null && (int) $reservation['status'] !== 1) {
                throw new ClubException('Solo puedes editar una reservación confirmada vigente.');
            }
            $spaceId = $reservation !== null ? (int) $reservation['space_id'] : $this->recordId;
            $space = $spaces->detail($spaceId);
            $capacity = (int) ($space['capacity'] ?? 0);
            if ($capacity < 1) {
                throw new ClubException('El espacio no tiene capacidad disponible.');
            }
            $this->validate(['guests' => ['required', 'integer', 'min:0', 'max:'.($capacity - 1)]]);
            $parameters = ['space_id' => $spaceId, 'guests' => $this->guests];
            if ($this->editing) {
                $parameters['reservation_id'] = $this->recordId;
            } else {
                if ($this->privateSpace) {
                    $search = session('club.private_search', []);
                    if ($search === []) {
                        throw new ClubException('Vuelve a buscar disponibilidad.');
                    }
                    $interval = $reservas->interval($search['date'], $search['start'], $search['end']);
                    $available = collect($spaces->available($interval))->contains(fn (array $item): bool => (int) $item['id'] === $spaceId);
                    if (! $available) {
                        throw new ClubException('El salón ya no está disponible en ese horario.');
                    }
                } else {
                    $interval = $reservas->interval($this->date, $this->start, $this->end);
                }
                $parameters += $interval;
            }
            $response = ($this->editing ? $reservas->update($parameters) : $reservas->reserve($parameters));
            if ($this->editing) {
                session()->flash('club_success', 'Reservación actualizada.');
                $this->redirectRoute('club.reservations', absolute: false, navigate: true);
            } elseif (isset($response['id']) && filter_var($response['id'], FILTER_VALIDATE_INT) !== false) {
                $this->createdId = (int) $response['id'];
                $this->success('Tu reservación se ha realizado.');
            } else {
                session()->flash('club_success', 'Consulta el estado de tu reservación antes de repetir la operación.');
                $this->redirectRoute('club.reservations', absolute: false, navigate: true);
            }
        });
    }

    public function cancelCreated(ReservaService $reservas): void
    {
        $this->run(function () use ($reservas): void {
            if ($this->createdId === null) {
                throw new ClubException('No hay una reservación pendiente.');
            }
            $reservas->cancel($this->createdId);
            $this->createdId = null;
            $this->redirectRoute('club.spaces', absolute: false, navigate: true);
        });
    }

    public function render(): View
    {
        return view('livewire.reservas.formulario');
    }
}
