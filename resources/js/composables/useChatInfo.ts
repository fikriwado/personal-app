import { ref } from 'vue';
import { HttpError, http } from '@/lib/http';
import { info as chatInfoRoute } from '@/routes/app/whatsapp/chat';
import type { WhatsAppChatInfo } from '@/types/whatsapp';

const CACHE_TTL_MS = 30_000;

let cache: { key: string; at: number; data: WhatsAppChatInfo } | null = null;

export function useChatInfo() {
    const info = ref<WhatsAppChatInfo | null>(null);
    const loading = ref(false);
    const error = ref<string | null>(null);

    function reset(): void {
        info.value = null;
        error.value = null;
        loading.value = false;
    }

    async function load(
        device: string,
        chatJid: string,
        force = false,
    ): Promise<void> {
        const key = `${device}:${chatJid}`;

        if (
            !force &&
            cache?.key === key &&
            Date.now() - cache.at < CACHE_TTL_MS
        ) {
            info.value = cache.data;
            error.value = null;

            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const data = await http.get<WhatsAppChatInfo>(
                chatInfoRoute.url({ device, chat: chatJid }),
            );

            info.value = data;
            cache = { key, at: Date.now(), data };
        } catch (exception) {
            error.value =
                exception instanceof HttpError
                    ? exception.firstError()
                    : 'Gagal memuat info kontak.';
        } finally {
            loading.value = false;
        }
    }

    return { info, loading, error, load, reset };
}
