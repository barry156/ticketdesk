<script setup lang="ts">
import { Download } from '@lucide/vue';
import { formatBytes } from '@/lib/format';
import type { Attachment } from '@/types';

defineProps<{ items: Attachment[] }>();
</script>

<template>
    <ul class="mt-3 flex flex-wrap gap-2" aria-label="Anhänge">
        <li v-for="a in items" :key="a.id">
            <a
                :href="a.url"
                class="inline-flex items-center gap-2 rounded-md border bg-background px-2.5 py-1.5 text-xs hover:bg-accent"
            >
                <Download class="size-3.5" aria-hidden="true" />
                <span class="max-w-48 truncate">{{ a.name }}</span>
                <span class="text-muted-foreground">{{
                    formatBytes(a.size)
                }}</span>
            </a>
        </li>
    </ul>
</template>
