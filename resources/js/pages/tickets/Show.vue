<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { computed, ref } from 'vue';
import TicketReplyController from '@/actions/App/Http/Controllers/TicketReplyController';
import InputError from '@/components/InputError.vue';
import AttachmentInput from '@/components/tickets/AttachmentInput.vue';
import AttachmentList from '@/components/tickets/AttachmentList.vue';
import DueLabel from '@/components/tickets/DueLabel.vue';
import NativeSelect from '@/components/tickets/NativeSelect.vue';
import PriorityBadge from '@/components/tickets/PriorityBadge.vue';
import StatusBadge from '@/components/tickets/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime, formatRelative } from '@/lib/format';
import { index, update } from '@/routes/tickets';
import type {
    IdName,
    Option,
    PriorityOption,
    Ticket,
    TicketEvent,
    TicketMessage,
} from '@/types';

const props = defineProps<{
    ticket: { data: Ticket } | Ticket;
    messages: { data: TicketMessage[] } | TicketMessage[];
    events: { data: TicketEvent[] } | TicketEvent[];
    can: { reply: boolean; addInternalNote: boolean; update: boolean };
    options: {
        statuses: Option[];
        priorities: PriorityOption[];
        agents: IdName[];
    } | null;
}>();

// Resources may arrive wrapped in "data" depending on the response type.
function unwrap<T>(value: { data: T } | T): T {
    return value && typeof value === 'object' && 'data' in value
        ? (value as { data: T }).data
        : (value as T);
}
const t = computed(() => unwrap(props.ticket));
const messageList = computed(() => unwrap(props.messages));
const eventList = computed(() => unwrap(props.events));

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tickets', href: index() }] },
});

const internal = ref(false);

const busy = ref(false);
function change(field: 'status' | 'priority' | 'assignee_id', value: string) {
    busy.value = true;
    router.patch(
        update(t.value.id).url,
        {
            [field]:
                field === 'assignee_id'
                    ? value === ''
                        ? null
                        : Number(value)
                    : value,
        },
        { preserveScroll: true, onFinish: () => (busy.value = false) },
    );
}

const done = computed(() => !!t.value.resolved_at);
</script>

