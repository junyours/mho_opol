import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

function readApiToken() {
    try {
        return localStorage.getItem('api_token') || '';
    } catch (_) {
        return '';
    }
}

// Connection details come from the server at render time (see
// window.__REVERB_CONFIG__ in layouts/app.blade.php) so a build deployed to a
// different host still talks to that host's Reverb. Vite's VITE_* values are
// only a fallback for pages rendered without the dashboard layout.
const runtimeConfig =
    (typeof window !== 'undefined' && window.__REVERB_CONFIG__) || {};

const reverbKey = runtimeConfig.key || import.meta.env.VITE_REVERB_APP_KEY;
const reverbHost = runtimeConfig.host || import.meta.env.VITE_REVERB_HOST;
const reverbPort = Number(
    runtimeConfig.port || import.meta.env.VITE_REVERB_PORT || 8080
);
const reverbScheme =
    runtimeConfig.scheme || import.meta.env.VITE_REVERB_SCHEME || 'http';

console.log('[Echo] Initializing with host:', reverbHost, 'port:', reverbPort);

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: reverbKey,
    wsHost: reverbHost,
    wsPort: reverbPort,
    wssPort: reverbPort,
    forceTLS: reverbScheme === 'https',
    enabledTransports: ['ws', 'wss'],
    authorizer: (channel) => ({
        authorize: (socketId, callback) => {
            const token = readApiToken();
            const headers = {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            };

            if (token) {
                headers.Authorization = 'Bearer ' + token;
            }

            // Prefixed with the deployment base path (exposed by app.blade.php):
            // a root-relative URL would 404 when the app is served from a
            // sub-directory, silently breaking every private channel.
            window.axios
                .post((window.__APP_BASE__ || '') + '/api/broadcasting/auth', {
                    socket_id: socketId,
                    channel_name: channel.name,
                }, { headers })
                .then((response) => {
                    console.log('[Echo] Auth success for channel:', channel.name);
                    callback(null, response.data);
                })
                .catch((error) => {
                    console.error('[Echo] Auth failed for channel:', channel.name, error.response ? error.response.status : error);
                    callback(error);
                });
        },
    }),
});

// Connection status logging deferred to avoid race with Pusher init
setTimeout(function () {
    try {
        if (window.Echo && window.Echo.connector && window.Echo.connector.pusher) {
            var conn = window.Echo.connector.pusher.connection;
            conn.bind('connected', function () {
                console.log('[Echo] Connected to Reverb, socket ID:', window.Echo.socketId());
            });
            conn.bind('disconnected', function () {
                console.warn('[Echo] Disconnected from Reverb');
            });
            conn.bind('error', function (err) {
                console.error('[Echo] Reverb connection error:', err);
            });
        }
    } catch (_) {}
}, 100);
