<?php

namespace App\Services;

use App\Exceptions\ClubException;
use Illuminate\Support\Facades\Validator;

class ReservaService
{
    public function __construct(
        private ClubHttpClient $http,
        private ClubOfflineStore $store,
        private ClubSession $session,
        private ClubQrCache $qrCache,
    ) {}

    public function getList(): array
    {
        return $this->store->remember('reservation/list', function (): array {
            $records = $this->http->data('reservation/list');
            $allowedIds = [];
            foreach ($records as &$record) {
                $status = (int) ($record['status'] ?? -1);
                if ($status !== -1 && ! in_array($status, [3, 6, 7, 11], true)) {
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
            $this->session->reconcileQrAccess('reservation', $allowedIds);

            return $records;
        });
    }

    public function mine(int $id): array
    {
        foreach ($this->getList() as $reservation) {
            if ((int) ($reservation['id'] ?? 0) === $id) {
                return $reservation;
            }
        }
        throw new ClubException('No encontramos esta reservación en tu cuenta.');
    }

    /** @return array<string, mixed>|null */
    private function loadedQr(int $id, bool $refresh = false): ?array
    {
        $this->session->token();
        $saved = $this->store->get($this->store->responseKey('reservation/list'));
        $reservation = collect($saved['data'] ?? [])->firstWhere('id', $id);
        if (! is_array($reservation) || ! array_key_exists('qr', $reservation)) {
            return null;
        }
        if ($refresh) {
            $saved = ['data' => $this->getList()];
            $reservation = collect($saved['data'] ?? [])->firstWhere('id', $id);
        }
        if (! is_array($reservation)) {
            throw new ClubException('No encontramos esta reservación en tu cuenta.');
        }
        if (in_array((int) ($reservation['status'] ?? -1), [-1, 3, 6, 7, 11], true)) {
            throw new ClubException('Esta reservación ya no permite acceso.');
        }
        if (! array_key_exists('qr', $reservation)) {
            return null;
        }

        return $this->qrCache->fromRecord($reservation);
    }

    /** @return array<int, string> */
    public function cachedQrPaths(): array
    {
        $saved = $this->store->get($this->store->responseKey('reservation/list'));
        $paths = [];
        foreach ($saved['data'] ?? [] as $reservation) {
            $qr = $reservation['qr'] ?? null;
            if ((int) ($reservation['id'] ?? 0) > 0
                && ! in_array((int) ($reservation['status'] ?? -1), [-1, 3, 6, 7, 11], true)
                && $this->qrCache->isLocal($qr)) {
                $paths[] = route('club.reservations.qr', ['id' => $reservation['id']], false);
            }
        }

        return $paths;
    }

    /** @return array{start: string, end: string} */
    public function interval(string $date, string $start, string $end): array
    {
        Validator::make(compact('date', 'start', 'end'), [
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i', 'regex:/^(?:[01]\\d|2[0-2]):[0-5]0$|^23:00$/'],
            'end' => ['required', 'date_format:H:i', 'after:start', 'regex:/^(?:[01]\\d|2[0-2]):[0-5]0$|^23:00$/'],
        ], [
            'end.after' => 'La hora final debe ser posterior a la inicial.',
            'start.regex' => 'Selecciona un horario entre 00:00 y 23:00 en intervalos de diez minutos.',
            'end.regex' => 'Selecciona un horario entre 00:00 y 23:00 en intervalos de diez minutos.',
        ])->validate();

        return ['start' => $date.' '.$start, 'end' => $date.' '.$end];
    }

    public function cancel(int $id): void
    {
        $this->http->requireConnection();
        $reservation = $this->mine($id);
        if (in_array((int) $reservation['status'], [3, 6, 7, 11], true)) {
            throw new ClubException('Esta reservación ya no puede cancelarse.');
        }
        $this->write('PUT', ['id' => $id], $id, 'reservation/cancel');
    }

    public function reserve(array $parameters): array
    {
        return $this->write('POST', $parameters, 0, 'reservation/reserve');
    }

    public function update(array $parameters): array
    {
        return $this->write('PUT', $parameters, (int) $parameters['reservation_id'], 'reservation/reserve');
    }

    private function write(string $method, array $parameters, int $id, string $endpoint): array
    {
        $response = $this->http->request($method, $endpoint, $parameters);
        $this->store->forgetRecord('reservation/list', 'id', $id, 'reservation');
        $this->session->invalidateData();

        return $response;
    }

    public function accessQr(int $id, bool $force = false): array
    {
        $loaded = $this->loadedQr($id, $force);
        if ($loaded !== null) {
            return $loaded;
        }

        return $this->qrCache->remember('reservation', $id, function () use ($id): array {
            $record = $this->mine($id);
            if (in_array((int) $record['status'], [3, 6, 7, 11], true)) {
                throw new ClubException('Esta reservación ya no permite acceso.');
            }
            if (array_key_exists('qr', $record)) {
                return $this->loadedQr($id) ?? [];
            }

            return $this->http->data('reservation/qr', ['id' => $id]);
        }, $force);
    }
}
