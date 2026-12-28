{{-- Presenta el listado de eventos. --}}

<x-club.refreshable class="club-section club-events-screen">

    <div class="club-title-row">

        <h1>Eventos</h1>

        <a
            wire:navigate
            href="{{ route('club.events.mine', absolute: false) }}"
        >Mis eventos</a>

    </div>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    <div class="club-cards">

        @forelse ($events as $event)

            @php ($closed = ($event['past'] ?? false) || (int) ($event['status'] ?? 0) === 3)

            @php ($closedLabel = ($event['past'] ?? false) ? 'Evento cerrado' : 'Asistencia cancelada')

            <article
                @class(['club-card', 'club-event-card', 'club-event-card-closed' => $closed])
                wire:key="event-{{ $event['id'] }}"
            >

                <div class="club-event-photo">

                    <x-club.image
                        :src="$event['imagen_principal'] ?? null"
                        :alt="$event['nombre'] ?? ''"
                    />

                    @if ($closed)

                        <span class="club-event-closed-label">{{ $closedLabel }}</span>

                    @endif

                </div>

                <div class="club-event-name">

                    <h2>{{ $event['nombre'] ?? '' }}</h2>

                </div>

                <div class="club-event-information">

                    <div class="club-event-place-rating">
                        <span>{{ $event['lugar'] ?? '' }}</span>
                        <span class="club-event-rating" aria-label="Calificación: {{ $event['calificacion'] ?? 'N/A' }}">
                            <span>{{ $event['calificacion'] ?? 'N/A' }}</span>
                            <span aria-hidden="true">@for($star = 1; $star <= 5; $star++)<span @class(['club-event-star', 'filled' => is_numeric($event['calificacion'] ?? null) && $star <= (int) $event['calificacion']])>★</span>@endfor</span>
                        </span>
                    </div>

                    <dl class="club-reservation-meta">

                        @foreach ([['users_on.svg', 'Personas', ($event['participantes'] ?? '').'p'], ['icon-eventos-calendar-active.svg', 'Fecha', $event['fecha'] ?? ''], ['icon-eventos-oclock-active.svg', 'Horario', $event['horario'] ?? '']] as [$icon, $label, $value])

                            <div>

                                <dt><img src="{{ asset('assets/socialclub/img/icon/events/'.$icon) }}" width="13" height="13" alt="{{ $label }}"></dt>

                                <dd>{{ $value }}</dd>

                            </div>

                        @endforeach

                    </dl>

                </div>

                <div class="club-event-footer">
                    @if($closed)<span>{{ $closedLabel }}</span>@else<a wire:navigate href="{{ route('club.events.show', ['id' => $event['id']], false) }}">Ver evento</a>@endif
                </div>

            </article>

        @empty

            @if ($notice === '')

                <p class="club-empty">No hay eventos disponibles.</p>

            @endif

        @endforelse

    </div>

</x-club.refreshable>
