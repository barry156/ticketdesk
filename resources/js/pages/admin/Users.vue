<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import NativeSelect from '@/components/tickets/NativeSelect.vue';
import Pagination from '@/components/tickets/Pagination.vue';
import { Input } from '@/components/ui/input';
import { index, update } from '@/routes/admin/users';
import type { Option, PaginationLink } from '@/types';

type Row = {
    id: number;
    name: string;
    email: string;
    role: string;
    requested_tickets_count: number;
    assigned_tickets_count: number;
};

const props = defineProps<{
    users: { data: Row[]; links: PaginationLink[]; total: number };
    filters: { search?: string };
    roles: Option[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Benutzer', href: index() }] },
});

const me = usePage().props.auth.user.id;
const search = ref(props.filters.search ?? '');

let timer: ReturnType<typeof setTimeout> | undefined;
watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(
        () =>
            router.get(index().url, value ? { search: value } : {}, {
                preserveState: true,
                replace: true,
            }),
        350,
    );
});

function changeRole(user: Row, role: string) {
    router.patch(update(user.id).url, { role }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Benutzer" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <Heading
            title="Benutzer"
            description="Rollen vergeben: Kunden sehen nur eigene Tickets, Agenten alle, Admins zusätzlich diese Verwaltung."
        />

        <div class="relative max-w-sm">
            <label for="user-search" class="sr-only">Benutzer suchen</label>
            <Search
                class="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                id="user-search"
                v-model="search"
                type="search"
                placeholder="Name oder E-Mail"
                class="pl-8"
            />
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <caption class="sr-only">
                    Benutzerliste ({{ users.total
                    }})
                </caption>
                <thead
                    class="bg-muted/50 text-left text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Name</th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            E-Mail
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-3 text-right font-medium"
                        >
                            Erstellt
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-3 text-right font-medium"
                        >
                            Zugewiesen
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">Rolle</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="u in users.data" :key="u.id">
                        <td class="px-4 py-3 font-medium">{{ u.name }}</td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ u.email }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ u.requested_tickets_count }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ u.assigned_tickets_count }}
                        </td>
                        <td class="w-44 px-4 py-2">
                            <label :for="`role-${u.id}`" class="sr-only"
                                >Rolle von {{ u.name }}</label
                            >
                            <NativeSelect
                                :id="`role-${u.id}`"
                                :model-value="u.role"
                                :disabled="u.id === me"
                                :title="
                                    u.id === me
                                        ? 'Die eigene Rolle kann nicht geändert werden'
                                        : undefined
                                "
                                @change="
                                    changeRole(
                                        u,
                                        ($event.target as HTMLSelectElement)
                                            .value,
                                    )
                                "
                            >
                                <option
                                    v-for="r in roles"
                                    :key="r.value"
                                    :value="r.value"
                                >
                                    {{ r.label }}
                                </option>
                            </NativeSelect>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="users.links" />
    </div>
</template>
