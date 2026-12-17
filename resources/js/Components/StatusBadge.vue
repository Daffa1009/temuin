<script setup>
import { computed } from 'vue';

// tipe: hilang | temuan | diproses | selesai | menunggu | disetujui | ditolak | diterima
const props = defineProps({ tipe: { type: String, required: true } });

const gaya = {
    hilang: ['Hilang', 'bg-rose-600 text-white'],
    temuan: ['Temuan', 'bg-lime-400 text-gray-900'],
    diproses: ['Sedang diproses', 'bg-amber-400 text-gray-900'],
    selesai: ['Sudah kembali', 'bg-emerald-600 text-white'],
    menunggu: ['Menunggu', 'bg-amber-100 text-amber-800'],
    disetujui: ['Disetujui', 'bg-lime-400 text-gray-900'],
    ditolak: ['Ditolak', 'bg-gray-200 text-gray-600'],
    diterima: ['Diterima', 'bg-emerald-100 text-emerald-800'],
    belum: ['Belum', 'bg-gray-200 text-gray-600'],
    aktif: ['Aktif', 'bg-lime-100 text-lime-800'],
    baru: ['Baru', 'bg-rose-100 text-rose-700'],
    dibaca: ['Dibaca', 'bg-gray-200 text-gray-600'],
};

const label = computed(() => gaya[props.tipe]?.[0] ?? props.tipe);
const kelas = computed(() => gaya[props.tipe]?.[1] ?? 'bg-gray-200 text-gray-700');
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold leading-none" :class="kelas">
        {{ label }}
    </span>
</template>
