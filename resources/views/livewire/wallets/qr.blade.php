{{-- Presenta el detalle QR de pago del monedero. --}}

<x-club.refreshable class="club-section club-qr-screen">

    <a
        wire:navigate
        class="club-back"
        href="{{ route('club.wallet', absolute: false) }}"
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
                kind="wallet"
                :card="$card"
                alt="Código QR del monedero"
            />

        </div>

        <p>Muestra tu código QR para pagar</p>

    @endif

</x-club.refreshable>
