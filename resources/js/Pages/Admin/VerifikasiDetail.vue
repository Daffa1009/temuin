<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({ verifikasi: Object });

const form = useForm({
    catatan: props.verifikasi.catatan ?? '',
});

const tandai = () => {
    form.patch(route('admin.verifikasi.tandai', props.verifikasi.id), { preserveScroll: true });
};

const konfirmasiHapus = ref(false);
const hapusTanda = () => {
    router.patch(route('admin.verifikasi.hapusTanda', props.verifikasi.id), {}, {
        preserveScroll: true,
        onSuccess: () => (konfirmasiHapus.value = false),
    });
};

const konfirmasiHapusData = ref(false);
const hapusDataIdentitas = () => {
    router.delete(route('admin.verifikasi.hapusIdentitas', props.verifikasi.id), {
        preserveScroll: true,
        onSuccess: () => (konfirmasiHapusData.value = false),
    });
};
</script>

<template>
    <Head title="Detail Verifikasi Identitas" />

    <AdminLayout>
        <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 md:py-10">
            <Link :href="route('admin.verifikasi')" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-uin-blue">
                <Icon name="back" class="h-4 w-4" /> Kembali ke arsip verifikasi
            </Link>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-extrabold text-uin-blue">Arsip verifikasi identitas</h1>
                <StatusBadge :tipe="verifikasi.status" />
            </div>
            <p class="mt-1 text-xs text-gray-500">Setiap pembukaan halaman dan berkas ini dicatat ke Log Akses admin.</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="card !p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pengklaim</p>
                    <p class="mt-1 font-bold text-uin-blue">{{ verifikasi.claim.pengklaim.name }}</p>
                    <p class="text-sm text-gray-500">{{ verifikasi.claim.pengklaim.email }}</p>
                    <p class="text-sm text-gray-500">WA: {{ verifikasi.claim.pengklaim.no_whatsapp ?? '-' }}</p>
                </div>
                <div class="card !p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Klaim</p>
                    <Link :href="route('items.show', verifikasi.claim.item.id)" class="mt-1 block truncate font-bold text-uin-blue hover:underline">
                        {{ verifikasi.claim.item.nama }}
                    </Link>
                    <p class="text-sm text-gray-500">Status laporan: {{ verifikasi.claim.item.status }} · Klaim: {{ verifikasi.claim.status }}</p>
                    <p class="mt-1 text-xs text-gray-400">Dicatat {{ verifikasi.diunggah }} · Kartu {{ verifikasi.jenis_kartu.toUpperCase() }}</p>
                </div>
            </div>

            <div class="card mt-4 !p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jawaban verifikasi pengklaim</p>
                <p class="mt-1 rounded-xl bg-gray-100 px-3 py-2 text-sm text-uin-blue">{{ verifikasi.claim.jawaban }}</p>
            </div>

            <!-- Berkas dari disk privat (hanya bisa dibuka lewat route admin) -->
            <div v-if="verifikasi.file_dihapus" class="card mt-5 !p-4">
                <p class="text-sm font-semibold text-gray-700">
                    {{ verifikasi.file_dihapus_alasan === 'admin' ? 'Foto dihapus oleh admin' : 'Foto sudah dihapus karena klaim ditolak' }}
                </p>
                <p v-if="verifikasi.file_dihapus_at" class="mt-1 text-xs text-gray-400">Dihapus {{ verifikasi.file_dihapus_at }}</p>
            </div>
            <div v-else class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="card !p-4">
                    <p class="mb-2 text-sm font-bold text-uin-blue">Foto {{ verifikasi.jenis_kartu.toUpperCase() }}</p>
                    <div class="overflow-hidden rounded-xl bg-gray-100">
                        <img :src="verifikasi.berkas.kartu" alt="Foto kartu identitas" class="aspect-[4/3] w-full object-contain" />
                    </div>
                </div>
                <div class="card !p-4">
                    <p class="mb-2 text-sm font-bold text-uin-blue">Foto selfie memegang kartu</p>
                    <div class="overflow-hidden rounded-xl bg-gray-100">
                        <img :src="verifikasi.berkas.selfie" alt="Foto selfie memegang kartu" class="aspect-[4/3] w-full object-contain" />
                    </div>
                </div>
            </div>

            <!-- Hapus file identitas manual (tetap tersedia untuk yang mencurigakan) -->
            <div v-if="!verifikasi.file_dihapus" class="card mt-4 !p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-uin-blue">Hapus data identitas</p>
                        <p class="mt-1 text-xs text-gray-500">
                            Hapus foto kartu dan selfie secara permanen. Nama pengklaim, jenis kartu, dan waktu pencatatan tetap tersimpan.
                        </p>
                    </div>
                    <button type="button" class="btn btn-danger shrink-0" @click="konfirmasiHapusData = true">
                        <Icon name="trash" class="h-4 w-4" /> Hapus data identitas
                    </button>
                </div>
            </div>

            <!-- Tanda mencurigakan (disembunyikan bila file sudah dihapus) -->
            <template v-if="!verifikasi.file_dihapus">
                <div v-if="verifikasi.status === 'mencurigakan'" class="card mt-5">
                    <h2 class="text-lg font-bold text-rose-700">Ditandai mencurigakan</h2>
                    <p class="mt-1 text-sm text-gray-600">Pengklaim tidak bisa mengajukan klaim baru sampai tanda ini dihapus.</p>
                    <p class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-sm text-rose-800">
                        <span class="font-semibold">Catatan:</span> {{ verifikasi.catatan || '-' }}
                    </p>
                    <p v-if="verifikasi.diperiksa" class="mt-1 text-xs text-gray-400">Ditandai oleh {{ verifikasi.diperiksa }}</p>
                    <button type="button" class="btn btn-primary mt-4 w-full" @click="konfirmasiHapus = true">
                        <Icon name="check" class="h-4 w-4" /> Hapus tanda mencurigakan
                    </button>
                </div>

                <form v-else class="card mt-5" @submit.prevent="tandai">
                    <h2 class="text-lg font-bold text-uin-blue">Tandai mencurigakan</h2>
                    <p class="mt-1 text-sm text-gray-500">Jika identitas ini dicurigai dipakai untuk klaim palsu, tandai beserta catatannya.</p>
                    <label for="catatan" class="mb-1.5 mt-4 block text-sm font-semibold text-gray-700">Catatan</label>
                    <textarea id="catatan" v-model="form.catatan" rows="3" maxlength="255" class="input" placeholder="Contoh: foto kartu tidak sesuai dengan nama pengklaim..."></textarea>
                    <InputError class="mt-1" :message="form.errors.catatan" />
                    <button type="submit" class="btn btn-danger mt-4 w-full" :disabled="form.processing || !form.catatan.trim()">
                        {{ form.processing ? 'Menyimpan...' : 'Tandai mencurigakan' }}
                    </button>
                </form>
            </template>
        </div>

        <ConfirmModal
            :show="konfirmasiHapus"
            judul="Hapus tanda mencurigakan?"
            pesan="Pengklaim akan kembali dapat mengajukan klaim baru."
            tombol="Hapus tanda"
            @ya="hapusTanda"
            @batal="konfirmasiHapus = false"
        />

        <ConfirmModal
            :show="konfirmasiHapusData"
            judul="Hapus data identitas?"
            pesan="Hapus foto kartu dan selfie pengklaim ini secara permanen?"
            tombol="Hapus data identitas"
            bahaya
            @ya="hapusDataIdentitas"
            @batal="konfirmasiHapusData = false"
        />
    </AdminLayout>
</template>
