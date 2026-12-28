/**
 * Coordina el indicador de carga durante las peticiones y la navegación.
 */

export function installLoadingScreen({
    document,
    window,
    Livewire
}) {
    const requests = new Set();
    let navigating = false;
    const update = () => {
        const loading = navigating || requests.size > 0;
        const overlay = document.getElementById('club-loading');
        if (overlay) overlay.hidden = !loading;
        document.getElementById('main-content')?.setAttribute('aria-busy', String(loading));
    };
    const navigate = () => {
        navigating = true;
        update();
    };

    Livewire.interceptMessage(({
        onSend,
        onFinish
    }) => {
        const request = {};
        onSend(() => {
            requests.add(request);
            update();
        });
        onFinish(() => {
            requests.delete(request);
            update();
        });
    });

    document.addEventListener('livewire:navigate', (event) => {
        if (event.defaultPrevented) return;
        if (event.detail?.history && event.detail?.cached) {
            navigating = false;
            update();
            return;
        }
        const destination = event.detail?.url;
        const localPages = JSON.parse(document.body?.dataset.clubLocalPages ?? '[]');
        const url = destination ? new URL(destination, window.location.href) : null;
        if (url && url.origin === window.location.origin && localPages.includes(url.pathname)) {
            navigating = false;
            update();
            return;
        }
        navigate();
    });
    document.addEventListener('livewire:navigated', () => {
        navigating = false;
        update();
    });
    Livewire.interceptRequest(({
        onFailure,
        onCancel
    }) => {
        const stop = () => {
            navigating = false;
            update();
        };
        onFailure(stop);
        onCancel(stop);
    });
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented || event.target.hasAttribute('wire:submit')) return;
        if (new URL(event.target.action, window.location.href).origin === window.location.origin) navigate();
    });
    window.addEventListener('beforeunload', navigate);
    window.addEventListener('pageshow', () => {
        navigating = false;
        requests.clear();
        update();
    });
    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            navigating = false;
            update();
        }
    });
}
