<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BellRing,
    ChartColumn,
    Clock,
    KeyRound,
    Lock,
    Paperclip,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

defineProps<{ demo: boolean }>();

const features = [
    {
        icon: Clock,
        title: 'SLA-Fristen',
        text: 'Jede Priorität hat eine Zielzeit. Überfällige Tickets fallen sofort auf.',
    },
    {
        icon: Lock,
        title: 'Rollen & Rechte',
        text: 'Kunden sehen nur eigene Tickets, interne Notizen bleiben im Team.',
    },
    {
        icon: ChartColumn,
        title: 'Dashboard',
        text: 'Offene, nicht zugewiesene und überfällige Tickets auf einen Blick.',
    },
    {
        icon: BellRing,
        title: 'Benachrichtigungen',
        text: 'E-Mails bei neuen Antworten, Statuswechseln und Zuweisungen – über die Queue.',
    },
    {
        icon: Paperclip,
        title: 'Anhänge',
        text: 'Screenshots und Logs sicher hochladen, Download nur mit Berechtigung.',
    },
    {
        icon: KeyRound,
        title: 'REST-API',
        text: 'Tickets per Token-API anlegen und abfragen, z. B. aus dem Monitoring.',
    },
];

const accounts = [
    { role: 'Admin', email: 'admin@ticketdesk.test' },
    { role: 'Agent', email: 'agent@ticketdesk.test' },
    { role: 'Kunde', email: 'kunde@ticketdesk.test' },
];
</script>

<template>
    <Head title="Helpdesk für IT-Support" />

    <div class="min-h-screen bg-background text-foreground">
        <header class="mx-auto flex max-w-5xl items-center justify-between p-6">
            <div class="flex items-center gap-2 font-semibold">
                <span
                    class="flex size-8 items-center justify-center rounded-md bg-primary text-primary-foreground"
                >
                    <AppLogoIcon class="size-5" />
                </span>
                Ticketdesk
            </div>
            <nav class="flex items-center gap-2">
                <Button v-if="$page.props.auth.user" as-child>
                    <Link :href="dashboard()">Zum Dashboard</Link>
                </Button>
                <template v-else>
                    <Button variant="ghost" as-child>
                        <Link :href="login()">Anmelden</Link>
                    </Button>
                    <Button as-child>
                        <Link :href="register()">Registrieren</Link>
                    </Button>
                </template>
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-6 pb-16">
            <section class="py-12 md:py-20">
                <h1
                    class="max-w-2xl text-4xl font-semibold tracking-tight md:text-5xl"
                >
                    Support-Anfragen strukturiert bearbeiten.
                </h1>
                <p class="mt-4 max-w-2xl text-lg text-muted-foreground">
                    Ein Helpdesk mit Laravel und Vue: Kunden melden Probleme,
                    das Support-Team priorisiert, weist zu und antwortet – mit
                    Fristen, Verlauf und internen Notizen.
                </p>
            </section>

            <section
                v-if="demo"
                aria-labelledby="demo-heading"
                class="mb-12 rounded-xl border bg-muted/40 p-6"
            >
                <h2 id="demo-heading" class="font-semibold">Demo-Zugänge</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Passwort für alle Konten:
                    <code class="font-mono">password</code>. Die Daten werden
                    regelmäßig zurückgesetzt.
                </p>
                <ul class="mt-4 grid gap-3 sm:grid-cols-3">
                    <li
                        v-for="a in accounts"
                        :key="a.email"
                        class="rounded-lg border bg-background p-3 text-sm"
                    >
                        <p class="font-medium">{{ a.role }}</p>
                        <p class="font-mono text-xs text-muted-foreground">
                            {{ a.email }}
                        </p>
                    </li>
                </ul>
            </section>

            <section aria-labelledby="features-heading">
                <h2 id="features-heading" class="sr-only">Funktionen</h2>
                <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="f in features"
                        :key="f.title"
                        class="rounded-xl border p-5"
                    >
                        <component
                            :is="f.icon"
                            class="size-5 text-primary"
                            aria-hidden="true"
                        />
                        <h3 class="mt-3 font-medium">{{ f.title }}</h3>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ f.text }}
                        </p>
                    </li>
                </ul>
            </section>
        </main>
    </div>
</template>
