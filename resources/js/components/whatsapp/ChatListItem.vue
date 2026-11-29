<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { cn } from 'cn';

const props = withDefaults(
    defineProps<{
        name: string;
        initials: string;
        preview: string;
        time: string;
        href?: string;
        avatar?: string;
        unread?: number;
        online?: boolean;
        active?: boolean;
    }>(),
    {
        href: undefined,
        avatar: undefined,
        unread: 0,
        online: false,
        active: false,
    },
);

const avatarHost = ref<HTMLElement | null>(null);
const avatarSrc = ref<string | undefined>(undefined);

let observer: IntersectionObserver | null = null;

function revealAvatar(): void {
    const src = props.avatar;

    if (!src) {
        return;
    }

    if (typeof IntersectionObserver === 'undefined') {
        avatarSrc.value = src;

        return;
    }

    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                avatarSrc.value = src;
                observer?.disconnect();
            }
        },
        { rootMargin: '200px' },
    );

    if (avatarHost.value) {
        observer.observe(avatarHost.value);
    }
}

onMounted(revealAvatar);

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <component
        :is="props.href ? Link : 'button'"
        :href="props.href"
        :type="props.href ? undefined : 'button'"
        v-bind="props.href ? { prefetch: 'hover' } : {}"
        :class="
            cn(
                'flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                props.active && 'bg-muted',
            )
        ">
        <div ref="avatarHost" class="relative shrink-0">
            <Avatar class="size-10">
                <AvatarImage v-if="avatarSrc" :src="avatarSrc" alt="" />
                <AvatarFallback class="text-xs font-medium">{{ props.initials }}</AvatarFallback>
            </Avatar>
            <span v-if="props.online" class="absolute right-0 bottom-0 size-2.5 rounded-full bg-primary ring-2 ring-background" />
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-2">
                <span :class="props.unread ? 'font-semibold' : 'font-medium'" class="truncate text-sm">{{ props.name }}</span>
                <span class="shrink-0 text-[10px] text-muted-foreground">{{ props.time }}</span>
            </div>
            <div class="mt-0.5 flex items-center justify-between gap-2">
                <span :class="props.unread ? 'text-foreground' : 'text-muted-foreground'" class="truncate text-xs">{{ props.preview }}</span>
                <Badge v-if="props.unread" class="h-4 min-w-4 px-1 text-[10px] tabular-nums">{{ props.unread }}</Badge>
            </div>
        </div>
    </component>
</template>
