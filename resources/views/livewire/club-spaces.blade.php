{{-- Presenta la selección de espacios para reservar. --}}

<x-club.refreshable class="club-section club-spaces-screen">

    <div class="club-title-row">

        <h1>Reservar espacios</h1>

        <a
            wire:navigate
            href="{{ route('club.reservations', absolute: false) }}"
        >Mis reservas</a>

    </div>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    <div class="club-space-grid">

        @foreach ($columns as $columnSpaces)

            <div class="club-space-column">

                @if ($loop->last)

                    <a
                        wire:navigate
                        class="club-space"
                        href="{{ route('club.spaces.private', absolute: false) }}"
                    >

                        <img
                            src="{{ asset('assets/socialclub/img/section/reserve/salones_privados_v3.png') }}"
                            alt="Salones privados"
                        >

                        <h2>Salones Privados</h2>

                    </a>

                @endif

                @foreach ($columnSpaces as $space)

                    <a
                        wire:navigate
                        class="club-space"
                        href="{{ route('club.spaces.common.show', ['id' => $space['id']], false) }}"
                        wire:key="space-{{ $space['id'] }}"
                    >

                        <x-club.image
                            :src="$space['main_photo'] ?? null"
                            :alt="$space['name'] ?? 'Espacio común'"
                        />

                        <h2>{{ $space['name'] ?? 'Reservar espacio' }}</h2>

                    </a>

                @endforeach

            </div>

        @endforeach

    </div>

    @if ($spaces === [] && $notice === '')

        <p class="club-empty">No hay espacios comunes disponibles.</p>

    @endif

</x-club.refreshable>
