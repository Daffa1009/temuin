<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import CameraCapture from '@/Components/CameraCapture.vue';
import Checkbox from '@/Components/Checkbox.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    claim: Object,
    verifikasi: Object,
});

const form = useForm({
    jenis_kartu: props.verifikasi?.jenis_kartu ?? 'ktp',
    kartu: null,
    selfie: null,
    setuju: false,
});

const sedangDiperiksa = computed(() => props.verifikasi?.status === 'menunggu');
const sudahTerverifikasi = computed(() => props.verifikasi?.status === 'diterima');
const ditolak = computed(() => props.verifikasi?.status === 'ditolak');

const bisaKirim = computed(
    () => !!form.jenis_kartu && !!form.kartu && !!form.selfie && form.setuju && !form.processing,
);

function kirim() {
    form.post(route('verifikasi.store', props.claim.id), {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Verifikasi Identitas" />

    <AppLayout>
        <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6 md:py-10">
            <Link :href="route('items.show', claim.item.id)" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-gray-900">
                <Icon name="back" class="h-4 w-4" /> Kembali ke laporan
            </Link>

            <div class="flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-lime-400 text-gray-900">
                    <Icon name="shield" class="h-6 w-6" />
                </span>
                <div>
                    <h1 class="text-2xl font-extrabold text-gray-800">Verifikasi identitas</h1>
                    <p class="mt-0.5 text-sm text-gray-500">
                        Klaim Anda untuk <span class="font-semibold text-gray-700">{{ claim.item.nama }}</span> sudah disetujui penemu.
                    </p>
                </div>
            </div>

            <!-- Sudah diverifikasi admin -->
            <div v-if="sudahTerverifikasi" class="card mt-6 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <Icon name="check" class="h-7 w-7" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-gray-800">Identitas terverifikasi</h2>
                <p class="mt-1 text-sm text-gray-600">Admin sudah menerima verifikasi identitasmu. Tombol WhatsApp ke penemu sekarang aktif di halaman laporan.</p>
                <Link :href="route('items.show', claim.item.id)" class="btn btn-primary mt-5 w-full">Kembali ke laporan</Link>
            </div>

            <!-- Sedang menunggu pemeriksaan admin -->
            <div v-else-if="sedangDiperiksa" class="card mt-6 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                    <Icon name="clock" class="h-7 w-7" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-gray-800">Menunggu pemeriksaan admin</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Verifikasi identitasmu dikirim {{ verifikasi?.diunggah }} dan sedang diperiksa admin.
                    Kamu akan melihat tombol WhatsApp setelah identitas diterima.
                </p>
                <Link :href="route('items.show', claim.item.id)" class="btn btn-light mt-5 w-full">Kembali ke laporan</Link>
            </div>

            <!-- Form unggah (belum kirim atau dikirim ulang setelah ditolak) -->
            <template v-else>
                <div v-if="ditolak" class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="font-bold">Verifikasi sebelumnya ditolak.</p>
                    <p v-if="verifikasi?.alasan" class="mt-1">Alasan: {{ verifikasi.alasan }}</p>
                    <p class="mt-1">Silakan ambil foto ulang lalu kirim kembali.</p>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="kirim">
                    <div class="card">
                        <div class="flex items-start gap-3 rounded-xl bg-gray-100 p-3 text-sm text-gray-700">
                            <Icon name="camera" class="mt-0.5 h-5 w-5 shrink-0 text-gray-700" />
                            <p>
                                Kamu wajib memfoto <span class="font-bold">KTP atau KTM</span> dan
                                <span class="font-bold">selfie sambil memegang kartu tersebut</span>.
                                Foto diambil langsung dari kamera; data disimpan privat dan hanya bisa dibuka admin.
                            </p>
                        </div>

                        <div class="mt-4">
                            <p class="mb-2 text-sm font-semibold text-gray-700">Jenis kartu</p>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="k in [{ n: 'ktp', t: 'KTP' }, { n: 'ktm', t: 'KTM' }]"
                                    :key="k.n"
                                    type="button"
                                    class="rounded-xl border-2 px-4 py-3 text-sm font-bold transition"
                                    :class="form.jenis_kartu === k.n ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-400'"
                                    @click="form.jenis_kartu = k.n"
                                >
                                    {{ k.t }}
                                </button>
                            </div>
                            <InputError class="mt-1" :message="form.errors.jenis_kartu" />
                        </div>

                        <div class="mt-5 space-y-4">
                            <div>
                                <CameraCapture
                                    v-model="form.kartu"
                                    facing="environment"
                                    :judul="form.jenis_kartu === 'ktm' ? 'Foto KTM' : 'Foto KTP'"
                                    petunjuk="Kamera belakang bila tersedia. Pastikan kartu dan tulisannya terlihat jelas."
                                    :nonaktif="form.processing"
                                />
                                <InputError class="mt-1" :message="form.errors.kartu" />
                            </div>

                            <div>
                                <CameraCapture
                                    v-model="form.selfie"
                                    facing="user"
                                    judul="Foto selfie sambil memegang kartu"
                                    petunjuk="Kamera depan. Pastikan wajah dan kartu yang dipegang terlihat jelas."
                                    :nonaktif="form.processing"
                                />
                                <InputError class="mt-1" :message="form.errors.selfie" />
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <label class="flex items-start gap-3">
                            <Checkbox v-model:checked="form.setuju" class="mt-0.5" />
                            <span class="text-sm text-gray-700">
                                Saya setuju data identitas saya (foto kartu dan selfie) dipakai untuk memverifikasi klaim ini
                                dan hanya dapat dibuka oleh admin Temu.In.
                            </span>
                        </label>
                        <InputError class="mt-1" :message="form.errors.setuju" />
                    </div>

                    <button type="submit" class="btn btn-primary w-full" :disabled="!bisaKirim">
                        {{ form.processing ? 'Mengirim...' : 'Kirim verifikasi' }}
                    </button>
                    <p v-if="!form.kartu || !form.selfie" class="text-center text-xs text-gray-500">
                        Ambil kedua foto lewat kamera untuk mengaktifkan tombol kirim.
                    </p>
                </form>
            </template>
        </div>
    </AppLayout>
</template>
