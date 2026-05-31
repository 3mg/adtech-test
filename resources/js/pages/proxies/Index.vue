<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { check as checkRoute, destroy, store, update } from '@/routes/proxies';

type Proxy = {
    id: number;
    type: string;
    host: string;
    port: number;
    username: string | null;
    config: Record<string, unknown> | null;
    status: string;
    checked_at: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    proxyTypes: string[];
    proxies: Paginated<Proxy>;
}>();

const page = usePage();
const isAdmin = computed(() => page.props.auth.user?.role === 'ROLE_ADMIN');
const editing = ref<Proxy | null>(null);
const checkingIds = ref(new Set<number>());
const deletingId = ref<number | null>(null);
let reloadTimer: ReturnType<typeof setInterval> | null = null;

const form = useForm({
    type: props.proxyTypes[0] ?? '',
    host: '',
    port: 1234,
    username: '',
    password: '',
    config: '',
});

function edit(proxy: Proxy) {
    editing.value = proxy;
    form.type = proxy.type;
    form.host = proxy.host;
    form.port = proxy.port;
    form.username = proxy.username ?? '';
    form.password = '';
    form.config = proxy.config ? JSON.stringify(proxy.config) : '';
}

function reset() {
    editing.value = null;
    form.reset();
    form.type = props.proxyTypes[0] ?? '';
    form.port = 1234;
}

function submit() {
    let config: Record<string, unknown> | null = null;

    form.clearErrors('config');

    if (form.config) {
        try {
            config = JSON.parse(form.config) as Record<string, unknown>;
        } catch {
            form.setError('config', 'Config must be valid JSON.');

            return;
        }
    }

    if (editing.value) {
        form.transform((data) => ({ ...data, config })).put(
            update(editing.value.id).url,
            {
                onSuccess: reset,
            },
        );

        return;
    }

    form.transform((data) => ({ ...data, config })).post(store().url, {
        onSuccess: reset,
    });
}

function remove(proxy: Proxy) {
    router.delete(destroy(proxy.id).url, {
        onStart: () => (deletingId.value = proxy.id),
        onFinish: () => (deletingId.value = null),
    });
}

function check(proxy: Proxy) {
    const next = new Set(checkingIds.value);
    next.add(proxy.id);
    checkingIds.value = next;

    router.post(
        checkRoute(proxy.id).url,
        {},
        {
            onFinish: () => {
                const next = new Set(checkingIds.value);
                next.delete(proxy.id);
                checkingIds.value = next;
            },
        },
    );
}

function statusLabel(status: string): string {
    return (
        {
            active: 'Active',
            auth_failed: 'Auth failed',
            dead: 'Dead',
            unchecked: 'Unchecked',
        }[status] ?? status
    );
}

function statusClass(status: string): string {
    return (
        {
            active: 'border-green-200 bg-green-50 text-green-700',
            auth_failed: 'border-amber-200 bg-amber-50 text-amber-700',
            dead: 'border-red-200 bg-red-50 text-red-700',
            unchecked: 'border-slate-200 bg-slate-50 text-slate-600',
        }[status] ?? ''
    );
}

