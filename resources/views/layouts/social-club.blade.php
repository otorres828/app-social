{{-- Compone la estructura, la navegación y las alertas compartidas de Social Club. --}}

<!doctype html>

<html
    lang="es"
    data-theme="dark"
>

    <head>

        <meta charset="utf-8">

        <meta
            name="viewport"
            content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover"
        >

        <meta
            name="csrf-token"
            content="{{ csrf_token() }}"
        >

        <meta
            name="theme-color"
            content="#043D45"
        >

        <title>1824 Social Club</title>

        @vite (['resources/css/social-club.css', 'resources/js/social-club.js'])

        @livewireStyles

    </head>

    <body
        @class(['club-app', 'club-reservation-qr-page' => request()->routeIs('club.reservations.qr')])
        data-club-local-pages="{{ json_encode([route('home', absolute: false), route('club.profile.qr', absolute: false), route('club.wallet.qr', absolute: false), ...app(\App\Services\ReservaService::class)->cachedQrPaths(), ...app(\App\Services\EventoService::class)->cachedQrPaths()]) }}"
        data-club-session-context="{{ app(\App\Services\ClubSession::class)->context() }}"
        data-club-connection="{{ app(\App\Services\ClubOfflineStore::class)->offline() ? 'offline' : 'unknown' }}"
        data-club-online-routes="{{ json_encode(['^/eventos/[0-9]+/?$', '^/mis-eventos/[0-9]+/calificar/?$', '^/reservar/.+', '^/mis-reservaciones/[0-9]+/editar/?$', '^/daypass/?$']) }}"
    >

        @php ($signedIn = app(\App\Services\ClubSession::class)->authenticated())

        @php ($fullAccess = $signedIn && session('club.password_updated'))

        @if (config('nativephp-internal.running') && request()->routeIs('login'))

            <div
                class="club-startup"
                x-data
                x-init="$nextTick(() => $el.remove())"
                role="status"
                aria-label="Iniciando Social Club"
            >

                <img
                    src="{{ asset('splash.png') }}"
                    alt="1824 Social Club"
                >

            </div>

        @endif

        @if ($signedIn)

            <p
                x-data
                x-cloak
                x-show="$store.clubConnection.offline"
                class="club-offline-banner"
                role="status"
            >Sin conexión · Solo ves lo último guardado. Conéctate para actualizar.</p>

        @endif

        <main
            id="main-content"
            @class(['club-main', 'club-login-main' => ! $signedIn])
        >

            {{ $slot }}

        </main>

        @if ($fullAccess && ! request()->routeIs('club.profile.qr', 'club.wallet.qr', 'club.events.qr', 'club.reservations.qr', 'club.events.rate', 'club.reservations.edit'))

            <nav
                class="club-nav"
                aria-label="Navegación principal"
            >

                @php ($menu = [
                    ['home', 'icon-navbar-perfil-normal.svg', 'Mi perfil', request()->routeIs('home','club.profile.*','club.notifications','club.regulation')],
                    ['club.events', 'btn-navbar-even-normal.svg', 'Eventos', request()->routeIs('club.events*')],
                ])

                @if (app(\App\Services\ClubSession::class)->isDaypass())

                    @php ($menu[] = ['club.daypass', 'icon-navbar-daypass.svg', 'Daypass', request()->routeIs('club.daypass')])

                @endif

                @php ($menu[] = ['club.spaces', 'icon-navbar-reservar-normal.svg', 'Reservar', request()->routeIs('club.spaces*','club.reservations*')])

                @php ($menu[] = ['club.wallet', 'icon-navbar-ewallet-normal.svg', 'e-Wallet', request()->routeIs('club.wallet*')])

                @foreach ($menu as [$name, $icon, $label, $active])

                    <a
                        wire:navigate
                        href="{{ route($name, absolute: false) }}"
                        @class(['club-nav-item', 'active' => $active])
                        @if($active) aria-current="page" @endif
                    >
                    <img src="{{ asset('assets/socialclub/img/icon/'.($active ? str_replace('-normal.svg', '-active.svg', $icon) : $icon)) }}" alt="" width="25" height="25"><span>{{ $label }}</span>
                </a>

                    @if ($loop->iteration === 2)

                        <div
                            x-data="{ open: false }"
                            class="club-concierge"
                        >

                            <button
                                type="button"
                                class="club-nav-item"
                                @click="open = true"
                                aria-haspopup="dialog"
                                :aria-expanded="open"
                            ><img src="{{ asset('assets/socialclub/img/icon/icon-navbar-concierge.svg') }}" alt="" width="25" height="25"><span>concierge</span></button>

                            <div
                                x-cloak
                                x-show="open"
                                class="club-modal-backdrop"
                                @keydown.escape.window="open = false"
                                @click.self="open = false"
                            >

                                <section
                                    role="dialog"
                                    aria-modal="true"
                                    aria-label="Concierge"
                                    class="club-modal"
                                >

                                    <button
                                        class="club-close"
                                        @click="open = false"
                                        aria-label="Cerrar"
                                    >×</button>

                                    <img
                                        class="club-concierge-logo"
                                        src="{{ asset('assets/socialclub/img/icon/concierge.svg') }}"
                                        alt=""
                                    >

                                    <h2>Concierge</h2>

                                    <a
                                        class="club-button"
                                        href="tel:{{ config('socialclub.concierge_phone') }}"
                                    >Llamar</a>

                                    <a
                                        class="club-button secondary"
                                        href="https://wa.me/{{ config('socialclub.concierge_whatsapp') }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >Enviar mensaje</a>

                                </section>

                            </div>

                        </div>

                    @endif

                @endforeach

            </nav>

        @endif

        <div
            id="club-loading"
            class="club-loading"
            hidden
            role="status"
            aria-live="polite"
            aria-label="Cargando"
        >

            <div class="club-loading-message"><span class="club-spinner" aria-hidden="true"></span><span>Cargando</span></div>

        </div>

        <x-club.confirmation />

        @livewireScriptConfig

    </body>

</html>
