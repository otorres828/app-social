<?php

namespace App\Services;

class NotificacionService
{
    public function __construct(private ClubHttpClient $http, private ClubReadCache $cache, private ClubSession $session) {}

    public function all(string $token): array
    {
        $parameters = ['token' => $token];

        return $this->cache->remember('badges/list', fn (): array => $this->http->data('badges/list', $parameters), offline: true, parameters: $parameters);
    }

    public function read(int $id): void
    {
        $this->http->request('PUT', 'badges/read', ['id' => $id]);
        $this->session->invalidateData();
    }
}
