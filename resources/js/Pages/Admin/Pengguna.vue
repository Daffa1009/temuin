<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import { waktuIndo } from '@/helpers';

const props = defineProps({
    users: Object,
    filters: Object,
});

const q = ref(props.filters.q ?? '');
const role = ref(props.filters.role ?? '');
const status = ref(props.filters.status ?? '');

const parameter = () =>
    Object.fromEntries(
        Object.entries({
            q: q.value.trim() || undefined,
            role: role.value || undefined,
            status: status.value || undefined,
        }).filter(([, v]) => v),
    );

const cari = () => {
    router.get(route('admin.pengguna'), parameter(), { preserveState: true, replace: true });
};

const reset = () => {
    q.value = '';
    role.value = '';
    status.value = '';
    router.get(route('admin.pengguna'), {}, { preserveState: true, replace: true });
};

const target = ref(null);
const ganti = () => {
    if (!target.value) return;
    router.patch(route('admin.pengguna.aktif', target.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => (target.value = null),
    });
};

const hapusTarget = ref(null);
const hapus = () => {
    if (!hapusTarget.value) return;
    router.delete(route('admin.pengguna.destroy', hapusTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => (hapusTarget.value = null),
    });
};
</script>

<template>
    <Head title="Kelola Pengguna" />

    <AdminLayout>
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-gray-800">Kelola pengguna</h1>
            <p class="mt-1 text-sm text-gray-500">Nonaktifkan akun yang melanggar; akun nonaktif tidak bisa login.</p>

            <form class="card mt-5 space-y-3 !p-4" @submit.prevent="cari">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input v-model="q" type="search" maxlength="60" class="input" placeholder="Cari nama, email, atau nomor WhatsApp..." aria-label="Cari pengguna" />
                    <button type="submit" class="btn btn-dark shrink-0">Terapkan</button>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <select v-model="role" class="input" aria-label="Filter peran pengguna">
                        <option value="">Semua peran</option>
                        <option value="user">Pengguna</option>
                        <option value="admin">Admin</option>
                    </select>
                    <select v-model="status" class="input" aria-label="Filter status pengguna">
                        <option value="">Semua status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <button type="button" class="btn btn-light" @click="reset">Reset filter</button>
            </form>

            <div class="mt-6 space-y-3">
                <EmptyState v-if="users.data.length === 0" judul="Tidak ada pengguna" pesan="Belum ada pengguna yang cocok dengan filter." ikon="user" />

                <div v-for="u in users.data" :key="u.id" class="card !p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-lime-400 text-base font-extrabold text-gray-900">
                                {{ u.name.charAt(0).toUpperCase() }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-bold text-gray-800">{{ u.name }}</p>
                                <p class="truncate text-sm text-gray-500">{{ u.email }}</p>
                                <p class="truncate text-xs text-gray-400">WA: {{ u.no_whatsapp ?? '-' }} · Bergabung {{ waktuIndo(u.created_at) }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-bold leading-none"
                                :class="u.role === 'admin' ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-600'"
                            >
                                {{ u.role === 'admin' ? 'Admin' : 'Pengguna' }}
                            </span>
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-bold leading-none"
                                :class="u.aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'"
                            >
                                {{ u.aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3">
                        <p class="text-xs text-gray-500">{{ u.items_count }} laporan · {{ u.claims_count }} klaim</p>
                        <div class="flex gap-2">
                            <Link :href="route('admin.laporan', { q: u.name })" class="btn btn-light !px-3 !py-1.5">Lihat laporan</Link>
                            <button
                                v-if="u.role !== 'admin'"
                                type="button"
                                class="btn !px-3 !py-1.5"
                                :class="u.aktif ? 'btn-light text-rose-600' : 'btn-primary'"
                                @click="target = u"
                            >
                                <Icon :name="u.aktif ? 'lock' : 'check'" class="h-4 w-4" />
                                {{ u.aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <span v-else class="px-2 py-1.5 text-xs font-semibold text-gray-400">Akun admin</span>
                            <button
                                v-if="u.role !== 'admin'"
                                type="button"
                                class="btn btn-danger !px-3 !py-1.5"
                                @click="hapusTarget = u"
                            >
                                <Icon name="trash" class="h-4 w-4" /> Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="users.last_page > 1" class="flex items-center justify-between pt-2 text-sm">
                    <Link v-if="users.prev_page_url" :href="users.prev_page_url" class="btn btn-light !py-2">Sebelumnya</Link>
                    <span v-else></span>
                    <span class="text-gray-500">Halaman {{ users.current_page }} dari {{ users.last_page }}</span>
                    <Link v-if="users.next_page_url" :href="users.next_page_url" class="btn btn-light !py-2">Berikutnya</Link>
                    <span v-else></span>
                </div>
            </div>
        </div>

        <ConfirmModal
            :show="!!target"
            :judul="target?.aktif ? 'Nonaktifkan akun?' : 'Aktifkan akun?'"
            :pesan="target ? (target.aktif ? `Akun ${target.name} tidak akan bisa login dan sesi aktifnya dikeluarkan.` : `Akun ${target.name} bisa login kembali.`) : ''"
            :tombol="target?.aktif ? 'Nonaktifkan' : 'Aktifkan'"
            :bahaya="!!target?.aktif"
            @ya="ganti"
            @batal="target = null"
        />

        <ConfirmModal
            :show="!!hapusTarget"
            judul="Hapus pengguna permanen?"
            :pesan="hapusTarget ? `Hapus pengguna ${hapusTarget.name}? Semua laporan, klaim, dan foto milik pengguna ini akan dihapus permanen.` : ''"
            tombol="Hapus permanen"
            bahaya
            @ya="hapus"
            @batal="hapusTarget = null"
        />
    </AdminLayout>
</template>
