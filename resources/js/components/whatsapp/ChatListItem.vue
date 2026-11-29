<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { cn } from 'cn';

const props = withDefaults(
    defineProps<{
        name: string;
        initials: string;
        preview: string;
        time: string;
        href?: string;
        unread?: number;
        online?: boolean;
        active?: boolean;
    }>(),
    {
        href: undefined,
        unread: 0,
        online: false,
        active: false,
    },
);
</script>

<template>
    <component
        :is="props.href ? Link : 'button'"
        :href="props.href"
        :type="props.href ? undefined : 'button'"
        :class="
            cn(
                'flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                props.active && 'bg-muted',
            )
        ">
        <div class="relative shrink-0">
            <Avatar class="size-10">
                <AvatarFallback class="text-xs font-medium">{{ props.initials }}</AvatarFallback>
            </Avatar>
            <span v-if="props.online" class="absolute right-0 bottom-0 size-2.5 rounded-full bg-primary ring-2 ring-background" />
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-2">
                <span class="truncate text-sm font-medium">{{ props.name }}</span>
                <span class="shrink-0 text-[10px] text-muted-foreground">{{ props.time }}</span>
            </div>
            <div class="mt-0.5 flex items-center justify-between gap-2">
                <span class="truncate text-xs text-muted-foreground">{{ props.preview }}</span>
                <Badge v-if="props.unread" class="h-4 min-w-4 px-1 text-[10px] tabular-nums">{{ props.unread }}</Badge>
            </div>
        </div>
    </component>
</template>
