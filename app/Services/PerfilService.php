<?php

namespace App\Services;

class PerfilService
{
    public function __construct(private ClubHttpClient $http, private ClubReadCache $cache, private ClubSession $session) {}

    public function profile(): array
    {
        return $this->cache->remember('partner/profile', fn (): array => $this->http->data('partner/profile'), offline: true);
    }

    public function changePassword(#[\SensitiveParameter] string $password, #[\SensitiveParameter] string $confirmation): void
    {
        $this->http->request('PUT', 'partner/password', [
            'password' => $password, 'password_confirmation' => $confirmation,
        ], allowPasswordChange: true);
        $this->session->passwordChanged();
    }
}
