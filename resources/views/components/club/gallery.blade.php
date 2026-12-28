{{-- Presenta la galería de imágenes de un evento o espacio. --}}

@props (['images' => [], 'alt' => ''])

<div
    class="club-gallery"
    aria-label="Galería de imágenes"
    tabindex="0"
>

    @foreach ($images as $src)

        <x-club.image
            :src="$src"
            :alt="$alt"
        />

    @endforeach

</div>
