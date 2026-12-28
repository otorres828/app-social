{{-- Presenta el envío de invitaciones Daypass. --}}

<x-club.refreshable class="club-section">

    <h1>Daypass</h1>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    @if ($partner['canGenerate'] ?? false)

        @if ($reservations === [])

            <p class="club-empty">Debes contar con una reservación confirmada con invitados disponibles antes de dar de alta el Daypass.</p>

            <a
                wire:navigate
                class="club-button"
                href="{{ route('club.spaces', absolute: false) }}"
            >Realizar una nueva reservación</a>

        @else

            <form
                wire:submit="save"
                class="club-fields"
            >

                <label>

                    Selecciona la reservación

                    <select
                        wire:model="reservation"
                        required
                    >

                        <option value="">Seleccionar</option>

                        @foreach ($reservations as $item)

                            <option value="{{ $item['id'] }}">{{ $item['id'] }} · {{ $item['space_name'] ?? '' }} · {{ $item['short_date'] ?? $item['date'] ?? '' }} · {{ $item['start_hour'] ?? '' }} · {{ $item['available'] }} invitado(s)</option>

                        @endforeach

                    </select>

                </label>

                @if ($registers !== [])

                    <label>

                        Buscador de invitados

                        <input
                            type="text"
                            wire:model="register_name"
                            list="club-registers"
                            maxlength="500"
                        >

                        <datalist id="club-registers">

                            @foreach ($registers as $item)

                                <option value="{{ $item['name'].' ('.$item['email'].')' }}"></option>

                            @endforeach

                        </datalist>

                    </label>

                    <p>Si tu invitado aún no está registrado puedes ingresar sus datos.</p>

                @endif

                @if ($categories !== [])

                    <label>

                        Tipo de invitado

                        <select wire:model="register_category">

                            <option value="">Seleccionar</option>

                            @foreach ($categories as $item)

                                <option value="{{ $item['id'] }}">{{ $item['name'] }}</option>

                            @endforeach

                        </select>

                    </label>

                @endif

                <label>

                    Nombre completo

                    <input
                        type="text"
                        wire:model="name"
                        autocomplete="name"
                        maxlength="255"
                    >

                </label>

                <label>

                    Teléfono

                    <input
                        type="tel"
                        wire:model="phone_number"
                        autocomplete="tel"
                        maxlength="30"
                    >

                </label>

                <label>

                    Email

                    <input
                        type="email"
                        wire:model="email"
                        autocomplete="email"
                        maxlength="255"
                    >

                </label>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="club-button"
                >Enviar Daypass</button>

            </form>

        @endif

    @endif

</x-club.refreshable>
