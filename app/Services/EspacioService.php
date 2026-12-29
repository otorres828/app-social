<?php

namespace App\Services;

class EspacioService
{
    public function __construct(private ClubHttpClient $http, private ClubOfflineStore $cache) {}

    public function common(int $ttl = 0): array
    {
        return $this->cache->remember('spaces/common', fn (): array => $this->http->data('spaces/common'), ttl: $ttl);
    }

    public function available(array $interval): array
    {
        return $this->http->data('spaces/private', $interval);
    }

    public function detail(int $id, int $ttl = 0): array
    {
        $path = 'spaces/detail/'.$id;
        if ($ttl <= 0) {
            return $this->http->data($path);
        }

        return $this->cache->remember($path, fn (): array => $this->http->data($path), ttl: $ttl);
    }
}
