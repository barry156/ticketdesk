<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types';

defineProps<{ links: PaginationLink[] }>();

function label(raw: string): string {
    if (raw.includes('Previous') || raw.includes('&laquo;')) {
        return '‹ Zurück';
    }
    if (raw.includes('Next') || raw.includes('&raquo;')) {
        return 'Weiter ›';
    }

    return raw;
}
</script>

<template>
    <nav
        v-if="links.length > 3"
        aria-label="Seiten"
        class="flex flex-wrap items-center gap-1"
    >
        <template v-for="(link, i) in links" :key="i">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="rounded-md border px-3 py-1.5 text-sm hover:bg-accent"
                :class="{
                    'border-primary bg-primary text-primary-foreground hover:bg-primary':
                        link.active,
                }"
                :aria-current="link.active ? 'page' : undefined"
                >{{ label(link.label) }}</Link
            >
            <span v-else class="px-3 py-1.5 text-sm text-muted-foreground">{{
                label(link.label)
            }}</span>
        </template>
    </nav>
</template>
