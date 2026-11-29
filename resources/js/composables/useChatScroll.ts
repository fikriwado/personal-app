import { nextTick, onMounted, ref, watch, type Ref } from 'vue';

export function useChatScroll(
    container: Ref<HTMLElement | null>,
    messageCount: () => number,
) {
    const stickToBottom = ref(true);

    async function scrollToBottom(): Promise<void> {
        await nextTick();

        const element = container.value;

        if (element) {
            element.scrollTop = element.scrollHeight;
            stickToBottom.value = true;
        }
    }

    function onChatScroll(): void {
        const element = container.value;

        if (!element) {
            return;
        }

        stickToBottom.value =
            element.scrollHeight - element.scrollTop - element.clientHeight <
            120;
    }

    watch(messageCount, () => {
        if (stickToBottom.value) {
            void scrollToBottom();
        }
    });

    onMounted(() => void scrollToBottom());

    return { scrollToBottom, onChatScroll };
}
