<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { waktuIndo } from '@/helpers';

const props = defineProps({
    klaim: Object,
    filters: Object,
});

const q = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? '');
const bulanDari = ref(props.filters.bulan_dari ?? '');
const bulanSampai = ref(props.filters.bulan_sampai ?? '');

const parameter = () =>
    Object.fromEntries(
        Object.entries({
            q: q.value.trim() || undefined,
            status: status.value || undefined,
            bulan_dari: bulanDari.value || undefined,
            bulan_sampai: bulanSampai.value || undefined,
        }).filter(([, v]) => v),
    );

const cari = () => {
    router.get(route('admin.klaim'), parameter(), { preserveState: true, replace: true });
};

const exportUrl = computed(() => route('admin.klaim.export', parameter()));

const reset = () => {
    q.value = '';
    status.value = '';
    bulanDari.value = '';
    bulanSampai.value = '';
    router.get(route('admin.klaim'), {}, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Kelola Klaim" />

    <AdminLayout>
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-uin-blue">Kelola klaim</h1>
            <p class="mt-1 text-sm text-gray-500">Daftar seluruh klaim beserta laporan dan pengklaimnya.</p>

            <form class="card mt-5 space-y-3 !p-4" @submit.prevent="cari">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input v-model="q" type="search" maxlength="60" class="input" placeholder="Cari nama barang, pengklaim, atau email..." aria-label="Cari klaim" />
                    <button type="submit" class="btn btn-dark shrink-0">Terapkan</button>
                </div>
                <div class="grid gap-2 sm:grid-cols-3">
                    <select v-model="status" class="input" aria-label="Filter status klaim">
                        <option value="">Semua status klaim</option>
                        <option value="menunggu">Menunggu</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                    <label class="flex items-center gap-2 text-xs text-gray-500">
                        <span class="shrink-0">Dari bulan</span>
                        <input v-model="bulanDari" type="month" class="input" aria-label="Bulan mulai" />
                    </label>
                    <label class="flex items-center gap-2 text-xs text-gray-500">
                        <span class="shrink-0">Sampai</span>
                        <input v-model="bulanSampai" type="month" class="input" aria-label="Bulan sampai" />
                    </label>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a :href="exportUrl" class="btn btn-primary">
                        <Icon name="download" class="h-4 w-4" /> Unduh Excel (CSV)
                    </a>
                    <button type="button" class="btn btn-light" @click="reset">Reset filter</button>
                </div>
                <p class="text-xs text-gray-400">CSV tanpa berkas KTP/selfie, jawaban verifikasi, atau nomor WhatsApp.</p>
            </form>

            <div class="mt-6 space-y-3">
                <EmptyState v-if="klaim.data.length === 0" judul="Tidak ada klaim" pesan="Belum ada klaim yang cocok dengan filter." ikon="inbox" />

                <div v-for="k in klaim.data" :key="k.id" class="card !p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <Link :href="route('items.show', k.item.id)" class="block truncate font-bold text-uin-blue hover:underline">{{ k.item.nama }}</Link>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                <StatusBadge :tipe="k.item.jenis" />
                                <span class="text-xs text-gray-500">status laporan {{ k.item.status }}</span>
                            </div>
                            <p class="truncate text-sm text-gray-600">Pengklaim: <span class="font-semibold text-uin-blue">{{ k.user?.name }}</span> · {{ k.user?.email }}</p>
                            <p class="text-xs text-gray-400">Diajukan {{ waktuIndo(k.created_at) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge :tipe="k.status" />
                            <span
                                v-if="k.verifikasi?.status === 'mencurigakan'"
                                class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold leading-none text-rose-700"
                            >Mencurigakan</span>
                            <span
                                v-else-if="k.verifikasi"
                                class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-bold leading-none text-sky-800"
                            >Identitas tercatat</span>
                            <span v-else class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-bold leading-none text-gray-600">Belum catat identitas</span>
                        </div>
                    </div>
                </div>

                <div v-if="klaim.last_page > 1" class="flex items-center justify-between pt-2 text-sm">
                    <Link v-if="klaim.prev_page_url" :href="klaim.prev_page_url" class="btn btn-light !py-2">Sebelumnya</Link>
                    <span v-else></span>
                    <span class="text-gray-500">Halaman {{ klaim.current_page }} dari {{ klaim.last_page }}</span>
                    <Link v-if="klaim.next_page_url" :href="klaim.next_page_url" class="btn btn-light !py-2">Berikutnya</Link>
                    <span v-else></span>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
