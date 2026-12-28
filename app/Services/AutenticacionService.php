<?php

namespace App\Services;

class AutenticacionService
{
    public function __construct(private ClubHttpClient $http) {}

    public function login(string $username, #[\SensitiveParameter] string $password): array
    {
        return $this->http->request('POST', 'login', compact('username', 'password'), authenticated: false);
    }
}
