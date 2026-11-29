import { ref } from 'vue';
import { HttpError, http } from '@/lib/http';
import { store } from '@/routes/app/whatsapp/messages';

export function useChatMessages(onChanged: () => void) {
    const isSending = ref(false);
    const error = ref<string | null>(null);

    async function send(
        deviceId: string,
        chatJid: string,
        body: string,
    ): Promise<boolean> {
        const trimmed = body.trim();

        if (trimmed === '' || isSending.value) {
            return false;
        }

        isSending.value = true;
        error.value = null;

        try {
            await http.post(store({ device: deviceId, chat: chatJid }).url, {
                body: trimmed,
            });
            onChanged();

            return true;
        } catch (exception) {
            error.value =
                exception instanceof HttpError
                    ? exception.firstError()
                    : 'Gagal mengirim pesan.';
            onChanged();

            return false;
        } finally {
            isSending.value = false;
        }
    }

    return { isSending, error, send };
}
