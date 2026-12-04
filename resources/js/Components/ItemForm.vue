<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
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
    fotoLama: { type: String, default: null },
    tombol: { type: String, default: 'Simpan' },
});
defineEmits(['kirim']);

const temuan = computed(() => props.form.jenis === 'temuan');
const maksHariIni = hariIni();

// ----- Foto: pratinjau + kompres otomatis -----
const pratinjau = ref(props.fotoLama);
const mengolah = ref(false);
let urlSementara = null;

async function pilihFoto(e) {
    const file = e.target.files[0];
    if (!file) return;
    props.form.clearErrors('foto');
    mengolah.value = true;
    try {
        const hasil = await kompresFoto(file);
        if (hasil.size > 1024 * 1024) {
            props.form.setError('foto', 'Foto terlalu besar. Pilih foto lain.');
            e.target.value = '';
            return;
        }
        props.form.foto = hasil;
        if (urlSementara) URL.revokeObjectURL(urlSementara);
        urlSementara = URL.createObjectURL(hasil);
        pratinjau.value = urlSementara;
    } catch {
        props.form.setError('foto', 'Foto tidak bisa dibaca. Coba foto lain.');
    } finally {
        mengolah.value = false;
    }
}

function hapusFoto() {
    props.form.foto = null;
    pratinjau.value = props.mode === 'edit' ? props.fotoLama : null;
}

onBeforeUnmount(() => urlSementara && URL.revokeObjectURL(urlSementara));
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
                    :class="form.jenis === j.n ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-400'"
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

        <div>
            <InputLabel for="deskripsi" value="Ciri-ciri barang" />
            <textarea id="deskripsi" v-model="form.deskripsi" rows="4" maxlength="500" class="input" placeholder="Warna, merek, ciri khusus, isi barang..." required></textarea>
            <div class="mt-1 flex justify-between">
                <InputError :message="form.errors.deskripsi" />
                <span class="ml-auto text-xs text-gray-400">{{ form.deskripsi.length }}/500</span>
            </div>
        </div>

        <!-- Foto -->
        <div>
            <InputLabel :value="temuan ? 'Foto barang (wajib)' : 'Foto barang (opsional)'" />
            <div v-if="pratinjau" class="relative w-full max-w-xs overflow-hidden rounded-2xl ring-1 ring-gray-200">
                <img :src="pratinjau" alt="Pratinjau foto" class="aspect-square w-full object-cover" />
                <button v-if="form.foto" type="button" class="absolute right-2 top-2 rounded-full bg-gray-800/80 p-1.5 text-white hover:bg-gray-800" aria-label="Batalkan foto baru" @click="hapusFoto">
                    <Icon name="x" class="h-4 w-4" />
                </button>
            </div>
            <label
                class="mt-2 flex cursor-pointer items-center gap-3 rounded-2xl border-2 border-dashed border-gray-300 bg-white px-4 py-4 text-sm text-gray-600 transition hover:border-gray-500 sm:max-w-md"
            >
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100"><Icon name="camera" class="h-5 w-5" /></span>
                <span>
                    <span class="block font-semibold text-gray-800">{{ mengolah ? 'Memproses foto...' : pratinjau ? 'Ganti foto' : 'Ambil atau pilih foto' }}</span>
                    <span class="text-xs text-gray-500">JPG atau PNG. Foto besar otomatis dikecilkan.</span>
                </span>
                <input type="file" accept="image/*" class="sr-only" @change="pilihFoto" />
            </label>
            <InputError class="mt-1" :message="form.errors.foto" />
        </div>

        <!-- Verifikasi (hanya barang temuan) -->
        <div v-if="temuan" class="rounded-2xl bg-gray-100 p-4 sm:p-5">
            <p class="flex items-center gap-2 text-sm font-bold text-gray-800"><Icon name="shield" class="h-5 w-5" /> Verifikasi kepemilikan</p>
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
    </form>
</template>
