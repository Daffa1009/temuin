<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({ klaim: Array });

const pesanStatus = {
    menunggu: 'Menunggu keputusan penemu.',
    disetujui: 'Klaimmu disetujui. Catat identitas agar tombol WhatsApp aktif.',
    ditolak: 'Klaim ditolak.',
};
</script>

<template>
    <Head title="Klaim Saya" />

    <AppLayout>
        <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-uin-blue">Klaim saya</h1>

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
                                <Link :href="route('items.show', k.item.id)" class="truncate font-bold text-uin-blue hover:underline">{{ k.item.nama }}</Link>
                                <div class="flex shrink-0 flex-wrap items-center justify-end gap-1.5">
                                    <StatusBadge :tipe="k.item.jenis" />
                                    <StatusBadge :tipe="k.status" />
                                </div>
                            </div>
                            <p class="text-sm text-gray-500">{{ k.item.lokasi }} · ditemukan oleh {{ k.item.penemu }} · {{ k.waktu }}</p>
                        </div>
                    </div>

                    <p class="mt-3 rounded-xl bg-gray-100 px-3 py-2 text-sm text-uin-blue">Jawabanmu: "{{ k.jawaban }}"</p>
                    <p class="mt-2 text-sm text-gray-600">{{ pesanStatus[k.status] }}</p>

                    <template v-if="k.status === 'disetujui'">
                        <div v-if="k.identitas_tercatat" class="mt-3 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">
                            <div class="flex items-center gap-2 font-semibold">
                                <Icon name="shield" class="h-5 w-5" /> Identitas tercatat
                            </div>
                            <div v-if="k.identitas_status === 'mencurigakan'" class="mt-2 rounded-lg bg-rose-50 p-2 text-xs text-rose-800">
                                <p class="font-bold">Ditandai mencurigakan oleh admin.</p>
                                <p v-if="k.identitas_catatan" class="mt-0.5">Catatan: {{ k.identitas_catatan }}</p>
                                <p class="mt-0.5">Anda tidak dapat mengajukan klaim baru sampai tanda dihapus.</p>
                            </div>
                        </div>
                        <div v-else class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
                            <p class="font-semibold">Identitas belum tercatat.</p>
                            <p class="mt-1 text-xs">Foto satu kartu (KTP atau KTM) dan selfie sambil memegang kartu lewat kamera.</p>
                        </div>
                        <Link
                            v-if="k.perlu_verifikasi && k.verifikasi_url"
                            :href="k.verifikasi_url"
                            class="btn btn-primary mt-3 w-full"
                        >
                            <Icon name="shield" class="h-4 w-4" /> Catat identitas
                        </Link>
                    </template>

                    <a v-if="k.wa_url" :href="k.wa_url" target="_blank" rel="noopener" class="btn btn-dark mt-3 w-full">
                        <Icon name="whatsapp" class="h-5 w-5 text-green-400" /> Hubungi penemu via WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
