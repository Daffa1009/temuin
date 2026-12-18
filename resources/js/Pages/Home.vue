<script setup>
import { onBeforeUnmount, reactive, ref, watch } from 'vue';
import axios from 'axios';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import ItemCard from '@/Components/ItemCard.vue';

const props = defineProps({
    items: Object,
    jumlah: Object,
    kategori: Array,
    lokasi: Array,
    filters: Object,
});

const daftar = ref(props.items.data);
const adaLagi = ref(props.items.ada_lagi);
const halaman = ref(props.items.halaman);
const memuat = ref(false); // memuat ulang daftar (pencarian/filter)
const memuatLagi = ref(false); // tombol "Muat lebih banyak"
const gagal = ref(false);

const filter = reactive({
    q: props.filters.q ?? '',
    jenis: props.filters.jenis ?? '',
    kategori: props.filters.kategori ?? '',
    lokasi: props.filters.lokasi ?? '',
    status: props.filters.status === 'selesai' ? 'selesai' : 'tampil',
});

const tab = ref(filter.status);

function gantiTab(nilai) {
    if (tab.value === nilai) return;
    tab.value = nilai;
    filter.status = nilai;
    daftar.value = [];
    ambil(1, false);
}

let kontrol = null; // AbortController: membatalkan permintaan lama
let timer = null; // debounce 300 ms

async function ambil(tujuan, tambah) {
    kontrol?.abort();
    kontrol = new AbortController();
    gagal.value = false;
    memuat.value = !tambah;
    memuatLagi.value = tambah;

    try {
        const { data } = await axios.get(route('items.cari'), {
            params: { ...filter, page: tujuan },
            signal: kontrol.signal,
        });
        daftar.value = tambah ? [...daftar.value, ...data.data] : data.data;
        adaLagi.value = data.ada_lagi;
        halaman.value = data.halaman;
        memuat.value = false;
        memuatLagi.value = false;
    } catch (e) {
        if (axios.isCancel(e)) return; // permintaan baru sudah berjalan
        gagal.value = true;
        memuat.value = false;
        memuatLagi.value = false;
    }
}

watch(
    () => filter.q,
    () => {
        clearTimeout(timer);
        timer = setTimeout(() => ambil(1, false), 300);
    },
);
watch(
    () => [filter.jenis, filter.kategori, filter.lokasi],
    () => ambil(1, false),
);
onBeforeUnmount(() => {
    clearTimeout(timer);
    kontrol?.abort();
});

const adaFilter = () => filter.q || filter.jenis || filter.kategori || filter.lokasi;
const reset = () => Object.assign(filter, { q: '', jenis: '', kategori: '', lokasi: '' });

const pilihanJenis = [
    { nilai: '', nama: 'Semua' },
    { nilai: 'hilang', nama: 'Hilang' },
    { nilai: 'temuan', nama: 'Temuan' },
];

// Chip Temuan selalu memakai biru label #2F6FD0 agar beda dari biru UIN tab aktif
const kelasJenis = (nilai) => {
    if (nilai === 'temuan') {
        return filter.jenis === 'temuan'
            ? 'border-uin-temuan bg-uin-temuan text-white ring-2 ring-uin-temuan/40 ring-offset-2'
            : 'border-uin-temuan bg-uin-temuan text-white hover:border-uin-temuan';
    }
    return { 'chip-aktif': filter.jenis === nilai };
};
</script>

