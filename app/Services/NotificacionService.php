<?php

namespace App\Services;

class NotificacionService
{
    public function __construct(private ClubHttpClient $http, private ClubOfflineStore $cache, private ClubSession $session) {}

    public function getList(string $token): array
    {
        $parameters = ['token' => $token];

        return $this->cache->remember('badges/list', fn (): array => $this->http->data('badges/list', $parameters), parameters: $parameters);
    }

    public function read(int $id): void
    {
        $this->http->request('PUT', 'badges/read', ['id' => $id]);
        $this->session->invalidateData();
    }
}
