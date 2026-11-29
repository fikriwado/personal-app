import { onBeforeUnmount, ref } from 'vue';
import { http } from '@/lib/http';
import { status } from '@/routes/app/whatsapp/devices';
import type { WhatsAppDevice, WhatsAppDevicePayload } from '@/types/whatsapp';

export function usePairingPoll(
    onConnected: (device: WhatsAppDevice) => void,
    intervalMs = 3000,
) {
    const isPolling = ref(false);

    let timer: ReturnType<typeof setInterval> | null = null;
    let deviceId: string | null = null;

    function stop(): void {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }

        isPolling.value = false;
    }

    function start(id: string): void {
        stop();

        deviceId = id;
        isPolling.value = true;

        timer = setInterval(async () => {
            if (deviceId === null) {
                return;
            }

            try {
                const { device } = await http.get<WhatsAppDevicePayload>(
                    status(deviceId).url,
                );

                if (device.status === 'connected') {
                    stop();
                    onConnected(device);
                }
            } catch {
                // Keep polling; GOWA may be briefly unreachable while the phone links.
            }
        }, intervalMs);
    }

    onBeforeUnmount(stop);

    return { isPolling, start, stop };
}
