<script setup>
import { computed } from 'vue';

// tipe: hilang | temuan | diproses | menunggu | disetujui | ditolak
const props = defineProps({ tipe: { type: String, required: true } });

const gaya = {
    hilang: ['Hilang', 'bg-rose-600 text-white'],
    temuan: ['Temuan', 'bg-lime-400 text-gray-900'],
    diproses: ['Diproses', 'bg-amber-400 text-gray-900'],
    menunggu: ['Menunggu', 'bg-amber-100 text-amber-800'],
    disetujui: ['Disetujui', 'bg-lime-400 text-gray-900'],
    ditolak: ['Ditolak', 'bg-gray-200 text-gray-600'],
};

const label = computed(() => gaya[props.tipe]?.[0] ?? props.tipe);
const kelas = computed(() => gaya[props.tipe]?.[1] ?? 'bg-gray-200 text-gray-700');
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold leading-none" :class="kelas">
        {{ label }}
    </span>
</template>
