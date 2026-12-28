{{-- Presenta la opción de cerrar sesión y solicita confirmación. --}}

<div
    class="club-logout"
    x-data="{ confirmed: false }"
>

    <button
        type="button"
        class="club-logout-option"
        @click="$dispatch('club-confirm', { message: '¿Deseas cerrar tu sesión?', action: () => { confirmed = true; $refs.logout.requestSubmit() } })"
        aria-haspopup="dialog"
    >
        <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M10 4H5v16h5M9 12h12m-4-4 4 4-4 4" stroke-linecap="round" stroke-linejoin="round" /></svg>
        <span>Cerrar sesión</span>
    </button>

    <form
        x-ref="logout"
        data-club-offline-allowed
        hidden
        method="POST"
        action="{{ route('club.logout', absolute: false) }}"
        @submit="if (!confirmed) { $event.preventDefault() }"
    >
        @csrf
    </form>

</div>
