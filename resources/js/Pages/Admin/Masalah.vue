<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({
    masalah: Object,
    arsip: Object,
    verifikasi: Object,
});
</script>

<template>
    <Head title="Laporan Masalah" />

    <AppLayout>
        <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 md:py-10">
            <Link :href="route('admin.laporan')" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-gray-900">
                <Icon name="back" class="h-4 w-4" /> Kembali ke kelola laporan
            </Link>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-extrabold text-gray-800">Laporan masalah</h1>
                <StatusBadge :tipe="masalah.status" />
            </div>

            <div class="card mt-5 !p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pesan dari penemu</p>
                <p class="mt-1 rounded-xl bg-gray-100 px-3 py-2 text-sm text-gray-800">{{ masalah.pesan }}</p>
                <p class="mt-2 text-xs text-gray-400">
                    Dilaporkan {{ masalah.pelapor?.name ?? 'pengguna' }} · {{ masalah.waktu }}
                </p>
            </div>

            <div v-if="arsip" class="card mt-4 !p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Data arsip laporan</p>
                <dl class="mt-2 grid gap-2 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-500">Nama barang</dt><dd class="font-semibold text-gray-800">{{ arsip.nama }}</dd></div>
                    <div><dt class="text-gray-500">Jenis</dt><dd class="font-semibold text-gray-800">{{ arsip.jenis }}</dd></div>
                    <div><dt class="text-gray-500">Kategori</dt><dd class="font-semibold text-gray-800">{{ arsip.kategori }}</dd></div>
                    <div><dt class="text-gray-500">Lokasi</dt><dd class="font-semibold text-gray-800">{{ arsip.lokasi }}</dd></div>
                    <div><dt class="text-gray-500">Bulan selesai</dt><dd class="font-semibold text-gray-800">{{ arsip.bulan_selesai }}</dd></div>
                    <div><dt class="text-gray-500">Penemu</dt><dd class="font-semibold text-gray-800">{{ arsip.penemu ?? '-' }}</dd></div>
                </dl>

                <div class="mt-3 border-t border-gray-100 pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Penerima akhir</p>
                    <template v-if="arsip.penerima">
                        <p class="mt-1 font-bold text-gray-800">{{ arsip.penerima.name }}</p>
                        <p class="text-sm text-gray-500">{{ arsip.penerima.email }} · WA: {{ arsip.penerima.no_whatsapp ?? '-' }}</p>
                    </template>
                    <p v-else class="mt-1 text-sm text-gray-500">Tidak ada penerima (laporan barang hilang).</p>
                </div>

                <!-- Data identitas penerima dari berkas privat -->
                <div v-if="verifikasi" class="mt-4 border-t border-gray-100 pt-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-bold text-gray-800">Identitas penerima ({{ verifikasi.jenis_kartu.toUpperCase() }})</p>
                        <StatusBadge :tipe="verifikasi.status" />
                    </div>
                    <p class="mt-1 text-xs text-gray-400">Diunggah {{ verifikasi.waktu }}</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="mb-1.5 text-xs font-semibold text-gray-600">Foto kartu</p>
                            <img :src="verifikasi.berkas.kartu" alt="Foto kartu penerima" class="aspect-[4/3] w-full rounded-xl bg-gray-100 object-contain" />
                        </div>
                        <div>
                            <p class="mb-1.5 text-xs font-semibold text-gray-600">Foto selfie</p>
                            <img :src="verifikasi.berkas.selfie" alt="Foto selfie penerima" class="aspect-[4/3] w-full rounded-xl bg-gray-100 object-contain" />
                        </div>
                    </div>
                </div>
                <p v-else class="mt-4 rounded-xl bg-gray-100 p-3 text-sm text-gray-600">
                    Data identitas penerima tidak tersedia. Kemungkinan laporan sudah dibersihkan otomatis setelah 30 hari.
                </p>
            </div>
        </div>
    </AppLayout>
</template>
