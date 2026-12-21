<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { waktuIndo } from '@/helpers';

const props = defineProps({
    klaim: Object,
    filters: Object,
});

const q = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? '');
const statusBarang = ref(props.filters.status_barang ?? '');
const bulanDari = ref(props.filters.bulan_dari ?? '');
const bulanSampai = ref(props.filters.bulan_sampai ?? '');

const parameter = () =>
    Object.fromEntries(
        Object.entries({
            q: q.value.trim() || undefined,
            status: status.value || undefined,
            status_barang: statusBarang.value || undefined,
            bulan_dari: bulanDari.value || undefined,
            bulan_sampai: bulanSampai.value || undefined,
        }).filter(([, v]) => v),
    );

const cari = () => {
    router.get(route('admin.klaim'), parameter(), { preserveState: true, replace: true });
};

const exportUrl = computed(() => route('admin.klaim.export', parameter()));

const reset = () => {
    q.value = '';
    status.value = '';
    statusBarang.value = '';
    bulanDari.value = '';
    bulanSampai.value = '';
    router.get(route('admin.klaim'), {}, { preserveState: true, replace: true });
};

const labelStatusBarang = {
    aktif: 'Aktif',
    diproses: 'Sedang diproses',
    selesai: 'Selesai',
};
</script>

<template>
    <Head title="Kelola Klaim" />

    <AdminLayout>
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-uin-blue">Kelola klaim</h1>
            <p class="mt-1 text-sm text-gray-500">Klaim dikelompokkan per barang beserta seluruh pengklaimnya.</p>

            <form class="card mt-5 space-y-3 !p-4" @submit.prevent="cari">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input v-model="q" type="search" maxlength="60" class="input" placeholder="Cari nama barang, pengklaim, atau email..." aria-label="Cari klaim" />
                    <button type="submit" class="btn btn-dark shrink-0">Terapkan</button>
                </div>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    <select v-model="status" class="input" aria-label="Filter status klaim">
                        <option value="">Semua status klaim</option>
                        <option value="menunggu">Menunggu</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                    <select v-model="statusBarang" class="input" aria-label="Filter status barang">
                        <option value="">Semua status barang</option>
                        <option value="aktif">Aktif</option>
                        <option value="diproses">Sedang diproses</option>
                        <option value="selesai">Selesai</option>
                    </select>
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
                <p class="text-xs text-gray-400">CSV tanpa berkas KTP/selfie, jawaban verifikasi, atau nomor WhatsApp.</p>
            </form>

            <div class="mt-6 space-y-4">
                <EmptyState v-if="klaim.data.length === 0" judul="Tidak ada klaim" pesan="Belum ada klaim yang cocok dengan filter." ikon="inbox" />

                <div v-for="kelompok in klaim.data" :key="kelompok.id" class="card !p-4">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <Link :href="route('items.show', kelompok.item.id)" class="block h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-gray-100">
                            <img v-if="kelompok.item.foto_url" :src="kelompok.item.foto_url" :alt="kelompok.item.nama" loading="lazy" class="h-full w-full object-cover" />
                            <span v-else class="flex h-full w-full items-center justify-center text-gray-400"><Icon name="photo" class="h-8 w-8" /></span>
                        </Link>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <Link :href="route('items.show', kelompok.item.id)" class="block truncate text-base font-bold text-uin-blue hover:underline">
                                        {{ kelompok.item.nama }}
                                    </Link>
                                    <p class="truncate text-sm text-gray-500">
                                        {{ kelompok.item.kategori }} · {{ kelompok.item.lokasi }}
                                    </p>
                                    <p class="truncate text-xs text-gray-400">
                                        Penemu: <span class="font-semibold text-gray-600">{{ kelompok.item.penemu }}</span>
                                        · {{ kelompok.pengklaim.length }} pengklaim
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <StatusBadge :tipe="kelompok.item.jenis" />
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-bold leading-none text-gray-600">
                                        {{ labelStatusBarang[kelompok.item.status] ?? kelompok.item.status }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="kelompok.item.status === 'selesai' && (kelompok.penerima_nama || kelompok.penerima_id)" class="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-900">
                                <span class="font-bold">Penerima barang:</span>
                                <span class="font-semibold">{{ kelompok.penerima_nama ?? 'Pengguna dihapus' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Semua pengklaim barang ini -->
                    <div class="mt-4 border-t border-gray-100 pt-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Daftar pengklaim</p>
                        <div class="mt-2 space-y-2">
                            <div
                                v-for="k in kelompok.pengklaim"
                                :key="k.id"
                                class="rounded-xl border border-gray-200 p-3"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="truncate text-sm font-bold text-uin-blue">{{ k.nama }}</p>
                                            <span v-if="k.penerima" class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold leading-none text-emerald-800">
                                                Penerima barang
                                            </span>
                                        </div>
                                        <p class="truncate text-xs text-gray-500">{{ k.email ?? 'Email tidak tersedia' }}</p>
                                        <p class="text-xs text-gray-400">Diajukan {{ waktuIndo(k.waktu) }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <StatusBadge :tipe="k.status" />
                                        <span
                                            v-if="k.identitas_dihapus"
                                            class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-bold leading-none text-gray-600"
                                        >Identitas dihapus</span>
                                        <span
                                            v-else-if="k.identitas_status === 'mencurigakan'"
                                            class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold leading-none text-rose-700"
                                        >Mencurigakan</span>
                                        <span
                                            v-else-if="k.ada_identitas"
                                            class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-bold leading-none text-sky-800"
                                        >Identitas tercatat</span>
                                        <span v-else class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-bold leading-none text-gray-600">Belum catat identitas</span>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <Link v-if="k.cek_identitas_url" :href="k.cek_identitas_url" class="btn btn-light !px-3 !py-1.5">
                                        <Icon name="shield" class="h-4 w-4" /> Cek identitas
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="klaim.last_page > 1" class="flex items-center justify-between pt-2 text-sm">
                    <Link v-if="klaim.prev_page_url" :href="klaim.prev_page_url" class="btn btn-light !py-2">Sebelumnya</Link>
                    <span v-else></span>
                    <span class="text-gray-500">Halaman {{ klaim.current_page }} dari {{ klaim.last_page }}</span>
                    <Link v-if="klaim.next_page_url" :href="klaim.next_page_url" class="btn btn-light !py-2">Berikutnya</Link>
                    <span v-else></span>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
