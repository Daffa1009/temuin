<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Logo from '@/Components/Logo.vue';

defineProps({
    judul: { type: String, default: '' },
    subjudul: { type: String, default: '' },
});

const poin = [
    'Lapor barang hilang atau temuan dalam hitungan menit',
    'Verifikasi kepemilikan lewat pertanyaan rahasia',
    'Hubungi langsung lewat WhatsApp setelah klaim disetujui',
];
</script>

<template>
    <div class="grid min-h-screen bg-gray-100 lg:grid-cols-2">
        <!-- Panel merek: kolom kiri di desktop, strip atas di mobile -->
        <aside class="flex flex-col justify-between bg-gray-800 px-6 py-6 text-white lg:px-14 lg:py-12">
            <Link href="/"><Logo /></Link>

            <div class="hidden lg:block">
                <h2 class="max-w-md text-4xl font-extrabold leading-tight">
                    Barang hilang?<br />
                    <span class="text-lime-400">Temukan di sini.</span>
                </h2>
                <ul class="mt-8 space-y-4">
                    <li v-for="p in poin" :key="p" class="flex items-start gap-3 text-gray-300">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-lime-400 text-gray-900">
                            <Icon name="check" class="h-3.5 w-3.5" />
                        </span>
                        {{ p }}
                    </li>
                </ul>
            </div>

            <p class="hidden text-sm text-gray-400 lg:block">Temu.In · Proyek akhir Pemrograman Web II</p>
        </aside>

        <main class="flex items-start justify-center px-4 py-8 sm:py-12 lg:items-center">
            <div class="w-full max-w-md">
                <h1 v-if="judul" class="text-2xl font-extrabold text-gray-800">{{ judul }}</h1>
                <p v-if="subjudul" class="mt-1 text-sm text-gray-500">{{ subjudul }}</p>
                <div class="card mt-6">
                    <slot />
                </div>
                <slot name="bawah" />
            </div>
        </main>
    </div>
</template>
