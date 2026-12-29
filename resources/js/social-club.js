/**
 * Inicializa Livewire, Alpine y los comportamientos compartidos de Social Club.
 */

import {
    Livewire,
    Alpine
} from '../../vendor/livewire/livewire/dist/livewire.esm.js';
import {
    createPullRefresh
} from './pull-refresh.js';
import {
    installLoadingScreen
} from './loading-screen.js';
import {
    createConfirmation
} from './confirmation.js';
import {
    installBackNavigation
} from './back-navigation.js';
import {
    installOffline
} from './offline.js';
import {
    installBiometricLogin
} from './biometric-login.js';

Alpine.data('clubPullRefresh', createPullRefresh);
Alpine.data('clubConfirmation', createConfirmation);
installOffline({
    document,
    window,
    Alpine
});
installBiometricLogin({
    window,
    Livewire
});
installLoadingScreen({
    document,
    window,
    Livewire
});
installBackNavigation({
    document,
    window,
    Livewire
});

window.addEventListener('pagehide', () => {
    document.body.style.visibility = 'hidden';
});
window.addEventListener('pageshow', (event) => {
    if (event.persisted) window.location.reload();
    else document.body.style.visibility = '';
});

Livewire.start();
