<?php

namespace App\Services;

use App\Exceptions\ClubException;
use App\Exceptions\ClubOfflineException;
use App\Support\ClubMedia;
use App\Support\ClubQrCode;

class EventoService
{
    public function __construct(
        private ClubHttpClient $http,
        private ClubReadCache $cache,
        private ClubOfflineStore $store,
        private ClubSession $session,
        private ClubQrCache $qrCache,
    ) {}

    public function all(): array
    {
        return $this->cache->remember('events/my-list', function (): array {
            $records = $this->http->data('events/my-list');
            $allowedIds = [];
            foreach ($records as &$record) {
                $status = (int) ($record['status'] ?? -1);
                if ($status === 4) {
                    $allowedIds[] = (int) ($record['id'] ?? 0);
                    if (array_key_exists('qr', $record)) {
                        try {
                            $record['qr'] = $this->qrCache->prepare(['qr' => $record['qr']])['qr'];
                        } catch (ClubException) {
                            $record['qr'] = null;
                        }
                    }
                }
            }
            unset($record);
            $this->session->reconcileQrAccess('event', $allowedIds);

            return $records;
        }, offline: true);
    }

    public function mine(int $eventId): array
    {
        foreach ($this->all() as $event) {
            if ((int) ($event['evento_id'] ?? 0) === $eventId) {
                return $event;
            }
        }
        throw new ClubException('No encontramos este evento entre tus inscripciones.');
    }

    public function confirm(int $eventId): void
    {
        $this->http->requireConnection();
        $event = $this->mine($eventId);
        if ((int) $event['status'] !== 1 || ! ($event['confirmado'] ?? false)) {
            throw new ClubException('Esta inscripción todavía no puede confirmarse.');
        }
        $this->confirmPending($eventId);
    }

    /** @return array<string, mixed>|null */
    public function loadedQr(int $inscriptionId, bool $refresh = false): ?array
    {
        $this->session->token();
        $offline = $this->store;
        $saved = $offline->get($offline->responseKey('events/my-list'));
        $inscription = collect($saved['data'] ?? [])->firstWhere('id', $inscriptionId);
        if (! is_array($inscription) || ! array_key_exists('qr', $inscription)) {
            return null;
        }
        if ($refresh) {
            $saved = ['data' => $this->all()];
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

        return array_replace($this->session->qrIdentity(),
            array_intersect_key($inscription, array_flip(['name', 'email'])), ['qr' => $url ?? (string) $qr]);
    }

    /** @return array<int, string> */
    public function cachedQrPaths(): array
    {
        $offline = $this->store;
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
        $this->http->requireConnection();
        $event = $this->mine($eventId);
        if (! in_array((int) $event['status'], [1, 4], true)) {
            throw new ClubException('Esta inscripción ya no puede cancelarse.');
        }
        $this->write('PUT', 'events/cancel', ['id' => $eventId], textResponse: true);
    }

    public function upcoming(): array
    {
        return $this->cache->remember('events/upcoming', fn (): array => $this->http->data('events/upcoming'), offline: true);
    }

    public function detail(int $id): array
    {
        return $this->http->data('events/detail/'.$id);
    }

    public function reserve(int $id, int $guests): array
    {
        return $this->write('POST', 'events/reserve', ['id' => $id, 'participantes' => $guests]);
    }

    public function confirmPending(int $id): void
    {
        $this->write('PUT', 'events/confirm', ['id' => $id], textResponse: true);
    }

    public function discard(int $id): void
    {
        $this->write('DELETE', 'events/delete', ['id' => $id], textResponse: true);
    }

    public function rate(int $id, int $rating, string $comments): void
    {
        $this->write('PUT', 'events/rate', ['id' => $id, 'calificacion' => $rating, 'comentarios' => $comments]);
    }

    private function write(string $method, string $endpoint, array $parameters, bool $textResponse = false): array
    {
        $response = $this->http->request($method, $endpoint, $parameters, textResponse: $textResponse);
        $this->store->forgetRecord('events/my-list', 'evento_id', (int) $parameters['id'], 'event');
        $this->session->invalidateData();

        return $response;
    }

    public function accessQr(int $id, bool $force = false): array
    {
        $loaded = $this->loadedQr($id, $force);
        if ($loaded !== null) {
            return $loaded;
        }

        return $this->qrCache->remember('event', $id, function () use ($id): array {
            $record = collect($this->all())->firstWhere('id', $id);
            if (! $record || (int) $record['status'] !== 4) {
                throw new ClubException('Necesitas una inscripción confirmada para acceder.');
            }
            if (array_key_exists('qr', $record)) {
                return $this->loadedQr($id) ?? [];
            }

            return $this->http->data('events/qr', ['id' => $id]);
        }, $force);
    }
}
