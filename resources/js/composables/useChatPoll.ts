import { onBeforeUnmount, onMounted } from 'vue';

export function useChatPoll(
    callback: (tick: number) => Promise<void> | void,
    interval = 4000,
) {
    let timer: number | null = null;
    let busy = false;
    let count = 0;

    async function tick(): Promise<void> {
        if (document.hidden || busy) {
            return;
        }

        busy = true;
        count += 1;

        try {
            await callback(count);
        } catch {
            // Polling is best-effort; keep the previous state on failure.
        } finally {
            busy = false;
        }
    }

    function onVisibilityChange(): void {
        if (!document.hidden) {
            void tick();
        }
    }

    onMounted(() => {
        timer = window.setInterval(() => void tick(), interval);
        document.addEventListener('visibilitychange', onVisibilityChange);
    });

    onBeforeUnmount(() => {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }

        document.removeEventListener('visibilitychange', onVisibilityChange);
    });

    return { tick };
}
