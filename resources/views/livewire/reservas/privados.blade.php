{{-- Presenta la búsqueda de salones privados. --}}

<x-club.refreshable class="club-section">

    <a
        wire:navigate
        class="club-back"
        href="{{ route($resultsPage ? 'club.spaces.private' : 'club.spaces', absolute: false) }}"
    >‹ {{ $resultsPage ? 'Cambiar búsqueda' : 'Reservar' }}</a>

    <h1>Salones privados</h1>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    @unless ($resultsPage)

        <form
            wire:submit="search"
            class="club-fields"
        >

            <x-club.schedule />

            <button
                class="club-button"
                type="submit"
                wire:loading.attr="disabled"
            >Buscar disponibilidad</button>

        </form>

    @endunless

    @if ($searched)

        <h2>Salones disponibles</h2>

        <div class="club-cards">

            @forelse ($spaces as $space)

                <a
                    wire:navigate
                    class="club-card"
                    wire:key="private-{{ $space['id'] }}"
                    href="{{ route('club.spaces.private.show', ['id' => $space['id']], false) }}"
                >

                    <x-club.image
                        :src="$space['main_photo'] ?? null"
                        :alt="$space['name'] ?? ''"
                    />

                    <div class="club-card-body">

                        <h2>{{ $space['name'] ?? '' }}</h2>

                        <p>{{ $space['capacity'] ?? '' }} personas</p>

                    </div>

                </a>

            @empty

                <p class="club-empty">No hay salones privados disponibles para este horario.</p>

            @endforelse

        </div>

    @endif

</x-club.refreshable>
