{{-- Presenta las reservaciones del usuario. --}}

<x-club.refreshable class="club-section club-reservations-screen">

    <h1>Mis Reservaciones</h1>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    <div class="club-cards">

        @forelse ($reservations as $reservation)

            @php ($status = (int) $reservation['status'])

            @php ($inactive = in_array($status, [3, 6, 11], true))

            <article
                class="club-card club-reservation-card"
                wire:key="reservation-{{ $reservation['id'] }}"
            >

                <x-club.image
                    :src="$reservation['space_photo'] ?? null"
                    :alt="$reservation['space_name'] ?? ''"
                />

                <div class="club-card-body">

                    <h2>{{ $reservation['space_name'] ?? '' }}</h2>

                    <dl class="club-reservation-meta">

                        @foreach ([['users_on.svg', 'Personas', ($reservation['guests'] ?? '').'p'], ['icon-eventos-calendar-active.svg', 'Fecha', $reservation['date'] ?? ''], ['icon-eventos-oclock-active.svg', 'Horario', $reservation['hour'] ?? '']] as [$icon, $label, $value])

                            <div>

                                <dt><img src="{{ asset('assets/socialclub/img/icon/events/'.$icon) }}" width="13" height="13" alt="{{ $label }}"></dt>

                                <dd>{{ $value }}</dd>

                            </div>

                        @endforeach

                    </dl>

                </div>

                <div class="club-reservation-actions">

                    @if ($status === 7)

                        <span class="club-highlight">Asistió</span>

                    @elseif ($inactive)

                        <span aria-disabled="true" class="club-reservation-access">Acceder <img src="{{ asset('assets/socialclub/img/icon/events/qrcode-solid.svg') }}" width="16" height="16" alt=""></span>

                        <span aria-disabled="true">Cancelar Reservación</span>

                    @else

                        <a
                            wire:navigate
                            class="club-reservation-access"
                            href="{{ route('club.reservations.qr', ['id' => $reservation['id']], false) }}"
                        >Acceder <img src="{{ asset('assets/socialclub/img/icon/events/qrcode-solid.svg') }}" width="16" height="16" alt=""></a>

                        <button
                            data-club-online-only
                            type="button"
                            x-data
                            @click="$dispatch('club-confirm', { message: '¿Estás seguro de cancelar la reservación?', action: () => $wire.cancel({{ (int) $reservation['id'] }}) })"
                            wire:loading.attr="disabled"
                        >Cancelar Reservación</button>

                    @endif

                </div>

                @if ($inactive)

                    <div class="club-reservation-inactive"><span>{{ $status === 3 ? 'Cancelada' : 'Anterior' }}</span></div>

                @endif

            </article>

        @empty

            @if ($notice === '')

                <p class="club-empty">Aún no tienes reservaciones.</p>

            @endif

        @endforelse

    </div>

</x-club.refreshable>
