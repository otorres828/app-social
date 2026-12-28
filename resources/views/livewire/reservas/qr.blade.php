{{-- Presenta el detalle QR de una reservación. --}}

<x-club.refreshable class="club-section club-qr-screen club-reservation-qr-screen">

    <x-club.back :href="route('club.reservations', absolute: false)" />

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    @if ($card !== [])

        <h1>{{ $card['name'] ?? '' }}</h1>

        <p>{{ $card['email'] ?? '' }}</p>

        <div class="club-access-qr">

            <x-club.image
                :src="\App\Support\ClubQrCode::imageSource($card['qr'] ?? null)"
                alt="Código QR de la reservación"
            />

        </div>

        <p>Muestra tu código QR al entrar</p>

    @endif

</x-club.refreshable>
