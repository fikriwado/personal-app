<script setup lang="ts">
import { Check, MoreVertical, Pencil, Plus, Trash2, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { HttpError, http } from '@/lib/http';
import LabelColorPicker from '@/components/whatsapp/LabelColorPicker.vue';
import { labelColors } from '@/lib/whatsapp-labels';
import { labels as chatLabelsRoute } from '@/routes/app/whatsapp/chat';
import { destroy as destroyLabel, store as storeLabel, update as updateLabel } from '@/routes/app/whatsapp/labels';
import type { WhatsAppChat, WhatsAppLabel, WhatsAppLabelColor } from '@/types/whatsapp';

const props = defineProps<{
    open: boolean;
    labels: WhatsAppLabel[];
    chat: WhatsAppChat | null;
    device: string | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'changed'): void;
    (e: 'saved', chat: WhatsAppChat): void;
}>();

const selected = ref<Set<number>>(new Set());
const creating = ref(false);
const draftName = ref('');
const editingId = ref<number | null>(null);
const editName = ref('');
const editColor = ref<WhatsAppLabelColor>('blue');
const saving = ref(false);
const error = ref<string | null>(null);

const usedColors = computed(() => new Set(props.labels.map((label) => label.color)));
const draftColor = ref<WhatsAppLabelColor>('blue');

function nextColor(): WhatsAppLabelColor {
    return labelColors.find((option) => !usedColors.value.has(option.value))?.value ?? 'blue';
}

function clearSelection(labelId: number): void {
    const next = new Set(selected.value);
    next.delete(labelId);
    selected.value = next;
}

function reset(): void {
    creating.value = false;
    draftName.value = '';
    editingId.value = null;
    editName.value = '';
    error.value = null;
}

watch(
    () => props.open,
    (open) => {
        reset();

        if (open) {
            selected.value = new Set((props.chat?.labels ?? []).map((label) => label.id));
        }
    },
);

function toggle(labelId: number): void {
    const next = new Set(selected.value);

    if (next.has(labelId)) {
        next.delete(labelId);
    } else {
        next.add(labelId);
    }

    selected.value = next;
}

function startCreate(): void {
    reset();
    draftColor.value = nextColor();
    creating.value = true;
}

function startEdit(label: WhatsAppLabel): void {
    reset();
    editingId.value = label.id;
    editName.value = label.name;
    editColor.value = label.color;
}

async function create(): Promise<void> {
    const trimmed = draftName.value.trim();

    if (trimmed === '') {
        return;
    }

    saving.value = true;
    error.value = null;

    try {
        const payload = await http.post<{ data: WhatsAppLabel }>(storeLabel.url(), {
            name: trimmed,
            color: draftColor.value,
        });

        if (props.chat !== null) {
            toggle(payload.data.id);
        }

        creating.value = false;
        draftName.value = '';
        emit('changed');
    } catch (exception) {
        error.value = exception instanceof HttpError ? exception.firstError() : 'Gagal menyimpan label.';
    } finally {
        saving.value = false;
    }
}

async function saveEdit(): Promise<void> {
    const trimmed = editName.value.trim();

    if (trimmed === '' || editingId.value === null) {
        return;
    }

    saving.value = true;
    error.value = null;

    try {
        await http.patch(updateLabel.url({ label: editingId.value }), {
            name: trimmed,
            color: editColor.value,
        });

        editingId.value = null;
        emit('changed');
    } catch (exception) {
        error.value = exception instanceof HttpError ? exception.firstError() : 'Gagal menyimpan label.';
    } finally {
        saving.value = false;
    }
}

async function remove(label: WhatsAppLabel): Promise<void> {
    saving.value = true;
    error.value = null;

    try {
        await http.delete(destroyLabel.url({ label: label.id }));
        clearSelection(label.id);
        emit('changed');
    } catch (exception) {
        error.value = exception instanceof HttpError ? exception.firstError() : 'Gagal menghapus label.';
    } finally {
        saving.value = false;
    }
}

