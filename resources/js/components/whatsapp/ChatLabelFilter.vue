<script setup lang="ts">
import { Check, ListFilter, Settings2, X } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import type { WhatsAppLabel } from '@/types/whatsapp';

const props = defineProps<{
    labels: WhatsAppLabel[];
    modelValue: number | null;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: number | null): void;
    (e: 'manage'): void;
}>();

const activeLabel = computed(() => props.labels.find((label) => label.id === props.modelValue) ?? null);
</script>

<template>
    <div class="flex shrink-0 items-center">
        <DropdownMenu>
            <DropdownMenuTrigger as-child>
                <Button variant="ghost" size="icon-sm" type="button" class="relative" aria-label="Filter label" :aria-pressed="activeLabel !== null">
                    <ListFilter />
                    <span v-if="activeLabel" aria-hidden="true" class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full ring-2 ring-background" :style="{ backgroundColor: activeLabel.hex }" />
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="end" class="w-52">
                <DropdownMenuItem class="gap-2" :class="props.modelValue === null ? 'bg-accent' : ''" @select="emit('update:modelValue', null)">
                    <span class="size-2.5 shrink-0 rounded-full border border-muted-foreground/60" aria-hidden="true" />
                    <span class="flex-1 truncate">Semua label</span>
                    <Check v-if="props.modelValue === null" class="size-4" />
                </DropdownMenuItem>

                <template v-if="props.labels.length">
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        v-for="label in props.labels"
                        :key="label.id"
                        class="gap-2"
                        :class="props.modelValue === label.id ? 'bg-accent' : ''"
                        @select="emit('update:modelValue', label.id)">
                        <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: label.hex }" aria-hidden="true" />
                        <span class="flex-1 truncate">{{ label.name }}</span>
                        <Check v-if="props.modelValue === label.id" class="size-4" />
                    </DropdownMenuItem>
                </template>

                <DropdownMenuSeparator />
                <DropdownMenuItem class="gap-2" @select="emit('manage')">
                    <Settings2 class="size-3.5" />
                    <span class="flex-1">Kelola label</span>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>

        <Button v-if="activeLabel" variant="ghost" size="icon-xs" type="button" class="text-muted-foreground" aria-label="Hapus filter label" @click="emit('update:modelValue', null)">
            <X />
        </Button>
    </div>
</template>
