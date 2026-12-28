{{-- Presenta las inscripciones, su estado y las acciones de acceso o cancelación. --}}

<x-club.refreshable class="club-section club-my-events-screen">

    <h1>Mis eventos</h1>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    <div class="club-cards">

        @forelse ($events as $event)

            @php ($status = (int) $event['status'])

            <article
                class="club-card club-my-event-card"
                wire:key="my-event-{{ $event['id'] }}"
            >

                <div @class(['club-my-event-summary', 'is-closed' => $status === 5])>

                    <div class="club-my-event-photo">

                        <x-club.image
                            :src="$event['imagen'] ?? null"
                            :alt="$event['nombre'] ?? ''"
                        />

                        @if ($status === 3)

                            <span class="club-my-event-cancelled">Asistencia cancelada</span>

                        @endif

                    </div>

                    <div class="club-my-event-information">

                        <h2>{{ $event['nombre'] ?? '' }}</h2>

                        <div class="club-event-place-rating">

                            <span>{{ $event['lugar'] ?? '' }}</span>

                            <span
                                class="club-event-rating"
                                aria-label="Calificación: {{ $event['calificacion'] ?? 0 }}"
                            >
                                <span>{{ $event['calificacion'] ?? 0 }}</span>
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

                </div>

                <div class="club-my-event-footer">

                    @if ($status === 1)

                        <p>Asistencia | {{ ($event['confirmado'] ?? false) ? 'Por confirmar' : 'Lista de espera' }}</p>

                    @elseif ($status === 3)

                        <p>Asistencia cancelada</p>

                    @elseif ($status === 4)

                        <p aria-label="Asistencia confirmada">Asistencia | <span class="club-highlight">Confirmada</span></p>

                    @elseif ($status === 5)

                        <p>{{ ($event['calificacion'] ?? null) === null ? 'Por calificar' : 'Evento cerrado' }}</p>

                    @endif

                    @if (in_array($status, [1, 4], true))

                        <div class="club-my-event-actions">

                            @if ($status === 4)

                                <a
                                    wire:navigate
                                    href="{{ route('club.events.qr', ['id' => $event['id']], false) }}"
                                >Acceder <img src="{{ asset('assets/socialclub/img/icon/events/qrcode-solid.svg') }}" width="16" height="16" alt=""></a>

                            @elseif ($event['confirmado'] ?? false)

                                <button
                                    type="button"
                                    wire:click="confirm({{ (int) $event['evento_id'] }})"
                                    wire:loading.attr="disabled"
                                >Confirmar</button>

                            @else

                                <span aria-disabled="true">Confirmar</span>

                            @endif

                            <button
                                type="button"
                                data-club-online-only
                                x-data
                                @click="$dispatch('club-confirm', { message: '¿Cancelar la asistencia a este evento y el acceso de tus invitados?', action: () => $wire.cancel({{ (int) $event['evento_id'] }}) })"
                                wire:loading.attr="disabled"
                            >Cancelar</button>

                        </div>

                    @elseif ($status === 5 && ($event['calificacion'] ?? null) === null)

                        <div class="club-my-event-actions">

                            <a
                                wire:navigate
                                href="{{ route('club.events.rate', ['id' => $event['evento_id']], false) }}"
                            >Calificar evento</a>

                        </div>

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
