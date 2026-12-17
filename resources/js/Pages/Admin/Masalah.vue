<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    masalah: Object,
    arsip: Object,
    verifikasi: Object,
    foto_bukti_url: String,
});

const labelStatus = {
    baru: 'Baru',
    diproses: 'Diproses',
    selesai: 'Selesai',
    tidak_valid: 'Tidak valid',
};

const form = useForm({
    status: props.masalah.status,
    catatan: props.masalah.catatan ?? '',
});

const simpan = () => {
    form.patch(route('admin.masalah.update', props.masalah.id), { preserveScroll: true });
};

const hapusTerbuka = ref(false);
const hapus = () => {
    router.delete(route('admin.masalah.destroy', props.masalah.id), {
        onSuccess: () => (hapusTerbuka.value = false),
    });
};
</script>

<template>
    <Head title="Laporan Masalah" />

    <AdminLayout>
        <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 md:py-10">
            <Link :href="route('admin.masalah')" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-gray-900">
                <Icon name="back" class="h-4 w-4" /> Kembali ke laporan masalah
            </Link>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-extrabold text-gray-800">Laporan masalah</h1>
                <div class="flex items-center gap-2">
                    <StatusBadge :tipe="masalah.status" :label="labelStatus[masalah.status] ?? masalah.status" />
                    <button type="button" class="btn btn-danger !px-3 !py-1.5" @click="hapusTerbuka = true">
                        <Icon name="trash" class="h-4 w-4" /> Hapus
                    </button>
                </div>
            </div>

            <div class="card mt-5 !p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pesan dari penemu</p>
                <p class="mt-1 rounded-xl bg-gray-100 px-3 py-2 text-sm text-gray-800">{{ masalah.pesan }}</p>
                <p class="mt-2 text-xs text-gray-400">
                    Dilaporkan {{ masalah.pelapor?.name ?? 'pengguna' }} · {{ masalah.waktu }}
                </p>
            </div>

            <!-- Ubah status + catatan -->
            <form class="card mt-4 !p-4" @submit.prevent="simpan">
                <h2 class="text-lg font-bold text-gray-800">Tindak lanjut admin</h2>
                <p class="mt-1 text-sm text-gray-500">Ubah status laporan masalah dan tambahkan catatan.</p>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <button
                        v-for="s in [{ v: 'baru', t: 'Baru' }, { v: 'diproses', t: 'Diproses' }, { v: 'selesai', t: 'Selesai' }, { v: 'tidak_valid', t: 'Tandai tidak valid' }]"
                        :key="s.v"
                        type="button"
                        class="rounded-xl border-2 px-3 py-2.5 text-sm font-bold transition"
                        :class="form.status === s.v ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-400'"
                        @click="form.status = s.v"
                    >
                        {{ s.t }}
                    </button>
                </div>
                <InputError class="mt-1" :message="form.errors.status" />

                <label for="catatan" class="mb-1.5 mt-4 block text-sm font-semibold text-gray-700">
                    {{ form.status === 'tidak_valid' ? 'Alasan (wajib)' : 'Catatan' }}
                </label>
                <textarea
                    id="catatan"
                    v-model="form.catatan"
                    rows="3"
                    maxlength="500"
                    class="input"
                    :placeholder="form.status === 'tidak_valid' ? 'Jelaskan alasan laporan tidak valid...' : 'Catatan tindak lanjut...'"
                ></textarea>
                <InputError class="mt-1" :message="form.errors.catatan" />

                <button
                    type="submit"
                    class="btn btn-primary mt-4"
                    :disabled="form.processing || (form.status === 'tidak_valid' && !form.catatan.trim())"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan status' }}
                </button>
            </form>

            <div v-if="arsip" class="card mt-4 !p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Data arsip laporan</p>
                <dl class="mt-2 grid gap-2 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-500">Nama barang</dt><dd class="font-semibold text-gray-800">{{ arsip.nama }}</dd></div>
                    <div><dt class="text-gray-500">Jenis</dt><dd class="font-semibold text-gray-800">{{ arsip.jenis }}</dd></div>
                    <div><dt class="text-gray-500">Kategori</dt><dd class="font-semibold text-gray-800">{{ arsip.kategori }}</dd></div>
                    <div><dt class="text-gray-500">Lokasi</dt><dd class="font-semibold text-gray-800">{{ arsip.lokasi }}</dd></div>
                    <div><dt class="text-gray-500">Bulan selesai</dt><dd class="font-semibold text-gray-800">{{ arsip.bulan_selesai }}</dd></div>
                    <div><dt class="text-gray-500">Penemu</dt><dd class="font-semibold text-gray-800">{{ arsip.penemu ?? 'Pengguna dihapus' }}</dd></div>
                </dl>

                <div class="mt-3 border-t border-gray-100 pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Penerima akhir</p>
                    <template v-if="arsip.penerima">
                        <p class="mt-1 font-bold text-gray-800">{{ arsip.penerima.name }}</p>
                        <p class="text-sm text-gray-500">{{ arsip.penerima.email }} · WA: {{ arsip.penerima.no_whatsapp ?? '-' }}</p>
                    </template>
                    <p v-else-if="arsip.penerima_dihapus" class="mt-1 text-sm font-semibold text-gray-500">Pengguna dihapus</p>
                    <p v-else class="mt-1 text-sm text-gray-500">Tidak ada penerima (laporan barang hilang).</p>
                </div>

                <!-- Foto bukti serah terima -->
                <div v-if="foto_bukti_url" class="mt-4 border-t border-gray-100 pt-4">
                    <p class="mb-2 text-sm font-bold text-gray-800">Foto bukti serah terima</p>
                    <a :href="foto_bukti_url" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl bg-gray-100">
                        <img :src="foto_bukti_url" alt="Foto bukti serah terima" class="aspect-[4/3] w-full object-contain" />
                    </a>
                </div>

                <!-- Data identitas penerima dari berkas privat -->
                <div v-if="verifikasi" class="mt-4 border-t border-gray-100 pt-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-bold text-gray-800">Identitas penerima ({{ verifikasi.jenis_kartu.toUpperCase() }})</p>
                        <StatusBadge :tipe="verifikasi.status" />
                    </div>
                    <p class="mt-1 text-xs text-gray-400">Dicatat {{ verifikasi.waktu }}</p>
                    <p v-if="verifikasi.catatan" class="mt-1 text-xs text-rose-700">Catatan: {{ verifikasi.catatan }}</p>
                    <p v-if="verifikasi.file_dihapus" class="mt-3 rounded-xl bg-gray-100 p-3 text-sm text-gray-600">
                        {{ verifikasi.file_dihapus_alasan === 'admin' ? 'Foto dihapus oleh admin' : 'Foto sudah dihapus karena klaim ditolak' }}
                    </p>
                    <div v-else class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="mb-1.5 text-xs font-semibold text-gray-600">Foto kartu</p>
                            <img :src="verifikasi.berkas.kartu" alt="Foto kartu penerima" class="aspect-[4/3] w-full rounded-xl bg-gray-100 object-contain" />
                        </div>
                        <div>
                            <p class="mb-1.5 text-xs font-semibold text-gray-600">Foto selfie</p>
                            <img :src="verifikasi.berkas.selfie" alt="Foto selfie penerima" class="aspect-[4/3] w-full rounded-xl bg-gray-100 object-contain" />
                        </div>
                    </div>
                </div>
                <p v-else class="mt-4 rounded-xl bg-gray-100 p-3 text-sm text-gray-600">
                    Data identitas penerima tidak tersedia. Kemungkinan laporan sudah dibersihkan otomatis setelah 30 hari.
                </p>
            </div>
        </div>

        <ConfirmModal
            :show="hapusTerbuka"
            judul="Hapus laporan masalah ini secara permanen?"
            pesan="Laporan masalah akan dihapus. Laporan barang, klaim, foto, dan data identitas terkait tidak ikut terhapus."
            tombol="Hapus permanen"
            bahaya
            @ya="hapus"
            @batal="hapusTerbuka = false"
        />
    </AdminLayout>
</template>
