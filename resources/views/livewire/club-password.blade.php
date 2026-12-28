{{-- Presenta el cambio obligatorio de contraseña. --}}

<section class="club-section">

    <h1>Cambia tu contraseña</h1>

    <p>Por seguridad debes cambiar tu contraseña antes de continuar.</p>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    <form
        wire:submit="save"
        class="club-fields"
    >

        <x-club.password-input
            model="password"
            label="Nueva contraseña"
        />

        <x-club.password-input
            model="password_confirmation"
            label="Confirmar contraseña"
        />

        <button
            type="submit"
            class="club-button"
            wire:loading.attr="disabled"
        >Cambiar y entrar</button>

    </form>

</section>
