<?php

namespace App\Services;

use App\Exceptions\ClubException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Native\Mobile\Plugins\PluginRegistry;
use Native\Mobile\Support\NativeEventSignature;
use SocialClub\Biometrics\Events\Completed;

class AutenticacionService
{
    public function __construct(private ClubHttpClient $http) {}

    public function login(string $username, #[\SensitiveParameter] string $password): array
    {
        return $this->http->request('POST', 'login', compact('username', 'password'), authenticated: false);
    }

    public function biometricsAvailable(): bool
    {
        return $this->biometricStatus()['available'];
    }

    /** @return array{available: bool, type: string} */
    public function biometricStatus(): array
    {
        $unavailable = ['available' => false, 'type' => 'biometric'];
        if (! app(ClubSession::class)->canUnlock() || ! NativeEventSignature::enforced()
            || ! app(PluginRegistry::class)->isRegistered('socialclub/biometrics')
            || ! function_exists('nativephp_call')) {
            return $unavailable;
        }

        $status = json_decode(nativephp_call('SocialClubBiometrics.Available', '{}') ?? '', true);

        return is_array($status) ? [
            'available' => ($status['available'] ?? false) === true,
            'type' => in_array($status['type'] ?? null, ['face', 'touch'], true) ? $status['type'] : 'biometric',
        ] : $unavailable;
    }

    public function requestBiometric(): void
    {
        if (! $this->biometricsAvailable()) {
            throw new ClubException('El acceso biométrico no está disponible. Inicia sesión con tu contraseña.');
        }

        $previous = session()->pull('club.biometric_challenge');
        if (is_string($previous)) {
            Cache::forget('club.biometric:'.$previous);
        }
        $id = (string) Str::uuid();
        session()->put('club.biometric_challenge', $id);
        Cache::put('club.biometric:'.$id, 'pending', 120);

        $result = json_decode(nativephp_call('SocialClubBiometrics.Prompt', json_encode(['id' => $id])) ?? '', true);
        if (($result['launched'] ?? false) !== true) {
            Cache::forget('club.biometric:'.$id);
            session()->forget('club.biometric_challenge');
            throw new ClubException('No pudimos abrir la autenticación biométrica. Inicia sesión con tu contraseña.');
        }
    }

    public function recordBiometric(Completed $event): void
    {
        if (! config('nativephp-internal.running') || ! NativeEventSignature::enforced()
            || ! request()->is('_native/api/events') || ! is_string($event->id)) {
            return;
        }

        $key = 'club.biometric:'.$event->id;
        if (Cache::get($key) === 'pending') {
            Cache::put($key, $event->success, 60);
        }
    }

    public function unlockWithBiometrics(): void
    {
        $id = session()->pull('club.biometric_challenge');
        if (! $this->biometricsAvailable() || ! is_string($id)
            || Cache::pull('club.biometric:'.$id) !== true) {
            throw new ClubException('No se confirmó tu identidad. Intenta nuevamente o usa tu contraseña.');
        }

        session()->forget('club.locked');
        session()->regenerate(true);
        app(ClubSession::class)->token(true);
    }
}
