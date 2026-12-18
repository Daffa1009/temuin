<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Chart, registerables } from 'chart.js';
import { warnaToken } from '@/helpers';

Chart.register(...registerables);

const props = defineProps({
    labels: { type: Array, required: true },
    data: { type: Array, default: () => [] },
    // Untuk grafik dengan lebih dari satu deret (mis. masuk vs selesai)
    datasets: { type: Array, default: () => [] },
});

const kanvas = ref(null);
let grafik = null;

// Warna default biru UIN; data bisa memakai nama token (mis. 'uin-gold') atau warna CSS langsung
const kumpulan = props.datasets.length
    ? props.datasets
    : [{ label: 'Laporan', data: props.data, color: 'uin-blue' }];

const cadangan = {
    'uin-blue': '#283068',
    'uin-blue-dark': '#1E2552',
    'uin-gold': '#D0A828',
    'uin-gold-hover': '#B8921F',
    'uin-green': '#2E9D4F',
    'uin-temuan': '#2F6FD0',
};

const warna = (nilai) => {
    let teks = nilai ? String(nilai) : 'uin-blue';
    if (teks === 'temuan') teks = 'uin-temuan';
    if (teks.startsWith('uin-')) return warnaToken(teks, cadangan[teks] ?? cadangan['uin-blue']);
    return teks;
};

onMounted(() => {
    grafik = new Chart(kanvas.value, {
        type: 'bar',
        data: {
            labels: props.labels,
            datasets: kumpulan.map((d) => ({
                label: d.label,
                data: d.data,
                backgroundColor: warna(d.color),
                borderRadius: 8,
                maxBarThickness: 44,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: kumpulan.length > 1,
                    labels: { color: '#374151', boxWidth: 12, boxHeight: 12 },
                },
            },
            scales: {
                x: { ticks: { color: '#4b5563' }, grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    ticks: { color: '#6b7280', precision: 0 },
                    grid: { color: 'rgba(40, 48, 104, 0.08)' },
                    border: { display: false },
                },
            },
        },
    });
});

// Hancurkan grafik saat halaman ditinggalkan agar tidak bocor memori
onBeforeUnmount(() => grafik?.destroy());
</script>

<template>
    <div class="relative h-72 w-full">
        <canvas ref="kanvas"></canvas>
    </div>
</template>
