<?php

namespace App\Services;

use App\Exceptions\ClubException;
use App\Exceptions\ClubOfflineException;
use App\Support\ClubMedia;
use App\Support\ClubQrCode;

class ClubEvents
{
    public function __construct(private ClubApi $api) {}

    public function mine(int $eventId): array
    {
        foreach ($this->api->data('events/my-list') as $event) {
            if ((int) ($event['evento_id'] ?? 0) === $eventId) {
                return $event;
            }
        }
        throw new ClubException('No encontramos este evento entre tus inscripciones.');
    }

    public function confirm(int $eventId): void
    {
        $event = $this->mine($eventId);
        if ((int) $event['status'] !== 1 || ! ($event['confirmado'] ?? false)) {
            throw new ClubException('Esta inscripción todavía no puede confirmarse.');
        }
        $this->api->mutate('PUT', 'events/confirm', ['id' => $eventId]);
    }

    /** @return array<string, mixed>|null */
    public function loadedQr(int $inscriptionId, bool $refresh = false): ?array
    {
        app(ClubSession::class)->token();
        $offline = app(ClubOfflineStore::class);
        $saved = $offline->get($offline->responseKey('events/my-list'));
        $inscription = collect($saved['data'] ?? [])->firstWhere('id', $inscriptionId);
        if (! is_array($inscription) || ! array_key_exists('qr', $inscription)) {
            return null;
        }
        if ($refresh) {
            $saved = $this->api->get('events/my-list');
            $inscription = collect($saved['data'] ?? [])->firstWhere('id', $inscriptionId);
        }
        if (! is_array($inscription) || (int) ($inscription['status'] ?? -1) !== 4) {
            throw new ClubException('Necesitas una inscripción confirmada para acceder.');
        }
        if (! array_key_exists('qr', $inscription)) {
            return null;
        }
        $qr = $inscription['qr'];
        $url = ClubMedia::url($qr);
        if (! ClubQrCode::isCode($qr) && $url === null) {
            throw new ClubException('No pudimos obtener un código QR válido. Intenta actualizar nuevamente.');
        }
        if ($offline->offline() && $url !== null && ! str_starts_with($url, 'data:')) {
            throw new ClubOfflineException('Sin conexión. La imagen de este QR todavía no está guardada. Conéctate para cargarla.');
        }

        return array_replace(app(ClubSession::class)->qrIdentity(),
            array_intersect_key($inscription, array_flip(['name', 'email'])), ['qr' => $url ?? (string) $qr]);
    }

    /** @return array<int, string> */
    public function cachedQrPaths(): array
    {
        $offline = app(ClubOfflineStore::class);
        $saved = $offline->get($offline->responseKey('events/my-list'));
        $paths = [];
        foreach ($saved['data'] ?? [] as $inscription) {
            $qr = $inscription['qr'] ?? null;
            if ((int) ($inscription['id'] ?? 0) > 0 && (int) ($inscription['status'] ?? -1) === 4
                && (ClubQrCode::isCode($qr) || (is_string($qr) && str_starts_with($qr, 'data:') && ClubMedia::url($qr) !== null))) {
                $paths[] = route('club.events.qr', ['id' => $inscription['id']], false);
            }
        }

        return $paths;
    }

    public function cancel(int $eventId): void
    {
        $event = $this->mine($eventId);
        if (! in_array((int) $event['status'], [1, 4], true)) {
            throw new ClubException('Esta inscripción ya no puede cancelarse.');
        }
        $this->api->mutate('PUT', 'events/cancel', ['id' => $eventId]);
    }
}
