<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import BarChart from '@/Components/BarChart.vue';

defineProps({
    kartu: Object,
    grafik: Object,
});

const daftarKartu = [
    { kunci: 'hilang', judul: 'Hilang aktif' },
    { kunci: 'temuan', judul: 'Temuan aktif' },
    { kunci: 'diproses', judul: 'Sedang diproses' },
    { kunci: 'klaim_menunggu', judul: 'Klaim menunggu' },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <section class="bg-gray-800 pb-10 pt-8">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <h1 class="text-2xl font-extrabold text-white sm:text-3xl">Dashboard</h1>
                <p class="mt-1 text-sm text-gray-400">Ringkasan seluruh laporan di Temu.In.</p>

                <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <div v-for="c in daftarKartu" :key="c.kunci" class="rounded-2xl bg-white/5 p-4 ring-1 ring-white/10 sm:p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">{{ c.judul }}</p>
                        <p class="mt-2 text-4xl font-extrabold text-lime-400">{{ kartu[c.kunci] }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto -mt-0 max-w-6xl px-4 pt-6 sm:px-6">
            <div class="card">
                <h2 class="text-lg font-bold text-gray-800">Laporan aktif per kategori</h2>
                <p class="mb-4 text-sm text-gray-500">Barang apa yang paling sering dilaporkan.</p>
                <div class="rounded-2xl bg-gray-800 p-4">
                    <BarChart :labels="grafik.label" :data="grafik.nilai" />
                </div>
            </div>
        </section>
    </AppLayout>
</template>
