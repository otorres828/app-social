{{-- Muestra una imagen cuando su fuente es válida. --}}

@props (['src' => null, 'alt' => '', 'class' => ''])

@use('App\Support\ClubMedia')

@if ($url = ClubMedia::url($src))

    <img
        src="{{ $url }}"
        alt="{{ $alt }}"
        {{ $attributes->class($class) }}
        loading="lazy"
        referrerpolicy="no-referrer"
    >

@endif
