{{-- Presenta el perfil y la membresía del usuario. --}}

<x-club.refreshable>

    <div class="club-profile-hero">

        <h1>Mi Perfil</h1>

        <a
            wire:navigate
            class="club-profile-qr"
            href="{{ route('club.profile.qr', absolute: false) }}"
            aria-label="Mostrar mi código QR"
        >

            <x-club.qr
                kind="profile"
                :card="$partner"
                :white="true"
                :fallback="$partner['card_key_white'] ?? null"
                alt="Mi código QR de acceso"
            />

        </a>

        <h2>{{ $partner['name'] ?? '' }}</h2>

        <p>{{ $partner['email'] ?? '' }}</p>

    </div>

    <div class="club-sheet club-profile-menu">

        <x-club.status
            :notice="$notice"
            :tone="$noticeTone"
        />

        @if ($partner !== [])

            @if ($daypass)

                <details
                    class="club-membership"
                    open
                >

                    <summary>Daypass</summary>

                    <dl>

                        @foreach (['assigned' => 'Asignados', 'used' => 'Usados', 'available' => 'Disponibles'] as $key => $label)

                            <div>

                                <dt>{{ $label }}</dt>

                                <dd>{{ $partner[$key] ?? '' }}</dd>

                            </div>

                        @endforeach

                    </dl>

                    <p>Vigencia {{ $partner['validity'] ?? '' }}</p>

                    @if ($partner['canGenerate'] ?? false)

                        <a
                            wire:navigate
                            class="club-button"
                            href="{{ route('club.daypass', absolute: false) }}"
                        >Generar Daypass</a>

                    @endif

                </details>

            @else

                <details class="club-membership">

                    <summary><img src="{{ asset('assets/socialclub/img/icon/menu-perfil/icon-perfil-membresia.svg') }}" width="25" height="25" alt=""><span>Mi membresía</span><span class="club-membership-chevron" aria-hidden="true">⌄</span></summary>

                    <dl>

                        @foreach (['clave' => 'Miembro', 'status' => 'Estado', 'member_since' => 'Miembro desde', 'member_until' => 'Fecha de renovación'] as $key => $label)

                            <div>

                                <dt>{{ $label }}</dt>

                                <dd>{{ $partner[$key] ?? '' }}</dd>

                            </div>

                        @endforeach

                    </dl>

                </details>

            @endif

            <div class="club-menu">
                @foreach([['club.wallet', $daypass ? 'E-wallet' : 'Mis movimientos', 'icon-perfil-movimientos.svg'], ['club.events.mine', 'Mis eventos', 'icon-perfil-eventos.svg'], ['club.reservations', 'Mis reservaciones', 'icon-perfil-reservaciones.svg'], ['club.notifications', 'Mis notificaciones', 'icon-perfil-notifications.svg'], ['club.regulation', 'Reglamento', 'icon-perfil-reglamento.svg']] as [$name, $label, $icon])
                    <a wire:navigate href="{{ route($name, absolute: false) }}"><img src="{{ asset('assets/socialclub/img/icon/menu-perfil/'.$icon) }}" width="25" height="25" alt=""><span>{{ $label }}</span><span aria-hidden="true">›</span></a>
                @endforeach
            </div>

        @endif

        <x-club.logout />

    </div>

</x-club.refreshable>
