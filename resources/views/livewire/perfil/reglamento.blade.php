{{-- Presenta el reglamento correspondiente al tipo de membresía. --}}

<section class="club-section club-regulation">

    <a
        wire:navigate
        class="club-back"
        href="{{ route('home', absolute: false) }}"
    >‹ Mi perfil</a>

    <h1>Reglamento</h1>

    @if ($daypass)

        <x-club.regulation-daypass />

    @else

        <x-club.regulation-profile />

    @endif

</section>
