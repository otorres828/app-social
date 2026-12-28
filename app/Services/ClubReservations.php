<?php

namespace App\Services;

use App\Exceptions\ClubException;
use App\Exceptions\ClubOfflineException;
use App\Support\ClubMedia;
use App\Support\ClubQrCode;
use Illuminate\Support\Facades\Validator;

class ClubReservations
{
    public function __construct(private ClubApi $api) {}

    public function mine(int $id): array
    {
        foreach ($this->api->data('reservation/list') as $reservation) {
            if ((int) ($reservation['id'] ?? 0) === $id) {
                return $reservation;
            }
        }
        throw new ClubException('No encontramos esta reservación en tu cuenta.');
    }

    /** @return array<string, mixed>|null */
    public function loadedQr(int $id, bool $refresh = false): ?array
    {
        app(ClubSession::class)->token();
        $offline = app(ClubOfflineStore::class);
        $saved = $offline->get($offline->responseKey('reservation/list'));
        $reservation = collect($saved['data'] ?? [])->firstWhere('id', $id);
        if (! is_array($reservation) || ! array_key_exists('qr', $reservation)) {
            return null;
        }
        if ($refresh) {
            $saved = $this->api->get('reservation/list');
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
        $qr = $reservation['qr'];
        $url = ClubMedia::url($qr);
        if (! ClubQrCode::isCode($qr) && $url === null) {
            throw new ClubException('No pudimos obtener un código QR válido. Intenta actualizar nuevamente.');
        }
        if ($offline->offline() && $url !== null && ! str_starts_with($url, 'data:')) {
            throw new ClubOfflineException('Sin conexión. La imagen de este QR todavía no está guardada. Conéctate para cargarla.');
        }

        return array_replace(app(ClubSession::class)->qrIdentity(),
            array_intersect_key($reservation, array_flip(['name', 'email'])), ['qr' => $url ?? (string) $qr]);
    }

    /** @return array<int, string> */
    public function cachedQrPaths(): array
    {
        $offline = app(ClubOfflineStore::class);
        $saved = $offline->get($offline->responseKey('reservation/list'));
        $paths = [];
        foreach ($saved['data'] ?? [] as $reservation) {
            $qr = $reservation['qr'] ?? null;
            if ((int) ($reservation['id'] ?? 0) > 0
                && ! in_array((int) ($reservation['status'] ?? -1), [-1, 3, 6, 7, 11], true)
                && (ClubQrCode::isCode($qr) || (is_string($qr) && str_starts_with($qr, 'data:') && ClubMedia::url($qr) !== null))) {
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
        $reservation = $this->mine($id);
        if (in_array((int) $reservation['status'], [3, 6, 7, 11], true)) {
            throw new ClubException('Esta reservación ya no puede cancelarse.');
        }
        $this->api->mutate('PUT', 'reservation/cancel', ['id' => $id]);
    }
}
