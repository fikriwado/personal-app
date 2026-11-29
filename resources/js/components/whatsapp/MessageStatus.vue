<script setup lang="ts">
import { Check, CheckCheck, CircleAlert, Clock } from '@lucide/vue';
import { computed } from 'vue';
import type { WhatsAppMessageStatus } from '@/types/whatsapp';

const props = defineProps<{
    status: WhatsAppMessageStatus;
}>();

const labels: Record<WhatsAppMessageStatus, string> = {
    pending: 'Mengirim',
    failed: 'Gagal terkirim',
    sent: 'Terkirim',
    delivered: 'Diterima',
    read: 'Dibaca',
};

const label = computed(() => labels[props.status]);
</script>

<template>
    <span :title="label" :aria-label="label" class="inline-flex items-center" role="img">
        <Clock v-if="status === 'pending'" class="size-3 animate-spin" />
        <CircleAlert v-else-if="status === 'failed'" class="size-3 text-destructive" />
        <Check v-else-if="status === 'sent'" class="size-3" />
        <CheckCheck v-else :class="status === 'read' ? 'size-3 text-sky-400' : 'size-3'" />
    </span>
</template>
