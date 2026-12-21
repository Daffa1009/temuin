<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { waktuIndo } from '@/helpers';

const props = defineProps({
    items: Object,
    filters: Object,
});

const q = ref(props.filters.q ?? '');
const jenis = ref(props.filters.jenis ?? '');
const status = ref(props.filters.status ?? '');
const bulanDari = ref(props.filters.bulan_dari ?? '');
const bulanSampai = ref(props.filters.bulan_sampai ?? '');

const parameter = () =>
    Object.fromEntries(
        Object.entries({
            q: q.value.trim() || undefined,
            jenis: jenis.value || undefined,
            status: status.value || undefined,
            bulan_dari: bulanDari.value || undefined,
            bulan_sampai: bulanSampai.value || undefined,
        }).filter(([, v]) => v),
    );

const cari = () => {
    router.get(route('admin.laporan'), parameter(), { preserveState: true, replace: true });
};

const exportUrl = computed(() => route('admin.laporan.export', parameter()));

const reset = () => {
    q.value = '';
    jenis.value = '';
    status.value = '';
    bulanDari.value = '';
    bulanSampai.value = '';
    router.get(route('admin.laporan'), {}, { preserveState: true, replace: true });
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

    <AdminLayout>
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 md:py-10">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-uin-blue">Kelola laporan</h1>
                    <p class="mt-1 text-sm text-gray-500">Lihat dan hapus laporan. Data arsip statistik tidak ikut terhapus.</p>
                </div>
                <Link :href="route('admin.masalah')" class="btn btn-light">
                    <Icon name="shield" class="h-4 w-4" /> Laporan Masalah
                </Link>
            </div>

            <form class="card mt-5 space-y-3 !p-4" @submit.prevent="cari">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input v-model="q" type="search" maxlength="60" class="input" placeholder="Cari nama barang atau pelapor..." aria-label="Cari laporan" />
                    <button type="submit" class="btn btn-dark shrink-0">Terapkan</button>
                </div>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    <select v-model="jenis" class="input" aria-label="Filter jenis laporan">
                        <option value="">Semua jenis</option>
                        <option value="hilang">Hilang</option>
                        <option value="temuan">Temuan</option>
                    </select>
                    <select v-model="status" class="input" aria-label="Filter status laporan">
                        <option value="">Semua status</option>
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
                <p class="text-xs text-gray-400">CSV memakai pemisah titik koma dan UTF-8 BOM; tanpa data KTP/selfie, jawaban verifikasi, atau nomor WhatsApp.</p>
            </form>

            <div class="mt-6 space-y-3">
                <EmptyState v-if="items.data.length === 0" judul="Tidak ada laporan" pesan="Belum ada laporan yang cocok dengan filter." ikon="inbox" />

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
                        <Link :href="route('items.show', item.id)" class="mt-1.5 block truncate text-base font-bold text-uin-blue hover:underline">{{ item.nama }}</Link>
                        <p class="truncate text-sm text-gray-500">{{ item.kategori }} · {{ item.lokasi }} · oleh {{ item.user?.name }}</p>
                        <p class="text-xs text-gray-400">Dibuat {{ waktuIndo(item.created_at) }}</p>

                        <!-- Laporan selesai: foto bukti serah terima + penerima + tautan verifikasi identitas -->
                        <div v-if="item.status === 'selesai'" class="mt-3 rounded-xl bg-emerald-50 p-3">
                            <div class="flex flex-wrap items-start gap-3">
                                <a
                                    v-if="item.foto_bukti_url"
                                    :href="item.foto_bukti_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="block h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-white ring-1 ring-emerald-200"
                                    title="Buka foto bukti serah terima"
                                >
                                    <img :src="item.foto_bukti_url" alt="Foto bukti serah terima" loading="lazy" class="h-full w-full object-cover" />
                                </a>
                                <div class="min-w-0 flex-1 text-sm">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Serah terima</p>
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        {{ item.foto_bukti_url ? 'Foto bukti serah terima (klik untuk membuka; akses admin dicatat).' : 'Belum ada foto bukti serah terima.' }}
                                    </p>
                                    <p class="mt-1 text-gray-600">
                                        Penerima:
                                        <template v-if="item.arsip?.penerima_nama">
                                            <Link
                                                v-if="item.arsip.cek_identitas_url"
                                                :href="item.arsip.cek_identitas_url"
                                                class="font-semibold text-uin-blue underline decoration-uin-blue/30 underline-offset-2 hover:decoration-uin-blue"
                                            >{{ item.arsip.penerima_nama }}</Link>
                                            <span v-else class="font-semibold text-uin-blue">{{ item.arsip.penerima_nama }}</span>
                                        </template>
                                        <span v-else-if="item.arsip?.penerima_id" class="font-semibold text-gray-500">Pengguna dihapus</span>
                                        <span v-else class="text-gray-500">-</span>
                                    </p>
                                    <Link v-if="item.arsip?.cek_identitas_url" :href="item.arsip.cek_identitas_url" class="btn btn-light mt-2 !px-3 !py-1.5">
                                        <Icon name="shield" class="h-4 w-4" /> Cek identitas
                                    </Link>
                                </div>
                            </div>
                        </div>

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
    </AdminLayout>
</template>
