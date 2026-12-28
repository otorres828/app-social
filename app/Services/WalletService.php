<?php

namespace App\Services;

class WalletService
{
    public function __construct(private ClubHttpClient $http, private ClubReadCache $cache) {}

    public function detail(): array
    {
        return $this->cache->remember('e-wallet/detail', fn (): array => $this->http->data('e-wallet/detail'), offline: true);
    }
}
