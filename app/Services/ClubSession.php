<?php

namespace App\Services;

use App\Exceptions\ClubException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClubSession
{
    public function authenticated(): bool
    {
        return ! session('club.locked', false)
            && is_array(session('club'))
            && session('club.origin') === $this->origin()
            && is_string(session('club.token'));
    }

    public function establish(#[\SensitiveParameter] array $partner): void
    {
        if (Validator::make($partner, [
            'id' => ['required', 'integer', 'min:1'],
            'api_token' => ['required', 'string'],
            'partner_type' => ['required', 'integer'],
            'password_updated' => ['present', 'nullable', 'boolean'],
        ])->fails()) {
            throw new ClubException('La respuesta de inicio de sesión está incompleta. Intenta nuevamente.');
        }
        app(ClubOfflineStore::class)->clear();
        session()->forget('club');
        session()->regenerate(true);
        session()->put('club', [
            'id' => (int) $partner['id'],
            'username' => is_string($partner['username'] ?? null) ? $partner['username'] : '',
            'partner_type' => (int) $partner['partner_type'],
            'password_updated' => (bool) $partner['password_updated'],
            'token' => Crypt::encryptString($partner['api_token']),
            'origin' => $this->origin(),
            'context' => (string) Str::uuid(),
            'qr_identity' => Crypt::encrypt(array_intersect_key($partner, array_flip(['name', 'email']))),
        ]);
        $this->qrToken('profile', $partner);
        $this->qrToken('wallet', $partner);
        $this->profile($partner);
        app(ClubOfflineStore::class)->persistSession();
    }

    public function lock(): void
    {
        if (config('nativephp-internal.running') && session()->has('club')) {
            session()->put('club.locked', true);
            session()->forget('club.biometric_challenge');
        }
    }

    public function canUnlock(): bool
    {
        return config('nativephp-internal.running')
            && session('club.locked') === true
            && session('club.origin') === $this->origin()
            && is_int(session('club.id'))
            && is_string(session('club.token'));
    }

    /**
     * @param  array<string, mixed>|null  $partner
     * @return array<string, mixed>
     */
    public function profile(?array $partner = null): array
    {
        if (! $this->authenticated()) {
            return [];
        }
        if ($partner !== null) {
            $fields = ['name', 'email', 'clave', 'status', 'member_since', 'member_until',
                'assigned', 'used', 'available', 'validity', 'canGenerate', 'card_key_white', 'card_key_black'];
            session()->put('club.profile', Crypt::encrypt(array_intersect_key($partner, array_flip($fields))));
        }
        if (! is_string(session('club.profile'))) {
            return $this->qrIdentity();
        }
        try {
            $profile = Crypt::decrypt(session('club.profile'));

            return is_array($profile) ? $profile : [];
        } catch (DecryptException) {
            return [];
        }
    }

    /** @param array<string, mixed> $card */
    public function qrToken(string $kind, array $card = []): ?string
    {
        if (! $this->authenticated() || ! in_array($kind, ['profile', 'wallet'], true)) {
            return null;
        }

        $key = 'token_'.$kind;
        if (array_key_exists($key, $card)) {
            if (! is_string($card[$key]) || $card[$key] === '') {
                session()->forget('club.'.$key);

                return null;
            }
            session()->put('club.'.$key, Crypt::encryptString($card[$key]));
        }

        $encrypted = session('club.'.$key);
        if (! is_string($encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            session()->forget('club.'.$key);

            return null;
        }
    }

    /** @return array<string, mixed> */
    public function qrIdentity(): array
    {
        if (! $this->authenticated() || ! is_string(session('club.qr_identity'))) {
            return [];
        }

        try {
            $identity = Crypt::decrypt(session('club.qr_identity'));

            return is_array($identity) ? $identity : [];
        } catch (DecryptException) {
            return [];
        }
    }

    public function token(bool $allowPasswordChange = false): string
    {
        if (! $this->authenticated()) {
            throw new ClubException('Inicia sesión para continuar.', true);
        }
        if (! $allowPasswordChange && ! session('club.password_updated')) {
            throw new ClubException('Por seguridad debes cambiar tu contraseña.', false, true);
        }
        try {
            return Crypt::decryptString(session('club.token'));
        } catch (DecryptException) {
            $this->logout();
            throw new ClubException('Inicia sesión para continuar.', true);
        }
    }

    public function context(): string
    {
        return $this->authenticated() ? (string) session('club.context') : '';
    }

    public function isDaypass(): bool
    {
        return $this->authenticated() && session('club.partner_type') === 2;
    }

    public function passwordChanged(): void
    {
        session()->put('club.password_updated', true);
    }

    public function intendedDestination(): string
    {
        $intended = session()->pull('url.intended');
        $path = is_string($intended) ? parse_url($intended, PHP_URL_PATH) : null;
        if (! is_string($path) || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return route('home', absolute: false);
        }
        try {
            $destination = app(Router::class)->getRoutes()->match(Request::create($path, 'GET'));
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            return route('home', absolute: false);
        }
        $name = $destination->getName();
        if ($name !== 'home' && (! is_string($name) || ! str_starts_with($name, 'club.') || $name === 'club.password')) {
            return route('home', absolute: false);
        }

        $parameters = array_intersect_key($destination->parameters(), array_flip($destination->parameterNames()));

        return route($name, $parameters, false);
    }

    public function invalidateData(): void
    {
        session()->forget(['club.cache', 'club.qr_cache']);
    }

    /** @param array<int, int> $allowedIds */
    public function reconcileQrAccess(string $kind, array $allowedIds): void
    {
        foreach (array_keys(session('club.qr_cache.'.$kind, [])) as $id) {
            if (! in_array((int) $id, $allowedIds, true)) {
                session()->forget('club.qr_cache.'.$kind.'.'.$id);
            }
        }
        app(ClubOfflineStore::class)->reconcileQrAccess($kind, $allowedIds);
    }

    public function logout(): void
    {
        app(ClubOfflineStore::class)->clear();
        session()->invalidate();
        session()->regenerateToken();
    }

    private function origin(): string
    {
        return hash('sha256', rtrim((string) config('socialclub.api_url'), '/'));
    }
}