function formatDate(value: string | null): string {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('en-US', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}

function isChecking(proxy: Proxy): boolean {
    return checkingIds.value.has(proxy.id);
}

function paginationLabel(label: string): string {
    return label
        .replace('&laquo; Previous', 'Previous')
        .replace('Next &raquo;', 'Next');
}

onMounted(() => {
    reloadTimer = setInterval(() => {
        router.reload({
            only: ['proxies'],
        });
    }, 60_000);
});

onUnmounted(() => {
    if (reloadTimer) {
        clearInterval(reloadTimer);
    }
});
</script>

<template>
    <Head title="Proxy" />

    <main class="mx-auto max-w-5xl space-y-6 p-6">
        <form
            v-if="isAdmin"
            class="grid gap-3 rounded-lg border p-4 md:grid-cols-6"
            @submit.prevent="submit"
        >
            <div>
                <select
                    v-model="form.type"
                    class="w-full rounded border px-3 py-2"
                >
                    <option
                        v-for="proxyType in props.proxyTypes"
                        :key="proxyType"
                        :value="proxyType"
                    >
                        {{ proxyType }}
                    </option>
                </select>
                <InputError class="mt-1" :message="form.errors.type" />
            </div>
            <div class="md:col-span-2">
                <input
                    v-model="form.host"
                    class="w-full rounded border px-3 py-2"
                    placeholder="host"
                    required
                />
                <InputError class="mt-1" :message="form.errors.host" />
            </div>
            <div>
                <input
                    v-model.number="form.port"
                    class="w-full rounded border px-3 py-2"
                    min="1"
                    max="65535"
                    type="number"
                    required
                />
                <InputError class="mt-1" :message="form.errors.port" />
            </div>
            <div>
                <input
                    v-model="form.username"
                    class="w-full rounded border px-3 py-2"
                    placeholder="user"
                />
                <InputError class="mt-1" :message="form.errors.username" />
            </div>
            <div>
                <input
                    v-model="form.password"
                    class="w-full rounded border px-3 py-2"
                    placeholder="password"
                    type="password"
                />
                <InputError class="mt-1" :message="form.errors.password" />
            </div>
            <div class="md:col-span-6">
                <textarea
                    v-model="form.config"
                    class="w-full rounded border px-3 py-2"
                    placeholder='config JSON, i.e. {"secret":"..."}'
                />
                <InputError class="mt-1" :message="form.errors.config" />
            </div>
            <div class="flex gap-2 md:col-span-6">
                <button
                    class="rounded bg-black px-4 py-2 text-white disabled:opacity-50"
                    :disabled="form.processing"
                >
                    {{ editing ? 'Save' : 'Add' }}
                </button>
                <button
                    v-if="editing"
                    class="rounded border px-4 py-2"
                    type="button"
                    @click="reset"
                >
                    Cancel
                </button>
            </div>
        </form>

        <table class="w-full overflow-hidden rounded-lg border text-left">
            <thead class="bg-muted">
                <tr>
                    <th class="p-3">Proxy</th>
                    <th class="p-3">Type</th>
                    <th class="p-3">User</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Last check</th>
                    <th v-if="isAdmin" class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="proxy in props.proxies.data"
                    :key="proxy.id"
                    class="border-t"
                >
                    <td class="p-3">{{ proxy.host }}:{{ proxy.port }}</td>
                    <td class="p-3">{{ proxy.type }}</td>
                    <td class="p-3">{{ proxy.username || '-' }}</td>
                    <td class="p-3">
                        <Badge
                            variant="outline"
                            :class="statusClass(proxy.status)"
                        >
                            {{ statusLabel(proxy.status) }}
                        </Badge>
                    </td>
                    <td class="p-3">{{ formatDate(proxy.checked_at) }}</td>
                    <td v-if="isAdmin" class="space-x-2 p-3 text-right">
                        <button
                            class="cursor-pointer underline"
                            @click="edit(proxy)"
                        >
                            Edit
                        </button>
                        <button
                            class="cursor-pointer underline disabled:cursor-default disabled:opacity-50"
                            :disabled="isChecking(proxy)"
                            @click="check(proxy)"
                        >
                            {{ isChecking(proxy) ? 'Checking...' : 'Check' }}
                        </button>
                        <Dialog>
                            <DialogTrigger as-child>
                                <button
                                    class="cursor-pointer underline disabled:cursor-default disabled:opacity-50"
                                    :disabled="deletingId === proxy.id"
                                >
                                    {{
                                        deletingId === proxy.id
                                            ? 'Deleting...'
                                            : 'Delete'
                                    }}
                                </button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader>
                                    <DialogTitle>Delete proxy?</DialogTitle>
                                    <DialogDescription>
                                        {{ proxy.host }}:{{ proxy.port }} will
                                        be deleted.
                                    </DialogDescription>
                                </DialogHeader>
                                <DialogFooter>
                                    <DialogClose as-child>
                                        <button
                                            class="rounded border px-4 py-2"
                                        >
                                            Cancel
                                        </button>
                                    </DialogClose>
                                    <DialogClose as-child>
                                        <button
                                            class="rounded bg-red-600 px-4 py-2 text-white"
                                            @click="remove(proxy)"
                                        >
                                            Delete
                                        </button>
                                    </DialogClose>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>
                    </td>
                </tr>
                <tr v-if="props.proxies.data.length === 0">
                    <td
                        class="p-3 text-muted-foreground"
                        :colspan="isAdmin ? 6 : 5"
                    >
                        No proxies yet.
                    </td>
                </tr>
            </tbody>
        </table>

        <nav
            v-if="props.proxies.total > props.proxies.data.length"
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <p class="text-sm text-muted-foreground">
                Showing {{ props.proxies.from }} to {{ props.proxies.to }} of
                {{ props.proxies.total }} proxies
            </p>
            <div class="flex flex-wrap gap-2">
                <template v-for="link in props.proxies.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        class="rounded border px-3 py-2 text-sm"
                        :class="{
                            'bg-black text-white': link.active,
                        }"
                        :href="link.url"
                    >
                        {{ paginationLabel(link.label) }}
                    </Link>
                    <span
                        v-else
                        class="rounded border px-3 py-2 text-sm text-muted-foreground opacity-50"
                    >
                        {{ paginationLabel(link.label) }}
                    </span>
                </template>
            </div>
        </nav>
    </main>
</template>
