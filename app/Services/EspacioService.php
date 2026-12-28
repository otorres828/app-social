<?php

namespace App\Services;

class EspacioService
{
    public function __construct(private ClubHttpClient $http, private ClubReadCache $cache) {}

    public function common(int $ttl = 0): array
    {
        return $this->cache->remember('spaces/common', fn (): array => $this->http->data('spaces/common'), offline: true, ttl: $ttl);
    }

    public function available(array $interval): array
    {
        return $this->http->data('spaces/private', $interval);
    }

    public function detail(int $id): array
    {
        return $this->http->data('spaces/detail/'.$id);
    }
}
