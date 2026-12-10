<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { Check, Copy } from '@lucide/vue';
import { ref } from 'vue';
import ApiTokenController from '@/actions/App/Http/Controllers/Settings/ApiTokenController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTime } from '@/lib/format';
import { destroy, index } from '@/routes/api-tokens';

defineProps<{
    tokens: {
        id: number;
        name: string;
        abilities: string[];
        last_used_at: string | null;
        created_at: string | null;
    }[];
    abilities: string[];
    plainTextToken: string | null;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'API-Tokens', href: index() }] },
});

const copied = ref(false);
async function copy(token: string) {
    await navigator.clipboard.writeText(token);
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
}

function revoke(id: number) {
    router.delete(destroy(id).url, { preserveScroll: true });
}
</script>

<template>
    <Head title="API-Tokens" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="API-Tokens"
            description="Persönliche Tokens für die REST-API (z. B. für Skripte oder Integrationen). Gültig für ein Jahr."
        />

        <div
            v-if="plainTextToken"
            role="status"
            class="rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm dark:border-emerald-900 dark:bg-emerald-950/30"
        >
            <p class="font-medium">
                Token erstellt – jetzt kopieren, er wird nur einmal angezeigt.
            </p>
            <div class="mt-2 flex items-center gap-2">
                <code
                    class="flex-1 overflow-x-auto rounded bg-background px-2 py-1.5 font-mono text-xs"
                    >{{ plainTextToken }}</code
                >
                <Button
                    size="sm"
                    variant="outline"
                    @click="copy(plainTextToken)"
                >
                    <Check v-if="copied" /><Copy v-else />
                    {{ copied ? 'Kopiert' : 'Kopieren' }}
                </Button>
            </div>
        </div>

        <Form
            v-bind="ApiTokenController.store.form()"
            reset-on-success
            class="space-y-4"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="token-name">Name</Label>
                <Input
                    id="token-name"
                    name="name"
                    required
                    maxlength="60"
                    placeholder="z. B. Monitoring-Skript"
                />
                <InputError :message="errors.name" />
            </div>
            <fieldset class="grid gap-2">
                <legend class="mb-1 text-sm font-medium">Berechtigungen</legend>
                <label
                    v-for="a in abilities"
                    :key="a"
                    class="flex items-center gap-2 text-sm"
                >
                    <input
                        type="checkbox"
                        name="abilities[]"
                        :value="a"
                        checked
                        class="size-4"
                    />
                    <code>{{ a }}</code>
                </label>
                <InputError :message="errors.abilities" />
            </fieldset>
            <Button type="submit" :disabled="processing"
                >Token erstellen</Button
            >
        </Form>

        <section aria-labelledby="tokens-heading">
            <h3 id="tokens-heading" class="mb-2 text-sm font-medium">
                Aktive Tokens
            </h3>
            <p v-if="!tokens.length" class="text-sm text-muted-foreground">
                Noch keine Tokens.
            </p>
            <ul v-else class="divide-y rounded-lg border">
                <li
                    v-for="t in tokens"
                    :key="t.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm"
                >
                    <div>
                        <p class="font-medium">{{ t.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ t.abilities.join(', ') }} · zuletzt genutzt:
                            {{
                                t.last_used_at
                                    ? formatDateTime(t.last_used_at)
                                    : 'nie'
                            }}
                        </p>
                    </div>
                    <Button
                        size="sm"
                        variant="destructive"
                        @click="revoke(t.id)"
                        >Widerrufen</Button
                    >
                </li>
            </ul>
        </section>
    </div>
</template>
