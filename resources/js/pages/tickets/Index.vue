<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { MessageSquare, Plus, Search } from '@lucide/vue';
import { computed, reactive, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import DueLabel from '@/components/tickets/DueLabel.vue';
import NativeSelect from '@/components/tickets/NativeSelect.vue';
import Pagination from '@/components/tickets/Pagination.vue';
import PriorityBadge from '@/components/tickets/PriorityBadge.vue';
import StatusBadge from '@/components/tickets/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { create, index, show } from '@/routes/tickets';
import type {
    IdName,
    Option,
    Paginated,
    PriorityOption,
    Ticket,
} from '@/types';

type Filters = {
    status?: string;
    priority?: string;
    category?: string;
    assignee?: string;
    search?: string;
};

const props = defineProps<{
    tickets: Paginated<Ticket>;
    filters: Filters;
    options: {
        statuses: Option[];
        priorities: PriorityOption[];
        categories: IdName[];
        agents: IdName[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tickets', href: index() }] },
});

const page = usePage();
const isStaff = computed(() => page.props.auth.user.role !== 'customer');

const form = reactive({
    status: props.filters.status ?? 'active',
    priority: props.filters.priority ?? '',
    category: props.filters.category ?? '',
    assignee: props.filters.assignee ?? '',
    search: props.filters.search ?? '',
});

function apply() {
    const query = Object.fromEntries(
        Object.entries(form).filter(([, value]) => value !== ''),
    );
    router.get(index().url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

let timer: ReturnType<typeof setTimeout> | undefined;
watch(
    () => form.search,
    () => {
        clearTimeout(timer);
        timer = setTimeout(apply, 350);
    },
);
watch(() => [form.status, form.priority, form.category, form.assignee], apply);

const hasFilters = computed(
    () =>
        form.status !== 'active' ||
        !!form.priority ||
        !!form.category ||
        !!form.assignee ||
        !!form.search,
);

function reset() {
    Object.assign(form, {
        status: 'active',
        priority: '',
        category: '',
        assignee: '',
        search: '',
    });
}
</script>

<template>
    <Head title="Tickets" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Tickets"
                :description="
                    isStaff
                        ? 'Alle Anfragen, dringende und überfällige zuerst.'
                        : 'Ihre Anfragen an den Support.'
                "
            />
            <Button as-child>
                <Link :href="create()"><Plus /> Neues Ticket</Link>
            </Button>
        </div>

        <form
            role="search"
            class="grid gap-3 rounded-xl border p-4 sm:grid-cols-2 lg:grid-cols-5"
            @submit.prevent="apply"
        >
            <div class="relative sm:col-span-2 lg:col-span-1">
                <label for="search" class="sr-only">Suche</label>
                <Search
                    class="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    id="search"
                    v-model="form.search"
                    type="search"
                    placeholder="Betreff oder Nr."
                    class="pl-8"
                />
            </div>
            <div>
                <label for="status" class="sr-only">Status</label>
                <NativeSelect id="status" v-model="form.status">
                    <option value="active">Alle aktiven</option>
                    <option value="overdue">Überfällig</option>
                    <option
                        v-for="s in options.statuses"
                        :key="s.value"
                        :value="s.value"
                    >
                        {{ s.label }}
                    </option>
                </NativeSelect>
            </div>
            <div>
                <label for="priority" class="sr-only">Priorität</label>
                <NativeSelect id="priority" v-model="form.priority">
                    <option value="">Alle Prioritäten</option>
                    <option
                        v-for="p in options.priorities"
                        :key="p.value"
                        :value="p.value"
                    >
                        {{ p.label }}
                    </option>
                </NativeSelect>
            </div>
            <div>
                <label for="category" class="sr-only">Kategorie</label>
                <NativeSelect id="category" v-model="form.category">
                    <option value="">Alle Kategorien</option>
                    <option
                        v-for="c in options.categories"
                        :key="c.id"
                        :value="String(c.id)"
                    >
                        {{ c.name }}
                    </option>
                </NativeSelect>
            </div>
            <div v-if="isStaff">
                <label for="assignee" class="sr-only">Bearbeiter</label>
                <NativeSelect id="assignee" v-model="form.assignee">
                    <option value="">Alle Bearbeiter</option>
                    <option value="me">Mir zugewiesen</option>
                    <option value="none">Nicht zugewiesen</option>
                    <option
                        v-for="a in options.agents"
                        :key="a.id"
                        :value="String(a.id)"
                    >
                        {{ a.name }}
                    </option>
                </NativeSelect>
            </div>
        </form>

        <div
            class="flex items-center justify-between text-sm text-muted-foreground"
        >
            <p aria-live="polite">
                {{ tickets.meta.total }}
                {{ tickets.meta.total === 1 ? 'Ticket' : 'Tickets' }}
            </p>
            <button
                v-if="hasFilters"
                type="button"
                class="underline underline-offset-4 hover:text-foreground"
                @click="reset"
            >
                Filter zurücksetzen
            </button>
        </div>

        <div
            v-if="tickets.data.length === 0"
            class="rounded-xl border border-dashed p-10 text-center"
        >
            <p class="font-medium">Keine Tickets gefunden.</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Passen Sie die Filter an oder erstellen Sie ein neues Ticket.
            </p>
        </div>

        <!-- Table on larger screens -->
        <div v-else class="hidden overflow-x-auto rounded-xl border md:block">
            <table class="w-full text-sm">
                <caption class="sr-only">
                    Ticketliste
                </caption>
                <thead
                    class="bg-muted/50 text-left text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Ticket
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Status
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Priorität
                        </th>
                        <th
                            v-if="isStaff"
                            scope="col"
                            class="px-4 py-3 font-medium"
                        >
                            Bearbeiter
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Fällig
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr
                        v-for="ticket in tickets.data"
                        :key="ticket.id"
                        class="hover:bg-muted/40"
                        :class="{
                            'bg-red-50/60 dark:bg-red-950/20':
                                ticket.is_overdue,
                        }"
                    >
                        <td class="max-w-md px-4 py-3">
                            <Link
                                :href="show(ticket.id)"
                                class="font-medium hover:underline"
                            >
                                {{ ticket.subject }}
                            </Link>
                            <div
                                class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground"
                            >
                                <span class="font-mono">{{
                                    ticket.number
                                }}</span>
                                <span>· {{ ticket.category?.name }}</span>
                                <span v-if="isStaff"
                                    >· {{ ticket.requester?.name }}</span
                                >
                                <span
                                    v-if="ticket.messages_count"
                                    class="inline-flex items-center gap-0.5"
                                >
                                    ·
                                    <MessageSquare
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                    {{ ticket.messages_count }}
                                    <span class="sr-only">Nachrichten</span>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <StatusBadge :status="ticket.status" />
                        </td>
                        <td class="px-4 py-3">
                            <PriorityBadge :priority="ticket.priority" />
                        </td>
                        <td v-if="isStaff" class="px-4 py-3">
                            <span v-if="ticket.assignee">{{
                                ticket.assignee.name
                            }}</span>
                            <span v-else class="text-muted-foreground italic"
                                >nicht zugewiesen</span
                            >
                        </td>
                        <td class="px-4 py-3">
                            <DueLabel
                                :due-at="ticket.due_at"
                                :overdue="ticket.is_overdue"
                                :done="!!ticket.resolved_at"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Cards on mobile -->
        <ul v-if="tickets.data.length" class="grid gap-3 md:hidden">
            <li
                v-for="ticket in tickets.data"
                :key="ticket.id"
                class="rounded-xl border p-4"
                :class="{
                    'border-red-300 dark:border-red-900': ticket.is_overdue,
                }"
            >
                <Link
                    :href="show(ticket.id)"
                    class="font-medium hover:underline"
                >
                    {{ ticket.subject }}
                </Link>
                <p class="mt-1 text-xs text-muted-foreground">
                    <span class="font-mono">{{ ticket.number }}</span> ·
                    {{ ticket.category?.name }}
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <StatusBadge :status="ticket.status" />
                    <PriorityBadge :priority="ticket.priority" />
                    <DueLabel
                        :due-at="ticket.due_at"
                        :overdue="ticket.is_overdue"
                        :done="!!ticket.resolved_at"
                    />
                </div>
            </li>
        </ul>

        <Pagination :links="tickets.meta.links" />
    </div>
</template>
