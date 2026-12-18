<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import { waktuIndo } from '@/helpers';

const props = defineProps({
    logs: Object,
    filter: Object,
});

const labelObjek = {
    verifikasi_identitas: 'Foto identitas',
    foto_bukti: 'Foto bukti serah terima',
    laporan_masalah: 'Detail laporan masalah',
    pengguna: 'Pengguna',
};

const filterObjek = (nilai) => {
    router.get(route('admin.log'), { objek: nilai || undefined }, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Log Akses Admin" />

    <AdminLayout>
        <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-uin-blue">Log akses</h1>
            <p class="mt-1 text-sm text-gray-500">Catatan setiap akses admin ke foto identitas, foto bukti, dan detail laporan masalah.</p>

            <div class="mt-5 flex flex-wrap gap-2">
                <button
                    v-for="o in [
                        { v: '', t: 'Semua' },
                        { v: 'verifikasi_identitas', t: 'Foto identitas' },
                        { v: 'foto_bukti', t: 'Foto bukti' },
                        { v: 'laporan_masalah', t: 'Laporan masalah' },
                        { v: 'pengguna', t: 'Pengguna' },
                    ]"
                    :key="o.v"
                    type="button"
                    class="chip"
                    :class="{ 'chip-aktif': (filter.objek ?? '') === o.v }"
                    @click="filterObjek(o.v)"
                >
                    {{ o.t }}
                </button>
            </div>

            <div class="mt-5 space-y-3">
                <EmptyState v-if="logs.data.length === 0" judul="Belum ada akses" pesan="Belum ada log akses admin untuk filter ini." ikon="shield" />

                <div v-for="l in logs.data" :key="l.id" class="card !p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-bold text-uin-blue">{{ l.admin?.name ?? 'Admin' }}</p>
                        <span class="text-xs text-gray-400">{{ waktuIndo(l.waktu) }}</span>
                    </div>
                    <p class="mt-1 text-sm text-gray-600">
                        <template v-if="l.ringkasan">
                            {{ l.ringkasan }}
                            <span class="text-gray-400">(#{{ l.objek_id }})</span>
                        </template>
                        <template v-else>
                            Membuka <span class="font-semibold text-uin-blue">{{ labelObjek[l.objek] ?? l.objek }}</span>
                            <span class="text-gray-400">(#{{ l.objek_id }})</span>
                        </template>
                    </p>
                </div>

                <div v-if="logs.last_page > 1" class="flex items-center justify-between pt-2 text-sm">
                    <Link v-if="logs.prev_page_url" :href="logs.prev_page_url" class="btn btn-light !py-2">Sebelumnya</Link>
                    <span v-else></span>
                    <span class="text-gray-500">Halaman {{ logs.current_page }} dari {{ logs.last_page }}</span>
                    <Link v-if="logs.next_page_url" :href="logs.next_page_url" class="btn btn-light !py-2">Berikutnya</Link>
                    <span v-else></span>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
