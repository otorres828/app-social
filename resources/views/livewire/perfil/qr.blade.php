{{-- Presenta el detalle QR de acceso del perfil. --}}

<x-club.refreshable class="club-section club-qr-screen">

    <a
        wire:navigate
        class="club-back"
        href="{{ route('home', absolute: false) }}"
    >‹ Regresar</a>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    @if ($card !== [])

        <h1>{{ $card['name'] ?? '' }}</h1>

        <p>{{ $card['email'] ?? '' }}</p>

        <div class="club-access-qr">

            <x-club.qr
                kind="profile"
                :card="$card"
                alt="Código QR del perfil"
            />

        </div>

        <p>Muestra tu código QR al entrar</p>

    @endif

</x-club.refreshable>
