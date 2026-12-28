{{-- Genera y muestra el QR del perfil o del monedero a partir de la sesión. --}}

@props (['kind', 'card' => [], 'white' => false, 'fallback' => null, 'alt' => 'Código QR'])

@php ($token = app(\App\Services\ClubSession::class)->qrToken($kind, $card))

<x-club.image
    :src="\App\Support\ClubQrCode::image($token, $white) ?? $fallback"
    :alt="$alt"
    {{ $attributes }}
/>
