<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({ klaim: Array });

const dipilih = ref(null);
const setujui = () => {
    router.patch(route('claims.setujui', dipilih.value.id), {}, { preserveScroll: true });
    dipilih.value = null;
};
const tolak = (k) => router.patch(route('claims.tolak', k.id), {}, { preserveScroll: true });

const batal = ref(null);
const batalkan = () => {
    router.patch(route('claims.batalkan', batal.value.id), {}, { preserveScroll: true });
    batal.value = null;
};

const labelIdentitas = {
    tercatat: 'Identitas tercatat',
    mencurigakan: 'Identitas tercatat',
};
</script>

<template>
    <Head title="Klaim Masuk" />

    <AppLayout>
        <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-uin-blue">Klaim masuk</h1>
            <p class="mt-1 text-sm text-gray-500">Bandingkan jawaban pengklaim dengan jawabanmu, lalu putuskan.</p>

            <div class="mt-6 space-y-4">
                <EmptyState v-if="klaim.length === 0" judul="Belum ada klaim" pesan="Klaim atas barang temuan yang kamu laporkan akan muncul di sini." ikon="inbox" />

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
                            <p class="text-sm text-gray-500">Diklaim oleh <span class="font-semibold text-gray-700">{{ k.nama }}</span> · {{ k.waktu }}</p>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl bg-gray-100 p-3 sm:col-span-2">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pertanyaan</p>
                            <p class="mt-1 text-sm font-medium text-uin-blue">{{ k.item.pertanyaan }}</p>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jawaban pengklaim</p>
                            <p class="mt-1 text-sm font-semibold text-uin-blue">"{{ k.jawaban }}"</p>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jawaban Anda</p>
                            <p class="mt-1 text-sm font-semibold text-uin-blue">"{{ k.item.jawaban_asli }}"</p>
                        </div>
                    </div>

                    <div v-if="k.status === 'disetujui'" class="mt-3">
                        <span
                            v-if="k.identitas_tercatat"
                            class="inline-flex items-center gap-1 rounded-full bg-sky-100 px-2.5 py-1 text-xs font-bold text-sky-800"
                        >
                            <Icon name="shield" class="h-3.5 w-3.5" /> Identitas tercatat
                        </span>
                        <span v-else class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">
                            <Icon name="clock" class="h-3.5 w-3.5" /> Belum mencatat identitas
                        </span>
                    </div>

                    <div v-if="k.status === 'menunggu' && k.item.status !== 'selesai'" class="mt-4 flex gap-2">
                        <button type="button" class="btn btn-primary flex-1" @click="dipilih = k">Setujui</button>
                        <button type="button" class="btn btn-light flex-1" @click="tolak(k)">Tolak</button>
                    </div>
                    <button
                        v-if="k.bisa_batalkan"
                        type="button"
                        class="btn btn-light mt-3 w-full text-rose-600"
                        @click="batal = k"
                    >
                        Batalkan persetujuan
                    </button>
                    <button
                        v-if="k.status === 'disetujui' && k.item.status !== 'selesai'"
                        type="button"
                        class="btn btn-light mt-2 w-full text-rose-600"
                        @click="tolak(k)"
                    >
                        Tolak klaim
                    </button>
                    <a v-if="k.wa_url" :href="k.wa_url" target="_blank" rel="noopener" class="btn btn-dark mt-4 w-full">
                        <Icon name="whatsapp" class="h-5 w-5 text-green-400" /> Hubungi {{ k.nama }}
                    </a>
                </div>
            </div>
        </div>

        <ConfirmModal
            :show="!!dipilih"
            judul="Setujui klaim ini?"
            :pesan="dipilih ? `Klaim dari ${dipilih.nama} disetujui dan laporan berubah menjadi Sedang diproses. Klaim lain tetap bisa masuk dan pengklaim mencatat identitasnya sendiri.` : ''"
            tombol="Setujui"
            @ya="setujui"
            @batal="dipilih = null"
        />

        <ConfirmModal
            :show="!!batal"
            judul="Batalkan persetujuan?"
            :pesan="batal ? `Klaim dari ${batal.nama} akan kembali berstatus menunggu keputusan.` : ''"
            tombol="Batalkan persetujuan"
            bahaya
            @ya="batalkan"
            @batal="batal = null"
        />
    </AppLayout>
</template>
