/**
 * Restaura la pantalla anterior desde el historial de Livewire cuando corresponde al usuario y al destino esperado.
 */

export function installBackNavigation({
    document,
    window,
    Livewire
}) {
    const context = () => document.body?.dataset.clubSessionContext ?? '';
    let currentUrl = window.location.href;
    let pending = null;
    let previous = null;
    let returning = false;

    document.addEventListener('livewire:navigate', (event) => {
        if (event.defaultPrevented) return;
        pending = event.detail?.history || !event.detail?.url ? null : {
            from: currentUrl,
            to: new URL(event.detail.url, currentUrl).href,
            context: context(),
        };
    });

    document.addEventListener('livewire:navigated', () => {
        currentUrl = window.location.href;
        previous = pending && pending.to === currentUrl && pending.context !== '' &&
            pending.context === context() ? pending : null;
        pending = null;
        returning = false;
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-club-back]');
        if (!button || button.disabled || event.defaultPrevented) return;
        event.preventDefault();
        if (returning) return;

        const destination = new URL(button.dataset.clubBack, window.location.href);
        if (destination.origin !== window.location.origin) return;
        if (previous && previous.from === destination.href && previous.to === window.location.href &&
            previous.context === context()) {
            previous = null;
            returning = true;
            window.history.back();
            return;
        }

        Livewire.navigate(destination.href);
    });
}
