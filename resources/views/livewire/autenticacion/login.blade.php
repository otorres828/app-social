{{-- Presenta el inicio de sesión. --}}

<section class="club-login">

    <img
        class="club-login-logo"
        src="{{ asset('assets/socialclub/img/logos/logo_social_club.svg') }}"
        alt="1824 Social Club"
    >

    <h1 class="sr-only">Iniciar sesión</h1>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    <form
        wire:submit="signIn"
        class="club-fields"
    >

        <label>

            Usuario

            <input
                type="text"
                wire:model="username"
                autocomplete="username"
                required
                maxlength="255"
            >

        </label>

        <x-club.password-input
            model="password"
            label="Contraseña"
            autocomplete="current-password"
        />

        @if ($biometricsAvailable)

            <button
                type="button"
                class="club-biometric-login"
                wire:click="signInWithBiometrics"
                wire:loading.attr="disabled"
                data-club-offline-allowed
            >

                <svg
                    width="44"
                    height="44"
                    viewBox="0 0 48 48"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    aria-hidden="true"
                >

                    <path d="M6 16V10a4 4 0 0 1 4-4h6m16 0h6a4 4 0 0 1 4 4v6m0 16v6a4 4 0 0 1-4 4h-6m-16 0h-6a4 4 0 0 1-4-4v-6M16 17v4m16-4v4m-8-4v10h-3m-5 4c4 4 12 4 16 0" />

                </svg>

                <span>{{ $biometricsLabel }}</span>

            </button>

        @endif

        <button
            type="submit"
            class="club-button"
            wire:loading.attr="disabled"
        >Iniciar</button>

    </form>

    <img
        class="club-partners"
        src="{{ asset('assets/socialclub/img/logos/partners_v2.svg') }}"
        alt="Partners"
    >

</section>
