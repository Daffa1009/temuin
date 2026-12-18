<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import CameraModal from '@/Components/CameraModal.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { hariIni, kompresFoto } from '@/helpers';

// form = objek useForm dari halaman induk (Create / Edit)
const props = defineProps({
    form: { type: Object, required: true },
    kategori: { type: Array, required: true },
    lokasi: { type: Array, required: true },
    mode: { type: String, default: 'create' },
    fotoLama: { type: Array, default: () => [] },
    tombol: { type: String, default: 'Simpan' },
});
defineEmits(['kirim']);

const MAKS_FOTO = 3;
const temuan = computed(() => props.form.jenis === 'temuan');
const maksHariIni = hariIni();

// ----- Lokasi penemuan (opsional) -----
const statusLokasi = ref('');

const petaUrl = computed(() =>
    props.form.latitude && props.form.longitude
        ? `https://www.google.com/maps?q=${props.form.latitude},${props.form.longitude}`
        : null,
);

function ambilLokasi() {
    if (typeof navigator === 'undefined' || !navigator.geolocation) {
        statusLokasi.value = 'Perangkat ini tidak mendukung lokasi. Pilih lokasi lewat dropdown saja.';
        return;
    }

    statusLokasi.value = 'Mengambil lokasi...';

    navigator.geolocation.getCurrentPosition(
        (posisi) => {
            props.form.latitude = Number(posisi.coords.latitude.toFixed(7));
            props.form.longitude = Number(posisi.coords.longitude.toFixed(7));
            statusLokasi.value = `Lokasi berhasil diambil (${props.form.latitude}, ${props.form.longitude}).`;
            props.form.clearErrors(['latitude', 'longitude']);
        },
        (galat) => {
            if (galat.code === 1) {
                statusLokasi.value = 'Izin lokasi ditolak. Kamu tetap bisa memilih lokasi lewat dropdown.';
            } else if (galat.code === 3) {
                statusLokasi.value = 'Pengambilan lokasi terlalu lama. Coba lagi atau pilih lewat dropdown.';
            } else {
                statusLokasi.value = 'Lokasi gagal diambil. Coba lagi atau pilih lewat dropdown.';
            }
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
    );
}

function hapusLokasi() {
    props.form.latitude = null;
    props.form.longitude = null;
    statusLokasi.value = 'Lokasi dihapus.';
}

// Pastikan field selalu berupa array (form lama bisa saja belum punya field ini)
if (!Array.isArray(props.form.foto)) props.form.foto = [];
if (!Array.isArray(props.form.hapus_foto)) props.form.hapus_foto = [];

// ----- Foto: maksimal 3, pratinjau + kompres otomatis -----
// Foto lama (mode edit) disimpan bersama index aslinya untuk dikirim ke server.
const sisaLama = ref(props.fotoLama.map((url, index) => ({ url, index })));
const pratinjauBaru = ref([]);
const mengolah = ref(false);
const urlSementara = new Set();

// Input tersembunyi: kamera (HP) dan galeri. Modal kamera hanya untuk desktop.
const inputKamera = ref(null);
const inputGaleri = ref(null);
const kameraTerbuka = ref(false);
const perangkatSentuh = typeof window !== 'undefined' && window.matchMedia?.('(pointer: coarse)').matches;
const dukungKamera = typeof navigator !== 'undefined' && typeof navigator.mediaDevices?.getUserMedia === 'function';

const totalFoto = computed(() => sisaLama.value.length + pratinjauBaru.value.length);

// Error bisa datang dari aturan "foto" (jumlah) atau "foto.0", "foto.1", dst.
const errorFoto = computed(() => {
    if (props.form.errors.foto) return props.form.errors.foto;
    const perFile = Object.entries(props.form.errors).find(([key]) => key.startsWith('foto.'));
    return perFile?.[1] ?? null;
});

// Satu pintu masuk untuk foto dari galeri maupun kamera: batas 3, kompres, pratinjau.
async function tambahFoto(files) {
    const daftar = Array.from(files ?? []);
    if (!daftar.length) return;

    props.form.clearErrors('foto');

    const sisa = MAKS_FOTO - totalFoto.value;
    if (sisa <= 0) {
        props.form.setError('foto', `Maksimal ${MAKS_FOTO} foto.`);
        return;
    }

    // Kalau pengguna memilih lebih dari sisa slot, hanya sebagian yang dipakai
    const dipakai = daftar.slice(0, sisa);
    if (daftar.length > sisa) {
        props.form.setError('foto', `Maksimal ${MAKS_FOTO} foto. Hanya ${sisa} foto yang ditambahkan.`);
    }

    mengolah.value = true;
    for (const file of dipakai) {
        try {
            const hasil = await kompresFoto(file);
            if (hasil.size > 1024 * 1024) {
                props.form.setError('foto', 'Ada foto yang terlalu besar. Pilih foto lain.');
                continue;
            }
            props.form.foto.push(hasil);
            const url = URL.createObjectURL(hasil);
            urlSementara.add(url);
            pratinjauBaru.value.push({ url, file: hasil });
        } catch {
            props.form.setError('foto', 'Ada foto yang tidak bisa dibaca. Coba foto lain.');
        }
    }
    mengolah.value = false;
}

function pilihFoto(e) {
    const files = Array.from(e.target.files ?? []);
    e.target.value = '';
    tambahFoto(files);
}

function fotoDariKamera(file) {
    tambahFoto([file]);
}

// HP: kamera belakang langsung. Desktop: modal kamera. Tanpa getUserMedia: galeri.
function bukaKamera() {
    if (totalFoto.value >= MAKS_FOTO || mengolah.value) return;
    if (perangkatSentuh) {
        inputKamera.value?.click();
    } else if (dukungKamera) {
        kameraTerbuka.value = true;
    } else {
        inputGaleri.value?.click();
    }
}

function bukaGaleri() {
    if (totalFoto.value >= MAKS_FOTO || mengolah.value) return;
    inputGaleri.value?.click();
}

// Dari pesan gagal kamera di modal: tutup modal lalu buka galeri.
function galeriDariModal() {
    kameraTerbuka.value = false;
    inputGaleri.value?.click();
}

function hapusFotoBaru(i) {
    const [item] = pratinjauBaru.value.splice(i, 1);
    if (item) {
        URL.revokeObjectURL(item.url);
        urlSementara.delete(item.url);
    }
    props.form.foto.splice(i, 1);
}

function hapusFotoLama(i) {
    const [item] = sisaLama.value.splice(i, 1);
    if (item) props.form.hapus_foto.push(item.index);
}

onBeforeUnmount(() => {
    urlSementara.forEach((url) => URL.revokeObjectURL(url));
    urlSementara.clear();
});
</script>

<template>
    <form @submit.prevent="$emit('kirim')" class="space-y-6">
        <!-- Jenis laporan -->
        <div v-if="mode === 'create'">
            <InputLabel value="Jenis laporan" />
            <div class="grid grid-cols-2 gap-3">
                <button
                    v-for="j in [{ n: 'hilang', t: 'Saya kehilangan', d: 'Barangku hilang' }, { n: 'temuan', t: 'Saya menemukan', d: 'Barang orang lain' }]"
                    :key="j.n"
                    type="button"
                    class="rounded-2xl border-2 p-4 text-left transition"
                    :class="form.jenis === j.n ? 'border-uin-blue bg-uin-blue text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-400'"
                    @click="form.jenis = j.n"
                >
                    <span class="block text-base font-bold">{{ j.t }}</span>
                    <span class="mt-0.5 block text-xs" :class="form.jenis === j.n ? 'text-gray-300' : 'text-gray-500'">{{ j.d }}</span>
                </button>
            </div>
        </div>

        <div>
            <InputLabel for="nama" value="Nama barang" />
            <input id="nama" v-model="form.nama" type="text" maxlength="100" class="input" placeholder="Contoh: Dompet kulit cokelat" required />
            <InputError class="mt-1" :message="form.errors.nama" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <InputLabel for="kategori" value="Kategori" />
                <select id="kategori" v-model="form.kategori" class="input" required>
                    <option value="" disabled>Pilih kategori</option>
                    <option v-for="k in kategori" :key="k" :value="k">{{ k }}</option>
                </select>
                <InputError class="mt-1" :message="form.errors.kategori" />
            </div>
            <div>
                <InputLabel for="lokasi" :value="temuan ? 'Lokasi ditemukan' : 'Lokasi terakhir terlihat'" />
                <select id="lokasi" v-model="form.lokasi" class="input" required>
                    <option value="" disabled>Pilih lokasi</option>
                    <option v-for="l in lokasi" :key="l" :value="l">{{ l }}</option>
                </select>
                <InputError class="mt-1" :message="form.errors.lokasi" />
            </div>
        </div>

        <div>
            <InputLabel for="tanggal" :value="temuan ? 'Tanggal ditemukan' : 'Tanggal hilang'" />
            <input id="tanggal" v-model="form.tanggal_kejadian" type="date" :max="maksHariIni" class="input sm:max-w-xs" required />
            <InputError class="mt-1" :message="form.errors.tanggal_kejadian" />
        </div>

        <!-- Lokasi penemuan (opsional, hanya barang temuan) -->
        <div v-if="temuan" class="rounded-2xl border border-gray-200 p-4 sm:p-5">
            <InputLabel value="Lokasi ditemukan (opsional)" />
            <p class="text-sm text-gray-600">Bagikan titik lokasi saat ini supaya pemilik lebih mudah menemukan tempatnya. Dropdown lokasi di atas tetap dipakai.</p>

            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" class="btn btn-dark" @click="ambilLokasi">
                    <Icon name="pin" class="h-4 w-4" /> Bagikan lokasi saat ini
                </button>
                <button v-if="petaUrl" type="button" class="btn btn-light" @click="hapusLokasi">
                    <Icon name="x" class="h-4 w-4" /> Hapus lokasi
                </button>
            </div>

            <p v-if="statusLokasi" class="mt-2 text-sm" :class="petaUrl ? 'text-emerald-700' : 'text-gray-600'">{{ statusLokasi }}</p>
            <a v-if="petaUrl" :href="petaUrl" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-sm font-semibold text-uin-blue underline">
                <Icon name="pin" class="h-4 w-4" /> Lihat titik di Google Maps
            </a>

            <InputError class="mt-1" :message="form.errors.latitude || form.errors.longitude" />
        </div>

        <div>
            <InputLabel for="deskripsi" value="Ciri-ciri barang" />
            <textarea id="deskripsi" v-model="form.deskripsi" rows="4" maxlength="500" class="input" placeholder="Warna, merek, ciri khusus, isi barang..." required></textarea>
            <div class="mt-1 flex justify-between">
                <InputError :message="form.errors.deskripsi" />
                <span class="ml-auto text-xs text-gray-400">{{ form.deskripsi.length }}/500</span>
            </div>
        </div>

        <!-- Foto (maksimal 3) -->
        <div>
            <div class="flex items-end justify-between gap-3">
                <InputLabel :value="temuan ? 'Foto barang (wajib)' : 'Foto barang (opsional)'" />
                <span class="text-xs font-semibold text-gray-400">{{ totalFoto }}/{{ MAKS_FOTO }}</span>
            </div>

            <div v-if="totalFoto" class="mt-2 grid grid-cols-3 gap-2 sm:max-w-md">
                <!-- Foto yang sudah tersimpan (mode edit) -->
                <div v-for="(f, i) in sisaLama" :key="'lama-' + f.index" class="relative overflow-hidden rounded-2xl ring-1 ring-gray-200">
                    <img :src="f.url" alt="Foto tersimpan" class="aspect-square w-full object-cover" />
                    <button type="button" class="absolute right-1.5 top-1.5 rounded-full bg-uin-blue/80 p-1.5 text-white hover:bg-uin-blue-dark" aria-label="Hapus foto" @click="hapusFotoLama(i)">
                        <Icon name="x" class="h-4 w-4" />
                    </button>
                    <span v-if="i === 0 && pratinjauBaru.length === 0" class="absolute bottom-1.5 left-1.5 rounded-full bg-black/60 px-2 py-0.5 text-[10px] font-semibold text-white">Utama</span>
                </div>

                <!-- Foto baru yang belum disimpan -->
                <div v-for="(f, i) in pratinjauBaru" :key="f.url" class="relative overflow-hidden rounded-2xl ring-1 ring-gray-200">
                    <img :src="f.url" alt="Pratinjau foto" class="aspect-square w-full object-cover" />
                    <button type="button" class="absolute right-1.5 top-1.5 rounded-full bg-uin-blue/80 p-1.5 text-white hover:bg-uin-blue-dark" aria-label="Batalkan foto" @click="hapusFotoBaru(i)">
                        <Icon name="x" class="h-4 w-4" />
                    </button>
                    <span v-if="sisaLama.length === 0 && i === 0" class="absolute bottom-1.5 left-1.5 rounded-full bg-black/60 px-2 py-0.5 text-[10px] font-semibold text-white">Utama</span>
                </div>
            </div>

            <div class="mt-3 flex flex-col gap-2 sm:max-w-md sm:flex-row">
                <button type="button" class="btn btn-dark flex-1" :disabled="totalFoto >= MAKS_FOTO || mengolah" @click="bukaKamera">
                    <Icon name="camera" class="h-5 w-5" />
                    {{ mengolah ? 'Memproses foto...' : 'Ambil foto' }}
                </button>
                <button type="button" class="btn btn-light flex-1" :disabled="totalFoto >= MAKS_FOTO || mengolah" @click="bukaGaleri">
                    <Icon name="photo" class="h-5 w-5" />
                    Pilih dari galeri
                </button>
            </div>
            <p class="mt-2 text-xs text-gray-500">JPG atau PNG, maksimal 3 foto. Foto besar otomatis dikecilkan.</p>

            <!-- Kamera belakang langsung di HP -->
            <input ref="inputKamera" type="file" accept="image/*" capture="environment" class="sr-only" :disabled="mengolah" @change="pilihFoto" />
            <!-- Galeri biasa (bisa pilih beberapa foto) -->
            <input ref="inputGaleri" type="file" accept="image/*" multiple class="sr-only" :disabled="mengolah" @change="pilihFoto" />

            <InputError class="mt-1" :message="errorFoto" />
        </div>

        <!-- Verifikasi (hanya barang temuan) -->
        <div v-if="temuan" class="rounded-2xl bg-gray-100 p-4 sm:p-5">
            <p class="flex items-center gap-2 text-sm font-bold text-uin-blue"><Icon name="shield" class="h-5 w-5" /> Verifikasi kepemilikan</p>
            <p class="mt-1 text-sm text-gray-600">Buat satu pertanyaan yang hanya pemilik asli yang tahu jawabannya. Jawaban hanya terlihat olehmu.</p>

            <div class="mt-4 space-y-4">
                <div>
                    <InputLabel for="pertanyaan" value="Pertanyaan" />
                    <input id="pertanyaan" v-model="form.pertanyaan_verifikasi" type="text" maxlength="150" class="input" placeholder="Contoh: Apa warna wallpaper HP ini?" required />
                    <InputError class="mt-1" :message="form.errors.pertanyaan_verifikasi" />
                </div>
                <div>
                    <InputLabel for="jawaban" value="Jawaban yang benar" />
                    <input id="jawaban" v-model="form.jawaban_verifikasi" type="text" maxlength="150" class="input" placeholder="Jawaban rahasiamu" required />
                    <InputError class="mt-1" :message="form.errors.jawaban_verifikasi" />
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <slot name="batal" />
            <button type="submit" class="btn btn-primary sm:min-w-40" :disabled="form.processing || mengolah">{{ form.processing ? 'Menyimpan...' : tombol }}</button>
        </div>

        <CameraModal
            :show="kameraTerbuka"
            @close="kameraTerbuka = false"
            @foto="fotoDariKamera"
            @galeri="galeriDariModal"
        />
    </form>
</template>
