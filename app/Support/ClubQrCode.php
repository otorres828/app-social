<?php

namespace App\Support;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class ClubQrCode
{
    public static function isCode(mixed $value): bool
    {
        if (! is_string($value) && ! is_int($value)) {
            return false;
        }
        $code = (string) $value;

        return $code !== '' && strlen($code) <= 1024
            && preg_match('/[\x00-\x20\x7F<>]/u', $code) === 0
            && preg_match('~\A(?:[a-z][a-z0-9+.-]*://|//|(?:javascript|data|file|mailto|tel):)~i', $code) === 0;
    }

    public static function imageSource(mixed $value): ?string
    {
        $url = ClubMedia::url($value);
        if ($url !== null) {
            return $url;
        }

        return self::isCode($value) ? self::image((string) $value) : null;
    }

    public static function image(?string $token, bool $white = false): ?string
    {
        if ($token === null || $token === '') {
            return null;
        }

        $fill = $white
            ? Fill::uniformColor(new Rgb(4, 61, 69), new Rgb(255, 255, 255))
            : Fill::default();
        $writer = new Writer(new ImageRenderer(new RendererStyle(256, 4, fill: $fill), new SvgImageBackEnd));

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($token));
    }
}
