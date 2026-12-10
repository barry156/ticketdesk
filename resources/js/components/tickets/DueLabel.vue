<script setup lang="ts">
import { formatDateTime, formatRelative } from '@/lib/format';

defineProps<{ dueAt: string; overdue: boolean; done?: boolean }>();
</script>

<template>
    <span v-if="done" class="text-sm text-muted-foreground">–</span>
    <span
        v-else
        class="text-sm whitespace-nowrap"
        :class="
            overdue
                ? 'font-semibold text-red-700 dark:text-red-400'
                : 'text-muted-foreground'
        "
        :title="formatDateTime(dueAt)"
    >
        <span v-if="overdue">Überfällig · </span>{{ formatRelative(dueAt) }}
    </span>
</template>
