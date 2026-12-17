<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { waktuIndo } from '@/helpers';

const props = defineProps({
    items: Object,
    masalah: Array,
    filters: Object,
});

const q = ref(props.filters.q ?? '');

const cari = () => {
    router.get(route('admin.laporan'), { q: q.value || undefined }, { preserveState: true, replace: true });
};

const hapusTarget = ref(null);
const hapus = () => {
    if (!hapusTarget.value) return;
    router.delete(route('admin.laporan.destroy', hapusTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => (hapusTarget.value = null),
    });
};
</script>

<template>
    <Head title="Kelola Laporan" />

    <AppLayout>
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-gray-800">Kelola laporan</h1>
            <p class="mt-1 text-sm text-gray-500">Lihat dan hapus laporan. Data arsip statistik tidak ikut terhapus.</p>

            <form class="mt-5 flex gap-2" @submit.prevent="cari">
                <input v-model="q" type="search" maxlength="60" class="input" placeholder="Cari nama barang atau pelapor..." aria-label="Cari laporan" />
                <button type="submit" class="btn btn-dark shrink-0">Cari</button>
            </form>

            <div class="mt-6 space-y-3">
                <EmptyState v-if="items.data.length === 0" judul="Tidak ada laporan" pesan="Belum ada laporan yang cocok." ikon="inbox" />

                <div v-for="item in items.data" :key="item.id" class="card flex gap-4 !p-4">
                    <Link :href="route('items.show', item.id)" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-gray-100">
                        <img v-if="item.foto_url" :src="item.foto_url" :alt="item.nama" loading="lazy" class="h-full w-full object-cover" />
                        <span v-else class="flex h-full w-full items-center justify-center text-gray-400"><Icon name="photo" class="h-7 w-7" /></span>
                    </Link>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <StatusBadge :tipe="item.jenis" />
                            <StatusBadge v-if="item.status === 'diproses'" tipe="diproses" />
                            <StatusBadge v-else-if="item.status === 'selesai'" tipe="selesai" />
                            <StatusBadge v-else tipe="aktif" />
                        </div>
                        <Link :href="route('items.show', item.id)" class="mt-1.5 block truncate text-base font-bold text-gray-800 hover:underline">{{ item.nama }}</Link>
                        <p class="truncate text-sm text-gray-500">{{ item.kategori }} · {{ item.lokasi }} · oleh {{ item.user?.name }}</p>
                        <p class="text-xs text-gray-400">Dibuat {{ waktuIndo(item.created_at) }}</p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <Link :href="route('items.show', item.id)" class="btn btn-light !px-3 !py-1.5">Lihat</Link>
                            <button type="button" class="btn btn-light !px-3 !py-1.5 text-rose-600" @click="hapusTarget = item">
                                <Icon name="trash" class="h-4 w-4" /> Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="items.last_page > 1" class="flex items-center justify-between pt-2 text-sm">
                    <Link v-if="items.prev_page_url" :href="items.prev_page_url" class="btn btn-light !py-2">Sebelumnya</Link>
                    <span v-else></span>
                    <span class="text-gray-500">Halaman {{ items.current_page }} dari {{ items.last_page }}</span>
                    <Link v-if="items.next_page_url" :href="items.next_page_url" class="btn btn-light !py-2">Berikutnya</Link>
                    <span v-else></span>
                </div>
            </div>

            <!-- Laporan masalah dari penemu -->
            <section class="mt-10">
                <h2 class="text-lg font-extrabold text-gray-800">Laporan masalah</h2>
                <p class="mt-1 text-sm text-gray-500">Masalah yang dilaporkan penemu pada laporan selesai (maksimal 30 hari).</p>

                <div class="mt-4 space-y-3">
                    <p v-if="masalah.length === 0" class="rounded-2xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500">
                        Belum ada laporan masalah.
                    </p>

                    <div v-for="m in masalah" :key="m.id" class="card !p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-bold text-gray-800">{{ m.arsip?.nama ?? 'Laporan' }}</p>
                            <StatusBadge :tipe="m.status" />
                        </div>
                        <p class="mt-1 text-xs text-gray-400">
                            Dilaporkan {{ m.user?.name ?? 'pengguna' }} · {{ waktuIndo(m.created_at) }}
                        </p>
                        <p class="mt-2 rounded-xl bg-gray-100 px-3 py-2 text-sm text-gray-800">{{ m.pesan }}</p>
                        <Link :href="route('admin.masalah.show', m.id)" class="btn btn-dark mt-3">
                            <Icon name="shield" class="h-4 w-4" /> Lihat identitas penerima
                        </Link>
                    </div>
                </div>
            </section>
        </div>

        <ConfirmModal
            :show="!!hapusTarget"
            judul="Hapus laporan ini?"
            :pesan="hapusTarget ? `Laporan ${hapusTarget.nama}, foto, klaim, dan file identitasnya akan dihapus permanen. Arsip statistik tetap tersimpan.` : ''"
            tombol="Hapus"
            bahaya
            @ya="hapus"
            @batal="hapusTarget = null"
        />
    </AppLayout>
</template>
