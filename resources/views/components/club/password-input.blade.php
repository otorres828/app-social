{{-- Presenta un campo de contraseña con control de visibilidad. --}}

@props (['model', 'label', 'autocomplete' => 'new-password'])

<label x-data="{ visible: false }">

    {{ $label }}

    <span class="club-password-field">

        <input
            :type="visible ? 'text' : 'password'"
            type="password"
            wire:model="{{ $model }}"
            autocomplete="{{ $autocomplete }}"
            required
            maxlength="255"
        >

        <button
            type="button"
            @click="visible = !visible"
            :aria-pressed="visible"
            aria-label="Mostrar u ocultar contraseña"
        >
            <img x-show="!visible" src="{{ asset('assets/socialclub/img/icon/icon-login-eye.svg') }}" width="22" height="22" alt="">
            <img x-cloak x-show="visible" src="{{ asset('assets/socialclub/img/icon/icon-login-eye-slash.svg') }}" width="22" height="22" alt="">
        </button>

    </span>

</label>
