<?php

namespace App\Services;

use App\Exceptions\ClubException;
use App\Exceptions\ClubOfflineException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class ClubHttpClient
{
    public function __construct(private ClubSession $session, private ClubOfflineStore $offline) {}

    public function requireConnection(): void
    {
        if ($this->offline->offline()) {
            throw new ClubOfflineException('Esta acción necesita internet. Conéctate e intenta nuevamente.');
        }
    }

    /** @return array<string, mixed> */
    public function data(string $path, array $parameters = []): array
    {
        $response = $this->request('GET', $path, $parameters);
        if (! isset($response['data']) || ! is_array($response['data'])) {
            throw new ClubException('El servicio devolvió datos incompletos. Intenta nuevamente.');
        }

        return $response['data'];
    }

    public function request(string $method, string $path, #[\SensitiveParameter] array $parameters = [], bool $authenticated = true, bool $allowPasswordChange = false, bool $textResponse = false): array
    {
        $offline = $this->offline;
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
