<script setup lang="ts">
import { Paperclip, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { formatBytes } from '@/lib/format';

const props = defineProps<{ errors: Record<string, string | undefined> }>();

const input = ref<HTMLInputElement | null>(null);
const files = ref<File[]>([]);

const MAX_FILES = 5;
const MAX_BYTES = 5 * 1024 * 1024;

const clientError = computed(() => {
    if (files.value.length > MAX_FILES) {
        return `Höchstens ${MAX_FILES} Dateien.`;
    }
    const tooBig = files.value.find((f) => f.size > MAX_BYTES);

    return tooBig ? `„${tooBig.name}“ ist größer als 5 MB.` : undefined;
});

const serverError = computed(
    () =>
        props.errors.attachments ??
        Object.entries(props.errors).find(([key]) =>
            key.startsWith('attachments.'),
        )?.[1],
);

function sync() {
    files.value = Array.from(input.value?.files ?? []);
}

function remove(index: number) {
    const transfer = new DataTransfer();
    files.value
        .filter((_, i) => i !== index)
        .forEach((f) => transfer.items.add(f));
    if (input.value) {
        input.value.files = transfer.files;
    }
    sync();
}
</script>

<template>
    <div class="grid gap-2">
        <label for="attachments" class="text-sm font-medium">
            Anhänge
            <span class="font-normal text-muted-foreground">(optional)</span>
        </label>
        <div
            class="flex items-center gap-3 rounded-md border border-dashed px-3 py-3 text-sm"
        >
            <Paperclip
                class="size-4 text-muted-foreground"
                aria-hidden="true"
            />
            <input
                id="attachments"
                ref="input"
                type="file"
                name="attachments[]"
                multiple
                accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt,.log,.csv,.docx,.xlsx,.zip"
                aria-describedby="attachments-hint"
                class="w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1.5 file:text-sm file:font-medium"
                @change="sync"
            />
        </div>
        <p id="attachments-hint" class="text-xs text-muted-foreground">
            Bis zu 5 Dateien, je max. 5 MB (Bilder, PDF, Office, Text, ZIP).
        </p>
        <ul v-if="files.length" class="grid gap-1 text-sm">
            <li
                v-for="(file, i) in files"
                :key="file.name + i"
                class="flex items-center justify-between rounded-md bg-muted/50 px-3 py-1.5"
            >
                <span class="truncate">{{ file.name }}</span>
                <span
                    class="flex items-center gap-2 text-xs text-muted-foreground"
                >
                    {{ formatBytes(file.size) }}
                    <button
                        type="button"
                        class="rounded p-0.5 hover:bg-accent"
                        :aria-label="`${file.name} entfernen`"
                        @click="remove(i)"
                    >
                        <X class="size-3.5" />
                    </button>
                </span>
            </li>
        </ul>
        <InputError :message="clientError ?? serverError" />
    </div>
</template>
