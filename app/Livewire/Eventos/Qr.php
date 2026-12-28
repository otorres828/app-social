<?php

namespace App\Livewire\Eventos;

use App\Exceptions\ClubException;
use App\Livewire\ClubPage;
use App\Services\ClubQrCache;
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
            $this->card = app(ClubQrCache::class)->remember('event', $this->recordId, function (): array {
                $inscription = collect($this->api->data('events/my-list'))->firstWhere('id', $this->recordId);
                if (! $inscription || (int) $inscription['status'] !== 4) {
                    throw new ClubException('Necesitas una inscripción confirmada para acceder.');
                }

                return $this->api->data('events/qr', ['id' => $this->recordId]);
            }, $force);
        });
    }

    public function render(): View
    {
        return view('livewire.eventos.qr');
    }
}
