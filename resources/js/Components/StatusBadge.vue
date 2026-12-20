<script setup>
import { computed } from 'vue';

// tipe: hilang | temuan | diproses | selesai | menunggu | disetujui | ditolak
//       tercatat | mencurigakan | aktif | baru | dibaca | tidak_valid
const props = defineProps({
    tipe: { type: String, required: true },
    label: { type: String, default: '' },
});

const gaya = {
    hilang: ['Hilang', 'bg-rose-600 text-white'],
    temuan: ['Temuan', 'bg-uin-blue text-white ring-1 ring-white/75 shadow-sm'],
    diproses: ['Sedang diproses', 'bg-amber-400 text-uin-blue'],
    selesai: ['Sudah kembali', 'bg-emerald-600 text-white'],
    menunggu: ['Menunggu', 'bg-amber-100 text-amber-800'],
    disetujui: ['Disetujui', 'bg-uin-green text-white'],
    ditolak: ['Ditolak', 'bg-gray-200 text-gray-600'],
    diterima: ['Diterima', 'bg-emerald-100 text-emerald-800'],
    tercatat: ['Identitas tercatat', 'bg-sky-100 text-sky-800'],
    mencurigakan: ['Mencurigakan', 'bg-rose-100 text-rose-700'],
    belum: ['Belum', 'bg-gray-200 text-gray-600'],
    aktif: ['Aktif', 'bg-emerald-100 text-emerald-800'],
    nonaktif: ['Nonaktif', 'bg-rose-100 text-rose-700'],
    baru: ['Baru', 'bg-rose-100 text-rose-700'],
    dibaca: ['Dibaca', 'bg-gray-200 text-gray-600'],
    tidak_valid: ['Tidak valid', 'bg-gray-200 text-gray-600'],
};

const labelTampil = computed(() => props.label || gaya[props.tipe]?.[0] || props.tipe);
const kelas = computed(() => gaya[props.tipe]?.[1] ?? 'bg-gray-200 text-gray-700');
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold leading-none" :class="kelas">
        {{ labelTampil }}
    </span>
</template>
