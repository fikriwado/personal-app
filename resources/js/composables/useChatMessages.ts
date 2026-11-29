import { ref } from 'vue';
import { HttpError, http } from '@/lib/http';
import { store } from '@/routes/app/whatsapp/messages';

export type PendingMessage = {
    tempId: number;
    body: string | null;
    type: string;
    filename: string | null;
    size: number | null;
    previewUrl?: string;
    status: 'pending' | 'failed';
    sent_at: string;
};

export function useChatMessages(onChanged: () => Promise<void>) {
    const pending = ref<PendingMessage[]>([]);
    const error = ref<string | null>(null);

    let nextTempId = -1;

    function removePending(message: PendingMessage): void {
        if (message.previewUrl) {
            URL.revokeObjectURL(message.previewUrl);
        }

        const index = pending.value.findIndex(
            (item) => item.tempId === message.tempId,
        );

        if (index !== -1) {
            pending.value.splice(index, 1);
        }
    }

    async function send(
        deviceId: string,
        chatJid: string,
        body: string,
        file?: File,
    ): Promise<void> {
        const trimmed = body.trim();

        if (trimmed === '' && file === undefined) {
            return;
        }

        const type =
            file === undefined
                ? 'text'
                : file.type.startsWith('image/')
                  ? 'image'
                  : 'document';

        const message: PendingMessage = {
            tempId: nextTempId,
            body: trimmed !== '' ? trimmed : null,
            type,
            filename: file?.name ?? null,
            size: file?.size ?? null,
            previewUrl:
                file !== undefined && type === 'image'
                    ? URL.createObjectURL(file)
                    : undefined,
            status: 'pending',
            sent_at: new Date().toISOString(),
        };

        nextTempId -= 1;
        pending.value.push(message);
        error.value = null;

        try {
            if (file === undefined) {
                await http.post(
                    store({ device: deviceId, chat: chatJid }).url,
                    { body: trimmed },
                );
            } else {
                const form = new FormData();
                form.append('file', file);

                if (trimmed !== '') {
                    form.append('body', trimmed);
                }

                await http.post(
                    store({ device: deviceId, chat: chatJid }).url,
                    form,
                );
            }

            await onChanged();
            removePending(message);
        } catch (exception) {
            message.status = 'failed';
            error.value =
                exception instanceof HttpError
                    ? exception.firstError()
                    : 'Gagal mengirim pesan.';

            setTimeout(() => removePending(message), 5000);
        }
    }

    return { pending, error, send };
}
