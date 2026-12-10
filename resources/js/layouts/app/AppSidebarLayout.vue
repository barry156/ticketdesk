<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Info } from '@lucide/vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <p
                v-if="page.props.demo"
                class="flex items-center gap-2 border-b bg-amber-50 px-4 py-2 text-xs text-amber-900 md:px-6 dark:bg-amber-950/40 dark:text-amber-200"
            >
                <Info class="size-3.5 shrink-0" aria-hidden="true" />
                Demo-Version: Die Daten werden jede Nacht zurückgesetzt.
                Passwort, E-Mail und 2FA der Demo-Konten sind gesperrt.
            </p>
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
        <Toaster />
    </AppShell>
</template>
