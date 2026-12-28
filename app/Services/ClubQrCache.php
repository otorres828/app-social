<?php

namespace App\Services;

use App\Exceptions\ClubException;
use App\Exceptions\ClubOfflineException;
use App\Support\ClubMedia;
use App\Support\ClubQrCode;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class ClubQrCache
{
    public function __construct(private ClubSession $session, private ClubOfflineStore $store) {}

    /**
     * @param  Closure(): array<string, mixed>  $resolve
     * @return array<string, mixed>
     */
    public function remember(string $kind, int $id, Closure $resolve, bool $force = false): array
    {
        $this->session->token();
        if (! in_array($kind, ['event', 'reservation'], true) || $id < 1) {
            throw new ClubException('No encontramos este código QR.');
        }
        $offline = $this->store;
        $saved = $offline->get('qr/'.$kind.'/'.$id);
        if ($offline->offline()) {
            if ($saved !== null) {
                return $saved;
            }
            throw new ClubOfflineException('Sin conexión. Este QR no está guardado en el dispositivo. Ábrelo con internet para guardarlo.');
        }
        $key = 'club.qr_cache.'.$kind.'.'.$id;
        $cached = session($key);
        if (! $force && is_array($cached) && ($cached['expires'] ?? 0) > now()->timestamp) {
            try {
                $card = Crypt::decrypt($cached['value']);
                if (is_array($card)) {
                    return $card;
                }
            } catch (DecryptException) {
                session()->forget($key);
            }
        }
        session()->forget($key);

        try {
            $card = array_intersect_key($resolve(), array_flip(['name', 'email', 'qr']));
        } catch (ClubOfflineException $exception) {
            if ($saved !== null) {
                return $saved;
            }
            throw $exception;
        }
        $card = $this->prepare($card);

        if (ClubQrCode::isCode($card['qr']) || str_starts_with($card['qr'], 'data:')) {
            $offline->put('qr/'.$kind.'/'.$id, $card);
        }

        session()->put($key, [
            'expires' => now()->timestamp + max(1, (int) config('socialclub.qr_ttl', 300)),
            'value' => Crypt::encrypt($card),
        ]);
        $entries = session('club.qr_cache.'.$kind, []);
        session()->put('club.qr_cache.'.$kind, array_slice($entries, -20, preserve_keys: true));

        return $card;
    }

    /**
     * @param  array<string, mixed>  $card
     * @return array<string, mixed>
     */
    public function prepare(array $card): array
    {
        $card = array_intersect_key($card, array_flip(['name', 'email', 'qr']));
        $url = ClubMedia::url($card['qr'] ?? null);
        if ($url !== null) {
            $card['qr'] = $this->image($url);
        } elseif (ClubQrCode::isCode($card['qr'] ?? null)) {
            $card['qr'] = (string) $card['qr'];
        } else {
            throw new ClubException('No pudimos obtener un código QR válido. Intenta actualizar nuevamente.');
        }

        return $card;
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    public function fromRecord(array $record): array
    {
        $qr = $record['qr'];
        $url = ClubMedia::url($qr);
        if (! ClubQrCode::isCode($qr) && $url === null) {
            throw new ClubException('No pudimos obtener un código QR válido. Intenta actualizar nuevamente.');
        }
        if ($this->store->offline() && $url !== null && ! str_starts_with($url, 'data:')) {
            throw new ClubOfflineException('Sin conexión. La imagen de este QR todavía no está guardada. Conéctate para cargarla.');
        }

        return array_replace($this->session->qrIdentity(),
            array_intersect_key($record, array_flip(['name', 'email'])), ['qr' => $url ?? (string) $qr]);
    }

    public function isLocal(mixed $qr): bool
    {
        return ClubQrCode::isCode($qr)
            || (is_string($qr) && str_starts_with($qr, 'data:') && ClubMedia::url($qr) !== null);
    }

    private function image(string $url): string
    {
        if (str_starts_with($url, 'data:')) {
            return $url;
        }
        if (parse_url($url, PHP_URL_HOST) !== parse_url(config('socialclub.api_url'), PHP_URL_HOST)
            || (parse_url($url, PHP_URL_PORT) ?? 443) !== (parse_url(config('socialclub.api_url'), PHP_URL_PORT) ?? 443)
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null) {
            return $url;
        }

        try {
            $response = Http::accept('image/png,image/jpeg,image/webp,image/gif')
                ->connectTimeout(3)->timeout(5)->withoutRedirecting()->get($url);
        } catch (ConnectionException) {
            return $url;
        }
        if (! $response->successful()) {
            return $url;
        }

        $image = $response->body();
        if ($image === '' || strlen($image) > 262144) {
            return $url;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($image);
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif'], true)) {
            return $url;
        }

        return 'data:'.$mime.';base64,'.base64_encode($image);
    }
}
