<script setup lang="ts">
import type { Component } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Calendar, ChevronsUpDown, ListChecks, MessageCircle, Search, StickyNote, Sun, Wallet } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarInput,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
    useSidebar,
} from '@/components/ui/sidebar';

interface NavItem {
    title: string;
    url: string;
    icon: Component;
    badge?: string;
}

const page = usePage();

function isActive(url: string): boolean {
    return page.url === url || (url !== '#' && page.url.startsWith(`${url}/`));
}
const { state } = useSidebar();

const items: NavItem[] = [
    { title: 'Today', url: '/app/dashboard', icon: Sun, badge: '5' },
    { title: 'Task', url: '#', icon: ListChecks, badge: '12' },
    { title: 'WhatsApp', url: '/app/whatsapp', icon: MessageCircle },
    { title: 'Calendar', url: '#', icon: Calendar },
    { title: 'Money', url: '#', icon: Wallet },
    { title: 'Notes', url: '#', icon: StickyNote, badge: '3' },
];

const activeItemClass =
    'relative font-semibold before:absolute before:top-1/2 before:left-0 before:h-5 before:w-0.5 before:-translate-y-1/2 before:rounded-full before:bg-sidebar-primary group-data-[collapsible=icon]:before:hidden data-active:[&>svg]:text-sidebar-primary';
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child size="lg">
                        <Link href="/app/dashboard">
                            <AppLogo :show-text="state !== 'collapsed'" class="group-data-[collapsible=icon]:w-full group-data-[collapsible=icon]:justify-center" />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <div class="relative mt-1 group-data-[collapsible=icon]:hidden">
                <Search class="pointer-events-none absolute top-1/2 left-2 size-4 -translate-y-1/2 text-muted-foreground" />
                <SidebarInput class="pl-8" placeholder="Search" />
            </div>
        </SidebarHeader>
        <SidebarContent>
            <SidebarGroup>
                <SidebarGroupLabel>Overview</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem v-for="item in items" :key="item.title">
                            <SidebarMenuButton :is-active="isActive(item.url)" :tooltip="item.title" :class="isActive(item.url) && activeItemClass" as-child>
                                <component :is="item.url.startsWith('/') ? Link : 'a'" :href="item.url">
                                    <component :is="item.icon" />
                                    <span>{{ item.title }}</span>
                                </component>
                            </SidebarMenuButton>
                            <SidebarMenuBadge v-if="item.badge">{{ item.badge }}</SidebarMenuBadge>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarContent>
        <SidebarFooter>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" tooltip="Harithya">
                        <Avatar class="size-8 rounded-lg">
                            <AvatarFallback class="rounded-lg">HW</AvatarFallback>
                        </Avatar>
                        <div class="grid flex-1 text-left text-sm leading-tight">
                            <span class="truncate font-medium">Harithya</span>
                            <span class="truncate text-xs text-muted-foreground">harithya77@gmail.com</span>
                        </div>
                        <ChevronsUpDown class="ml-auto group-data-[collapsible=icon]:hidden" />
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarFooter>
        <SidebarRail />
    </Sidebar>
</template>
