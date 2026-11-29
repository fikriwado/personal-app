import { computed, ref, type Ref } from 'vue';
import type { WhatsAppDevice } from '@/types/whatsapp';

export type DeviceFilter = 'all' | 'connected' | 'disconnected';

export const deviceFilterOptions: { value: DeviceFilter; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'connected', label: 'Terhubung' },
    { value: 'disconnected', label: 'Belum tertaut' },
];

export function useDeviceFilter(devices: Ref<WhatsAppDevice[]>) {
    const filter = ref<DeviceFilter>('all');

    const filtered = computed(() => {
        if (filter.value === 'all') {
            return devices.value;
        }

        if (filter.value === 'connected') {
            return devices.value.filter(
                (device) => device.status === 'connected',
            );
        }

        return devices.value.filter((device) => device.status !== 'connected');
    });

    function setFilter(value: unknown): void {
        filter.value = String(value) as DeviceFilter;
    }

    return { filter, filtered, setFilter };
}
