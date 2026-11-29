<script setup lang="ts">
import type { Component } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { PhArrowsLeftRight, PhCaretUpDown, PhChartLineUp, PhChartPieSlice, PhChatCircleDots, PhHouseLine, PhMagnifyingGlass, PhTagSimple, PhWallet } from '@phosphor-icons/vue';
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
    icon: Component;
    url?: string;
    badge?: string;
}

interface NavGroup {
    label: string;
    items: NavItem[];
}

const page = usePage();

function isActive(url?: string): boolean {
    if (!url) {
        return false;
    }

    return page.url === url || page.url.startsWith(`${url}/`);
}
const { state } = useSidebar();

const groups: NavGroup[] = [
    {
        label: 'Overview',
        items: [
            { title: 'Dashboard', url: '/app/dashboard', icon: PhHouseLine },
            { title: 'WhatsApp', url: '/app/whatsapp', icon: PhChatCircleDots },
        ],
    },
    {
        label: 'Keuangan',
        items: [
            { title: 'Transaksi', icon: PhArrowsLeftRight },
            { title: 'Wallet', icon: PhWallet },
            { title: 'Kategori', icon: PhTagSimple },
            { title: 'Budget', icon: PhChartPieSlice },
            { title: 'Laporan', icon: PhChartLineUp },
        ],
    },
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
                <PhMagnifyingGlass class="pointer-events-none absolute top-1/2 left-2 -translate-y-1/2 text-muted-foreground" weight="duotone" :size="16" />
                <SidebarInput class="pl-8" placeholder="Search" />
            </div>
        </SidebarHeader>
        <SidebarContent>
            <SidebarGroup v-for="group in groups" :key="group.label">
                <SidebarGroupLabel>{{ group.label }}</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem v-for="item in group.items" :key="item.title">
                            <SidebarMenuButton :is-active="isActive(item.url)" :tooltip="item.title" :class="isActive(item.url) && activeItemClass" as-child>
                                <component :is="item.url ? Link : 'button'" :href="item.url" :type="item.url ? undefined : 'button'">
                                    <component :is="item.icon" weight="duotone" :size="18" />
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
                        <PhCaretUpDown class="ml-auto group-data-[collapsible=icon]:hidden" weight="duotone" :size="16" />
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarFooter>
        <SidebarRail />
    </Sidebar>
</template>
