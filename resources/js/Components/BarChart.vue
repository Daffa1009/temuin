<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const props = defineProps({
    labels: { type: Array, required: true },
    data: { type: Array, default: () => [] },
    // Untuk grafik dengan lebih dari satu deret (mis. masuk vs selesai)
    datasets: { type: Array, default: () => [] },
});

const kanvas = ref(null);
let grafik = null;

const kumpulan = props.datasets.length
    ? props.datasets
    : [{ label: 'Laporan', data: props.data, color: '#a3e635' }];

onMounted(() => {
    grafik = new Chart(kanvas.value, {
        type: 'bar',
        data: {
            labels: props.labels,
            datasets: kumpulan.map((d) => ({
                label: d.label,
                data: d.data,
                backgroundColor: d.color ?? '#a3e635',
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
                    labels: { color: '#d1d5db', boxWidth: 12, boxHeight: 12 },
                },
            },
            scales: {
                x: { ticks: { color: '#d1d5db' }, grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    ticks: { color: '#9ca3af', precision: 0 },
                    grid: { color: 'rgba(255,255,255,0.08)' },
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
