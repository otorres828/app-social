{{-- Presenta las inscripciones del usuario. --}}

<x-club.refreshable class="club-section">

    <h1>Mis eventos</h1>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    <div class="club-cards">

        @forelse ($events as $event)

            @php ($status = (int) $event['status'])

            <article
                class="club-card"
                wire:key="my-event-{{ $event['id'] }}"
            >

                <x-club.image
                    :src="$event['imagen'] ?? null"
                    :alt="$event['nombre'] ?? ''"
                />

                <div class="club-card-body">

                    <h2>{{ $event['nombre'] ?? '' }}</h2>

                    <p>{{ $event['lugar'] ?? '' }} <span class="club-stars">★ {{ $event['calificacion'] ?? 0 }}</span></p>

                    <p>{{ $event['participantes'] ?? '' }}p · {{ $event['fecha'] ?? '' }} · {{ $event['horario'] ?? '' }}</p>

                    @if ($status === 1)

                        <p>Asistencia | {{ ($event['confirmado'] ?? false) ? 'Por confirmar' : 'Lista de espera' }}</p>

                        @if ($event['confirmado'] ?? false)

                            <button
                                wire:click="confirm({{ (int) $event['evento_id'] }})"
                                wire:loading.attr="disabled"
                                class="club-button"
                            >Confirmar</button>

                        @endif

                    @elseif ($status === 3)

                        <p>Asistencia cancelada</p>

                    @elseif ($status === 4)

                        <p class="club-highlight">Asistencia confirmada</p>

                        <a
                            wire:navigate
                            class="club-button"
                            href="{{ route('club.events.qr', ['id' => $event['id']], false) }}"
                        >Acceder</a>

                    @elseif ($status === 5)

                        @if (($event['calificacion'] ?? null) === null)

                            <p>Por calificar</p>

                            <a
                                wire:navigate
                                class="club-button secondary"
                                href="{{ route('club.events.rate', ['id' => $event['evento_id']], false) }}"
                            >Calificar evento</a>

                        @else

                            <p>Evento cerrado</p>

                        @endif

                    @endif

                    @if (in_array($status, [1,4], true))

                        <button
                            data-club-online-only
                            x-data
                            @click="$dispatch('club-confirm', { message: '¿Cancelar la asistencia a este evento y el acceso de tus invitados?', action: () => $wire.cancel({{ (int) $event['evento_id'] }}) })"
                            wire:loading.attr="disabled"
                            class="club-button secondary"
                        >Cancelar</button>

                    @endif

                </div>

            </article>

        @empty

            @if ($notice === '')

                <p class="club-empty">Aún no tienes eventos.</p>

            @endif

        @endforelse

    </div>

</x-club.refreshable>
