<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { waktuIndo } from '@/helpers';

defineProps({
    daftar: Object,
    filter: Object,
    jumlah_menunggu: Number,
});

const tab = [
    { nilai: null, nama: 'Semua' },
    { nilai: 'menunggu', nama: 'Menunggu' },
    { nilai: 'diterima', nama: 'Diterima' },
    { nilai: 'ditolak', nama: 'Ditolak' },
];
</script>

<template>
    <Head title="Verifikasi Identitas" />

    <AppLayout>
        <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-gray-800">Verifikasi identitas</h1>
            <p class="mt-1 text-sm text-gray-500">Periksa foto KTP/KTM dan selfie pengklaim. Berkas disimpan privat dan hanya bisa dibuka admin.</p>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <Link
                    v-for="t in tab"
                    :key="t.nama"
                    :href="route('admin.verifikasi', t.nilai ? { status: t.nilai } : {})"
                    class="chip"
                    :class="{ 'chip-aktif': (filter.status ?? null) === t.nilai }"
                >
                    {{ t.nama }}
                    <span v-if="t.nilai === 'menunggu' && jumlah_menunggu > 0" class="rounded-full bg-amber-400 px-1.5 text-xs font-bold text-gray-900">{{ jumlah_menunggu }}</span>
                </Link>
            </div>

            <div class="mt-5 space-y-3">
                <EmptyState v-if="daftar.data.length === 0" judul="Tidak ada verifikasi" pesan="Belum ada pengajuan verifikasi identitas pada filter ini." ikon="shield" />

                <div v-for="v in daftar.data" :key="v.id" class="card !p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-gray-800">{{ v.claim?.user?.name }}</p>
                            <p class="truncate text-sm text-gray-500">
                                Klaim untuk <span class="font-semibold text-gray-700">{{ v.claim?.item?.nama }}</span>
                            </p>
                            <p class="mt-1 text-xs text-gray-400">
                                {{ v.jenis_kartu?.toUpperCase() }} · Diunggah {{ waktuIndo(v.created_at) }}
                            </p>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <StatusBadge :tipe="v.status" />
                            <Link :href="route('admin.verifikasi.show', v.id)" class="btn btn-dark !px-3 !py-1.5">
                                <Icon name="camera" class="h-4 w-4" /> Periksa berkas
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-if="daftar.last_page > 1" class="flex items-center justify-between pt-2 text-sm">
                    <Link v-if="daftar.prev_page_url" :href="daftar.prev_page_url" class="btn btn-light !py-2">Sebelumnya</Link>
                    <span v-else></span>
                    <span class="text-gray-500">Halaman {{ daftar.current_page }} dari {{ daftar.last_page }}</span>
                    <Link v-if="daftar.next_page_url" :href="daftar.next_page_url" class="btn btn-light !py-2">Berikutnya</Link>
                    <span v-else></span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
