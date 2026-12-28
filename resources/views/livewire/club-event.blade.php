{{-- Presenta el detalle y la inscripción a un evento. --}}

<x-club.refreshable class="club-section">

    <x-club.back :href="route('club.events', absolute: false)">‹ Eventos</x-club.back>

    @if ($confirmed === null)

        <x-club.status
            :notice="$notice"
            :tone="$noticeTone"
        />

    @endif

    @if ($event !== [])

        <x-club.gallery
            :images="$event['imagenes'] ?? []"
            :alt="$event['nombre'] ?? ''"
        />

        <h1>{{ $event['nombre'] ?? '' }}</h1>

        <p>{{ $event['lugar'] ?? '' }}</p>

        <p>{{ $event['participantes'] ?? '' }}p · {{ $event['fecha'] ?? '' }} · {{ $event['horario'] ?? '' }}</p>

        <div class="club-description">{{ html_entity_decode(strip_tags($event['descripcion'] ?? '')) }}</div>

        @if ($confirmed !== null)

            <section
                class="club-confirmation"
                role="region"
                aria-label="Confirmar reservación"
            >

                <h2>{{ $confirmed ? 'Confirma tu asistencia' : 'Lista de espera' }}</h2>

                <p>{{ $confirmed ? '¿Deseas confirmar tu asistencia al evento?' : 'Has entrado en la lista de espera. Te avisaremos cuando haya un lugar disponible.' }}</p>

                <x-club.status
                    :notice="$notice"
                    :tone="$noticeTone"
                />

                <button
                    type="button"
                    wire:click="confirm()"
                    wire:loading.attr="disabled"
                    class="club-button"
                >Confirmar</button>

                <button
                    type="button"
                    x-data
                    @click="$dispatch('club-confirm', { message: '¿Descartar esta reservación?', action: () => $wire.discard() })"
                    data-club-online-only
                    wire:loading.attr="disabled"
                    class="club-button secondary"
                >Cancelar</button>

            </section>

        @elseif (in_array((int) ($event['status'] ?? 0), [1,4], true))

            <div class="club-fields club-event-registered-guests">

                <label for="club-event-guests">Invitados</label>

                <input
                    id="club-event-guests"
                    type="text"
                    value="{{ $event['asistentes'] ?? '—' }} {{ (int) ($event['asistentes'] ?? 0) === 1 ? 'invitado' : 'invitados' }}"
                    disabled
                >

            </div>

            <div class="club-event-detail-actions">

                <x-club.back :href="route('club.events', absolute: false)">Regresar</x-club.back>

                <button
                    x-data
                    @click="$dispatch('club-confirm', { message: '¿Cancelar tu participación y el acceso de tus invitados?', action: () => $wire.cancel() })"
                    data-club-online-only
                    wire:loading.attr="disabled"
                    class="club-button"
                >Cancelar participación</button>

            </div>

        @elseif (! ($event['past'] ?? false) && ! ($event['agotado'] ?? false) && ! in_array((int) ($event['status'] ?? 0), [3,5], true))

            <form
                wire:submit="reserve"
                class="club-fields"
            >

                @if (($event['maximo_acompanantes'] ?? 0) > 0)

                    <label>

                        Invitados

                        <select wire:model="guests">

                            @for ($i = 0; $i <= (int) $event['maximo_acompanantes']; $i++)

                                <option value="{{ $i }}">{{ $i }} invitado(s)</option>

                            @endfor

                        </select>

                    </label>

                @endif

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="club-button"
                >{{ ($event['lista_espera'] ?? false) ? 'Entrar a la lista de espera' : 'Reservar' }}</button>

            </form>

        @else

            <p class="club-empty">{{ ($event['agotado'] ?? false) ? 'Agotado' : 'Evento cerrado o participación cancelada' }}</p>

        @endif

    @endif

</x-club.refreshable>
