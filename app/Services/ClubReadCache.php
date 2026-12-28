<?php

namespace App\Services;

use App\Exceptions\ClubOfflineException;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class ClubReadCache
{
    public function __construct(private ClubSession $session, private ClubOfflineStore $store) {}

    /**
     * @param  Closure(): array<mixed>  $resolve
     * @param  array<string, mixed>  $parameters
     * @return array<mixed>
     */
    public function remember(string $resource, Closure $resolve, bool $offline = false, int $ttl = 0, array $parameters = []): array
    {
        $this->session->token();
        $key = 'club.cache.'.hash('sha256', $resource.serialize($parameters));
        $cached = session($key);
        if ($ttl > 0 && is_array($cached) && ($cached['expires'] ?? 0) > now()->timestamp) {
            try {
                return json_decode(Crypt::decryptString($cached['value']), true, flags: JSON_THROW_ON_ERROR);
            } catch (DecryptException|\JsonException) {
                session()->forget($key);
            }
        }
        $offlineKey = $this->store->responseKey($resource, $parameters);
        try {
            $data = $resolve();
        } catch (ClubOfflineException $exception) {
            $saved = $offline ? $this->store->get($offlineKey) : null;
            if (is_array($saved['data'] ?? null)) {
                return $saved['data'];
            }
            throw $exception;
        }
        if ($offline) {
            $this->store->put($offlineKey, ['data' => $data]);
        }
        if ($ttl > 0) {
            session()->put($key, [
                'expires' => now()->timestamp + $ttl,
                'value' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)),
            ]);
        }

        return $data;
    }
}
