<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import BarChart from '@/Components/BarChart.vue';
import Icon from '@/Components/Icon.vue';

defineProps({
    kartu: Object,
    bulanan: Object,
    kategori: Object,
});

const daftarKartu = [
    { kunci: 'hilang', judul: 'Laporan hilang aktif' },
    { kunci: 'temuan', judul: 'Temuan aktif' },
    { kunci: 'diproses', judul: 'Sedang diproses' },
    { kunci: 'selesai', judul: 'Selesai' },
    { kunci: 'klaim_menunggu', judul: 'Klaim menunggu' },
];

const tanggalCetak = new Date().toLocaleDateString('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const cetak = () => window.print();
</script>

<template>
    <Head title="Statistik Admin" />

    <AdminLayout>
        <!-- Judul khusus saat dicetak / disimpan sebagai PDF -->
        <div class="print-only mx-auto max-w-6xl px-4 pt-6">
            <h1 class="text-2xl font-extrabold text-uin-blue">Statistik TemUIN</h1>
            <p class="mt-1 text-sm text-gray-600">Dicetak pada {{ tanggalCetak }}</p>
        </div>

        <section class="bg-uin-blue pb-10 pt-8">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-extrabold text-white sm:text-3xl">Statistik</h1>
                        <p class="mt-1 text-sm text-gray-400">Ringkasan seluruh laporan dan arsip TemUIN.</p>
                    </div>
                    <button type="button" class="btn btn-primary no-print" @click="cetak">
                        <Icon name="download" class="h-4 w-4" /> Cetak / Simpan PDF
                    </button>
                </div>

                <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-5">
                    <div v-for="c in daftarKartu" :key="c.kunci" class="rounded-2xl bg-white/5 p-4 ring-1 ring-white/10 sm:p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">{{ c.judul }}</p>
                        <p class="mt-2 text-4xl font-extrabold text-uin-gold">{{ kartu[c.kunci] }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 pt-6 sm:px-6">
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="card">
                    <h2 class="text-lg font-bold text-uin-blue">Laporan per bulan</h2>
                    <p class="mb-4 text-sm text-gray-500">Laporan masuk dan laporan selesai dalam 12 bulan terakhir.</p>
                    <div class="rounded-2xl bg-gray-50 p-4 ring-1 ring-gray-200">
                        <BarChart :labels="bulanan.label" :datasets="bulanan.datasets" />
                    </div>
                </div>

                <div class="card">
                    <h2 class="text-lg font-bold text-uin-blue">Laporan per kategori</h2>
                    <p class="mb-4 text-sm text-gray-500">Kategori barang yang paling sering dilaporkan.</p>
                    <div class="rounded-2xl bg-gray-50 p-4 ring-1 ring-gray-200">
                        <BarChart :labels="kategori.label" :data="kategori.nilai" />
                    </div>
                </div>
            </div>
        </section>
    </AdminLayout>
</template>
