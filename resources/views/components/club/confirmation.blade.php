{{-- Presenta la alerta compartida para confirmar o cancelar acciones. --}}

<div
    x-data="clubConfirmation"
    @club-confirm.window="open($event.detail)"
    x-on:livewire:navigating.window="dismiss()"
>

    <dialog
        x-ref="dialog"
        class="club-confirm-dialog"
        aria-label="Confirmación"
        aria-describedby="club-confirm-message"
        @cancel.prevent="dismiss()"
        @close="action = null"
    >

        <button
            type="button"
            class="club-confirm-close"
            @click="dismiss()"
            aria-label="Cerrar"
        >×</button>

        <span class="club-confirm-warning" aria-hidden="true">!</span>

        <p id="club-confirm-message" x-text="message"></p>

        <div class="club-confirm-options">

            <button
                type="button"
                @click="confirm()"
            >Sí</button>

            <button
                x-ref="cancel"
                type="button"
                @click="dismiss()"
                autofocus
            >No</button>

        </div>

    </dialog>

</div>
