/**
 * define import
 */
import type Echo from 'laravel-echo';

/**
 * define types
 */
type ReverbEcho = Echo<'reverb'>;

/**
 * define variable
 *
 * One socket per browser tab, created on first use. It never exists during SSR: every entry point returns
 * early without `window`, and laravel-echo / pusher-js are imported lazily, so neither the server render nor
 * pages without a subscriber load them.
 */
const MAX_FAILED_ATTEMPTS = 3;
let connection: Promise<ReverbEcho | null> | null = null;

/**
 * the `X-XSRF-TOKEN` header Laravel accepts on state-changing requests, read fresh from the cookie each time
 */
export function xsrfHeaders(): Record<string, string> {
    if (typeof document === 'undefined') return {};
    const match = /(?:^|;\s*)XSRF-TOKEN=([^;]*)/.exec(document.cookie);
    return match ? { 'X-XSRF-TOKEN': decodeURIComponent(match[1]) } : {};
}

/**
 * the shared Echo client, or null when realtime is unavailable (server side, no VITE_REVERB_APP_KEY, or the
 * libraries failed to load)
 */
export function getEcho(): Promise<ReverbEcho | null> {
    if (typeof window === 'undefined') return Promise.resolve(null);
    connection ??= connect();
    return connection;
}

/**
 * build the Reverb client from the VITE_REVERB_* variables
 */
async function connect(): Promise<ReverbEcho | null> {
    const env = import.meta.env;
    const key = typeof env.VITE_REVERB_APP_KEY === 'string' ? env.VITE_REVERB_APP_KEY : '';
    if (!key) return null;

    try {
        const [{ default: EchoClient }, { default: Pusher }] = await Promise.all([
            import('laravel-echo'),
            import('pusher-js'),
        ]);
        const forceTLS = (env.VITE_REVERB_SCHEME || 'https') === 'https';
        const port = Number(env.VITE_REVERB_PORT) || (forceTLS ? 443 : 80);

        const echo: ReverbEcho = new EchoClient({
            broadcaster: 'reverb',
            key,
            wsHost:
                typeof env.VITE_REVERB_HOST === 'string' && env.VITE_REVERB_HOST
                    ? env.VITE_REVERB_HOST
                    : window.location.hostname,
            wsPort: port,
            wssPort: port,
            forceTLS,
            enabledTransports: ['ws', 'wss'],
            Pusher,
            withoutInterceptors: true,
            channelAuthorization: { endpoint: '/broadcasting/auth', transport: 'ajax', headersProvider: xsrfHeaders },
        });
        giveUpWhenUnreachable(echo);
        return echo;
    } catch {
        return null;
    }
}

/**
 * pusher-js retries forever while the server is down; stop after a few failed attempts so a dev machine
 * without Reverb gets a quiet console. The bell still works: it fetches on load, only live updates stop.
 */
function giveUpWhenUnreachable(echo: ReverbEcho) {
    let failures = 0;
    echo.connector.pusher.connection.bind('state_change', ({ current }: { current: string }) => {
        if (current === 'connected') {
            failures = 0;
        } else if (current === 'unavailable' || current === 'failed') {
            failures += 1;
            if (failures >= MAX_FAILED_ATTEMPTS || current === 'failed') echo.disconnect();
        }
    });
}

/**
 * listen for one event on private channels; returns the function that leaves them again. Safe to call
 * anywhere: without a socket it does nothing.
 */
export function listenPrivate<TPayload>(
    channels: string[],
    event: string,
    callback: (payload: TPayload) => void,
): () => void {
    let stopped = false;
    let echo: ReverbEcho | null = null;

    void getEcho().then((connected) => {
        if (stopped || !connected) return;
        echo = connected;
        for (const name of channels) connected.private(name).listen(event, callback);
    });

    return () => {
        stopped = true;
        for (const name of channels) echo?.leave(name);
    };
}
