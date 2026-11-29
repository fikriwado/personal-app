<script setup lang="ts">
import { RefreshCw, Smartphone } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';

const qrSize = 21;
const finderOrigins = [
    [0, 0],
    [qrSize - 7, 0],
    [0, qrSize - 7],
];

function isInsideFinder(x: number, y: number): boolean {
    return finderOrigins.some(([fx, fy]) => x >= fx && x <= fx + 6 && y >= fy && y <= fy + 6);
}

function isFinderModule(x: number, y: number): boolean {
    return finderOrigins.some(([fx, fy]) => {
        const dx = x - fx;
        const dy = y - fy;

        if (dx < 0 || dx > 6 || dy < 0 || dy > 6) {
            return false;
        }

        const onBorder = dx === 0 || dx === 6 || dy === 0 || dy === 6;
        const inCore = dx >= 2 && dx <= 4 && dy >= 2 && dy <= 4;

        return onBorder || inCore;
    });
}

const qrCells = Array.from({ length: qrSize * qrSize }, (_, index) => {
    const x = index % qrSize;
    const y = Math.floor(index / qrSize);

    if (isInsideFinder(x, y)) {
        return isFinderModule(x, y);
    }

    return (x * 3 + y * 5 + ((x * y) % 7)) % 3 === 0;
});
</script>

<template>
    <Dialog>
        <DialogTrigger as-child>
            <slot name="trigger" />
        </DialogTrigger>
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Tambah akun WhatsApp</DialogTitle>
                <DialogDescription>Setiap akun tersimpan sebagai device sendiri. Kamu bisa menautkan beberapa nomor sekaligus.</DialogDescription>
            </DialogHeader>

            <Tabs default-value="qr" class="flex-col gap-4">
                <TabsList class="grid w-full grid-cols-2">
                    <TabsTrigger value="qr">QR code</TabsTrigger>
                    <TabsTrigger value="code">Kode pairing</TabsTrigger>
                </TabsList>

                <TabsContent value="qr" class="flex flex-col items-center gap-4">
                    <div class="rounded-xl border bg-white p-3">
                        <div class="grid w-52 grid-cols-[repeat(21,minmax(0,1fr))] gap-[2px]" aria-hidden="true">
                            <span v-for="(isFilled, index) in qrCells" :key="index" :class="isFilled ? 'bg-neutral-900' : 'bg-transparent'" class="aspect-square rounded-[1px]" />
                        </div>
                    </div>
                    <p class="text-center text-xs text-muted-foreground">
                        Buka WhatsApp di HP → <span class="font-medium text-foreground">Setelan</span> → <span class="font-medium text-foreground">Perangkat tertaut</span> →
                        <span class="font-medium text-foreground">Tautkan perangkat</span>
                    </p>
                    <div class="flex w-full items-center justify-between gap-2 rounded-lg border px-3 py-2">
                        <span class="flex items-center gap-2 text-xs text-muted-foreground">
                            <RefreshCw class="size-3.5" />
                            QR diperbarui tiap 30 detik
                        </span>
                        <Button variant="outline" size="sm" type="button">
                            <RefreshCw />
                            Muat ulang
                        </Button>
                    </div>
                </TabsContent>

                <TabsContent value="code" class="flex flex-col gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="pairing-phone" class="text-xs font-medium">Nomor WhatsApp</label>
                        <Input id="pairing-phone" placeholder="628123456789" inputmode="tel" />
                    </div>
                    <Button type="button" size="sm" class="w-full">Minta kode pairing</Button>
                    <p class="text-xs text-muted-foreground">Di HP pilih <span class="font-medium text-foreground">Tautkan dengan nomor telepon</span>, lalu masukkan 8 karakter yang muncul.</p>
                </TabsContent>
            </Tabs>

            <DialogFooter class="flex items-center justify-between gap-2 sm:justify-between">
                <span class="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <Smartphone class="size-3.5" />
                    Maks. 4 device per akun
                </span>
                <DialogClose as-child>
                    <Button variant="outline" type="button">Tutup</Button>
                </DialogClose>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
