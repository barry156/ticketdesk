<script setup lang="ts">
import { computed } from 'vue';
import type { Option } from '@/types';

const props = defineProps<{ status: Option }>();

const classes: Record<string, string> = {
    open: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200',
    in_progress:
        'bg-violet-100 text-violet-800 dark:bg-violet-950 dark:text-violet-200',
    waiting:
        'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    resolved:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    closed: 'bg-zinc-200 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
};

const cls = computed(() => classes[props.status.value] ?? classes.closed);
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="cls"
    >
        {{ status.label }}
    </span>
</template>
