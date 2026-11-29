<script setup lang="ts">
import type { ContextMenuLabelProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { cn } from 'cn';
import { ContextMenuLabel, useForwardProps } from 'reka-ui';

const props = defineProps<ContextMenuLabelProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');
const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
    <ContextMenuLabel data-slot="context-menu-label" v-bind="forwardedProps" :class="cn('px-2 py-1.5 text-xs font-medium text-muted-foreground', props.class)">
        <slot />
    </ContextMenuLabel>
</template>
