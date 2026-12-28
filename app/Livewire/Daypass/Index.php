<?php

namespace App\Livewire\Daypass;

use App\Exceptions\ClubException;
use App\Livewire\Compartido\ClubPage;
use App\Services\DaypassService;
use App\Services\ReservaService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class Index extends ClubPage
{
    #[Locked]
    public array $partner = [];

    #[Locked]
    public array $reservations = [];

    #[Locked]
    public array $registers = [];

    #[Locked]
    public array $categories = [];

    public string $reservation = '';

    public string $register_name = '';

    public string $register_category = '';

    public string $name = '';

    public string $phone_number = '';

    public string $email = '';

    public function mount(DaypassService $daypass, ReservaService $reservas): void
    {
        $this->initializeSession();
        $this->refreshData($daypass, $reservas);
    }

    public function refreshData(DaypassService $daypass, ReservaService $reservas): void
    {
        $this->run(function () use ($daypass, $reservas): void {
            $this->eligible($daypass);
            $this->reservations = array_values(array_filter($reservas->getList(),
                fn (array $item): bool => (int) $item['status'] === 1 && (int) ($item['available'] ?? 0) > 0));
            $this->registers = $daypass->registers();
            $this->categories = $daypass->categories();
        });
    }

    public function save(DaypassService $daypass, ReservaService $reservas): void
    {
        $this->run(function () use ($daypass, $reservas): void {
            $this->eligible($daypass);
            $this->validate([
                'reservation' => ['required', 'integer', 'min:1'],
                'register_name' => ['nullable', 'string', 'max:500'],
                'register_category' => ['nullable', 'integer'],
                'name' => ['required_without:register_name', 'nullable', 'string', 'max:255'],
                'phone_number' => ['required_without:register_name', 'nullable', 'string', 'max:30', 'regex:/^[+0-9 ()-]+$/'],
                'email' => ['required_without:register_name', 'nullable', 'email', 'max:255'],
            ]);
            $reservation = $reservas->mine((int) $this->reservation);
            if ((int) $reservation['status'] !== 1 || (int) ($reservation['available'] ?? 0) < 1) {
                throw new ClubException('Debes contar con una reservación confirmada con invitados disponibles.');
            }
            if ($this->register_name !== '') {
                $known = collect($daypass->registers())->contains(
                    fn (array $item): bool => ($item['name'].' ('.$item['email'].')') === $this->register_name);
                if (! $known) {
                    throw new ClubException('Selecciona un invitado del buscador o captura sus datos completos.');
                }
            }
            $categories = $daypass->categories();
            if ($categories !== [] && ! collect($categories)->contains(fn (array $item): bool => (string) $item['id'] === $this->register_category)) {
                throw new ClubException('Selecciona un tipo de invitado válido.');
            }
            $daypass->register([
                'reservation' => $this->reservation,
                'register_name' => $this->register_name,
                'register_category' => $this->register_category,
                'name' => $this->name, 'phone_number' => $this->phone_number, 'email' => $this->email,
            ]);
            session()->flash('club_success', 'Se ha enviado el Daypass.');
            $this->redirectRoute('home', absolute: false, navigate: true);
        });
    }

    private function eligible(DaypassService $daypass): void
    {
        if (! $this->clubSession->isDaypass()) {
            throw new ClubException('Esta función requiere una cuenta Daypass.');
        }
        $this->partner = $daypass->profile();
        if (! ($this->partner['canGenerate'] ?? false)) {
            throw new ClubException('No tienes Daypass disponibles para enviar.');
        }
    }

    public function render(): View
    {
        return view('livewire.daypass.index');
    }
}
