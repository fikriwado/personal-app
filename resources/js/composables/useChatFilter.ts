import { computed, ref, type Ref } from 'vue';
import type { WhatsAppChat } from '@/types/whatsapp';

export type ChatFilter = 'all' | 'unread' | 'groups';

export const chatFilterOptions: { value: ChatFilter; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'unread', label: 'Belum dibaca' },
    { value: 'groups', label: 'Grup' },
];

export function useChatFilter(chats: Ref<WhatsAppChat[]>) {
    const filter = ref<ChatFilter>('all');

    const filtered = computed(() => {
        if (filter.value === 'unread') {
            return chats.value.filter((chat) => chat.unread_count > 0);
        }

        if (filter.value === 'groups') {
            return chats.value.filter((chat) => chat.is_group);
        }

        return chats.value;
    });

    function setFilter(value: unknown): void {
        filter.value = String(value) as ChatFilter;
    }

    return { filter, filtered, setFilter };
}
