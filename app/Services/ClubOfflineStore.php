<?php

namespace App\Services;

use App\Exceptions\ClubOfflineException;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class ClubOfflineStore
{
    public function __construct(private ClubSession $session) {}

    /**
     * @param  Closure(): array<mixed>  $resolve
     * @param  array<string, mixed>  $parameters
     * @return array<mixed>
     */
    public function remember(string $resource, Closure $resolve, int $ttl = 0, array $parameters = []): array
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
        $offlineKey = $this->responseKey($resource, $parameters);
        try {
            $data = $resolve();
        } catch (ClubOfflineException $exception) {
            $saved = $this->get($offlineKey);
            if (is_array($saved['data'] ?? null)) {
                return $saved['data'];
            }
            throw $exception;
        }
        $this->put($offlineKey, ['data' => $data]);
        if ($ttl > 0) {
            session()->put($key, [
                'expires' => now()->timestamp + $ttl,
                'value' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)),
            ]);
        }

        return $data;
    }

    public function offline(): bool
    {
        return request()->header('X-Club-Offline') === '1'
            || request()->attributes->get('club.connection') === 'offline';
    }

    public function connection(string $state): void
    {
        request()->attributes->set('club.connection', $state);
    }

    public function responseKey(string $path, array $parameters = []): string
    {
        return 'responses/'.hash('sha256', $path.serialize($parameters));
    }

    public function get(string $key): ?array
    {
        if (! $this->session->authenticated()) {
            return null;
        }
        $directory = $this->directory();

        return $directory === null ? null : $this->read($directory.'/'.$key);
    }

    public function put(string $key, array $value): void
    {
        if (($directory = $this->directory()) !== null) {
            $this->write($directory.'/'.$key, $value);
        }
    }

    public function reconcileQrAccess(string $kind, array $allowedIds): void
    {
        if (($directory = $this->directory()) === null) {
            return;
        }
        foreach (Storage::disk('local')->files($directory.'/qr/'.$kind) as $file) {
            if (! in_array((int) basename($file), $allowedIds, true)) {
                Storage::disk('local')->delete($file);
            }
        }
    }

    public function forgetRecord(string $resource, string $idField, int $id, string $kind): void
    {
        $key = $this->responseKey($resource);
        $saved = $this->get($key);
        foreach ($saved['data'] ?? [] as $index => $record) {
            if ((int) ($record[$idField] ?? 0) === $id) {
                if (($directory = $this->directory()) !== null) {
                    Storage::disk('local')->delete($directory.'/qr/'.$kind.'/'.(int) $record['id']);
                }
                unset($saved['data'][$index]);
            }
        }
        if ($saved !== null) {
            $saved['data'] = array_values($saved['data'] ?? []);
            $this->put($key, $saved);
        }
    }

    public function persistSession(): void
    {
        if (! config('nativephp-internal.running') || $this->directory() === null) {
            return;
        }
        $club = session('club');
        unset($club['cache'], $club['qr_cache'], $club['locked'], $club['biometric_challenge']);
        $this->write($this->sessionPath(), $club);
    }

    public function restoreSession(): void
    {
        if (! config('nativephp-internal.running') || session()->has('club')) {
            return;
        }
        $club = $this->read($this->sessionPath());
        if (is_array($club) && ($club['origin'] ?? null) === $this->origin()
            && is_int($club['id'] ?? null) && is_string($club['token'] ?? null)
            && is_string($club['context'] ?? null)) {
            session()->regenerate(true);
            session()->put('club', $club);
            $this->session->lock();
        }
    }

    public function clear(): void
    {
        if (($directory = $this->directory()) !== null) {
            Storage::disk('local')->deleteDirectory($directory);
        }
        if (config('nativephp-internal.running')) {
            Storage::disk('local')->delete($this->sessionPath());
        }
    }

    private function directory(): ?string
    {
        if (! is_int(session('club.id')) || session('club.origin') !== $this->origin()) {
            return null;
        }

        return 'socialclub-offline/'.$this->origin().'/'.hash('sha256', (string) session('club.id').session('club.context'));
    }

    private function origin(): string
    {
        return hash('sha256', rtrim((string) config('socialclub.api_url'), '/'));
    }

    private function sessionPath(): string
    {
        return 'socialclub-offline/'.$this->origin().'/active-session';
    }

    private function read(string $path): ?array
    {
        $encrypted = Storage::disk('local')->get($path);
        if (! is_string($encrypted)) {
            return null;
        }
        try {
            $value = json_decode(Crypt::decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR);

            return is_array($value) ? $value : null;
        } catch (DecryptException|\JsonException) {
            Storage::disk('local')->delete($path);

            return null;
        }
    }

    private function write(string $path, array $value): void
    {
        Storage::disk('local')->put($path, Crypt::encryptString(json_encode($value, JSON_THROW_ON_ERROR)));
    }
}
