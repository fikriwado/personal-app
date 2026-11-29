<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CheckCheck, Link2, MessageSquareOff, MessageSquarePlus, MoreVertical, Paperclip, Phone, Plus, Search, Send, Smile, Trash2, Unlink, Video } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppShell from '@/components/AppShell.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { ScrollArea } from '@/components/ui/scroll-area';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import ChatListItem from '@/components/whatsapp/ChatListItem.vue';
import DeviceCard from '@/components/whatsapp/DeviceCard.vue';
import PairDeviceDialog from '@/components/whatsapp/PairDeviceDialog.vue';
import { reloadDevices, useDeviceActions } from '@/composables/useDeviceActions';
import { deviceFilterOptions, useDeviceFilter } from '@/composables/useDeviceFilter';
import type { WhatsAppDevice } from '@/types/whatsapp';

const props = defineProps<{
    device: string | null;
    chat: string | null;
    devices: WhatsAppDevice[];
}>();

const devices = computed(() => props.devices);
const { filter, filtered, setFilter } = useDeviceFilter(devices);
const { processingId, error: actionError, disconnect, remove } = useDeviceActions(reloadDevices);

const pairingOpen = ref(false);
const pairingDevice = ref<WhatsAppDevice | null>(null);
const pendingDelete = ref<WhatsAppDevice | null>(null);

function openPairing(device: WhatsAppDevice | null): void {
    pairingDevice.value = device;
    pairingOpen.value = true;
}

function requestDelete(device: WhatsAppDevice): void {
    pendingDelete.value = device;
}

async function confirmDelete(): Promise<void> {
    const device = pendingDelete.value;
    pendingDelete.value = null;

    if (device) {
        await remove(device);
    }
}

function closeDeleteDialog(open: boolean): void {
    if (!open) {
        pendingDelete.value = null;
    }
}

function initials(name: string): string {
    const letters = name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase() ?? '')
        .join('');

    return letters || 'WA';
}

function displayPhone(device: WhatsAppDevice): string {
    return device.phone_number ? `+${device.phone_number}` : 'Belum ditautkan';
}

const chats = [
    { slug: 'dewi-lestari', name: 'Dewi Lestari', initials: 'DL', preview: 'Nanti sore jadi kan?', time: '12:04', unread: 2, online: true },
    { slug: 'tim-produk', name: 'Tim Produk', initials: 'TP', preview: 'Rizky: deploy jam 4 ya', time: '11:47', unread: 5, online: false },
    { slug: 'budi-santoso', name: 'Budi Santoso', initials: 'BS', preview: 'Invoice sudah saya kirim', time: '10:12', unread: 0, online: false },
    { slug: 'ibu', name: 'Ibu', initials: 'IB', preview: 'Sudah makan?', time: '09:30', unread: 1, online: false },
    { slug: 'grup-kelas', name: 'Grup Kelas', initials: 'GK', preview: 'Foto: IMG_20261128_2012.jpg', time: 'Kemarin', unread: 0, online: false },
    { slug: 'rapat-bulanan', name: 'Rapat Bulanan', initials: 'RB', preview: 'Agenda menyusul', time: 'Kemarin', unread: 0, online: false },
];

const messages = [
    { id: 1, from: 'them', text: 'Pagi! Jadi meeting jam 10 kan?', time: '09:58' },
    { id: 2, from: 'me', text: 'Jadi. Aku sudah siapkan draftnya semalam.', time: '09:59' },
    { id: 3, from: 'them', text: 'Mantap. Boleh kirim link-nya?', time: '10:01' },
    { id: 4, from: 'me', text: 'Sudah kukirim di email ya, subject-nya "Draft Q4".', time: '10:02' },
    { id: 5, from: 'them', text: 'Oke, nanti sore jadi kan?', time: '12:04' },
] as const;

const selectedAccount = computed(() => props.devices.find((device) => device.gowa_device_id === props.device) ?? null);
const selectedChat = computed(() => chats.find((chat) => chat.slug === props.chat) ?? null);
</script>

