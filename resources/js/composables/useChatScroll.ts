import { nextTick, onMounted, watch, type Ref } from 'vue';

export function useChatScroll(
    container: Ref<HTMLElement | null>,
    messageCount: () => number,
) {
    async function scrollToBottom(): Promise<void> {
        await nextTick();

        const element = container.value;

        if (element) {
            element.scrollTop = element.scrollHeight;
        }
    }

    watch(messageCount, scrollToBottom);

    onMounted(scrollToBottom);

    return { scrollToBottom };
}
