<script setup lang="ts">
import { PhMagnifyingGlass, PhSmiley } from '@phosphor-icons/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import type { EmojiCategory, EmojiItem } from '@/types/emoji';

const props = defineProps<{
    open: boolean;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'select', emoji: string): void;
}>();

const categories = ref<EmojiCategory[]>([]);
const activeCategory = ref<string | null>(null);
const query = ref('');
const loading = ref(false);

let emojisPromise: Promise<EmojiCategory[]> | null = null;

async function loadEmojis(): Promise<void> {
    if (categories.value.length > 0 || loading.value) {
        return;
    }

    loading.value = true;

    try {
        emojisPromise ??= import('@/data/emojis.json').then((module) => (module as unknown as { default: EmojiCategory[] }).default);

        categories.value = await emojisPromise;
        activeCategory.value ??= categories.value[0]?.name ?? null;
    } finally {
        loading.value = false;
    }
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            void loadEmojis();
        }
    },
    { immediate: true },
);

const searching = computed(() => query.value.trim() !== '');

const visibleEmojis = computed<EmojiItem[]>(() => {
    const term = query.value.trim().toLowerCase();

    if (term === '') {
        return categories.value.find((category) => category.name === activeCategory.value)?.emojis ?? [];
    }

    return categories.value.flatMap((category) => category.emojis).filter((item) => item.name.includes(term) || item.keywords.includes(term) || item.emoji === term);
});

function selectCategory(name: string): void {
    activeCategory.value = name;
    query.value = '';
}

function updateOpen(open: boolean): void {
    emit('update:open', open);
}
</script>

<template>
    <Popover :open="open" @update:open="updateOpen">
        <PopoverTrigger as-child>
            <Button variant="ghost" size="icon-sm" type="button" aria-label="Emoji" :disabled="disabled">
                <PhSmiley weight="duotone" />
            </Button>
        </PopoverTrigger>

        <PopoverContent align="end" side="top" class="w-80 max-w-[calc(100vw-2rem)] p-0">
            <div class="flex items-center gap-2 border-b px-2.5 py-2">
                <PhMagnifyingGlass weight="duotone" class="size-3.5 shrink-0 text-muted-foreground" />
                <Input
                    v-model="query"
                    type="search"
                    placeholder="Cari emoji"
                    aria-label="Cari emoji"
                    class="h-6 border-0 bg-transparent px-0 text-xs shadow-none focus-visible:ring-0 dark:bg-transparent" />
            </div>

            <div class="no-scrollbar flex gap-1 overflow-x-auto border-b p-1.5">
                <button
                    v-for="category in categories"
                    :key="category.name"
                    type="button"
                    :title="category.name"
                    :aria-label="category.name"
                    :aria-pressed="!searching && category.name === activeCategory"
                    :class="[
                        'flex size-7 shrink-0 items-center justify-center rounded-md text-base leading-none transition-colors hover:bg-muted',
                        !searching && category.name === activeCategory ? 'bg-muted' : '',
                    ]"
                    @click="selectCategory(category.name)">
                    {{ category.icon }}
                </button>
            </div>

            <div class="no-scrollbar h-64 overflow-y-auto p-1.5">
                <p v-if="loading" class="py-10 text-center text-xs text-muted-foreground">Memuat emoji…</p>
                <p v-else-if="visibleEmojis.length === 0" class="py-10 text-center text-xs text-muted-foreground">Emoji tidak ditemukan.</p>
                <div v-else class="grid grid-cols-8 gap-0.5">
                    <button
                        v-for="item in visibleEmojis"
                        :key="item.emoji"
                        type="button"
                        :title="item.name"
                        :aria-label="item.name"
                        class="flex size-8 items-center justify-center rounded-md text-lg leading-none transition-colors hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                        @click="emit('select', item.emoji)">
                        {{ item.emoji }}
                    </button>
                </div>
            </div>
        </PopoverContent>
    </Popover>
</template>
