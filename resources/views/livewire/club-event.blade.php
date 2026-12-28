{{-- Presenta el detalle y la inscripción a un evento. --}}

<x-club.refreshable class="club-section">

    <a
        wire:navigate
        class="club-back"
        href="{{ route('club.events', absolute: false) }}"
    >‹ Eventos</a>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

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

                <button
                    wire:click="confirm"
                    wire:loading.attr="disabled"
                    class="club-button"
                >Confirmar</button>

                <button
                    x-data
                    @click="$dispatch('club-confirm', { message: '¿Descartar esta reservación?', action: () => $wire.discard() })"
                    data-club-online-only
                    wire:loading.attr="disabled"
                    class="club-button secondary"
                >Cancelar</button>

            </section>

        @elseif (in_array((int) ($event['status'] ?? 0), [1,4], true))

            <button
                x-data
                @click="$dispatch('club-confirm', { message: '¿Cancelar tu participación y el acceso de tus invitados?', action: () => $wire.cancel() })"
                data-club-online-only
                wire:loading.attr="disabled"
                class="club-button secondary"
            >Cancelar participación</button>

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
