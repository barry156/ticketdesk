<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import TicketController from '@/actions/App/Http/Controllers/TicketController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import AttachmentInput from '@/components/tickets/AttachmentInput.vue';
import NativeSelect from '@/components/tickets/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { create, index } from '@/routes/tickets';
import type { IdName, PriorityOption } from '@/types';

const props = defineProps<{
    categories: IdName[];
    priorities: PriorityOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Tickets', href: index() },
            { title: 'Neues Ticket', href: create() },
        ],
    },
});

const priority = ref('normal');
const slaHours = computed(
    () => props.priorities.find((p) => p.value === priority.value)?.sla_hours,
);
</script>

<template>
    <Head title="Neues Ticket" />

    <div class="mx-auto w-full max-w-3xl p-4 md:p-6">
        <Heading
            title="Neues Ticket"
            description="Beschreiben Sie Ihr Anliegen möglichst genau – das beschleunigt die Lösung."
        />

        <Form
            v-bind="TicketController.store.form()"
            class="grid gap-6 rounded-xl border p-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="subject">Betreff</Label>
                <Input
                    id="subject"
                    name="subject"
                    required
                    minlength="5"
                    maxlength="150"
                    placeholder="z. B. VPN-Verbindung bricht ab"
                    :aria-invalid="!!errors.subject"
                    aria-describedby="subject-error"
                    v-focus
                />
                <InputError id="subject-error" :message="errors.subject" />
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="category_id">Kategorie</Label>
                    <NativeSelect
                        id="category_id"
                        name="category_id"
                        required
                        :aria-invalid="!!errors.category_id"
                    >
                        <option value="" disabled selected>Bitte wählen</option>
                        <option
                            v-for="c in categories"
                            :key="c.id"
                            :value="c.id"
                        >
                            {{ c.name }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.category_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="priority">Priorität</Label>
                    <NativeSelect
                        id="priority"
                        v-model="priority"
                        name="priority"
                        aria-describedby="priority-hint"
                    >
                        <option
                            v-for="p in priorities"
                            :key="p.value"
                            :value="p.value"
                        >
                            {{ p.label }}
                        </option>
                    </NativeSelect>
                    <p id="priority-hint" class="text-xs text-muted-foreground">
                        Ziel: Lösung innerhalb von {{ slaHours }} Stunden.
                    </p>
                    <InputError :message="errors.priority" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="description">Beschreibung</Label>
                <textarea
                    id="description"
                    name="description"
                    rows="7"
                    required
                    minlength="10"
                    maxlength="5000"
                    placeholder="Was ist passiert? Seit wann? Welche Fehlermeldung erscheint?"
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive dark:bg-input/30"
                    :aria-invalid="!!errors.description"
                />
                <InputError :message="errors.description" />
            </div>

            <AttachmentInput :errors="errors" />

            <div class="flex items-center justify-end gap-3">
                <Button variant="ghost" as-child>
                    <Link :href="index()">Abbrechen</Link>
                </Button>
                <Button type="submit" :disabled="processing">
                    <Spinner v-if="processing" />
                    Ticket erstellen
                </Button>
            </div>
        </Form>
    </div>
</template>
