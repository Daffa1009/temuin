<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import SelesaiFlow from '@/Components/SelesaiFlow.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { tanggalIndo } from '@/helpers';

defineProps({ items: Array });

// Hapus laporan
const dialog = ref({ tampil: false, item: null });
const tanyaHapus = (item) => (dialog.value = { tampil: true, item });
const tutupHapus = () => (dialog.value.tampil = false);
const hapus = () => {
    router.delete(route('items.destroy', dialog.value.item.id), { preserveScroll: true });
    tutupHapus();
};

// Barang sudah kembali: alur pilih penerima -> foto bukti -> konfirmasi
const selesai = ref({ tampil: false, item: null });
const bukaSelesai = (item) => {
    selesai.value = { tampil: true, item };
};
const tutupSelesai = () => {
    selesai.value.tampil = false;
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
                            <StatusBadge v-if="item.status === 'selesai'" tipe="selesai" />
                            <span v-if="item.klaim_menunggu > 0" class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold leading-none text-amber-800">{{ item.klaim_menunggu }} klaim menunggu</span>
                        </div>
                        <Link :href="route('items.show', item.id)" class="mt-1.5 block truncate text-base font-bold text-gray-800 hover:underline">{{ item.nama }}</Link>
                        <p class="truncate text-sm text-gray-500">
                            {{ item.kategori }} · {{ item.lokasi }} · {{ item.status === 'selesai' && item.tanggal_selesai ? `Selesai ${tanggalIndo(item.tanggal_selesai)}` : item.waktu }}
                        </p>

                        <div v-if="item.masalah_status === 'tidak_valid'" class="mt-2 rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-800">
                            <span class="font-bold">Laporan masalah tidak valid</span>
                            <span v-if="item.masalah_catatan"> — Alasan: {{ item.masalah_catatan }}</span>
                        </div>

                        <!-- Foto bukti serah terima untuk penemu pada laporan selesai -->
                        <div v-if="item.status === 'selesai' && item.foto_bukti_url" class="mt-3 rounded-xl bg-gray-50 p-2">
                            <p class="px-1 pb-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500">Foto bukti serah terima</p>
                            <a :href="item.foto_bukti_url" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg bg-gray-100">
                                <img :src="item.foto_bukti_url" :alt="`Foto bukti ${item.nama}`" loading="lazy" class="max-h-48 w-full object-contain" />
                            </a>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <Link v-if="item.status === 'aktif'" :href="route('items.edit', item.id)" class="btn btn-light !px-3 !py-1.5"><Icon name="pencil" class="h-4 w-4" /> Edit</Link>
                            <button v-if="item.status !== 'selesai'" type="button" class="btn btn-dark !px-3 !py-1.5" @click="bukaSelesai(item)"><Icon name="check" class="h-4 w-4" /> Barang sudah kembali</button>
                            <button type="button" class="btn btn-light !px-3 !py-1.5 text-rose-600" aria-label="Hapus" @click="tanyaHapus(item)"><Icon name="trash" class="h-4 w-4" /></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <ConfirmModal
            :show="dialog.tampil"
            judul="Hapus laporan?"
            pesan="Laporan, foto, dan semua klaimnya akan dihapus permanen. Data arsip statistik tetap tersimpan."
            tombol="Hapus"
            bahaya
            @ya="hapus"
            @batal="tutupHapus"
        />

        <SelesaiFlow
            :show="selesai.tampil"
            :item="selesai.item"
            :penerima="selesai.item?.klaim_disetujui ?? []"
            @close="tutupSelesai"
        />
    </AppLayout>
</template>
