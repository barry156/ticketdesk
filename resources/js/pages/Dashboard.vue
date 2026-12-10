<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import DueLabel from '@/components/tickets/DueLabel.vue';
import PriorityBadge from '@/components/tickets/PriorityBadge.vue';
import StatusBadge from '@/components/tickets/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { create, index, show } from '@/routes/tickets';
import type { Ticket } from '@/types';

type Wrapped<T> = { data: T } | T;

const props = defineProps<{
    role: 'customer' | 'staff';
    myTickets?: Wrapped<Ticket[]>;
    openCount?: number;
    stats?: {
        active: number;
        unassigned: number;
        overdue: number;
        mine: number;
        resolved_week: number;
        avg_first_response_hours: number | null;
    };
    byStatus?: { label: string; value: string; count: number }[];
    byCategory?: { name: string; total: number }[];
    attention?: Wrapped<Ticket[]>;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Dashboard', href: dashboard() }] },
});

function unwrap<T>(value: Wrapped<T[]> | undefined): T[] {
    if (!value) {
        return [];
    }

    return Array.isArray(value) ? value : value.data;
}

const page = usePage();
const firstName = computed(() => page.props.auth.user.name.split(' ')[0]);
const tickets = computed(() => unwrap(props.myTickets));
const attentionList = computed(() => unwrap(props.attention));
const maxCategory = computed(() =>
    Math.max(1, ...(props.byCategory ?? []).map((c) => c.total)),
);
const totalStatus = computed(() =>
    Math.max(
        1,
        (props.byStatus ?? []).reduce((sum, s) => sum + s.count, 0),
    ),
);

const statusColor: Record<string, string> = {
    open: 'bg-blue-500',
    in_progress: 'bg-violet-500',
    waiting: 'bg-amber-500',
    resolved: 'bg-emerald-500',
    closed: 'bg-zinc-400',
};

