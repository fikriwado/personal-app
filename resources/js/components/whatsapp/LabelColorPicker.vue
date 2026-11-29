<script setup lang="ts">
import { computed } from 'vue';
import { labelColors } from '@/lib/whatsapp-labels';
import type { WhatsAppLabelColor } from '@/types/whatsapp';

const props = defineProps<{
    modelValue: WhatsAppLabelColor;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: WhatsAppLabelColor): void;
}>();

const activeHex = computed(() => labelColors.find((option) => option.value === props.modelValue)?.hex ?? '#3b82f6');

function toRgb(hex: string): [number, number, number] {
    const value = hex.replace('#', '');

    return [parseInt(value.slice(0, 2), 16), parseInt(value.slice(2, 4), 16), parseInt(value.slice(4, 6), 16)];
}

/**
 * The label colour is stored as a palette name, so a colour picked from the
 * browser dialog is snapped to the closest palette entry.
 */
function snapToPalette(hex: string): WhatsAppLabelColor {
    const [red, green, blue] = toRgb(hex);
    const slate = labelColors.find((option) => option.value === 'slate')?.value ?? labelColors[0].value;

    // Greys have no palette entry, so keep them on the neutral slate colour.
    if (Math.max(red, green, blue) - Math.min(red, green, blue) < 24) {
        return slate;
    }

    return labelColors.reduce(
        (closest, option) => {
            const [optionRed, optionGreen, optionBlue] = toRgb(option.hex);
            const distance = (red - optionRed) ** 2 + (green - optionGreen) ** 2 + (blue - optionBlue) ** 2;

            return distance < closest.distance ? { value: option.value, distance } : closest;
        },
        { value: labelColors[0].value, distance: Number.POSITIVE_INFINITY },
    ).value;
}

function pick(event: Event): void {
    emit('update:modelValue', snapToPalette((event.target as HTMLInputElement).value));
}
</script>

<template>
    <input
        type="color"
        :value="activeHex"
        aria-label="Pilih warna label"
        class="size-4 shrink-0 cursor-pointer appearance-none rounded-full border border-black/10 bg-transparent p-0 [&::-moz-color-swatch]:rounded-full [&::-moz-color-swatch]:border-0 [&::-webkit-color-swatch]:rounded-full [&::-webkit-color-swatch]:border-0 [&::-webkit-color-swatch-wrapper]:p-0"
        @change="pick" />
</template>
