<?php

namespace App\Livewire\Reservas;

use App\Exceptions\ClubException;
use App\Livewire\ClubPage;
use App\Services\ClubQrCache;
use App\Services\ClubReservations;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

class Qr extends ClubPage
{
    #[Locked]
    public int $recordId = 0;

    #[Locked]
    public array $card = [];

    public function mount(int $id): void
    {
        $this->initializeSession();
        $this->recordId = $id;
        $this->loadQr();
    }

    public function refreshData(): void
    {
        $this->loadQr(true);
    }

    private function loadQr(bool $force = false): void
    {
        $this->card = [];
        $this->run(function () use ($force): void {
            $loaded = app(ClubReservations::class)->loadedQr($this->recordId, $force);
            if ($loaded !== null) {
                $this->card = $loaded;

                return;
            }
            $this->card = app(ClubQrCache::class)->remember('reservation', $this->recordId, function (): array {
                $reservation = app(ClubReservations::class)->mine($this->recordId);
                if (in_array((int) $reservation['status'], [3, 6, 7, 11], true)) {
                    throw new ClubException('Esta reservación ya no permite acceso.');
                }
                if (array_key_exists('qr', $reservation)) {
                    return app(ClubReservations::class)->loadedQr($this->recordId) ?? [];
                }

                return $this->api->data('reservation/qr', ['id' => $this->recordId]);
            }, $force);
        });
    }

    public function render(): View
    {
        return view('livewire.reservas.qr');
    }
}
