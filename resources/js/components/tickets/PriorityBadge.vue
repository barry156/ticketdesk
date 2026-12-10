<script setup lang="ts">
import { computed } from 'vue';
import type { Option } from '@/types';

const props = defineProps<{ priority: Option }>();

const dots: Record<string, string> = {
    low: 'bg-zinc-400',
    normal: 'bg-sky-500',
    high: 'bg-orange-500',
    urgent: 'bg-red-600',
};

const dot = computed(() => dots[props.priority.value] ?? dots.normal);
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 text-sm whitespace-nowrap"
        :class="{
            'font-semibold text-red-700 dark:text-red-400':
                priority.value === 'urgent',
        }"
    >
        <span class="size-2 rounded-full" :class="dot" aria-hidden="true" />
        {{ priority.label }}
    </span>
</template>
