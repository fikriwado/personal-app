import { avatar } from '@/routes/app/whatsapp';

export function useChatAvatar() {
    function url(
        deviceId: string | null | undefined,
        jid: string,
    ): string | undefined {
        if (!deviceId || jid === '') {
            return undefined;
        }

        return avatar.url({ device: deviceId }, { query: { jid } });
    }

    return { url };
}
