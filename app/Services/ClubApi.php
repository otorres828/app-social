<?php

namespace App\Services;

use App\Exceptions\ClubException;
use App\Exceptions\ClubOfflineException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class ClubApi
{
    public function __construct(private ClubSession $session) {}

    public function login(string $username, #[\SensitiveParameter] string $password): array
    {
        return $this->request('POST', 'login', compact('username', 'password'), false);
    }

    public function get(string $path, array $parameters = [], int $ttl = 0): array
    {
        $this->session->token();
        $key = hash('sha256', $path.serialize($parameters));
        $cached = session('club.cache.'.$key);
        if ($ttl > 0 && is_array($cached) && ($cached['expires'] ?? 0) > now()->timestamp) {
            try {
                return json_decode(Crypt::decryptString($cached['value']), true, flags: JSON_THROW_ON_ERROR);
            } catch (DecryptException|\JsonException) {
                session()->forget('club.cache.'.$key);
            }
        }
        $offline = app(ClubOfflineStore::class);
        $offlineKey = $offline->responseKey($path, $parameters);
        try {
            $result = $this->request('GET', $path, $parameters);
        } catch (ClubOfflineException $exception) {
            $saved = $offline->readable($path) ? $offline->get($offlineKey) : null;
            if ($saved !== null) {
                return $saved;
            }
            throw $exception;
        }
        if (in_array($path, ['reservation/list', 'events/my-list'], true) && is_array($result['data'] ?? null)) {
            foreach ($result['data'] as &$record) {
                $status = (int) ($record['status'] ?? -1);
                if (! is_array($record) || ! array_key_exists('qr', $record)
                    || ($path === 'events/my-list' ? $status !== 4 : in_array($status, [-1, 3, 6, 7, 11], true))) {
                    continue;
                }
                try {
                    $record['qr'] = app(ClubQrCache::class)->prepare(['qr' => $record['qr']])['qr'];
                } catch (ClubException) {
                    $record['qr'] = null;
                }
            }
            unset($record);
        }
        if ($offline->readable($path) && is_array($result['data'] ?? null)) {
            $offline->put($offlineKey, $result);
        }
        if (in_array($path, ['events/my-list', 'reservation/list'], true) && is_array($result['data'] ?? null)) {
            $this->session->reconcileQrAccess($path === 'events/my-list' ? 'event' : 'reservation', $result['data']);
        }
        if ($ttl > 0) {
            session()->put('club.cache.'.$key, [
                'expires' => now()->timestamp + $ttl,
                'value' => Crypt::encryptString(json_encode($result, JSON_THROW_ON_ERROR)),
            ]);
        }

        return $result;
    }

    public function mutate(string $method, string $path, array $parameters = []): array
    {
        $response = $this->request($method, $path, $parameters);
        app(ClubOfflineStore::class)->invalidateMutation($path, $parameters);
        $this->session->invalidateData();

        return $response;
    }

    public function changePassword(#[\SensitiveParameter] string $password, #[\SensitiveParameter] string $confirmation): void
    {
        $this->request('PUT', 'partner/password', [
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], true, true);
        $this->session->passwordChanged();
    }

    public function data(string $path, array $parameters = [], int $ttl = 0): array
    {
        $response = $this->get($path, $parameters, $ttl);
        if (! isset($response['data']) || ! is_array($response['data'])) {
            throw new ClubException('El servicio devolvió datos incompletos. Intenta nuevamente.');
        }

        return $response['data'];
    }

    private function request(string $method, string $path, #[\SensitiveParameter] array $parameters, bool $authenticated = true, bool $allowPasswordChange = false): array
    {
        $offline = app(ClubOfflineStore::class);
        if ($offline->offline()) {
            throw new ClubOfflineException($method === 'GET'
                ? 'Sin conexión. Este contenido todavía no está guardado. Conéctate para cargarlo.'
                : 'Esta acción necesita internet. Conéctate e intenta nuevamente.');
        }
        $url = rtrim((string) config('socialclub.api_url'), '/');
        if (! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_USER) || parse_url($url, PHP_URL_PASS)) {
            throw new ClubException('Configura una dirección HTTPS válida para el servicio de Social Club.');
        }
        $textResponse = in_array($method.' '.$path, ['PUT events/confirm', 'PUT events/cancel', 'DELETE events/delete'], true);
        $client = Http::baseUrl($url.'/')->accept($textResponse ? 'text/plain' : 'application/json')->asForm()->withoutRedirecting()
            ->connectTimeout(config('socialclub.connect_timeout'))->timeout(config('socialclub.timeout'));
        if ($authenticated) {
            $client = $client->withToken($this->session->token($allowPasswordChange));
        }
        try {
            $response = $client->send($method, $path, [$method === 'GET' ? 'query' : 'form_params' => $parameters]);
        } catch (ConnectionException) {
            $offline->connection('offline');
            throw new ClubOfflineException('No pudimos conectar con Social Club. Comprueba tu conexión. Si estabas enviando una operación, revisa su estado antes de repetirla.');
        }
        $offline->connection('online');
        if ($response->status() === 401) {
            if ($authenticated) {
                $this->session->logout();
            }
            throw new ClubException($authenticated ? 'Tu sesión ha expirado en este dispositivo.' : 'Usuario o contraseña incorrectos.', $authenticated);
        }
        if ($response->status() === 403) {
            throw new ClubException('No tienes permiso para realizar esta operación. Contacta al club.');
        }
        if ($response->status() === 422) {
            $errors = $response->json('errors');
            $messages = is_array($errors) ? array_filter(Arr::flatten($errors), 'is_string') : [];
            throw new ClubException($messages === [] ? 'Revisa los datos enviados.' : mb_substr(strip_tags(implode(' ', $messages)), 0, 700));
        }
        if ($response->status() === 429) {
            throw new ClubException('Hay demasiadas solicitudes. Espera un momento antes de volver a intentar.');
        }
        if (! $response->successful()) {
            throw new ClubException('El servicio no pudo completar la operación. Revisa su estado antes de reintentar.');
        }
        if ($response->body() === '' || $response->status() === 204) {
            return [];
        }
        $result = $response->json();
        if (! is_array($result)) {
            if ($method !== 'GET' && ($result === true || trim($response->body()) === 'null')) {
                return [];
            }
            if ($textResponse && $response->body() === strip_tags($response->body())) {
                return [];
            }
            throw new ClubException('El servicio devolvió una respuesta incompleta. Intenta nuevamente.');
        }

        return $result;
    }
}