const tiles = computed(() => {
    const s = props.stats;
    if (!s) {
        return [];
    }

    return [
        {
            label: 'Aktive Tickets',
            value: s.active,
            href: index({ query: { status: 'active' } }),
        },
        {
            label: 'Nicht zugewiesen',
            value: s.unassigned,
            href: index({ query: { assignee: 'none' } }),
        },
        {
            label: 'Überfällig',
            value: s.overdue,
            href: index({ query: { status: 'overdue' } }),
            alert: s.overdue > 0,
        },
        {
            label: 'Mir zugewiesen',
            value: s.mine,
            href: index({ query: { assignee: 'me' } }),
        },
        { label: 'Gelöst (7 Tage)', value: s.resolved_week },
        {
            label: 'Ø Erste Antwort (30 Tage)',
            value:
                s.avg_first_response_hours === null
                    ? '–'
                    : `${s.avg_first_response_hours.toLocaleString('de-DE')} h`,
        },
    ];
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="`Hallo ${firstName}!`"
                :description="
                    role === 'staff'
                        ? 'Überblick über die aktuelle Lage im Support.'
                        : `Sie haben ${openCount} offene ${openCount === 1 ? 'Anfrage' : 'Anfragen'}.`
                "
            />
            <Button as-child>
                <Link :href="create()"><Plus /> Neues Ticket</Link>
            </Button>
        </div>

        <!-- Staff -->
        <template v-if="role === 'staff' && stats">
            <ul class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
                <li v-for="tile in tiles" :key="tile.label">
                    <component
                        :is="tile.href ? Link : 'div'"
                        :href="tile.href"
                        class="flex h-full flex-col justify-between rounded-xl border p-4"
                        :class="[
                            tile.href
                                ? 'transition-colors hover:bg-muted/50'
                                : '',
                            tile.alert
                                ? 'border-red-300 bg-red-50 dark:border-red-900 dark:bg-red-950/30'
                                : '',
                        ]"
                    >
                        <span class="text-sm text-muted-foreground">{{
                            tile.label
                        }}</span>
                        <span
                            class="mt-2 text-3xl font-semibold tabular-nums"
                            :class="{
                                'text-red-700 dark:text-red-400': tile.alert,
                            }"
                            >{{ tile.value }}</span
                        >
                    </component>
                </li>
            </ul>

            <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
                <section
                    class="rounded-xl border"
                    aria-labelledby="attention-heading"
                >
                    <h2
                        id="attention-heading"
                        class="border-b px-4 py-3 font-semibold"
                    >
                        Braucht Aufmerksamkeit
                    </h2>
                    <p
                        v-if="!attentionList.length"
                        class="p-4 text-sm text-muted-foreground"
                    >
                        Alles im grünen Bereich.
                    </p>
                    <ul v-else class="divide-y">
                        <li
                            v-for="t in attentionList"
                            :key="t.id"
                            class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                        >
                            <div class="min-w-0">
                                <Link
                                    :href="show(t.id)"
                                    class="font-medium hover:underline"
                                    >{{ t.subject }}</Link
                                >
                                <p class="text-xs text-muted-foreground">
                                    <span class="font-mono">{{
                                        t.number
                                    }}</span>
                                    · {{ t.category?.name }} ·
                                    <span
                                        :class="{
                                            'font-medium text-amber-700 dark:text-amber-400':
                                                !t.assignee,
                                        }"
                                    >
                                        {{
                                            t.assignee?.name ??
                                            'nicht zugewiesen'
                                        }}
                                    </span>
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <PriorityBadge :priority="t.priority" />
                                <DueLabel
                                    :due-at="t.due_at"
                                    :overdue="t.is_overdue"
                                />
                            </div>
                        </li>
                    </ul>
                </section>

                <div class="grid gap-6">
                    <section
                        class="rounded-xl border p-4"
                        aria-labelledby="status-heading"
                    >
                        <h2 id="status-heading" class="mb-3 font-semibold">
                            Nach Status
                        </h2>
                        <div
                            class="flex h-3 overflow-hidden rounded-full bg-muted"
                            aria-hidden="true"
                        >
                            <div
                                v-for="s in byStatus"
                                :key="s.value"
                                :class="statusColor[s.value]"
                                :style="{
                                    width: `${(s.count / totalStatus) * 100}%`,
                                }"
                            />
                        </div>
                        <ul class="mt-3 grid gap-1 text-sm">
                            <li
                                v-for="s in byStatus"
                                :key="s.value"
                                class="flex items-center justify-between"
                            >
                                <span class="flex items-center gap-2">
                                    <span
                                        class="size-2.5 rounded-full"
                                        :class="statusColor[s.value]"
                                        aria-hidden="true"
                                    />
                                    {{ s.label }}
                                </span>
                                <span class="tabular-nums">{{ s.count }}</span>
                            </li>
                        </ul>
                    </section>

                    <section
                        class="rounded-xl border p-4"
                        aria-labelledby="category-heading"
                    >
                        <h2 id="category-heading" class="mb-3 font-semibold">
                            Aktive nach Kategorie
                        </h2>
                        <ul class="grid gap-2 text-sm">
                            <li v-for="c in byCategory" :key="c.name">
                                <div class="flex justify-between">
                                    <span>{{ c.name }}</span>
                                    <span class="tabular-nums">{{
                                        c.total
                                    }}</span>
                                </div>
                                <div
                                    class="mt-1 h-1.5 rounded-full bg-muted"
                                    aria-hidden="true"
                                >
                                    <div
                                        class="h-full rounded-full bg-primary/70"
                                        :style="{
                                            width: `${(c.total / maxCategory) * 100}%`,
                                        }"
                                    />
                                </div>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </template>

        <!-- Customer -->
        <section
            v-else
            class="rounded-xl border"
            aria-labelledby="mine-heading"
        >
            <div class="flex items-center justify-between border-b px-4 py-3">
                <h2 id="mine-heading" class="font-semibold">
                    Ihre letzten Tickets
                </h2>
                <Link
                    :href="index()"
                    class="text-sm underline underline-offset-4"
                    >Alle anzeigen</Link
                >
            </div>
            <p v-if="!tickets.length" class="p-6 text-sm text-muted-foreground">
                Sie haben noch keine Tickets erstellt.
            </p>
            <ul v-else class="divide-y">
                <li
                    v-for="t in tickets"
                    :key="t.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0">
                        <Link
                            :href="show(t.id)"
                            class="font-medium hover:underline"
                            >{{ t.subject }}</Link
                        >
                        <p class="text-xs text-muted-foreground">
                            <span class="font-mono">{{ t.number }}</span> ·
                            {{ t.category?.name }}
                        </p>
                    </div>
                    <StatusBadge :status="t.status" />
                </li>
            </ul>
        </section>
    </div>
</template>
