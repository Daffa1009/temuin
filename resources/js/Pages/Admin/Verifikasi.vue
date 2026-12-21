<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { waktuIndo } from '@/helpers';

const props = defineProps({
    daftar: Object,
    filter: Object,
    jumlah_mencurigakan: Number,
    jumlah_tercatat: Number,
});

const q = ref(props.filter.q ?? '');

const cari = () => {
    router.get(
        route('admin.verifikasi'),
        {
            q: q.value || undefined,
            status: props.filter.status || undefined,
            claim_id: props.filter.claim_id || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const tab = [
    { nilai: null, nama: 'Semua' },
    { nilai: 'tercatat', nama: 'Tercatat' },
    { nilai: 'mencurigakan', nama: 'Mencurigakan' },
];

const tautan = (status) =>
    route('admin.verifikasi', {
        status: status || undefined,
        q: props.filter.q || undefined,
        claim_id: props.filter.claim_id || undefined,
    });

const dipilih = ref([]);
const hapusTarget = ref(null);
const hapusMassalTerbuka = ref(false);

const hapusSatu = () => {
    if (!hapusTarget.value) return;
    const id = hapusTarget.value.id;
    router.delete(route('admin.verifikasi.hapusIdentitas', id), {
        preserveScroll: true,
        onSuccess: () => {
            dipilih.value = dipilih.value.filter((nilai) => nilai !== id);
            hapusTarget.value = null;
        },
    });
};

const hapusMassal = () => {
    router.delete(route('admin.verifikasi.hapusIdentitasMassal'), {
        data: { ids: dipilih.value },
        preserveScroll: true,
        onSuccess: () => {
            dipilih.value = [];
            hapusMassalTerbuka.value = false;
        },
    });
};
</script>

<template>
    <Head title="Verifikasi Identitas" />

    <AdminLayout>
        <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-uin-blue">Verifikasi identitas</h1>
            <p class="mt-1 text-sm text-gray-500">
                Arsip identitas pengklaim. Identitas langsung tercatat setelah pengklaim mengirim foto tanpa antrean persetujuan admin.
                Setiap akses ke berkas oleh admin dicatat di Log Akses.
            </p>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <Link
                    v-for="t in tab"
                    :key="t.nama"
                    :href="tautan(t.nilai)"
                    class="chip"
                    :class="{ 'chip-aktif': (filter.status ?? null) === t.nilai }"
                >
                    {{ t.nama }}
                    <span v-if="t.nilai === 'mencurigakan' && jumlah_mencurigakan > 0" class="rounded-full bg-rose-500 px-1.5 text-xs font-bold text-white">{{ jumlah_mencurigakan }}</span>
                    <span v-else-if="t.nilai === 'tercatat' && jumlah_tercatat > 0" class="rounded-full bg-sky-100 px-1.5 text-xs font-bold text-sky-800">{{ jumlah_tercatat }}</span>
                </Link>
            </div>

            <div v-if="filter.claim_id" class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-uin-gold-soft p-3 text-sm text-gray-700">
                <p>
                    Menampilkan identitas untuk <span class="font-bold text-uin-blue">klaim #{{ filter.claim_id }}</span>.
                </p>
                <Link
                    :href="route('admin.verifikasi', { status: filter.status || undefined, q: filter.q || undefined })"
                    class="btn btn-light !px-3 !py-1.5"
                >
                    Hapus filter klaim
                </Link>
            </div>

            <form class="mt-4 flex gap-2" @submit.prevent="cari">
                <input v-model="q" type="search" maxlength="60" class="input" placeholder="Cari nama/email pengklaim atau nama barang..." aria-label="Cari verifikasi identitas" />
                <button type="submit" class="btn btn-dark shrink-0">Cari</button>
            </form>

            <div v-if="dipilih.length > 0" class="card mt-4 flex flex-wrap items-center justify-between gap-3 !p-4">
                <p class="text-sm font-semibold text-gray-700">{{ dipilih.length }} data identitas dipilih</p>
                <button type="button" class="btn btn-danger" @click="hapusMassalTerbuka = true">
                    <Icon name="trash" class="h-4 w-4" /> Hapus terpilih
                </button>
            </div>

            <div class="mt-5 space-y-3">
                <EmptyState v-if="daftar.data.length === 0" judul="Tidak ada data identitas" pesan="Belum ada identitas pengklaim yang cocok dengan filter ini." ikon="shield" />

                <div v-for="v in daftar.data" :key="v.id" class="card !p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <input
                                v-if="!v.file_dihapus_at"
                                v-model="dipilih"
                                type="checkbox"
                                :value="v.id"
                                class="mt-1 h-5 w-5 shrink-0 rounded border-gray-300 text-uin-gold-hover focus:ring-uin-gold"
                                :aria-label="`Pilih identitas ${v.claim?.user?.name ?? ''}`"
                            />
                            <div class="min-w-0">
                                <p class="truncate font-bold text-uin-blue">{{ v.claim?.user?.name }}</p>
                                <p class="truncate text-sm text-gray-500">{{ v.claim?.user?.email }}</p>
                                <p class="truncate text-sm text-gray-500">
                                    Klaim untuk <span class="font-semibold text-gray-700">{{ v.claim?.item?.nama }}</span>
                                </p>
                                <p class="mt-1 text-xs text-gray-400">
                                    {{ v.jenis_kartu?.toUpperCase() }} · Dicatat {{ waktuIndo(v.created_at) }}
                                </p>
                                <p v-if="v.status === 'mencurigakan' && v.catatan" class="mt-1 text-xs text-rose-700">Catatan: {{ v.catatan }}</p>
                                <p v-if="v.file_dihapus_at" class="mt-1 text-xs font-semibold text-gray-500">
                                    {{ v.file_dihapus_alasan === 'admin' ? 'Foto dihapus oleh admin' : 'Foto sudah dihapus karena klaim ditolak' }}
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <StatusBadge :tipe="v.status" />
                            <Link :href="route('admin.verifikasi.show', v.id)" class="btn btn-dark !px-3 !py-1.5">
                                <Icon name="camera" class="h-4 w-4" /> {{ v.file_dihapus_at ? 'Lihat detail' : 'Lihat berkas' }}
                            </Link>
                            <button
                                v-if="!v.file_dihapus_at"
                                type="button"
                                class="btn btn-danger !px-3 !py-1.5"
                                @click="hapusTarget = v"
                            >
                                <Icon name="trash" class="h-4 w-4" /> Hapus data identitas
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="daftar.last_page > 1" class="flex items-center justify-between pt-2 text-sm">
                    <Link v-if="daftar.prev_page_url" :href="daftar.prev_page_url" class="btn btn-light !py-2">Sebelumnya</Link>
                    <span v-else></span>
                    <span class="text-gray-500">Halaman {{ daftar.current_page }} dari {{ daftar.last_page }}</span>
                    <Link v-if="daftar.next_page_url" :href="daftar.next_page_url" class="btn btn-light !py-2">Berikutnya</Link>
                    <span v-else></span>
                </div>
            </div>
        </div>

        <ConfirmModal
            :show="!!hapusTarget"
            judul="Hapus data identitas?"
            pesan="Hapus foto kartu dan selfie pengklaim ini secara permanen?"
            tombol="Hapus data identitas"
            bahaya
            @ya="hapusSatu"
            @batal="hapusTarget = null"
        />

        <ConfirmModal
            :show="hapusMassalTerbuka"
            judul="Hapus data identitas terpilih?"
            :pesan="`Hapus foto kartu dan selfie dari ${dipilih.length} data identitas terpilih secara permanen?`"
            tombol="Hapus terpilih"
            bahaya
            @ya="hapusMassal"
            @batal="hapusMassalTerbuka = false"
        />
    </AdminLayout>
</template>
