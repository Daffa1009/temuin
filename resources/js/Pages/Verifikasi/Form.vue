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

const sudahTercatat = computed(() => !!props.verifikasi);
const ditandai = computed(() => props.verifikasi?.status === 'mencurigakan');

const bisaKirim = computed(
    () => ['ktp', 'ktm'].includes(form.jenis_kartu) && !!form.kartu && !!form.selfie && form.setuju && !form.processing,
);

function kirim() {
    form.post(route('verifikasi.store', props.claim.id), {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Identitas Pengklaim" />

    <AppLayout>
        <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6 md:py-10">
            <Link :href="route('items.show', claim.item.id)" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-uin-blue">
                <Icon name="back" class="h-4 w-4" /> Kembali ke laporan
            </Link>

            <div class="flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-uin-gold text-uin-blue">
                    <Icon name="shield" class="h-6 w-6" />
                </span>
                <div>
                    <h1 class="text-2xl font-extrabold text-uin-blue">Identitas pengklaim</h1>
                    <p class="mt-0.5 text-sm text-gray-500">
                        Klaim Anda untuk <span class="font-semibold text-gray-700">{{ claim.item.nama }}</span> sudah disetujui penemu.
                    </p>
                </div>
            </div>

            <!-- Identitas sudah tercatat (otomatis, tanpa antrean admin) -->
            <div v-if="sudahTercatat" class="card mt-6 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <Icon name="check" class="h-7 w-7" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-uin-blue">Identitas tercatat</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Foto kartu dan selfie Anda sudah tercatat. Tombol WhatsApp ke penemu sekarang aktif di halaman laporan.
                </p>
                <div v-if="ditandai" class="mt-4 rounded-xl bg-rose-50 p-3 text-left text-sm text-rose-800">
                    <p class="font-bold">Akun Anda ditandai mencurigakan oleh admin.</p>
                    <p v-if="verifikasi?.catatan" class="mt-1">Catatan: {{ verifikasi.catatan }}</p>
                    <p class="mt-1">Anda belum dapat mengajukan klaim baru sampai admin menghapus tanda tersebut.</p>
                </div>
                <Link :href="route('items.show', claim.item.id)" class="btn btn-primary mt-5 w-full">Kembali ke laporan</Link>
            </div>

            <!-- Form pencatatan identitas: pilih SATU kartu + selfie -->
            <form v-else class="mt-5 space-y-4" @submit.prevent="kirim">
                <div class="card">
                    <div class="flex items-start gap-3 rounded-xl bg-gray-100 p-3 text-sm text-gray-700">
                        <Icon name="camera" class="mt-0.5 h-5 w-5 shrink-0 text-gray-700" />
                        <p>
                            Pilih <span class="font-bold">salah satu kartu</span> (KTP atau KTM), lalu foto kartu tersebut dan
                            <span class="font-bold">selfie sambil memegang kartu itu</span>. Total dua foto.
                            Foto diambil langsung dari kamera; data disimpan privat dan hanya bisa dibuka admin.
                        </p>
                    </div>

                    <fieldset class="mt-4">
                        <legend class="mb-2 text-sm font-semibold text-gray-700">Jenis kartu</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <label
                                v-for="k in [{ n: 'ktp', t: 'KTP' }, { n: 'ktm', t: 'KTM' }]"
                                :key="k.n"
                                class="flex cursor-pointer items-center gap-2 rounded-xl border-2 px-4 py-3 text-sm font-bold transition"
                                :class="form.jenis_kartu === k.n ? 'border-uin-blue bg-uin-blue text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-400'"
                            >
                                <input
                                    v-model="form.jenis_kartu"
                                    type="radio"
                                    name="jenis_kartu"
                                    :value="k.n"
                                    class="h-4 w-4 border-gray-300 text-uin-gold-hover focus:ring-uin-gold"
                                />
                                {{ k.t }}
                            </label>
                        </div>
                        <InputError class="mt-1" :message="form.errors.jenis_kartu" />
                    </fieldset>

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
                            Saya setuju data identitas saya (foto kartu dan selfie) dipakai untuk keperluan klaim ini
                            dan hanya dapat dibuka oleh admin TemUIN.
                        </span>
                    </label>
                    <InputError class="mt-1" :message="form.errors.setuju" />
                </div>

                <button type="submit" class="btn btn-primary w-full" :disabled="!bisaKirim">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan identitas' }}
                </button>
                <p class="text-center text-xs text-gray-500">
                    Setelah disimpan, identitas langsung tercatat dan tombol WhatsApp aktif.
                </p>
            </form>
        </div>
    </AppLayout>
</template>
