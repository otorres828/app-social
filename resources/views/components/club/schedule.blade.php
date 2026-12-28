{{-- Presenta los campos de fecha y horario de una reservación. --}}

<div class="club-fields">

    <label>

        Día de la reservación

        <input
            type="date"
            wire:model="date"
            required
        >

    </label>

    <div class="club-field-row">

        <label>

            Hora inicial

            <input
                type="time"
                wire:model="start"
                min="00:00"
                max="23:00"
                step="600"
                required
            >

        </label>

        <label>

            Hora final

            <input
                type="time"
                wire:model="end"
                min="00:00"
                max="23:00"
                step="600"
                required
            >

        </label>

    </div>

</div>
