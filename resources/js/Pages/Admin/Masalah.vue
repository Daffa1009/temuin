<script setup>
import { computed, ref } from 'vue';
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

const labelPeran = {
    penemu: 'Penemu',
    penerima: 'Penerima',
    pengklaim: 'Pengklaim',
    pihak_lain: 'Pihak lain',
};

const bukti = computed(() => props.masalah.bukti_urls ?? props.masalah.bukti ?? []);
const uraian = computed(() => props.masalah.uraian ?? props.masalah.pesan ?? '');
const pelapor = computed(() => props.masalah.pelapor);
const penemu = computed(() => props.arsip?.penemu_data ?? null);
const penerima = computed(() => props.arsip?.penerima ?? null);
const sudahDitutup = computed(() => ['selesai', 'tidak_valid'].includes(props.masalah.status));

const form = useForm({
    status: props.masalah.status,
    catatan: props.masalah.catatan ?? '',
});

const simpan = () => {
    form.patch(route('admin.masalah.update', props.masalah.id), { preserveScroll: true });
};

const hubungkan = () => {
    router.patch(route('admin.masalah.hubungkan', props.masalah.id), {}, { preserveScroll: true });
};

const cabut = () => {
    router.patch(route('admin.masalah.cabut', props.masalah.id), {}, { preserveScroll: true });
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
            <Link :href="route('admin.masalah')" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-uin-blue">
                <Icon name="back" class="h-4 w-4" /> Kembali ke laporan masalah
            </Link>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-extrabold text-uin-blue">Laporan masalah</h1>
                <div class="flex flex-wrap items-center gap-2">
                    <StatusBadge :tipe="masalah.status" :label="labelStatus[masalah.status] ?? masalah.status" />
                    <span v-if="masalah.hubungkan" class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">
                        Terhubung dengan penemu
                    </span>
                    <button type="button" class="btn btn-danger !px-3 !py-1.5" @click="hapusTerbuka = true">
                        <Icon name="trash" class="h-4 w-4" /> Hapus
                    </button>
                </div>
            </div>

            <!-- Uraian masalah dari pelapor -->
            <div class="card mt-5 !p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Uraian masalah dari pelapor</p>
                    <span class="rounded-full bg-uin-blue/10 px-2.5 py-1 text-xs font-bold text-uin-blue">
                        Peran pelapor: {{ masalah.peran_label ?? labelPeran[masalah.peran_pelapor] ?? 'Pihak lain' }}
                    </span>
                </div>
                <p class="mt-2 whitespace-pre-line rounded-xl bg-gray-100 px-3 py-2 text-sm text-uin-blue">{{ uraian }}</p>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                    <p>
                        Dilaporkan oleh
                        <span class="font-semibold text-uin-blue">{{ pelapor?.name ?? 'pengguna yang akunnya sudah dihapus' }}</span>
                        <span v-if="pelapor?.email"> · {{ pelapor.email }}</span>
                        <span v-if="pelapor?.no_whatsapp"> · WA: {{ pelapor.no_whatsapp }}</span>
                        · {{ masalah.waktu }}
                    </p>
                    <a v-if="pelapor?.wa_url" :href="pelapor.wa_url" target="_blank" rel="noopener" class="btn btn-dark !px-3 !py-1.5">
                        <Icon name="whatsapp" class="h-4 w-4 text-green-400" /> WhatsApp pelapor
                    </a>
                </div>
            </div>

            <!-- Foto bukti privat -->
            <div class="card mt-4 !p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Foto bukti dari pelapor</p>
                <div v-if="bukti.length" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <a
                        v-for="(url, i) in bukti"
                        :key="url"
                        :href="url"
                        target="_blank"
                        rel="noopener"
                        class="block overflow-hidden rounded-xl bg-gray-100 ring-1 ring-gray-200"
                    >
                        <img :src="url" :alt="`Foto bukti laporan masalah ${i + 1}`" loading="lazy" class="aspect-square w-full object-cover" />
                    </a>
                </div>
                <p v-else class="mt-2 rounded-xl bg-gray-100 p-3 text-sm text-gray-600">
                    Tidak ada foto bukti. Laporan lama atau bukti sudah dihapus.
                </p>
                <p v-if="bukti.length" class="mt-2 text-xs text-gray-400">Klik foto untuk membuka ukuran penuh. Setiap pembukaan foto dicatat di Log Akses.</p>
            </div>

            <!-- Setujui & hubungkan / cabut -->
            <div class="card mt-4 !p-4">
                <h2 class="text-lg font-bold text-uin-blue">Hubungkan pelapor dengan penemu</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Bila disetujui, pelapor dapat melihat tombol WhatsApp penemu pada halaman laporan selesai. Hubungan bisa dicabut kapan saja.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        v-if="!masalah.hubungkan && !sudahDitutup"
                        type="button"
                        class="btn btn-primary"
                        @click="hubungkan"
                    >
                        <Icon name="check" class="h-4 w-4" /> Setujui dan hubungkan
                    </button>
                    <button
                        v-if="masalah.hubungkan"
                        type="button"
                        class="btn btn-light text-rose-600"
                        @click="cabut"
                    >
                        <Icon name="x" class="h-4 w-4" /> Cabut hubungan
                    </button>
                    <span v-if="masalah.hubungkan" class="inline-flex items-center text-sm font-semibold text-emerald-700">
                        Pelapor sudah terhubung dengan penemu.
                    </span>
                    <span v-else-if="sudahDitutup" class="inline-flex items-center text-sm text-gray-500">
                        Laporan masalah sudah ditutup.
                    </span>
                </div>
            </div>

            <!-- Ubah status + catatan -->
            <form class="card mt-4 !p-4" @submit.prevent="simpan">
                <h2 class="text-lg font-bold text-uin-blue">Tindak lanjut admin</h2>
                <p class="mt-1 text-sm text-gray-500">Ubah status laporan masalah dan tambahkan catatan.</p>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <button
                        v-for="s in [{ v: 'baru', t: 'Baru' }, { v: 'diproses', t: 'Diproses' }, { v: 'selesai', t: 'Selesai' }, { v: 'tidak_valid', t: 'Tandai tidak valid' }]"
                        :key="s.v"
                        type="button"
                        class="rounded-xl border-2 px-3 py-2.5 text-sm font-bold transition"
                        :class="form.status === s.v ? 'border-uin-blue bg-uin-blue text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-400'"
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

                <p class="mt-2 text-xs text-gray-400">
                    Menandai selesai atau tidak valid akan menutup laporan dan menghapus foto bukti pelapor.
                </p>
                <button
                    type="submit"
                    class="btn btn-primary mt-4"
                    :disabled="form.processing || (form.status === 'tidak_valid' && !form.catatan.trim())"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan status' }}
                </button>
            </form>

            <!-- Ringkasan laporan asal -->
            <div v-if="arsip" class="card mt-4 !p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Laporan asal</p>

                <div class="mt-3 flex flex-col gap-4 sm:flex-row">
                    <div class="w-full shrink-0 overflow-hidden rounded-xl bg-gray-100 sm:w-40">
                        <img v-if="arsip.foto_barang_url" :src="arsip.foto_barang_url" :alt="arsip.nama_barang" class="aspect-square w-full object-cover" />
                        <div v-else class="flex aspect-square w-full items-center justify-center text-gray-400">
                            <Icon name="photo" class="h-10 w-10" />
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-base font-bold text-uin-blue">{{ arsip.nama_barang ?? arsip.nama }}</p>
                        <p v-if="arsip.deskripsi_singkat" class="mt-1 whitespace-pre-line text-sm text-gray-600">{{ arsip.deskripsi_singkat }}</p>
                        <dl class="mt-2 grid gap-1.5 text-sm sm:grid-cols-2">
                            <div><dt class="inline text-gray-500">Jenis: </dt><dd class="inline"><StatusBadge :tipe="arsip.jenis" /></dd></div>
                            <div><dt class="inline text-gray-500">Kategori: </dt><dd class="inline font-semibold text-uin-blue">{{ arsip.kategori }}</dd></div>
                            <div><dt class="inline text-gray-500">Lokasi: </dt><dd class="inline font-semibold text-uin-blue">{{ arsip.lokasi }}</dd></div>
                            <div><dt class="inline text-gray-500">Selesai: </dt><dd class="inline font-semibold text-uin-blue">{{ arsip.tanggal_selesai ?? arsip.bulan_selesai }}</dd></div>
                        </dl>
                    </div>
                </div>

                <!-- Penemu & penerima beserta WhatsApp -->
                <div class="mt-4 grid gap-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-gray-50 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Penemu</p>
                        <template v-if="penemu">
                            <p class="mt-1 font-bold text-uin-blue">{{ penemu.name }}</p>
                            <p class="text-sm text-gray-500">{{ penemu.email ?? '-' }} · WA: {{ penemu.no_whatsapp ?? '-' }}</p>
                            <p v-if="penemu.akun_dihapus" class="mt-1 text-xs font-semibold text-gray-500">Akun penemu sudah dihapus.</p>
                            <a v-if="penemu.wa_url" :href="penemu.wa_url" target="_blank" rel="noopener" class="btn btn-dark mt-2 w-full !py-2">
                                <Icon name="whatsapp" class="h-4 w-4 text-green-400" /> WhatsApp penemu
                            </a>
                        </template>
                        <p v-else class="mt-1 text-sm text-gray-500">{{ arsip.penemu ?? 'Tidak ada data penemu.' }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Penerima akhir</p>
                        <template v-if="penerima">
                            <p class="mt-1 font-bold text-uin-blue">{{ penerima.name }}</p>
                            <p class="text-sm text-gray-500">{{ penerima.email ?? '-' }} · WA: {{ penerima.no_whatsapp ?? '-' }}</p>
                            <p v-if="penerima.akun_dihapus" class="mt-1 text-xs font-semibold text-gray-500">Akun penerima sudah dihapus.</p>
                            <a v-if="penerima.wa_url" :href="penerima.wa_url" target="_blank" rel="noopener" class="btn btn-dark mt-2 w-full !py-2">
                                <Icon name="whatsapp" class="h-4 w-4 text-green-400" /> WhatsApp penerima
                            </a>
                        </template>
                        <p v-else-if="arsip.penerima_dihapus" class="mt-1 text-sm font-semibold text-gray-500">
                            {{ arsip.penerima_nama ? `${arsip.penerima_nama} (akun sudah dihapus)` : 'Pengguna dihapus' }}
                        </p>
                        <p v-else class="mt-1 text-sm text-gray-500">Tidak ada penerima (laporan barang hilang).</p>
                    </div>
                </div>

                <!-- Foto bukti serah terima -->
                <div v-if="foto_bukti_url" class="mt-4 border-t border-gray-100 pt-4">
                    <p class="mb-2 text-sm font-bold text-uin-blue">Foto bukti serah terima</p>
                    <a :href="foto_bukti_url" target="_blank" rel="noopener" class="block max-w-md overflow-hidden rounded-xl bg-gray-100">
                        <img :src="foto_bukti_url" alt="Foto bukti serah terima" class="aspect-[4/3] w-full object-contain" />
                    </a>
                </div>

                <!-- Metadata identitas penerima; foto identitas hanya tampil di menu Verifikasi Identitas -->
                <div v-if="verifikasi" class="mt-4 border-t border-gray-100 pt-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-bold text-uin-blue">Identitas penerima ({{ verifikasi.jenis_kartu?.toUpperCase() }})</p>
                        <StatusBadge :tipe="verifikasi.status" />
                    </div>
                    <p class="mt-1 text-xs text-gray-400">Dicatat {{ verifikasi.waktu }}</p>
                    <p v-if="verifikasi.catatan" class="mt-1 text-xs text-rose-700">Catatan: {{ verifikasi.catatan }}</p>
                    <p v-if="verifikasi.file_dihapus" class="mt-3 rounded-xl bg-gray-100 p-3 text-sm text-gray-600">
                        {{ verifikasi.file_dihapus_alasan === 'admin' ? 'Foto identitas dihapus oleh admin' : 'Foto identitas sudah dihapus karena klaim ditolak' }}
                    </p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <Link v-if="verifikasi.cek_identitas_url" :href="verifikasi.cek_identitas_url" class="btn btn-primary">
                            <Icon name="shield" class="h-4 w-4" /> Cek identitas
                        </Link>
                        <span class="text-xs text-gray-400">Foto kartu dan selfie hanya dapat dibuka di menu Verifikasi Identitas.</span>
                    </div>
                </div>
                <p v-else class="mt-4 rounded-xl bg-gray-100 p-3 text-sm text-gray-600">
                    Data identitas penerima tidak tersedia.
                </p>
            </div>
            <div v-else class="mt-4 rounded-xl bg-gray-100 p-3 text-sm text-gray-600">
                Data arsip laporan asal tidak tersedia.
            </div>
        </div>

        <ConfirmModal
            :show="hapusTerbuka"
            judul="Hapus laporan masalah ini secara permanen?"
            pesan="Laporan masalah beserta foto buktinya akan dihapus. Laporan barang, klaim, foto, dan data identitas terkait tidak ikut terhapus."
            tombol="Hapus permanen"
            bahaya
            @ya="hapus"
            @batal="hapusTerbuka = false"
        />
    </AdminLayout>
</template>
