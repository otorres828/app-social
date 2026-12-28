{{-- Presenta la creación y edición de reservaciones. --}}

<section class="club-section">

    <a
        wire:navigate
        class="club-back"
        href="{{ route($editing ? 'club.reservations' : ($privateSpace ? 'club.spaces.available' : 'club.spaces'), absolute: false) }}"
    >‹ Regresar</a>

    <h1>{{ $editing ? 'Editar reservación' : 'Reservar' }}</h1>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    @if ($space !== [])

        <x-club.image
            :src="$space['detail_photo'] ?? null"
            :alt="$space['name'] ?? ''"
            class="club-detail-photo"
        />

        <h2>{{ $space['name'] ?? '' }}</h2>

        <p>{{ $space['capacity'] ?? '' }} personas</p>

        <div class="club-description">{{ html_entity_decode(strip_tags($space['description'] ?? '')) }}</div>

        @if ($createdId !== null)

            <section
                class="club-confirmation"
                aria-label="Reservación realizada"
            >

                <h2>Tu reservación se ha realizado</h2>

                <p>Puedes consultar los detalles en Mis reservaciones.</p>

                <a
                    wire:navigate
                    class="club-button"
                    href="{{ route('club.reservations', absolute: false) }}"
                >Confirmar</a>

                <button
                    x-data
                    @click="$dispatch('club-confirm', { message: '¿Cancelar esta reservación?', action: () => $wire.cancelCreated() })"
                    wire:loading.attr="disabled"
                    class="club-button secondary"
                >Cancelar reservación</button>

            </section>

        @else

            <form
                wire:submit="save"
                class="club-fields"
            >

                @if ($editing)

                    <p>{{ $reservation['date'] ?? $date }} · {{ $reservation['hour'] ?? '' }}</p>

                    <p>La fecha y el horario de la reservación se conservan.</p>

                @elseif ($privateSpace)

                    <p>{{ $date }} · {{ $start }} — {{ $end }}</p>

                @else

                    <x-club.schedule />

                @endif

                <label>

                    Número de invitados

                    <select wire:model="guests">

                        @for ($i = 0; $i < (int) ($space['capacity'] ?? 0); $i++)

                            <option value="{{ $i }}">{{ $i }} invitado(s)</option>

                        @endfor

                    </select>

                </label>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="club-button"
                >{{ $editing ? 'Guardar cambios' : 'Reservar' }}</button>

            </form>

        @endif

    @endif

</section>