<template>
    <Head :title="`${t.number} – ${t.subject}`" />

    <div class="grid gap-6 p-4 md:p-6 lg:grid-cols-[1fr_20rem]">
        <div class="flex min-w-0 flex-col gap-6">
            <header>
                <p class="font-mono text-sm text-muted-foreground">
                    {{ t.number }}
                </p>
                <h1
                    class="mt-1 text-2xl font-semibold tracking-tight break-words"
                >
                    {{ t.subject }}
                </h1>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <StatusBadge :status="t.status" />
                    <PriorityBadge :priority="t.priority" />
                    <DueLabel
                        :due-at="t.due_at"
                        :overdue="t.is_overdue"
                        :done="done"
                    />
                </div>
            </header>

            <!-- Conversation -->
            <ol class="flex flex-col gap-4" aria-label="Verlauf">
                <li class="rounded-xl border p-4">
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-2 text-sm"
                    >
                        <span class="font-medium">{{ t.requester?.name }}</span>
                        <time
                            :datetime="t.created_at"
                            class="text-muted-foreground"
                            :title="formatDateTime(t.created_at)"
                        >
                            {{ formatRelative(t.created_at) }}
                        </time>
                    </div>
                    <p class="mt-2 text-sm whitespace-pre-line">
                        {{ t.description }}
                    </p>
                    <AttachmentList
                        v-if="t.attachments?.length"
                        :items="t.attachments"
                    />
                </li>

                <li
                    v-for="m in messageList"
                    :key="m.id"
                    class="rounded-xl border p-4"
                    :class="[
                        m.internal
                            ? 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/30'
                            : m.author.is_staff
                              ? 'bg-muted/40'
                              : '',
                    ]"
                >
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-2 text-sm"
                    >
                        <span class="flex items-center gap-2 font-medium">
                            {{ m.author.name }}
                            <span
                                v-if="m.author.is_staff && !m.internal"
                                class="rounded bg-primary/10 px-1.5 text-xs font-normal"
                                >Support</span
                            >
                            <span
                                v-if="m.internal"
                                class="inline-flex items-center gap-1 rounded bg-amber-200 px-1.5 text-xs font-normal text-amber-900 dark:bg-amber-900 dark:text-amber-100"
                            >
                                <Lock class="size-3" aria-hidden="true" />
                                Interne Notiz
                            </span>
                        </span>
                        <time
                            :datetime="m.created_at"
                            class="text-muted-foreground"
                            :title="formatDateTime(m.created_at)"
                        >
                            {{ formatRelative(m.created_at) }}
                        </time>
                    </div>
                    <p class="mt-2 text-sm whitespace-pre-line">{{ m.body }}</p>
                    <AttachmentList
                        v-if="m.attachments.length"
                        :items="m.attachments"
                    />
                </li>
            </ol>

            <!-- Reply -->
            <section
                v-if="can.reply"
                aria-labelledby="reply-heading"
                class="rounded-xl border p-4"
            >
                <h2 id="reply-heading" class="mb-4 font-semibold">
                    {{ internal ? 'Interne Notiz hinzufügen' : 'Antworten' }}
                </h2>
                <Form
                    v-bind="TicketReplyController.store.form(t.id)"
                    reset-on-success
                    :options="{ preserveScroll: true }"
                    class="grid gap-4"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="body" class="sr-only">Nachricht</Label>
                        <textarea
                            id="body"
                            name="body"
                            rows="5"
                            required
                            maxlength="5000"
                            :placeholder="
                                internal
                                    ? 'Nur für das Support-Team sichtbar …'
                                    : 'Ihre Antwort …'
                            "
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive dark:bg-input/30"
                            :class="{
                                'border-amber-400 bg-amber-50/50 dark:bg-amber-950/20':
                                    internal,
                            }"
                            :aria-invalid="!!errors.body"
                        />
                        <InputError :message="errors.body" />
                    </div>

                    <AttachmentInput :errors="errors" />

                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="flex flex-wrap items-center gap-4">
                            <label
                                v-if="can.addInternalNote"
                                class="flex items-center gap-2 text-sm"
                            >
                                <input
                                    v-model="internal"
                                    type="checkbox"
                                    name="internal"
                                    value="1"
                                    class="size-4 accent-amber-600"
                                />
                                Interne Notiz
                            </label>
                            <div
                                v-if="options && !internal"
                                class="flex items-center gap-2"
                            >
                                <Label
                                    for="reply-status"
                                    class="text-sm font-normal"
                                    >Status danach</Label
                                >
                                <NativeSelect
                                    id="reply-status"
                                    name="status"
                                    class="w-40"
                                >
                                    <option value="">unverändert</option>
                                    <option
                                        v-for="s in options.statuses"
                                        :key="s.value"
                                        :value="s.value"
                                    >
                                        {{ s.label }}
                                    </option>
                                </NativeSelect>
                            </div>
                        </div>
                        <Button type="submit" :disabled="processing">
                            <Spinner v-if="processing" />
                            {{
                                internal ? 'Notiz speichern' : 'Antwort senden'
                            }}
                        </Button>
                    </div>
                </Form>
            </section>
            <p
                v-else
                class="rounded-xl border border-dashed p-4 text-sm text-muted-foreground"
            >
                Dieses Ticket ist geschlossen. Für ein neues Anliegen erstellen
                Sie bitte ein neues Ticket.
            </p>
        </div>

        <!-- Sidebar -->
        <aside class="flex flex-col gap-6">
            <section
                class="rounded-xl border p-4"
                aria-labelledby="details-heading"
            >
                <h2 id="details-heading" class="mb-3 font-semibold">Details</h2>

                <div v-if="can.update && options" class="grid gap-3">
                    <div class="grid gap-1.5">
                        <Label for="status">Status</Label>
                        <NativeSelect
                            id="status"
                            :model-value="t.status.value"
                            :disabled="busy"
                            @change="
                                change(
                                    'status',
                                    ($event.target as HTMLSelectElement).value,
                                )
                            "
                        >
                            <option
                                v-for="s in options.statuses"
                                :key="s.value"
                                :value="s.value"
                            >
                                {{ s.label }}
                            </option>
                        </NativeSelect>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="priority">Priorität</Label>
                        <NativeSelect
                            id="priority"
                            :model-value="t.priority.value"
                            :disabled="busy"
                            @change="
                                change(
                                    'priority',
                                    ($event.target as HTMLSelectElement).value,
                                )
                            "
                        >
                            <option
                                v-for="p in options.priorities"
                                :key="p.value"
                                :value="p.value"
                            >
                                {{ p.label }} ({{ p.sla_hours }} h)
                            </option>
                        </NativeSelect>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="assignee">Bearbeiter</Label>
                        <NativeSelect
                            id="assignee"
                            :model-value="
                                t.assignee ? String(t.assignee.id) : ''
                            "
                            :disabled="busy"
                            @change="
                                change(
                                    'assignee_id',
                                    ($event.target as HTMLSelectElement).value,
                                )
                            "
                        >
                            <option value="">– nicht zugewiesen –</option>
                            <option
                                v-for="a in options.agents"
                                :key="a.id"
                                :value="String(a.id)"
                            >
                                {{ a.name }}
                            </option>
                        </NativeSelect>
                    </div>
                </div>

                <dl
                    class="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm"
                >
                    <dt class="text-muted-foreground">Kategorie</dt>
                    <dd>{{ t.category?.name }}</dd>
                    <dt class="text-muted-foreground">Erstellt von</dt>
                    <dd>{{ t.requester?.name }}</dd>
                    <template v-if="!can.update">
                        <dt class="text-muted-foreground">Bearbeiter</dt>
                        <dd>{{ t.assignee?.name ?? 'noch offen' }}</dd>
                    </template>
                    <dt class="text-muted-foreground">Erstellt</dt>
                    <dd>{{ formatDateTime(t.created_at) }}</dd>
                    <dt class="text-muted-foreground">Fällig</dt>
                    <dd
                        :class="{
                            'font-semibold text-red-700 dark:text-red-400':
                                t.is_overdue,
                        }"
                    >
                        {{ formatDateTime(t.due_at) }}
                    </dd>
                    <dt class="text-muted-foreground">Erste Antwort</dt>
                    <dd>{{ formatDateTime(t.first_responded_at) }}</dd>
                    <template v-if="t.resolved_at">
                        <dt class="text-muted-foreground">Gelöst</dt>
                        <dd>{{ formatDateTime(t.resolved_at) }}</dd>
                    </template>
                </dl>
            </section>

            <section
                v-if="eventList.length"
                class="rounded-xl border p-4"
                aria-labelledby="history-heading"
            >
                <h2 id="history-heading" class="mb-3 font-semibold">
                    Änderungsverlauf
                </h2>
                <ol class="relative grid gap-3 border-l pl-4 text-sm">
                    <li v-for="e in eventList" :key="e.id" class="relative">
                        <span
                            class="absolute top-1.5 -left-[1.3rem] size-2 rounded-full bg-muted-foreground/60"
                            aria-hidden="true"
                        />
                        <p>{{ e.description }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ e.user ?? 'System' }} ·
                            <time :datetime="e.created_at">{{
                                formatDateTime(e.created_at)
                            }}</time>
                        </p>
                    </li>
                </ol>
            </section>
        </aside>
    </div>
</template>
