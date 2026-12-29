<?php

namespace App\Services;

use App\Exceptions\ClubException;
use Native\Mobile\Facades\PushNotifications;
use Native\Mobile\Plugins\PluginRegistry;

class NotificacionService
{
    public function __construct(private ClubHttpClient $http, private ClubOfflineStore $cache, private ClubSession $session) {}

    public function deviceAvailable(): bool
    {
        return config('nativephp-internal.running')
            && app(PluginRegistry::class)->isRegistered('fatlum/nativephp-push');
    }

    public function registerDevice(bool $requestPermission = false): bool
    {
        if (! $this->deviceAvailable()) {
            throw new ClubException('Las notificaciones push están disponibles en la app instalada con Firebase.');
        }

        $permission = PushNotifications::checkPermission();
        if (! in_array($permission, ['granted', 'provisional', 'ephemeral'], true)) {
            if ($permission === 'not_determined') {
                if ($requestPermission) {
                    PushNotifications::enroll()->enroll();
                }

                return false;
            }

            throw new ClubException($permission === 'denied'
                ? 'Activa las notificaciones de Social Club en los ajustes de tu dispositivo y vuelve a intentar.'
                : 'No pudimos comprobar el permiso de notificaciones. Vuelve a intentar.');
        }

        $token = PushNotifications::getToken();
        if (! is_string($token) || $token === '') {
            if ($requestPermission) {
                PushNotifications::enroll()->enroll();
            }

            return false;
        }

        if (session('club.fcm_token') !== $token) {
            $this->http->request('POST', 'partner/device', ['token' => $token]);
            session()->put('club.fcm_token', $token);
            $this->session->invalidateData();
            $this->cache->persistSession();
        }

        return true;
    }

    public function getList(string $token): array
    {
        $parameters = ['token' => $token];

        return $this->cache->remember('badges/list', fn (): array => $this->http->data('badges/list', $parameters), parameters: $parameters);
    }

    public function read(int $id): void
    {
        $this->http->request('PUT', 'badges/read', ['id' => $id]);
        $this->session->invalidateData();
    }
}
