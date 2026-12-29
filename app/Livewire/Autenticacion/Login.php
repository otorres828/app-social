<?php

namespace App\Livewire\Autenticacion;

use App\Exceptions\ClubException;
use App\Livewire\Compartido\ClubPage;
use App\Services\AutenticacionService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\On;

class Login extends ClubPage
{
    public string $username = '';

    public string $password = '';

    public function mount(): void
    {
        $this->clubSession->lock();
        if ($this->clubSession->canUnlock()) {
            $this->username = (string) session('club.username', '');
        }
        if ($this->clubSession->authenticated()) {
            $this->redirectRoute(session('club.password_updated') ? 'home' : 'club.password', absolute: false, navigate: true);
        }
    }

    public function signInWithBiometrics(AutenticacionService $auth): void
    {
        $this->run(fn () => $auth->requestBiometric(), false);
    }

    #[On('club:biometric-completed')]
    public function biometricCompleted(AutenticacionService $auth): void
    {
        $this->run(function () use ($auth): void {
            $auth->unlockWithBiometrics();
            $this->redirectRoute(session('club.password_updated') ? 'home' : 'club.password', absolute: false, navigate: true);
        }, false);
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
        $biometrics = app(AutenticacionService::class)->biometricStatus();

        return view('livewire.autenticacion.login', [
            'biometricsAvailable' => $biometrics['available'],
            'biometricsLabel' => match ($biometrics['type']) {
                'face' => 'Ingresar con Face ID',
                'touch' => 'Ingresar con Touch ID',
                default => 'Ingresar con biometría',
            },
        ]);
    }
}
