<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { tanggalIndo } from '@/helpers';

const props = defineProps({
    item: Object,
    pembuat: Object,
    is_owner: Boolean,
    klaim_saya: Object,
    wa_url: String,
    jawaban_asli: String,
    klaim: { type: Array, default: () => [] },
    penerima_pilihan: { type: Array, default: () => [] },
    bisa_lapor_masalah: { type: Boolean, default: false },
    sudah_lapor_masalah: { type: Boolean, default: false },
    masalah_saya: String,
});

const formKlaim = useForm({ jawaban: '' });
const kirimKlaim = () =>
    formKlaim.post(route('claims.store', props.item.id), {
        preserveScroll: true,
        onSuccess: () => formKlaim.reset(),
    });

// ----- Galeri foto (maksimal 3) -----
const fotoAktif = ref(0);
const fotoList = computed(() => props.item.foto_urls ?? (props.item.foto_url ? [props.item.foto_url] : []));

// ----- Lokasi ditemukan (hanya untuk user yang login) -----
const petaUrl = computed(() =>
    props.item.latitude && props.item.longitude
        ? `https://www.google.com/maps?q=${props.item.latitude},${props.item.longitude}`
        : null,
);

// ----- Dialog konfirmasi umum (setujui / batalkan / hapus) -----
const dialog = ref({ tampil: false, judul: '', pesan: '', tombol: '', bahaya: false, aksi: null });
const buka = (judul, pesan, tombol, bahaya, aksi) => (dialog.value = { tampil: true, judul, pesan, tombol, bahaya, aksi });
const tutup = () => (dialog.value.tampil = false);
const jalankan = () => {
    dialog.value.aksi?.();
    tutup();
};

// ----- Barang sudah kembali: pilih penerima akhir -----
const selesaiTerbuka = ref(false);
const formSelesai = useForm({ penerima_id: '' });
const perluPenerima = computed(() => props.item.jenis === 'temuan' && props.penerima_pilihan.length > 0);

const bukaSelesai = () => {
    formSelesai.clearErrors();
    formSelesai.penerima_id = '';
    selesaiTerbuka.value = true;
};
const kirimSelesai = () => {
    formSelesai.post(route('items.selesai', props.item.id), {
        preserveScroll: true,
        onSuccess: () => {
            selesaiTerbuka.value = false;
        },
    });
};

// ----- Laporkan masalah pada laporan selesai -----
const masalahTerbuka = ref(false);
const formMasalah = useForm({ pesan: '' });
const bukaMasalah = () => {
    formMasalah.clearErrors();
    formMasalah.pesan = '';
    masalahTerbuka.value = true;
};
const kirimMasalah = () => {
    formMasalah.post(route('items.masalah', props.item.id), {
        preserveScroll: true,
        onSuccess: () => {
            masalahTerbuka.value = false;
            formMasalah.reset();
        },
    });
};

const tanyaHapus = () =>
    buka('Hapus laporan?', 'Laporan, foto, dan semua klaimnya akan dihapus permanen.', 'Hapus', true, () =>
        router.delete(route('items.destroy', props.item.id)),
    );
const tanyaSetujui = (k) =>
    buka(
        'Setujui klaim ini?',
        `Klaim dari ${k.nama} akan disetujui dan laporan berubah menjadi "Sedang diproses". Klaim lain tetap bisa masuk dan setiap pengklaim wajib verifikasi identitas.`,
        'Setujui',
        false,
        () => router.patch(route('claims.setujui', k.id), {}, { preserveScroll: true }),
    );
const tanyaBatalkan = (k) =>
    buka(
        'Batalkan persetujuan?',
        `Klaim dari ${k.nama} akan kembali berstatus menunggu keputusan.`,
        'Batalkan persetujuan',
        true,
        () => router.patch(route('claims.batalkan', k.id), {}, { preserveScroll: true }),
    );
const tolak = (k) => router.patch(route('claims.tolak', k.id), {}, { preserveScroll: true });

