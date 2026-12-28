{{-- Presenta el monedero y sus movimientos. --}}

<x-club.refreshable>

    <div class="club-profile-hero">

        <h1>e-Wallet</h1>

        <a
            wire:navigate
            class="club-profile-qr"
            href="{{ route('club.wallet.qr', absolute: false) }}"
            aria-label="Mostrar QR para pagar"
        >

            <x-club.qr
                kind="wallet"
                :card="$card"
                :white="true"
                :fallback="$card['card_key_white'] ?? null"
                alt="Código de monedero"
            />

        </a>

        <h2>{{ $card['name'] ?? '' }}</h2>

        <p>{{ $card['email'] ?? '' }}</p>

    </div>

    <div class="club-sheet">

        <x-club.status
            :notice="$notice"
            :tone="$noticeTone"
        />

        <div class="club-balance">{{ $balance }}@if($cents !== null)<sup>{{ $cents }}</sup>@endif</div>

        <p class="text-center">Puntos disponibles</p>

        <div class="club-table-scroll">

            <table>

                <caption class="sr-only">Mis movimientos</caption>

                <thead>

                    <tr>

                        <th>Fecha</th>

                        <th>Movimiento</th>

                        <th>Concepto</th>

                        <th>Puntos</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($wallet['movements'] ?? [] as $movement)

                        <tr>

                            <td>{{ $movement['date'] ?? '' }}</td>

                            <td>{{ $movement['movement'] ?? '' }}</td>

                            <td>{{ $movement['concept'] ?? '' }}</td>

                            <td>{{ $movement['cost'] ?? '' }}</td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="4">No hay movimientos disponibles.</td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</x-club.refreshable>
