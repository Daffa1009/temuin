<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { tanggalIndo } from '@/helpers';

const props = defineProps({
    arsip: Object,
    filters: Object,
});

const q = ref(props.filters.q ?? '');
const bulanDari = ref(props.filters.bulan_dari ?? '');
const bulanSampai = ref(props.filters.bulan_sampai ?? '');

const parameter = () =>
    Object.fromEntries(
        Object.entries({
            q: q.value.trim() || undefined,
            bulan_dari: bulanDari.value || undefined,
            bulan_sampai: bulanSampai.value || undefined,
        }).filter(([, v]) => v),
    );

const cari = () => {
    router.get(route('admin.arsip'), parameter(), { preserveState: true, replace: true });
};

const exportUrl = computed(() => route('admin.arsip.export', parameter()));

const reset = () => {
    q.value = '';
    bulanDari.value = '';
    bulanSampai.value = '';
    router.get(route('admin.arsip'), {}, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Arsip Laporan" />

    <AdminLayout>
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-uin-blue">Arsip laporan selesai</h1>
            <p class="mt-1 text-sm text-gray-500">
                Salinan teks laporan selesai tetap tersimpan walaupun laporan aslinya sudah dibersihkan setelah 30 hari. Tanpa foto.
            </p>

            <form class="card mt-5 space-y-3 !p-4" @submit.prevent="cari">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input v-model="q" type="search" maxlength="60" class="input" placeholder="Cari barang, deskripsi, kategori, lokasi, penemu, atau penerima..." aria-label="Cari arsip" />
                    <button type="submit" class="btn btn-dark shrink-0">Terapkan</button>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label class="flex items-center gap-2 text-xs text-gray-500">
                        <span class="shrink-0">Dari bulan</span>
                        <input v-model="bulanDari" type="month" class="input" aria-label="Bulan mulai" />
                    </label>
                    <label class="flex items-center gap-2 text-xs text-gray-500">
                        <span class="shrink-0">Sampai</span>
                        <input v-model="bulanSampai" type="month" class="input" aria-label="Bulan sampai" />
                    </label>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a :href="exportUrl" class="btn btn-primary">
                        <Icon name="download" class="h-4 w-4" /> Unduh Excel (CSV)
                    </a>
                    <button type="button" class="btn btn-light" @click="reset">Reset filter</button>
                </div>
                <p class="text-xs text-gray-400">CSV memakai pemisah titik koma dan UTF-8 BOM, tanpa data foto atau berkas identitas.</p>
            </form>

            <div class="mt-6 space-y-3">
                <EmptyState v-if="arsip.data.length === 0" judul="Belum ada arsip" pesan="Arsip laporan selesai yang cocok akan muncul di sini." ikon="inbox" />

                <div v-for="a in arsip.data" :key="a.id" class="card !p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-bold text-uin-blue">{{ a.nama_barang ?? a.nama ?? 'Laporan' }}</p>
                            <p v-if="a.deskripsi_singkat" class="mt-1 whitespace-pre-line text-sm text-gray-600">{{ a.deskripsi_singkat }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-1.5 text-sm text-gray-500">
                                <StatusBadge :tipe="a.jenis" />
                                <span class="truncate">{{ a.kategori }} · {{ a.lokasi }}</span>
                            </div>
                            <p class="mt-2 text-sm text-gray-600">
                                Penemu: <span class="font-semibold text-uin-blue">{{ a.penemu_nama ?? '-' }}</span>
                            </p>
                            <p class="text-sm text-gray-600">
                                Penerima:
                                <span v-if="a.penerima_nama" class="font-semibold text-uin-blue">{{ a.penerima_nama }}</span>
                                <span v-else-if="a.penerima_id" class="font-semibold text-gray-500">Pengguna dihapus</span>
                                <span v-else class="text-gray-500">-</span>
                            </p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
                            Selesai {{ a.tanggal_selesai ? tanggalIndo(a.tanggal_selesai) : a.bulan_selesai }}
                        </span>
                    </div>

                    <!-- Daftar pengklaim (salinan teks) -->
                    <div class="mt-3 border-t border-gray-100 pt-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pengklaim</p>
                        <div v-if="a.pengklaim?.length" class="mt-2 flex flex-wrap gap-2">
                            <div
                                v-for="(p, i) in a.pengklaim"
                                :key="`${a.id}-${i}`"
                                class="flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5 text-xs"
                            >
                                <span class="font-semibold text-uin-blue">{{ p.nama }}</span>
                                <StatusBadge :tipe="p.status" />
                            </div>
                        </div>
                        <p v-else class="mt-1 text-sm text-gray-500">Tidak ada data pengklaim.</p>
                    </div>

                    <!-- Tautan ke verifikasi identitas hanya bila data identitas penerima masih ada -->
                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3">
                        <Link v-if="a.cek_identitas_url" :href="a.cek_identitas_url" class="btn btn-light !px-3 !py-1.5">
                            <Icon name="shield" class="h-4 w-4" /> Cek identitas
                        </Link>
                        <span v-else-if="a.identitas_dihapus" class="text-xs font-semibold text-gray-500">
                            Data identitas sudah dihapus
                        </span>
                    </div>
                </div>

                <div v-if="arsip.last_page > 1" class="flex items-center justify-between pt-2 text-sm">
                    <Link v-if="arsip.prev_page_url" :href="arsip.prev_page_url" class="btn btn-light !py-2">Sebelumnya</Link>
                    <span v-else></span>
                    <span class="text-gray-500">Halaman {{ arsip.current_page }} dari {{ arsip.last_page }}</span>
                    <Link v-if="arsip.next_page_url" :href="arsip.next_page_url" class="btn btn-light !py-2">Berikutnya</Link>
                    <span v-else></span>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