<template>
    <Head title="Beranda" />

    <AppLayout>
        <!-- Hero -->
        <section class="bg-uin-blue pb-10 pt-8 md:pb-14 md:pt-12">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="max-w-3xl">
                    <h1 class="text-3xl font-extrabold leading-tight text-white sm:text-4xl md:text-5xl">
                        Barang hilang? <span class="text-uin-gold">TemUIN aja</span>
                    </h1>
                    <p class="mt-3 text-base text-gray-300 md:text-lg">
                        Cari barangmu yang hilang, atau laporkan barang yang kamu temukan di kampus UIN MY.
                    </p>
                </div>

                <div class="relative mt-6 max-w-2xl">
                    <Icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="filter.q"
                        type="search"
                        maxlength="60"
                        placeholder="Cari nama atau ciri barang..."
                        aria-label="Cari barang"
                        class="w-full rounded-2xl border-0 bg-white py-4 pl-12 pr-12 text-base text-uin-blue shadow-lg placeholder:text-gray-400 focus:ring-2 focus:ring-uin-gold"
                    />
                    <button
                        v-if="filter.q"
                        type="button"
                        class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
                        aria-label="Hapus pencarian"
                        @click="filter.q = ''"
                    >
                        <Icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <Link :href="route('items.create', { jenis: 'hilang' })" class="btn btn-primary">Saya kehilangan barang</Link>
                    <Link :href="route('items.create', { jenis: 'temuan' })" class="btn border border-white/20 bg-white/5 text-white hover:bg-white/10">Saya menemukan barang</Link>
                    <p class="text-sm text-gray-400">
                        <span class="font-bold text-white">{{ jumlah.hilang }}</span> hilang ·
                        <span class="font-bold text-uin-gold">{{ jumlah.temuan }}</span> temuan aktif
                        <span v-if="jumlah.selesai"> · <span class="font-bold text-white">{{ jumlah.selesai }}</span> selesai</span>
                    </p>
                </div>
            </div>
        </section>

        <!-- Filter + daftar -->
        <section class="mx-auto max-w-6xl px-4 pt-6 sm:px-6">
            <!-- Tab Aktif / Selesai -->
            <div class="mb-4 flex gap-2 border-b border-gray-200">
                <button
                    type="button"
                    class="-mb-px border-b-2 px-3 pb-2.5 text-sm font-bold transition"
                    :class="tab === 'tampil' ? 'border-uin-blue text-uin-blue' : 'border-transparent text-gray-500 hover:text-uin-blue'"
                    @click="gantiTab('tampil')"
                >
                    Aktif
                </button>
                <button
                    type="button"
                    class="-mb-px flex items-center gap-1.5 border-b-2 px-3 pb-2.5 text-sm font-bold transition"
                    :class="tab === 'selesai' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-gray-500 hover:text-uin-blue'"
                    @click="gantiTab('selesai')"
                >
                    Selesai
                    <span v-if="jumlah.selesai" class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-700">{{ jumlah.selesai }}</span>
                </button>
            </div>

            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:px-0 md:pb-0">
                    <button
                        v-for="p in pilihanJenis"
                        :key="p.nilai"
                        type="button"
                        class="chip"
                        :class="kelasJenis(p.nilai)"
                        @click="filter.jenis = p.nilai"
                    >
                        {{ p.nama }}
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2 md:flex">
                    <select v-model="filter.kategori" class="input md:w-44" aria-label="Filter kategori">
                        <option value="">Semua kategori</option>
                        <option v-for="k in kategori" :key="k" :value="k">{{ k }}</option>
                    </select>
                    <select v-model="filter.lokasi" class="input md:w-44" aria-label="Filter lokasi">
                        <option value="">Semua lokasi</option>
                        <option v-for="l in lokasi" :key="l" :value="l">{{ l }}</option>
                    </select>
                </div>
            </div>

            <div class="mt-5">
                <!-- Kerangka saat memuat -->
                <div v-if="memuat" class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                    <div v-for="n in 8" :key="n" class="animate-pulse overflow-hidden rounded-2xl bg-white ring-1 ring-uin-blue/5">
                        <div class="aspect-square bg-gray-200"></div>
                        <div class="space-y-2 p-4">
                            <div class="h-4 w-3/4 rounded bg-gray-200"></div>
                            <div class="h-3 w-1/2 rounded bg-gray-100"></div>
                        </div>
                    </div>
                </div>

                <EmptyState v-else-if="gagal" judul="Gagal memuat" pesan="Periksa koneksi internetmu lalu coba lagi.">
                    <button type="button" class="btn btn-dark" @click="ambil(1, false)">Coba lagi</button>
                </EmptyState>

                <EmptyState
                    v-else-if="daftar.length === 0"
                    :judul="adaFilter() ? 'Tidak ada laporan yang cocok' : tab === 'selesai' ? 'Belum ada laporan selesai' : 'Belum ada laporan'"
                    :pesan="adaFilter() ? 'Coba kata kunci lain atau hapus filter.' : tab === 'selesai' ? 'Laporan yang sudah dikembalikan ke pemiliknya akan muncul di sini.' : 'Jadilah yang pertama melapor.'"
                >
                    <button v-if="adaFilter()" type="button" class="btn btn-dark" @click="reset">Hapus filter</button>
                    <Link v-else-if="tab !== 'selesai'" :href="route('items.create')" class="btn btn-primary">Buat laporan</Link>
                </EmptyState>

                <div v-else class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                    <ItemCard v-for="item in daftar" :key="item.id" :item="item" />
                </div>

                <div v-if="adaLagi && !memuat" class="mt-8 flex justify-center">
                    <button type="button" class="btn btn-dark px-8" :disabled="memuatLagi" @click="ambil(halaman + 1, true)">
                        {{ memuatLagi ? 'Memuat...' : 'Muat lebih banyak' }}
                    </button>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
