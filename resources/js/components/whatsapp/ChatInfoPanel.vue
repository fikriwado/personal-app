<script setup lang="ts">
import { Download, FileText, ImageOff, Play } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useChatAvatar } from '@/composables/useChatAvatar';
import { useWhatsAppFormat } from '@/composables/useWhatsAppFormat';
import { media as messageMedia } from '@/routes/app/whatsapp/messages';
import type { WhatsAppChat, WhatsAppChatInfo, WhatsAppGroupParticipant, WhatsAppMessage } from '@/types/whatsapp';

const props = defineProps<{
    open: boolean;
    device: string | null;
    chat: WhatsAppChat | null;
    info: WhatsAppChatInfo | null;
    loading: boolean;
    error: string | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    preview: [message: WhatsAppMessage];
}>();

const formatter = useWhatsAppFormat();
const chatAvatar = useChatAvatar();
const failedMedia = ref(new Set<number>());

const isOpen = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const avatarUrl = computed(() => (props.chat === null ? undefined : chatAvatar.url(props.device, props.chat.jid)));

const contactLine = computed(() => {
    if (props.chat === null) {
        return '';
    }

    return props.info?.contact.phone ?? formatter.chatSubtitle(props.chat.jid, props.chat.is_group);
});

const mediaItems = computed(() => props.info?.media ?? []);
const participants = computed(() => props.info?.participants ?? []);

function memberLabel(member: WhatsAppGroupParticipant): string {
    return member.name ?? member.phone ?? member.jid.split('@')[0] ?? member.jid;
}
const documents = computed(() => props.info?.documents ?? []);

function mediaUrl(message: WhatsAppMessage): string | undefined {
    if (props.device === null || props.chat === null) {
        return undefined;
    }

    return messageMedia.url({
        device: props.device,
        chat: props.chat.jid,
        message: message.id,
    });
}

function isImage(message: WhatsAppMessage): boolean {
    return message.type === 'image';
}

watch(
    () => props.chat?.id,
    () => failedMedia.value.clear(),
);
</script>

<template>
    <Sheet v-model:open="isOpen">
        <SheetContent side="right" class="w-full gap-0 p-0 sm:max-w-sm">
            <SheetHeader class="border-b px-4 pt-6 pb-4">
                <SheetTitle class="sr-only">Info kontak</SheetTitle>
                <SheetDescription class="sr-only">Detail kontak dan lampiran yang dibagikan di percakapan ini.</SheetDescription>

                <div class="flex flex-col items-center gap-2 text-center">
                    <Avatar class="size-20">
                        <AvatarImage v-if="avatarUrl" :src="avatarUrl" alt="" />
                        <AvatarFallback class="text-lg">{{ formatter.initials(chat?.name ?? '') }}</AvatarFallback>
                    </Avatar>
                    <p class="text-base font-medium">{{ chat?.name }}</p>
                    <p class="text-xs text-muted-foreground">{{ contactLine }}</p>
                    <Badge v-if="chat?.is_group" variant="secondary">Grup</Badge>
                </div>
            </SheetHeader>

            <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-4 py-4">
                <p v-if="loading" class="py-8 text-center text-xs text-muted-foreground">Memuat info kontak…</p>
                <p v-else-if="error" class="py-8 text-center text-xs text-destructive">{{ error }}</p>

                <template v-else>
                    <section v-if="chat?.is_group && participants.length > 0">
                        <h3 class="mb-2 text-[11px] font-medium tracking-wide text-muted-foreground uppercase">Anggota ({{ participants.length }})</h3>
                        <ul class="flex flex-col gap-0.5">
                            <li v-for="member in participants" :key="member.jid" class="flex items-center gap-2 rounded-md px-1 py-1.5">
                                <Avatar class="size-8 shrink-0">
                                    <AvatarFallback class="text-[10px]">{{ formatter.initials(memberLabel(member)) }}</AvatarFallback>
                                </Avatar>
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-1 text-xs font-medium">
                                        <span class="truncate">{{ memberLabel(member) }}</span>
                                        <Badge v-if="member.is_admin" variant="secondary" class="shrink-0 px-1 py-0 text-[9px]">Admin</Badge>
                                    </p>
                                    <p class="truncate text-[10px] text-muted-foreground">{{ member.phone ?? member.jid }}</p>
                                </div>
                            </li>
                        </ul>
                    </section>

                    <section v-if="mediaItems.length > 0">
                        <h3 class="mb-2 text-[11px] font-medium tracking-wide text-muted-foreground uppercase">Media ({{ mediaItems.length }})</h3>
                        <div class="grid grid-cols-3 gap-1">
                            <template v-for="item in mediaItems" :key="item.id">
                                <button
                                    v-if="isImage(item)"
                                    type="button"
                                    class="relative aspect-square overflow-hidden rounded-md bg-muted"
                                    :aria-label="`Lihat ${item.media_filename ?? 'gambar'}`"
                                    @click="emit('preview', item)">
                                    <img v-if="!failedMedia.has(item.id)" :src="mediaUrl(item)" alt="" loading="lazy" class="size-full object-cover" @error="failedMedia.add(item.id)" />
                                    <ImageOff v-else class="absolute top-1/2 left-1/2 size-4 -translate-x-1/2 -translate-y-1/2 text-muted-foreground" />
                                </button>
                                <a
                                    v-else
                                    :href="mediaUrl(item)"
                                    target="_blank"
                                    rel="noopener"
                                    class="relative flex aspect-square items-center justify-center overflow-hidden rounded-md bg-muted"
                                    :aria-label="`Buka ${item.media_filename ?? 'video'}`">
                                    <Play class="size-5 text-muted-foreground" />
                                </a>
                            </template>
                        </div>
                    </section>

                    <section v-if="documents.length > 0">
                        <h3 class="mb-2 text-[11px] font-medium tracking-wide text-muted-foreground uppercase">Dokumen ({{ documents.length }})</h3>
                        <ul class="flex flex-col gap-1">
                            <li v-for="item in documents" :key="item.id">
                                <a :href="mediaUrl(item)" target="_blank" rel="noopener" class="flex items-center gap-2 rounded-md px-2 py-2 text-xs transition-colors hover:bg-muted">
                                    <FileText class="size-4 shrink-0 text-muted-foreground" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-medium">{{ item.media_filename ?? 'Dokumen' }}</span>
                                        <span class="block text-[10px] text-muted-foreground">
                                            {{ formatter.fileSize(item.media_size) }}
                                            <template v-if="item.media_size !== null"> · </template>
                                            {{ formatter.chatTime(item.sent_at) }}
                                        </span>
                                    </span>
                                    <Download class="size-3.5 shrink-0 text-muted-foreground" />
                                </a>
                            </li>
                        </ul>
                    </section>
                </template>
            </div>
        </SheetContent>
    </Sheet>
</template>
