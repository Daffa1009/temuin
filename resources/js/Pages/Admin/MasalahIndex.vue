<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { waktuIndo } from '@/helpers';

const props = defineProps({
    daftar: Object,
    filter: Object,
    jumlah_baru: Number,
});

const q = ref(props.filter.q ?? '');
const status = ref(props.filter.status ?? '');

const labelStatus = {
    baru: 'Baru',
    diproses: 'Diproses',
    selesai: 'Selesai',
    tidak_valid: 'Tidak valid',
};

const labelPeran = {
    penemu: 'Penemu',
    penerima: 'Penerima',
    pengklaim: 'Pengklaim',
    pihak_lain: 'Pihak lain',
};

const cari = () => {
    router.get(
        route('admin.masalah'),
        Object.fromEntries(
            Object.entries({
                q: q.value.trim() || undefined,
                status: status.value || undefined,
            }).filter(([, v]) => v),
        ),
        { preserveState: true, replace: true },
    );
};

const reset = () => {
    q.value = '';
    status.value = '';
    router.get(route('admin.masalah'), {}, { preserveState: true, replace: true });
};

const hapusTarget = ref(null);
const hapus = () => {
    if (!hapusTarget.value) return;
    router.delete(route('admin.masalah.destroy', hapusTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => (hapusTarget.value = null),
    });
};
</script>

<template>
    <Head title="Laporan Masalah" />

    <AdminLayout>
        <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 md:py-10">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-2xl font-extrabold text-uin-blue">Laporan masalah</h1>
                    <p class="mt-1 text-sm text-gray-500">Kotak masuk laporan masalah dari pengguna. Buka detail untuk melihat uraian, foto bukti, dan ringkasan laporan asal.</p>
                </div>
                <span v-if="jumlah_baru > 0" class="rounded-full bg-rose-100 px-3 py-1 text-sm font-bold text-rose-700">{{ jumlah_baru }} baru</span>
            </div>

            <form class="card mt-5 space-y-3 !p-4" @submit.prevent="cari">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input v-model="q" type="search" maxlength="60" class="input" placeholder="Cari nama barang, pelapor, atau isi pesan..." aria-label="Cari laporan masalah" />
                    <button type="submit" class="btn btn-dark shrink-0">Terapkan</button>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="s in [{ v: '', t: 'Semua' }, { v: 'baru', t: 'Baru' }, { v: 'diproses', t: 'Diproses' }, { v: 'selesai', t: 'Selesai' }, { v: 'tidak_valid', t: 'Tidak valid' }]"
                        :key="s.v"
                        type="button"
                        class="chip"
                        :class="{ 'chip-aktif': status === s.v }"
                        @click="status = s.v; cari()"
                    >
                        {{ s.t }}
                    </button>
                    <button type="button" class="btn btn-light !py-1.5" @click="reset">Reset</button>
                </div>
            </form>

            <div class="mt-5 space-y-3">
                <EmptyState v-if="daftar.data.length === 0" judul="Tidak ada laporan masalah" pesan="Belum ada laporan masalah yang cocok dengan filter." ikon="shield" />

                <div v-for="m in daftar.data" :key="m.id" class="card !p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-uin-blue">{{ m.arsip?.nama ?? 'Laporan' }}</p>
                            <p class="text-xs text-gray-400">Dilaporkan {{ m.user?.name ?? 'pengguna' }} · {{ waktuIndo(m.created_at) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span v-if="m.hubungkan" class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold leading-none text-emerald-800">Terhubung</span>
                            <span class="rounded-full bg-uin-blue/10 px-2.5 py-1 text-xs font-bold leading-none text-uin-blue">
                                {{ labelPeran[m.peran_pelapor] ?? 'Pihak lain' }}
                            </span>
                            <StatusBadge :tipe="m.status" :label="labelStatus[m.status] ?? m.status" />
                        </div>
                    </div>
                    <p class="mt-2 line-clamp-2 rounded-xl bg-gray-100 px-3 py-2 text-sm text-uin-blue">{{ m.pesan }}</p>
                    <p v-if="m.catatan" class="mt-2 text-xs text-gray-500">Catatan admin: {{ m.catatan }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <Link :href="route('admin.masalah.show', m.id)" class="btn btn-dark">
                            <Icon name="shield" class="h-4 w-4" /> Buka detail
                        </Link>
                        <button type="button" class="btn btn-danger" @click="hapusTarget = m">
                            <Icon name="trash" class="h-4 w-4" /> Hapus
                        </button>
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

        <ConfirmModal
            :show="!!hapusTarget"
            judul="Hapus laporan masalah ini secara permanen?"
            pesan="Laporan masalah akan dihapus. Laporan barang, klaim, foto, dan data identitas terkait tidak ikut terhapus."
            tombol="Hapus permanen"
            bahaya
            @ya="hapus"
            @batal="hapusTarget = null"
        />
    </AdminLayout>
</template>
