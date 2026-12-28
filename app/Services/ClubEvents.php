<?php

namespace App\Services;

use App\Exceptions\ClubException;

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

    public function cancel(int $eventId): void
    {
        $event = $this->mine($eventId);
        if (! in_array((int) $event['status'], [1, 4], true)) {
            throw new ClubException('Esta inscripción ya no puede cancelarse.');
        }
        $this->api->mutate('PUT', 'events/cancel', ['id' => $eventId]);
    }
}
