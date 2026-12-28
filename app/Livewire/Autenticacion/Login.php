<?php

namespace App\Livewire\Autenticacion;

use App\Exceptions\ClubException;
use App\Livewire\Compartido\ClubPage;
use App\Services\AutenticacionService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class Login extends ClubPage
{
    public string $username = '';

    public string $password = '';

    public function mount(): void
    {
        if ($this->clubSession->authenticated()) {
            $this->redirectRoute(session('club.password_updated') ? 'home' : 'club.password', absolute: false, navigate: true);
        }
    }

    public function signIn(AutenticacionService $auth): void
    {
        $this->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $key = 'club.login.'.hash('sha256', mb_strtolower(trim($this->username)).'|'.request()->ip());
        try {
            $this->run(function () use ($key, $auth): void {
                if (RateLimiter::tooManyAttempts($key, 5)) {
                    throw new ClubException('Demasiados intentos. Espera un minuto antes de volver a intentar.');
                }
                RateLimiter::hit($key, 60);
                $partner = $auth->login(trim($this->username), $this->password);
                $this->clubSession->establish($partner);
                RateLimiter::clear($key);
                if (session('club.password_updated')) {
                    $this->redirect($this->clubSession->intendedDestination(), navigate: true);
                } else {
                    $this->redirectRoute('club.password', absolute: false, navigate: true);
                }
            }, false);
        } finally {
            $this->password = '';
        }
    }

    public function render(): View
    {
        return view('livewire.autenticacion.login');
    }
}
