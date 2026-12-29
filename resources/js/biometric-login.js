/**
 * Espera la validación del evento nativo antes de solicitar el desbloqueo de Livewire.
 */

export function installBiometricLogin({ window, Livewire }) {
    const fetch = window.fetch.bind(window);

    window.fetch = async (input, options = {}) => {
        const response = await fetch(input, options);
        const inputUrl = typeof input === 'string' || input instanceof URL ? input : input.url;
        const url = new URL(inputUrl, window.location.href);

        if (url.origin !== window.location.origin || url.pathname !== '/_native/api/events' || !response.ok) {
            return response;
        }

        try {
            const event = JSON.parse(options.body);
            if (event.event === 'Native\\Mobile\\Events\\Biometric\\Completed' && (await response.clone().json()).success === true) {
                Livewire.dispatch('club:biometric-completed');
            }
        } catch {
            // Una respuesta no válida nunca debe desbloquear la sesión.
        }

        return response;
    };
}
