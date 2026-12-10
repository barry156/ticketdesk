<script setup lang="ts">
/**
 * Native <select> styled like the other form inputs: accessible by default
 * and works with Inertia's <Form> (submits by name).
 */
defineOptions({ inheritAttrs: false });
const model = defineModel<string | number | null>();
</script>

<template>
    <select
        v-model="model"
        v-bind="$attrs"
        class="h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive dark:bg-input/30"
    >
        <slot />
    </select>
</template>