<template>
    <AppShell title="WhatsApp" :padded="false" full-height>
        <template #header>
            <Breadcrumb v-if="selectedAccount">
                <BreadcrumbList>
                    <BreadcrumbItem>
                        <BreadcrumbLink as-child>
                            <Link href="/app/whatsapp">WhatsApp</Link>
                        </BreadcrumbLink>
                    </BreadcrumbItem>
                    <BreadcrumbSeparator />
                    <BreadcrumbItem>
                        <BreadcrumbLink as-child>
                            <Link :href="`/app/whatsapp/${selectedAccount.gowa_device_id}`">{{ selectedAccount.name }}</Link>
                        </BreadcrumbLink>
                    </BreadcrumbItem>
                    <template v-if="selectedChat">
                        <BreadcrumbSeparator />
                        <BreadcrumbItem>
                            <BreadcrumbPage>{{ selectedChat.name }}</BreadcrumbPage>
                        </BreadcrumbItem>
                    </template>
                </BreadcrumbList>
            </Breadcrumb>
            <h1 v-else class="truncate text-sm font-medium">WhatsApp</h1>
        </template>

        <template #actions>
            <Button v-if="!selectedAccount" size="sm" type="button" class="gap-1" @click="openPairing(null)">
                <Plus class="size-3.5" />
                Tambah akun
            </Button>
        </template>

        <PairDeviceDialog v-model:open="pairingOpen" :device="pairingDevice" @created="reloadDevices" @connected="reloadDevices" />

        <AlertDialog :open="pendingDelete !== null" @update:open="closeDeleteDialog">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Hapus perangkat?</AlertDialogTitle>
                    <AlertDialogDescription>
                        <span class="font-medium text-foreground">{{ pendingDelete?.name }}</span> akan dilepas dari akun ini. Riwayat chat di perangkatmu tidak terhapus.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Batal</AlertDialogCancel>
                    <AlertDialogAction @click="confirmDelete">Hapus</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

        <div v-if="!selectedAccount" class="flex h-full min-h-0 flex-col">
            <Tabs :model-value="filter" class="flex-col gap-0 border-b" @update:model-value="setFilter">
                <div class="flex h-14 shrink-0 items-center px-4">
                    <TabsList>
                        <TabsTrigger v-for="option in deviceFilterOptions" :key="option.value" :value="option.value" class="text-xs">
                            {{ option.label }}
                        </TabsTrigger>
                    </TabsList>
                </div>
            </Tabs>

            <ScrollArea class="min-h-0 flex-1">
                <div v-if="actionError" class="mx-4 mt-4 rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2 text-xs text-destructive">
                    {{ actionError }}
                </div>

                <div v-if="filtered.length" class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                    <DeviceCard
                        v-for="item in filtered"
                        :key="item.gowa_device_id"
                        :name="item.name"
                        :phone="displayPhone(item)"
                        :initials="initials(item.name)"
                        :status="item.status"
                        :chats="item.chats_count"
                        :unread="item.unread_count"
                        :href="`/app/whatsapp/${item.gowa_device_id}`">
                        <template #menu>
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button variant="ghost" size="icon-sm" type="button" aria-label="Menu perangkat">
                                        <MoreVertical />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-48">
                                    <DropdownMenuItem v-if="item.status === 'connected'" :disabled="processingId === item.gowa_device_id" @select="disconnect(item)">
                                        <Unlink />
                                        Putuskan sambungan
                                    </DropdownMenuItem>
                                    <DropdownMenuItem v-else :disabled="processingId === item.gowa_device_id" @select="openPairing(item)">
                                        <Link2 />
                                        Hubungkan
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem variant="destructive" :disabled="processingId === item.gowa_device_id" @select="requestDelete(item)">
                                        <Trash2 />
                                        Hapus perangkat
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </template>
                    </DeviceCard>
                </div>

                <Empty v-else class="border-0">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <MessageSquareOff />
                        </EmptyMedia>
                        <EmptyTitle>Tidak ada perangkat</EmptyTitle>
                        <EmptyDescription>Belum ada akun pada filter ini.</EmptyDescription>
                    </EmptyHeader>
                </Empty>
            </ScrollArea>
        </div>

        <div v-else class="flex h-full min-h-0">
            <aside class="flex w-full min-w-0 flex-col border-r md:w-80 md:shrink-0">
                <div class="flex h-14 shrink-0 items-center border-b px-2">
                    <div class="relative w-full">
                        <Search class="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-muted-foreground" />
                        <Input class="h-8 pl-8 text-xs" placeholder="Cari chat atau nama" />
                    </div>
                </div>

                <Tabs default-value="all" class="flex-col">
                    <div class="px-2 pt-2">
                        <TabsList class="grid w-full grid-cols-3">
                            <TabsTrigger value="all" class="text-xs">Semua</TabsTrigger>
                            <TabsTrigger value="unread" class="text-xs">Belum dibaca</TabsTrigger>
                            <TabsTrigger value="groups" class="text-xs">Grup</TabsTrigger>
                        </TabsList>
                    </div>
                </Tabs>

                <ScrollArea class="min-h-0 flex-1">
                    <div class="flex flex-col gap-0.5 p-2">
                        <ChatListItem
                            v-for="chat in chats"
                            :key="chat.slug"
                            v-bind="chat"
                            :href="`/app/whatsapp/${selectedAccount?.gowa_device_id}/${chat.slug}`"
                            :active="chat.slug === selectedChat?.slug" />
                    </div>
                </ScrollArea>
            </aside>

            <section v-if="selectedChat" class="hidden min-w-0 flex-1 flex-col md:flex">
                <div class="flex h-14 shrink-0 items-center gap-3 border-b px-4">
                    <div class="relative shrink-0">
                        <Avatar class="size-9">
                            <AvatarFallback class="text-xs font-medium">{{ selectedChat.initials }}</AvatarFallback>
                        </Avatar>
                        <span v-if="selectedChat.online" class="absolute right-0 bottom-0 size-2.5 rounded-full bg-primary ring-2 ring-background" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ selectedChat.name }}</p>
                        <p class="text-xs text-muted-foreground">{{ selectedChat.online ? 'online' : 'terakhir dilihat baru saja' }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-0.5">
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Panggilan suara">
                            <Phone />
                        </Button>
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Panggilan video">
                            <Video />
                        </Button>
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Cari pesan">
                            <Search />
                        </Button>
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Menu chat">
                            <MoreVertical />
                        </Button>
                    </div>
                </div>

                <ScrollArea class="min-h-0 flex-1">
                    <div class="flex flex-col gap-2 p-4">
                        <span class="mx-auto rounded-full bg-muted px-2 py-0.5 text-[10px] text-muted-foreground">Hari ini</span>
                        <div v-for="message in messages" :key="message.id" :class="message.from === 'me' ? 'items-end' : 'items-start'" class="flex flex-col">
                            <div
                                :class="message.from === 'me' ? 'rounded-br-sm bg-primary text-primary-foreground' : 'rounded-bl-sm bg-muted text-foreground'"
                                class="max-w-[75%] rounded-2xl px-3 py-2">
                                <p class="text-sm">{{ message.text }}</p>
                                <span :class="message.from === 'me' ? 'text-primary-foreground/70' : 'text-muted-foreground'" class="mt-1 flex items-center justify-end gap-1 text-[10px]">
                                    {{ message.time }}
                                    <CheckCheck v-if="message.from === 'me'" class="size-3" />
                                </span>
                            </div>
                        </div>
                    </div>
                </ScrollArea>

                <div class="shrink-0 border-t">
                    <div class="flex items-center gap-2 px-3 py-2">
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Lampirkan file">
                            <Paperclip />
                        </Button>
                        <Input class="h-9" placeholder="Ketik pesan" />
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Emoji">
                            <Smile />
                        </Button>
                        <Button size="icon-sm" type="button" aria-label="Kirim pesan">
                            <Send />
                        </Button>
                    </div>
                </div>
            </section>

            <Empty v-else class="hidden border-0 md:flex">
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <MessageSquarePlus />
                    </EmptyMedia>
                    <EmptyTitle>Pilih percakapan</EmptyTitle>
                    <EmptyDescription>Pilih chat di sidebar untuk mulai membaca pesan.</EmptyDescription>
                </EmptyHeader>
            </Empty>
        </div>
    </AppShell>
</template>
