<script setup lang="ts">
import AppSidebar from '@/components/AppSidebar.vue';
import { Separator } from '@/components/ui/separator';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar';
</script>

<template>
    <SidebarProvider>
        <AppSidebar />
        <SidebarInset>
            <header class="flex h-16 shrink-0 items-center gap-2 border-b px-4">
                <SidebarTrigger class="-ml-1" />
                <Separator class="mr-2" orientation="vertical" />
                <h1 class="text-sm font-medium">Dashboard</h1>
            </header>
            <div class="flex flex-1 flex-col gap-4 p-4 pt-0" />
        </SidebarInset>
    </SidebarProvider>
</template>