// ----- Tombol aksi di bar bawah (mobile) -----
const bisaKlaim = computed(
    () =>
        props.item.jenis === 'temuan' &&
        ['aktif', 'diproses'].includes(props.item.status) &&
        !props.is_owner &&
        !props.klaim_saya,
);
const cta = computed(() => {
    if (props.is_owner) return null;
    if (props.item.status === 'selesai') return null;
    if (props.wa_url) return { teks: 'Hubungi via WhatsApp', href: props.wa_url, wa: true };
    if (bisaKlaim.value) return { teks: 'Klaim barang ini', href: '#aksi', wa: false };
    return null;
});
</script>

<template>
    <Head :title="item.nama" />

    <AppLayout>
        <div class="mx-auto max-w-6xl px-4 py-5 sm:px-6 md:py-8">
            <Link :href="route('home')" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-gray-900">
                <Icon name="back" class="h-4 w-4" /> Kembali ke beranda
            </Link>

            <div class="grid gap-6 lg:grid-cols-5">
                <!-- Foto -->
                <div class="lg:col-span-3">
                    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-900/5">
                        <template v-if="fotoList.length">
                            <div class="relative">
                                <img :src="fotoList[fotoAktif]" :alt="item.nama" class="aspect-square w-full object-cover sm:aspect-[4/3]" />
                                <span v-if="fotoList.length > 1" class="absolute bottom-3 right-3 rounded-full bg-black/60 px-2.5 py-1 text-xs font-semibold text-white">
                                    {{ fotoAktif + 1 }}/{{ fotoList.length }}
                                </span>
                            </div>
                            <div v-if="fotoList.length > 1" class="flex gap-2 p-3">
                                <button
                                    v-for="(foto, i) in fotoList"
                                    :key="foto"
                                    type="button"
                                    class="overflow-hidden rounded-xl ring-2 transition"
                                    :class="i === fotoAktif ? 'ring-gray-800' : 'ring-transparent hover:ring-gray-300'"
                                    :aria-label="`Lihat foto ${i + 1}`"
                                    @click="fotoAktif = i"
                                >
                                    <img :src="foto" :alt="`${item.nama} foto ${i + 1}`" class="h-16 w-16 object-cover sm:h-20 sm:w-20" />
                                </button>
                            </div>
                        </template>
                        <div v-else class="flex aspect-square w-full flex-col items-center justify-center gap-2 bg-gray-100 text-gray-400 sm:aspect-[4/3]">
                            <Icon name="photo" class="h-14 w-14" />
                            <span class="text-sm font-medium">Pelapor tidak melampirkan foto</span>
                        </div>
                    </div>
                </div>

                <!-- Info + aksi (menempel saat scroll di desktop) -->
                <div class="space-y-4 lg:col-span-2">
                    <div class="lg:sticky lg:top-24 lg:space-y-4">
                        <div class="card">
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :tipe="item.jenis" />
                                <StatusBadge v-if="item.status === 'diproses'" tipe="diproses" />
                                <StatusBadge v-if="item.status === 'selesai'" tipe="selesai" />
                            </div>
                            <h1 class="mt-3 text-2xl font-extrabold leading-snug text-gray-800">{{ item.nama }}</h1>

                            <dl class="mt-4 space-y-2.5 text-sm">
                                <div class="flex items-center gap-2.5 text-gray-600">
                                    <Icon name="tag" class="h-4 w-4 text-gray-400" /> <dt class="sr-only">Kategori</dt><dd>{{ item.kategori }}</dd>
                                </div>
                                <div class="flex items-center gap-2.5 text-gray-600">
                                    <Icon name="pin" class="h-4 w-4 text-gray-400" /> <dt class="sr-only">Lokasi</dt><dd>{{ item.lokasi }}</dd>
                                </div>
                                <div class="flex items-center gap-2.5 text-gray-600">
                                    <Icon name="calendar" class="h-4 w-4 text-gray-400" /> <dt class="sr-only">Tanggal</dt>
                                    <dd>{{ item.jenis === 'hilang' ? 'Hilang' : 'Ditemukan' }} {{ tanggalIndo(item.tanggal_kejadian) }}</dd>
                                </div>
                                <div class="flex items-center gap-2.5 text-gray-600">
                                    <Icon name="clock" class="h-4 w-4 text-gray-400" /> <dt class="sr-only">Dilaporkan</dt>
                                    <dd>Dilaporkan {{ item.waktu }} oleh <span class="font-semibold text-gray-800">{{ pembuat.name }}</span></dd>
                                </div>
                            </dl>

                            <p class="mt-4 whitespace-pre-line border-t border-gray-100 pt-4 text-sm leading-relaxed text-gray-700">{{ item.deskripsi }}</p>

                            <!-- Lokasi penemuan: hanya untuk user yang login -->
                            <div v-if="petaUrl && $page.props.auth.user" class="mt-4 border-t border-gray-100 pt-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Lokasi ditemukan</p>
                                <a :href="petaUrl" target="_blank" rel="noopener" class="btn btn-dark mt-2 w-full">
                                    <Icon name="pin" class="h-4 w-4" /> Lihat lokasi ditemukan
                                </a>
                            </div>
                        </div>

                        <!-- ===== Aksi ===== -->
                        <div id="aksi" class="card scroll-mt-24 space-y-4">
                            <!-- Pemilik laporan -->
                            <template v-if="is_owner">
                                <p class="text-sm font-bold text-gray-800">Ini laporan Anda</p>
                                <div class="flex flex-wrap gap-2">
                                    <Link v-if="item.status === 'aktif'" :href="route('items.edit', item.id)" class="btn btn-light">
                                        <Icon name="pencil" class="h-4 w-4" /> Edit
                                    </Link>
                                    <button v-if="item.status !== 'selesai'" type="button" class="btn btn-dark" @click="bukaSelesai">
                                        <Icon name="check" class="h-4 w-4" /> Barang sudah kembali
                                    </button>
                                    <button type="button" class="btn btn-light text-rose-600" @click="tanyaHapus">
                                        <Icon name="trash" class="h-4 w-4" /> Hapus
                                    </button>
                                </div>

                                <!-- Laporan selesai: laporkan masalah dalam 30 hari -->
                                <div v-if="item.status === 'selesai'" class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">
                                    <p class="font-bold">Barang sudah kembali</p>
                                    <p class="mt-1 text-xs text-emerald-800">Laporan ditutup. Data laporan akan dibersihkan otomatis setelah 30 hari, sedangkan arsip statistik tetap disimpan.</p>

                                    <template v-if="bisa_lapor_masalah">
                                        <button v-if="!sudah_lapor_masalah" type="button" class="btn btn-light mt-3 w-full" @click="bukaMasalah">
                                            <Icon name="shield" class="h-4 w-4" /> Laporkan masalah
                                        </button>
                                        <p v-else class="mt-3 rounded-lg bg-white/70 p-2 text-xs text-emerald-900">
                                            Masalah sudah dilaporkan ke admin: "{{ masalah_saya }}"
                                        </p>
                                    </template>
                                </div>

                                <div v-if="item.jenis === 'temuan'" class="space-y-3 border-t border-gray-100 pt-4">
                                    <div class="rounded-xl bg-gray-100 p-3 text-sm">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pertanyaan verifikasi</p>
                                        <p class="mt-1 font-medium text-gray-800">{{ item.pertanyaan_verifikasi }}</p>
                                        <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Jawaban Anda (rahasia)</p>
                                        <p class="mt-1 font-medium text-gray-800">{{ jawaban_asli }}</p>
                                    </div>

                                    <p class="text-sm font-bold text-gray-800">Klaim masuk ({{ klaim.length }})</p>
                                    <p v-if="klaim.length === 0" class="text-sm text-gray-500">Belum ada yang mengklaim barang ini.</p>

                                    <div v-for="k in klaim" :key="k.id" class="rounded-xl border border-gray-200 p-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-sm font-bold text-gray-800">{{ k.nama }}</p>
                                            <StatusBadge :tipe="k.status" />
                                        </div>
                                        <p class="text-xs text-gray-400">{{ k.waktu }}</p>
                                        <p class="mt-2 rounded-lg bg-gray-100 px-3 py-2 text-sm text-gray-800">"{{ k.jawaban }}"</p>

                                        <!-- Status verifikasi identitas (penemu tidak melihat file) -->
                                        <div v-if="k.status === 'disetujui'" class="mt-2">
                                            <span
                                                v-if="k.identitas_terverifikasi"
                                                class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800"
                                            >
                                                <Icon name="shield" class="h-3.5 w-3.5" /> Identitas terverifikasi
                                            </span>
                                            <span v-else class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">
                                                <Icon name="clock" class="h-3.5 w-3.5" />
                                                {{ k.identitas_status === 'menunggu' ? 'Menunggu verifikasi identitas' : k.identitas_status === 'ditolak' ? 'Verifikasi identitas ditolak' : 'Belum verifikasi identitas' }}
                                            </span>
                                        </div>

                                        <div v-if="k.status === 'menunggu' && item.status !== 'selesai'" class="mt-3 flex gap-2">
                                            <button type="button" class="btn btn-primary flex-1 !py-2" @click="tanyaSetujui(k)">Setujui</button>
                                            <button type="button" class="btn btn-light flex-1 !py-2" @click="tolak(k)">Tolak</button>
                                        </div>
                                        <button
                                            v-if="k.status === 'disetujui' && item.status !== 'selesai'"
                                            type="button"
                                            class="btn btn-light mt-3 w-full !py-2 text-rose-600"
                                            @click="tanyaBatalkan(k)"
                                        >
                                            Batalkan persetujuan
                                        </button>
                                        <a v-if="k.wa_url" :href="k.wa_url" target="_blank" rel="noopener" class="btn btn-dark mt-3 w-full">
                                            <Icon name="whatsapp" class="h-5 w-5 text-green-400" /> Hubungi {{ k.nama }}
                                        </a>
                                    </div>
                                </div>
                            </template>

                            <!-- Pengunjung belum login -->
                            <template v-else-if="!$page.props.auth.user">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-500"><Icon name="lock" class="h-5 w-5" /></span>
                                    <p class="text-sm text-gray-600">
                                        {{ item.status === 'selesai' ? 'Laporan ini sudah selesai.' : item.jenis === 'hilang' ? 'Masuk untuk menghubungi pemilik lewat WhatsApp.' : 'Masuk untuk mengklaim barang ini.' }}
                                    </p>
                                </div>
                                <Link v-if="item.status !== 'selesai'" :href="route('login')" class="btn btn-primary w-full">Masuk</Link>
                                <p v-if="item.status !== 'selesai'" class="text-center text-sm text-gray-500">Belum punya akun? <Link :href="route('register')" class="font-bold text-gray-800 underline">Daftar</Link></p>
                            </template>

                            <!-- Barang hilang, pengunjung login -->
                            <template v-else-if="item.jenis === 'hilang'">
                                <p class="text-sm text-gray-600">
                                    {{ item.status === 'selesai' ? 'Laporan ini sudah selesai.' : 'Menemukan barang ini? Kabari pemiliknya.' }}
                                </p>
                                <a v-if="item.status !== 'selesai' && wa_url" :href="wa_url" target="_blank" rel="noopener" class="btn btn-dark w-full">
                                    <Icon name="whatsapp" class="h-5 w-5 text-green-400" /> Hubungi pemilik via WhatsApp
                                </a>
                            </template>

                            <!-- Barang temuan, pengunjung login -->
                            <template v-else>
                                <!-- Laporan sudah selesai: tidak ada tombol klaim -->
                                <template v-if="item.status === 'selesai'">
                                    <div class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">
                                        <p class="font-bold">Sudah kembali</p>
                                        <p class="mt-1 text-xs text-emerald-800">Laporan ini sudah selesai dan barang sudah dikembalikan ke pemiliknya.</p>
                                    </div>
                                </template>

                                <template v-else-if="klaim_saya">
                                    <div class="flex items-center justify-between">
                                        <p class="text-sm font-bold text-gray-800">Klaim Anda</p>
                                        <StatusBadge :tipe="klaim_saya.status" />
                                    </div>
                                    <p class="rounded-lg bg-gray-100 px-3 py-2 text-sm text-gray-800">"{{ klaim_saya.jawaban }}"</p>

                                    <template v-if="klaim_saya.status === 'menunggu'">
                                        <p class="text-sm text-gray-600">Penemu sedang memeriksa jawabanmu. Kamu akan melihat langkah verifikasi identitas di sini setelah disetujui.</p>
                                    </template>
                                    <template v-else-if="klaim_saya.status === 'ditolak'">
                                        <p class="text-sm text-gray-600">Jawabanmu belum cocok, atau barang sudah diserahkan ke orang lain.</p>
                                    </template>
                                    <template v-else>
                                        <!-- Klaim disetujui: wajib verifikasi identitas -->
                                        <template v-if="klaim_saya.identitas_status === 'diterima'">
                                            <div class="flex items-center gap-2 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-900">
                                                <Icon name="shield" class="h-5 w-5" /> Identitas terverifikasi
                                            </div>
                                            <a v-if="wa_url" :href="wa_url" target="_blank" rel="noopener" class="btn btn-dark w-full">
                                                <Icon name="whatsapp" class="h-5 w-5 text-green-400" /> Hubungi penemu via WhatsApp
                                            </a>
                                        </template>
                                        <template v-else-if="klaim_saya.identitas_status === 'menunggu'">
                                            <div class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
                                                <p class="font-semibold">Verifikasi identitas sedang diperiksa admin.</p>
                                                <p class="mt-1 text-xs">Tombol WhatsApp akan aktif setelah identitas diterima.</p>
                                            </div>
                                            <Link :href="klaim_saya.verifikasi_url" class="btn btn-light w-full">Lihat status verifikasi</Link>
                                        </template>
                                        <template v-else-if="klaim_saya.identitas_status === 'ditolak'">
                                            <div class="rounded-xl bg-rose-50 p-3 text-sm text-rose-800">
                                                <p class="font-semibold">Verifikasi identitas ditolak.</p>
                                                <p v-if="klaim_saya.identitas_alasan" class="mt-1 text-xs">Alasan: {{ klaim_saya.identitas_alasan }}</p>
                                            </div>
                                            <Link :href="klaim_saya.verifikasi_url" class="btn btn-primary w-full">Unggah ulang verifikasi</Link>
                                        </template>
                                        <template v-else>
                                            <div class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
                                                <p class="font-semibold">Verifikasi identitas diperlukan.</p>
                                                <p class="mt-1 text-xs">Foto KTP/KTM dan selfie sambil memegang kartu lewat kamera untuk mengaktifkan tombol WhatsApp.</p>
                                            </div>
                                            <Link :href="klaim_saya.verifikasi_url" class="btn btn-primary w-full">
                                                <Icon name="shield" class="h-4 w-4" /> Verifikasi identitas
                                            </Link>
                                        </template>
                                    </template>
                                </template>

                                <form v-else @submit.prevent="kirimKlaim" class="space-y-3">
                                    <div class="flex items-center gap-2 text-sm font-bold text-gray-800">
                                        <Icon name="shield" class="h-5 w-5" /> Ini barangmu? Buktikan dulu.
                                    </div>
                                    <div class="rounded-xl bg-gray-100 p-3">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pertanyaan dari penemu</p>
                                        <p class="mt-1 text-sm font-semibold text-gray-800">{{ item.pertanyaan_verifikasi }}</p>
                                    </div>
                                    <div>
                                        <label for="jawaban" class="sr-only">Jawabanmu</label>
                                        <textarea id="jawaban" v-model="formKlaim.jawaban" rows="3" maxlength="255" class="input" placeholder="Tulis jawabanmu..." required></textarea>
                                        <InputError class="mt-1" :message="formKlaim.errors.jawaban" />
                                    </div>
                                    <button class="btn btn-primary w-full" :disabled="formKlaim.processing">Kirim klaim</button>
                                </form>
                            </template>
                        </div>

                        <!-- Tips keamanan -->
                        <div class="flex items-start gap-3 rounded-2xl bg-lime-100 p-4 text-sm text-gray-700">
                            <Icon name="shield" class="mt-0.5 h-5 w-5 text-gray-800" />
                            <p><span class="font-bold text-gray-800">Tips aman:</span> bertemu di tempat ramai di area kampus, cek barang sebelum diserahkan, dan jangan transfer uang sebelum bertemu.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bar aksi mobile -->
        <div v-if="cta" class="fixed inset-x-0 bottom-16 z-20 border-t border-gray-200 bg-white/95 p-3 backdrop-blur md:hidden">
            <a :href="cta.href" :target="cta.wa ? '_blank' : null" rel="noopener" class="btn w-full" :class="cta.wa ? 'btn-dark' : 'btn-primary'">
                <Icon v-if="cta.wa" name="whatsapp" class="h-5 w-5 text-green-400" /> {{ cta.teks }}
            </a>
        </div>

        <!-- Konfirmasi umum -->
        <ConfirmModal :show="dialog.tampil" :judul="dialog.judul" :pesan="dialog.pesan" :tombol="dialog.tombol" :bahaya="dialog.bahaya" @ya="jalankan" @batal="tutup" />

        <!-- Konfirmasi barang sudah kembali + pilih penerima -->
        <ConfirmModal
            :show="selesaiTerbuka"
            judul="Barang sudah kembali?"
            pesan="Pastikan barang sudah diserahkan ke pemilik yang tepat. Setelah ini laporan ditutup."
            tombol="Ya, tutup laporan"
            :memproses="formSelesai.processing"
            :nonaktif="perluPenerima && !formSelesai.penerima_id"
            @ya="kirimSelesai"
            @batal="selesaiTerbuka = false"
        >
            <div v-if="perluPenerima" class="mt-4">
                <p class="text-sm font-semibold text-gray-700">Pilih penerima akhir barang:</p>
                <div class="mt-2 space-y-2">
                    <label
                        v-for="p in penerima_pilihan"
                        :key="p.user_id"
                        class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2.5 text-sm"
                        :class="formSelesai.penerima_id === p.user_id ? 'border-gray-800 bg-gray-50 font-bold text-gray-900' : 'border-gray-200 text-gray-700'"
                    >
                        <input v-model="formSelesai.penerima_id" type="radio" :value="p.user_id" name="penerima_id" class="border-gray-300 text-gray-800 focus:ring-lime-400" />
                        {{ p.nama }}
                    </label>
                </div>
                <InputError class="mt-1" :message="formSelesai.errors.penerima_id" />
            </div>
        </ConfirmModal>

        <!-- Laporkan masalah -->
        <ConfirmModal
            :show="masalahTerbuka"
            judul="Laporkan masalah"
            pesan="Ceritakan masalah pada laporan yang sudah selesai ini. Admin akan meninjaunya dan bisa membuka data identitas penerima."
            tombol="Kirim laporan"
            :memproses="formMasalah.processing"
            :nonaktif="!formMasalah.pesan.trim()"
            @ya="kirimMasalah"
            @batal="masalahTerbuka = false"
        >
            <div class="mt-3">
                <textarea v-model="formMasalah.pesan" rows="4" maxlength="500" class="input" placeholder="Contoh: barang yang diserahkan bukan milik saya..."></textarea>
                <InputError class="mt-1" :message="formMasalah.errors.pesan" />
            </div>
        </ConfirmModal>
    </AppLayout>
</template>
