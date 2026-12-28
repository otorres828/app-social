{{-- Presenta la calificación de eventos. --}}

<section class="club-section">

    <a
        wire:navigate
        class="club-back"
        href="{{ route('club.events.mine', absolute: false) }}"
    >‹ Mis eventos</a>

    <h1>Calificar evento</h1>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    @if ($event !== [])

        <x-club.gallery
            :images="$event['imagenes'] ?? []"
            :alt="$event['nombre'] ?? ''"
        />

        <h2>{{ $event['nombre'] ?? '' }}</h2>

        <form
            wire:submit="save"
            class="club-fields"
        >

            <fieldset class="club-rating">

                <legend>Tu calificación</legend>

                @foreach ([1 => 'Muy malo', 2 => 'Malo', 3 => 'Regular', 4 => 'Bueno', 5 => 'Excelente'] as $score => $label)

                    <label>

                        <input
                            type="radio"
                            wire:model="rating"
                            value="{{ $score }}"
                            required
                        >

                        <span class="club-stars">{{ str_repeat('★', $score) }}</span>

                        <span>{{ $label }}</span>

                    </label>

                @endforeach

            </fieldset>

            <label>

                Comentarios

                <textarea
                    wire:model="comments"
                    maxlength="5000"
                    rows="4"
                ></textarea>

            </label>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="club-button"
            >Enviar calificación</button>

        </form>

    @endif

</section>
