<?php

namespace App\Livewire\MisEventos;

use App\Livewire\Compartido\ClubPage;
use App\Services\EventoService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class ListMisEventos extends ClubPage
{
    #[Locked]
    public array $events = [];

    public function mount(EventoService $events): void
    {
        $this->initializeSession();
        $this->refreshData($events);
    }

    public function refreshData(EventoService $events): void
    {
        $this->run(function () use ($events): void {
            $this->events = $events->getList();
        });
    }

    public function confirm(int $id, EventoService $events): void
    {
        $this->run(function () use ($id, $events): void {
            $events->confirm($id);
            $this->events = $events->getList();
            $this->success('Se ha confirmado tu asistencia al evento. Recuerda llevar a tus invitados.');
        });
    }

    public function cancel(int $id, EventoService $events): void
    {
        $this->run(function () use ($id, $events): void {
            $events->cancel($id);
            $this->events = $events->getList();
            $this->success('Se ha cancelado tu asistencia y el acceso de tus invitados.');
        });
    }

    public function render(): View
    {
        return view('livewire.mis-eventos.list-mis-eventos');
    }
}