async function save(): Promise<void> {
    if (props.chat === null) {
        emit('update:open', false);

        return;
    }

    saving.value = true;
    error.value = null;

    try {
        const payload = await http.put<{ chat: WhatsAppChat }>(chatLabelsRoute.url({ device: props.device ?? '', chat: props.chat.jid }), { labels: [...selected.value] });

        emit('saved', payload.chat);
        emit('update:open', false);
    } catch (exception) {
        error.value = exception instanceof HttpError ? exception.firstError() : 'Gagal menyimpan label chat.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent :show-close-button="false" class="gap-0 overflow-hidden p-0 sm:max-w-sm">
            <DialogClose as-child>
                <Button variant="outline" size="icon-sm" type="button" class="absolute top-3 right-3" aria-label="Tutup dialog">
                    <X />
                </Button>
            </DialogClose>

            <DialogHeader class="border-b px-5 py-4 pr-12">
                <DialogTitle>Label chat</DialogTitle>
                <DialogDescription>
                    {{ props.chat ? 'Pilih label untuk chat ini.' : 'Kelola semua label.' }}
                </DialogDescription>
            </DialogHeader>

            <div class="no-scrollbar max-h-80 overflow-y-auto py-1">
                <ul v-if="props.labels.length">
                    <li v-for="label in props.labels" :key="label.id" class="group px-3 py-2 transition-colors hover:bg-muted/60">
                        <div v-if="editingId === label.id" class="py-1">
                            <div class="flex items-center gap-2">
                                <LabelColorPicker v-model="editColor" />
                                <Input v-model="editName" class="h-7 flex-1 text-sm" maxlength="40" @keydown.enter.prevent="saveEdit" @keydown.esc.prevent="reset" />
                                <Button variant="ghost" size="icon-xs" type="button" :disabled="saving" aria-label="Simpan perubahan" @click="saveEdit">
                                    <Check />
                                </Button>
                                <Button variant="ghost" size="icon-xs" type="button" aria-label="Batalkan perubahan" @click="reset">
                                    <X />
                                </Button>
                            </div>
                        </div>

                        <div v-else class="flex items-center gap-2.5">
                            <span class="size-3 shrink-0 rounded-full" :style="{ backgroundColor: label.hex }" aria-hidden="true" />
                            <span class="min-w-0 flex-1 truncate text-sm">{{ label.name }}</span>

                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon-xs"
                                        type="button"
                                        class="text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 focus-visible:opacity-100 aria-expanded:opacity-100"
                                        :aria-label="`Aksi ${label.name}`">
                                        <MoreVertical />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-40">
                                    <DropdownMenuItem class="gap-2" @select="startEdit(label)">
                                        <Pencil />
                                        <span>Ubah</span>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem variant="destructive" class="gap-2" :disabled="saving" @select="remove(label)">
                                        <Trash2 />
                                        <span>Hapus</span>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>

                            <Checkbox v-if="props.chat" :model-value="selected.has(label.id)" :aria-label="`Pilih ${label.name}`" @update:model-value="toggle(label.id)" />
                        </div>
                    </li>
                </ul>

                <p v-else-if="!creating" class="px-3 py-6 text-center text-xs text-muted-foreground">Belum ada label.</p>

                <div v-if="creating" class="flex items-center gap-2.5 px-3 py-2">
                    <LabelColorPicker v-model="draftColor" />
                    <Input v-model="draftName" class="h-7 flex-1 text-sm" placeholder="Label baru" maxlength="40" autofocus @keydown.enter.prevent="create" />
                    <Button variant="ghost" size="icon-xs" type="button" :disabled="saving || draftName.trim() === ''" aria-label="Tambah label" @click="create">
                        <Check />
                    </Button>
                    <Button variant="ghost" size="icon-xs" type="button" aria-label="Batalkan label baru" @click="reset">
                        <X />
                    </Button>
                </div>

                <button
                    v-else
                    type="button"
                    class="flex w-full items-center gap-1.5 px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-primary uppercase hover:bg-muted/60"
                    @click="startCreate">
                    <Plus class="size-3.5" />
                    Label baru
                </button>

                <p v-if="error" class="px-3 py-2 text-[11px] text-destructive">{{ error }}</p>
            </div>

            <DialogFooter class="border-t px-4 py-3">
                <Button variant="outline" size="sm" type="button" :disabled="saving" @click="emit('update:open', false)">
                    {{ props.chat ? 'Batal' : 'Tutup' }}
                </Button>
                <Button v-if="props.chat" size="sm" type="button" :disabled="saving" @click="save">Simpan</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
