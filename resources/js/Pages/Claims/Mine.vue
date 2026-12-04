<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({ klaim: Array });

const pesanStatus = {
    menunggu: 'Menunggu keputusan penemu.',
    disetujui: 'Klaimmu disetujui. Hubungi penemu untuk janji bertemu.',
    ditolak: 'Klaim ditolak.',
};
</script>

<template>
    <Head title="Klaim Saya" />

    <AppLayout>
        <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-gray-800">Klaim saya</h1>

            <div class="mt-6 space-y-4">
                <EmptyState v-if="klaim.length === 0" judul="Belum ada klaim" pesan="Temukan barangmu di beranda, lalu ajukan klaim." ikon="shield">
                    <Link :href="route('home')" class="btn btn-primary">Ke beranda</Link>
                </EmptyState>

                <div v-for="k in klaim" :key="k.id" class="card">
                    <div class="flex items-start gap-3">
                        <Link :href="route('items.show', k.item.id)" class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-gray-100">
                            <img v-if="k.item.foto_url" :src="k.item.foto_url" :alt="k.item.nama" loading="lazy" class="h-full w-full object-cover" />
                            <span v-else class="flex h-full w-full items-center justify-center text-gray-400"><Icon name="photo" class="h-6 w-6" /></span>
                        </Link>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <Link :href="route('items.show', k.item.id)" class="truncate font-bold text-gray-800 hover:underline">{{ k.item.nama }}</Link>
                                <StatusBadge :tipe="k.status" />
                            </div>
                            <p class="text-sm text-gray-500">{{ k.item.lokasi }} · ditemukan oleh {{ k.item.penemu }} · {{ k.waktu }}</p>
                        </div>
                    </div>

                    <p class="mt-3 rounded-xl bg-gray-100 px-3 py-2 text-sm text-gray-800">Jawabanmu: "{{ k.jawaban }}"</p>
                    <p class="mt-2 text-sm text-gray-600">{{ pesanStatus[k.status] }}</p>

                    <a v-if="k.wa_url" :href="k.wa_url" target="_blank" rel="noopener" class="btn btn-dark mt-3 w-full">
                        <Icon name="whatsapp" class="h-5 w-5 text-green-400" /> Hubungi penemu via WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
