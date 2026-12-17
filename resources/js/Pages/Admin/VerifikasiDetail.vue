<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({ verifikasi: Object });

const form = useForm({
    status: props.verifikasi.status === 'ditolak' ? 'ditolak' : 'diterima',
    alasan: props.verifikasi.alasan ?? '',
});

const butuhAlasan = computed(() => form.status === 'ditolak');
const bisaKirim = computed(() => !form.processing && (!butuhAlasan.value || form.alasan.trim().length > 0));

const simpan = () => {
    form.patch(route('admin.verifikasi.putuskan', props.verifikasi.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Periksa Verifikasi Identitas" />

    <AppLayout>
        <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 md:py-10">
            <Link :href="route('admin.verifikasi')" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-gray-900">
                <Icon name="back" class="h-4 w-4" /> Kembali ke daftar verifikasi
            </Link>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-extrabold text-gray-800">Periksa verifikasi identitas</h1>
                <StatusBadge :tipe="verifikasi.status" />
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="card !p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pengklaim</p>
                    <p class="mt-1 font-bold text-gray-800">{{ verifikasi.claim.pengklaim.name }}</p>
                    <p class="text-sm text-gray-500">{{ verifikasi.claim.pengklaim.email }}</p>
                    <p class="text-sm text-gray-500">WA: {{ verifikasi.claim.pengklaim.no_whatsapp ?? '-' }}</p>
                </div>
                <div class="card !p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Klaim</p>
                    <Link :href="route('items.show', verifikasi.claim.item.id)" class="mt-1 block truncate font-bold text-gray-800 hover:underline">
                        {{ verifikasi.claim.item.nama }}
                    </Link>
                    <p class="text-sm text-gray-500">Status laporan: {{ verifikasi.claim.item.status }} · Klaim: {{ verifikasi.claim.status }}</p>
                    <p class="mt-1 text-xs text-gray-400">Diunggah {{ verifikasi.diunggah }}</p>
                </div>
            </div>

            <div class="card mt-4 !p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jawaban verifikasi pengklaim</p>
                <p class="mt-1 rounded-xl bg-gray-100 px-3 py-2 text-sm text-gray-800">{{ verifikasi.claim.jawaban }}</p>
            </div>

            <!-- Berkas dari disk privat (hanya bisa dibuka lewat route admin) -->
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="card !p-4">
                    <p class="mb-2 text-sm font-bold text-gray-800">Foto {{ verifikasi.jenis_kartu.toUpperCase() }}</p>
                    <div class="overflow-hidden rounded-xl bg-gray-100">
                        <img :src="verifikasi.berkas.kartu" alt="Foto kartu identitas" class="aspect-[4/3] w-full object-contain" />
                    </div>
                </div>
                <div class="card !p-4">
                    <p class="mb-2 text-sm font-bold text-gray-800">Foto selfie memegang kartu</p>
                    <div class="overflow-hidden rounded-xl bg-gray-100">
                        <img :src="verifikasi.berkas.selfie" alt="Foto selfie memegang kartu" class="aspect-[4/3] w-full object-contain" />
                    </div>
                </div>
            </div>

            <div v-if="verifikasi.status !== 'menunggu'" class="mt-4 rounded-xl bg-gray-100 p-3 text-sm text-gray-700">
                Keputusan saat ini: <span class="font-bold">{{ verifikasi.status }}</span>
                <span v-if="verifikasi.diperiksa"> oleh {{ verifikasi.diperiksa }}</span>.
                <span v-if="verifikasi.alasan"> Alasan: {{ verifikasi.alasan }}</span>
            </div>

            <form class="card mt-5" @submit.prevent="simpan">
                <h2 class="text-lg font-bold text-gray-800">Keputusan admin</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Setelah diterima, tombol WhatsApp aktif untuk pengklaim. Jika ditolak, sertakan alasan agar pengklaim bisa mengunggah ulang.
                </p>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        class="rounded-xl border-2 px-4 py-3 text-sm font-bold transition"
                        :class="form.status === 'diterima' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-400'"
                        @click="form.status = 'diterima'"
                    >
                        Terima identitas
                    </button>
                    <button
                        type="button"
                        class="rounded-xl border-2 px-4 py-3 text-sm font-bold transition"
                        :class="form.status === 'ditolak' ? 'border-rose-600 bg-rose-600 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-400'"
                        @click="form.status = 'ditolak'"
                    >
                        Tolak identitas
                    </button>
                </div>
                <InputError class="mt-1" :message="form.errors.status" />

                <div v-if="butuhAlasan" class="mt-4">
                    <label for="alasan" class="mb-1.5 block text-sm font-semibold text-gray-700">Alasan penolakan</label>
                    <textarea id="alasan" v-model="form.alasan" rows="3" maxlength="255" class="input" placeholder="Contoh: foto kartu buram, wajah tidak terlihat jelas..."></textarea>
                    <InputError class="mt-1" :message="form.errors.alasan" />
                </div>

                <button type="submit" class="btn mt-5 w-full" :class="form.status === 'ditolak' ? 'btn-danger' : 'btn-primary'" :disabled="!bisaKirim">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan keputusan' }}
                </button>
            </form>
        </div>
    </AppLayout>
</template>
