<?php

namespace App\Support;

class ClubMedia
{
    public static function url(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        if (preg_match('~^data:image/(png|jpeg|webp|gif|svg\+xml);base64,[A-Za-z0-9+/=\r\n]+$~D', $value)) {
            return $value;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return null;
        }

        $url = str_replace(' ', '%20', $value);

        return filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https' ? $url : null;
    }
}
