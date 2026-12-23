import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

export function connectRoom({ key, host, port, scheme }, code, onState, onConnection) {
    const echo = new Echo({
        broadcaster: 'reverb',
        Pusher,
        key,
        wsHost: host || window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });

    echo.channel(`versus.${code}`)
        .listen('.versus.room.updated', (event) => onState(event.state))
        .subscribed(() => onConnection(true))
        .error(() => onConnection(false));

    return () => echo.disconnect();
}
