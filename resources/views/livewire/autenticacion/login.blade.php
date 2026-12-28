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
