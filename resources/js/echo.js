import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

export function createRecepLinkEcho() {
    if (window.Echo) {
        return window.Echo;
    }

    const configuredHost = import.meta.env.VITE_REVERB_HOST || '127.0.0.1';
    const isLocalConfigured = configuredHost === '127.0.0.1' || configuredHost === 'localhost';
    const wsHost = isLocalConfigured ? window.location.hostname : configuredHost;

    const scheme = import.meta.env.VITE_REVERB_SCHEME || (window.location.protocol === 'https:' ? 'https' : 'http');
    const port = Number(import.meta.env.VITE_REVERB_PORT || (scheme === 'https' ? 443 : 8080));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY || 'receplink-reverb-key',
        wsHost,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
        },
    });

    return window.Echo;
}

createRecepLinkEcho();
