{{-- Presenta los avisos, los errores de validación y el estado de conexión. --}}

@props (['notice' => '', 'tone' => 'error'])

<div
    class="club-status"
    aria-live="polite"
>

    <p wire:offline class="club-notice">Sin conexión. Conéctate para consultar y actualizar tus datos.</p>

    @if ($notice !== '')

        <p role="alert" @class(['club-notice', 'success' => $tone === 'success'])>{{ $notice }}</p>

    @endif

    @if (session('club_success'))

        <p role="status" class="club-notice success">{{ session('club_success') }}</p>

    @endif

    @if ($errors->any())

        <ul
            class="club-notice"
            role="alert"
        >

            @foreach ($errors->all() as $error)

                <li>{{ $error }}</li>

            @endforeach

        </ul>

    @endif

</div>
