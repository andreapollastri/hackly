import { usePoll } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Reloads the given props while something is running (a scan, an update), and stops when it is done.
 */
export function useLivePoll(active: boolean, only: string[], interval = 4_000) {
    const { start, stop } = usePoll(interval, { only }, { autoStart: false, keepAlive: false });

    useEffect(() => {
        if (active) {
            start();
        } else {
            stop();
        }

        return () => stop();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [active]);
}
