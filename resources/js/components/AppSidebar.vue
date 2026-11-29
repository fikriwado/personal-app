<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import { Calendar, ListChecks, MessageCircle, StickyNote, Sun, Wallet } from '@lucide/vue';
import { Sidebar, SidebarContent, SidebarGroup, SidebarGroupContent, SidebarGroupLabel, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem, SidebarRail } from '@/components/ui/sidebar';

const page = usePage();

const items = [
    { title: 'Today', url: '/app/dashboard', icon: Sun },
    { title: 'Task', url: '#', icon: ListChecks },
    { title: 'WhatsApp', url: '#', icon: MessageCircle },
    { title: 'Calendar', url: '#', icon: Calendar },
    { title: 'Money', url: '#', icon: Wallet },
    { title: 'Notes', url: '#', icon: StickyNote },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child size="lg">
                        <Link href="/app/dashboard">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>
        <SidebarContent>
            <SidebarGroup>
                <SidebarGroupLabel>Menu</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem v-for="item in items" :key="item.title">
                            <SidebarMenuButton :is-active="page.url === item.url" :tooltip="item.title" as-child>
                                <component :is="item.url.startsWith('/') ? Link : 'a'" :href="item.url">
                                    <component :is="item.icon" />
                                    <span>{{ item.title }}</span>
                                </component>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarContent>
        <SidebarRail />
    </Sidebar>
</template>
