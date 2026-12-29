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
        $token = null;
        if ($authenticated) {
            $token = $this->session->token($allowPasswordChange);
            $client = $client->withToken($token);
        }
        try {
            $response = $client->send($method, $path, [$method === 'GET' ? 'query' : 'form_params' => $parameters]);
        } catch (ConnectionException) {
            $offline->connection('offline');
            throw new ClubOfflineException('No pudimos conectar con Social Club. Comprueba tu conexión. Si estabas enviando una operación, revisa su estado antes de repetirla.');
        }
        $offline->connection('online');
        if (! $response->successful()) {
            $reauthenticate = $response->status() === 401 && $authenticated;
            if ($reauthenticate) {
                $this->session->logout();
            }
            $fallback = match ($response->status()) {
                401 => $authenticated ? 'Tu sesión ha expirado en este dispositivo.' : 'Usuario o contraseña incorrectos.',
                403 => 'No tienes permiso para realizar esta operación. Contacta al club.',
                422 => 'Revisa los datos enviados.',
                429 => 'Hay demasiadas solicitudes. Espera un momento antes de volver a intentar.',
                default => 'El servicio no pudo completar la operación. Revisa su estado antes de reintentar.',
            };
            $secrets = $token === null ? [] : [$token];
            foreach ($parameters as $key => $value) {
                if (is_string($value) && preg_match('/password|token|secret/i', (string) $key)) {
                    $secrets[] = $value;
                }
            }

            throw new ClubException($this->errorMessage($response->json() ?? $response->body(), $fallback, $secrets), $reauthenticate);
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

    /** @param array<int, string> $secrets */
    private function errorMessage(mixed $body, string $fallback, #[\SensitiveParameter] array $secrets): string
    {
        if (is_string($body)) {
            if ($body !== strip_tags($body) || preg_match('/^\s*[\[{]/', $body) || json_validate($body)) {
                return $fallback;
            }
            $body = ['message' => $body];
        }
        if (! is_array($body) || isset($body['exception']) || isset($body['trace'])) {
            return $fallback;
        }

        $candidates = [$body['message'] ?? null, $body['error'] ?? null, $body['errors'] ?? null];
        if (is_array($body['errors'] ?? null)) {
            array_unshift($candidates, implode(' ', array_filter(Arr::flatten($body['errors']), 'is_string')));
        }
        foreach ($candidates as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }
            $message = trim(strip_tags($candidate));
            if ($message === '') {
                continue;
            }
            foreach ($secrets as $secret) {
                if ($secret !== '' && (str_contains($candidate, $secret)
                    || str_contains(html_entity_decode($candidate, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $secret))) {
                    return $fallback;
                }
            }

            return mb_substr($message, 0, 700);
        }

        return $fallback;
    }
}
