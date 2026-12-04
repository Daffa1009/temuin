<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({ items: Array });

const dialog = ref({ tampil: false, item: null, mode: 'selesai' });
const tanya = (item, mode) => (dialog.value = { tampil: true, item, mode });
const tutup = () => (dialog.value.tampil = false);
const jalankan = () => {
    const { item, mode } = dialog.value;
    router.delete(route(mode === 'selesai' ? 'items.selesai' : 'items.destroy', item.id), { preserveScroll: true });
    tutup();
};
</script>

<template>
    <Head title="Laporan Saya" />

    <AppLayout>
        <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 md:py-10">
            <div class="flex items-center justify-between gap-3">
                <h1 class="text-2xl font-extrabold text-gray-800">Laporan saya</h1>
                <Link :href="route('items.create')" class="btn btn-primary hidden sm:inline-flex"><Icon name="plus" class="h-4 w-4" /> Laporan baru</Link>
            </div>

            <div class="mt-6 space-y-3">
                <EmptyState v-if="items.length === 0" judul="Belum ada laporan" pesan="Laporan yang kamu buat akan muncul di sini." ikon="photo">
                    <Link :href="route('items.create')" class="btn btn-primary">Buat laporan</Link>
                </EmptyState>

                <div v-for="item in items" :key="item.id" class="card flex gap-4 !p-4">
                    <Link :href="route('items.show', item.id)" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-gray-100 sm:h-24 sm:w-24">
                        <img v-if="item.foto_url" :src="item.foto_url" :alt="item.nama" loading="lazy" class="h-full w-full object-cover" />
                        <span v-else class="flex h-full w-full items-center justify-center text-gray-400"><Icon name="photo" class="h-8 w-8" /></span>
                    </Link>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <StatusBadge :tipe="item.jenis" />
                            <StatusBadge v-if="item.status === 'diproses'" tipe="diproses" />
                            <span v-if="item.klaim_menunggu > 0" class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold leading-none text-amber-800">{{ item.klaim_menunggu }} klaim menunggu</span>
                        </div>
                        <Link :href="route('items.show', item.id)" class="mt-1.5 block truncate text-base font-bold text-gray-800 hover:underline">{{ item.nama }}</Link>
                        <p class="truncate text-sm text-gray-500">{{ item.kategori }} · {{ item.lokasi }} · {{ item.waktu }}</p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <Link v-if="item.status === 'aktif'" :href="route('items.edit', item.id)" class="btn btn-light !px-3 !py-1.5"><Icon name="pencil" class="h-4 w-4" /> Edit</Link>
                            <button type="button" class="btn btn-dark !px-3 !py-1.5" @click="tanya(item, 'selesai')"><Icon name="check" class="h-4 w-4" /> Sudah kembali</button>
                            <button type="button" class="btn btn-light !px-3 !py-1.5 text-rose-600" aria-label="Hapus" @click="tanya(item, 'hapus')"><Icon name="trash" class="h-4 w-4" /></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <ConfirmModal
            :show="dialog.tampil"
            :judul="dialog.mode === 'selesai' ? 'Barang sudah kembali?' : 'Hapus laporan?'"
            :pesan="dialog.mode === 'selesai' ? 'Laporan akan dihapus dari Temu.In bersama fotonya.' : 'Laporan, foto, dan semua klaimnya akan dihapus permanen.'"
            :tombol="dialog.mode === 'selesai' ? 'Ya, sudah kembali' : 'Hapus'"
            :bahaya="dialog.mode !== 'selesai'"
            @ya="jalankan"
            @batal="tutup"
        />
    </AppLayout>
</template>
