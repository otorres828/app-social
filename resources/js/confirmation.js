/**
 * Gestiona la alerta de confirmación y la acción pendiente del usuario.
 */

export function createConfirmation() {
    return {
        message: '',
        action: null,
        open({
            message,
            action
        }) {
            if (this.$refs.dialog.open || typeof action !== 'function') return;
            this.message = message;
            this.action = action;
            this.$refs.dialog.showModal();
        },
        confirm() {
            const action = this.action;
            this.action = null;
            this.$refs.dialog.close();
            action?.();
        },
        dismiss() {
            this.action = null;
            this.$refs.dialog.close();
        },
    };
}
