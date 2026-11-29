<script setup lang="ts">
defineProps<{
    title: string;
    description: string;
}>();
</script>

<template>
    <div class="flex flex-col items-center gap-2 text-center">
        <h1 class="text-2xl font-bold">{{ title }}</h1>
        <p class="text-balance text-muted-foreground">{{ description }}</p>
    </div>
</template>
