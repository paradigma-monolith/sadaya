/**
 * Determine whether Laravel Reverb should be initialized in the current browser context.
 * Prevents browsers on public HTTPS origins from opening futile ws://localhost connections
 * when Reverb is disabled or only bound to localhost.
 *
 * @returns {boolean}
 */
export function isReverbEnabled() {
    if (import.meta.env.VITE_REVERB_ENABLED === 'false') {
        return false;
    }

    const appKey = import.meta.env.VITE_REVERB_APP_KEY || '';
    if (!appKey) {
        return false;
    }

    if (typeof window !== 'undefined' && import.meta.env.VITE_REVERB_ENABLED !== 'true') {
        const browserHost = window.location.hostname;
        const isLocalOrigin = browserHost === 'localhost' || browserHost === '127.0.0.1';
        const host = import.meta.env.VITE_REVERB_HOST || '';
        const pointsToLocalReverb = !host || host === 'localhost' || host === '127.0.0.1';
        if (!isLocalOrigin && pointsToLocalReverb) {
            return false;
        }
    }

    return true;
}
