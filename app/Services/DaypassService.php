<?php

namespace App\Services;

class DaypassService
{
    public function __construct(private ClubHttpClient $http, private ClubReadCache $cache, private ClubSession $session) {}

    public function profile(): array
    {
        return $this->cache->remember('partner/daypass', fn (): array => $this->http->data('partner/daypass'), offline: true);
    }

    public function registers(): array
    {
        return $this->http->request('GET', 'partner/registers');
    }

    public function categories(): array
    {
        return $this->http->request('GET', 'partner/daypass-categories');
    }

    public function register(array $parameters): void
    {
        $this->http->request('POST', 'partner/daypass-register', $parameters);
        $this->session->invalidateData();
    }
}
