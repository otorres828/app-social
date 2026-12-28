<?php

namespace App\Livewire;

use App\Exceptions\ClubException;
use App\Services\ClubApi;
use App\Services\ClubSession;
use Closure;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.social-club')]
abstract class ClubPage extends Component
{
    #[Locked]
    public string $context = '';

    public string $notice = '';

    public string $noticeTone = 'error';

    protected ClubApi $api;

    protected ClubSession $clubSession;

    public function boot(ClubApi $api, ClubSession $clubSession): void
    {
        $this->api = $api;
        $this->clubSession = $clubSession;
    }

    protected function initializeSession(): void
    {
        $this->context = $this->clubSession->context();
    }

    protected function run(Closure $operation, bool $authenticated = true): mixed
    {
        $this->notice = '';
        try {
            if ($authenticated && ($this->context === '' || $this->context !== $this->clubSession->context())) {
                throw new ClubException('La sesión cambió. Inicia sesión para continuar.', true);
            }

            return $operation();
        } catch (ClubException $exception) {
            $this->notice = $exception->getMessage();
            $this->noticeTone = 'error';
            if ($exception->reauthenticate) {
                $this->redirectRoute('login', absolute: false, navigate: true);
            } elseif ($exception->changePassword) {
                $this->redirectRoute('club.password', absolute: false, navigate: true);
            }

            return null;
        }
    }

    protected function success(string $message): void
    {
        $this->notice = $message;
        $this->noticeTone = 'success';
    }
}
