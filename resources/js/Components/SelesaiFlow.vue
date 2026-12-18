<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import CameraCapture from '@/Components/CameraCapture.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    item: { type: Object, default: null },
    // Daftar pengklaim yang disetujui: [{ user_id, nama }]
    penerima: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

// Langkah: 'penerima' -> 'foto' -> 'konfirmasi'
const langkah = ref('foto');
const form = useForm({
    penerima_id: '',
    foto_bukti: null,
});

const perluPenerima = computed(() => props.item?.jenis === 'temuan' && props.penerima.length > 0);

const namaPenerima = computed(() => {
    const p = props.penerima.find((x) => x.user_id === form.penerima_id);
    return p?.nama ?? '';
});

watch(
    () => props.show,
    (tampil) => {
        if (!tampil) return;
        form.reset();
        form.clearErrors();
        langkah.value = perluPenerima.value ? 'penerima' : 'foto';
    },
);

const batal = () => {
    if (form.processing) return;
    emit('close');
};

const keFoto = () => {
    if (perluPenerima.value && !form.penerima_id) return;
    langkah.value = 'foto';
};

const keKonfirmasi = () => {
    if (!form.foto_bukti) return;
    langkah.value = 'konfirmasi';
};

const kirim = () => {
    if (!form.foto_bukti) return;
    form.post(route('items.selesai', props.item.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-[60] flex items-end justify-center bg-uin-blue-dark/60 p-4 sm:items-center"
                @click.self="batal"
            >
                <div role="dialog" aria-modal="true" class="max-h-[92vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                    <!-- Langkah 1: pilih penerima -->
                    <template v-if="langkah === 'penerima'">
                        <h3 class="text-lg font-bold text-uin-blue">Barang sudah kembali?</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">Pilih penerima akhir barang dari daftar pengklaim yang disetujui.</p>

                        <div class="mt-4 space-y-2">
                            <label
                                v-for="p in penerima"
                                :key="p.user_id"
                                class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2.5 text-sm"
                                :class="form.penerima_id === p.user_id ? 'border-uin-blue bg-gray-50 font-bold text-uin-blue' : 'border-gray-200 text-gray-700'"
                            >
                                <input
                                    v-model="form.penerima_id"
                                    type="radio"
                                    :value="p.user_id"
                                    name="penerima_id"
                                    class="border-gray-300 text-uin-blue focus:ring-uin-gold"
                                />
                                {{ p.nama }}
                            </label>
                        </div>
                        <InputError class="mt-1" :message="form.errors.penerima_id" />

                        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button type="button" class="btn btn-light" @click="batal">Batal</button>
                            <button type="button" class="btn btn-primary" :disabled="!form.penerima_id" @click="keFoto">
                                Lanjut ambil foto
                            </button>
                        </div>
                    </template>

                    <!-- Langkah 2: ambil foto bukti lewat kamera -->
                    <template v-else-if="langkah === 'foto'">
                        <h3 class="text-lg font-bold text-uin-blue">Ambil foto bukti serah terima</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">
                            Foto penemu, penerima, dan barang bersama-sama lewat kamera langsung.
                            <span v-if="namaPenerima">Penerima: <span class="font-semibold text-uin-blue">{{ namaPenerima }}</span>.</span>
                        </p>

                        <div class="mt-4">
                            <CameraCapture
                                v-model="form.foto_bukti"
                                facing="environment"
                                judul="Foto berdua dengan barang"
                                petunjuk="Kamera belakang bila tersedia. Pastikan penemu, penerima, dan barang terlihat jelas."
                                :nonaktif="form.processing"
                            />
                            <InputError class="mt-1" :message="form.errors.foto_bukti" />
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button v-if="perluPenerima" type="button" class="btn btn-light" @click="langkah = 'penerima'">Kembali</button>
                            <button v-else type="button" class="btn btn-light" @click="batal">Batal</button>
                            <button type="button" class="btn btn-primary" :disabled="!form.foto_bukti" @click="keKonfirmasi">
                                <Icon name="check" class="h-4 w-4" /> Lanjut
                            </button>
                        </div>
                    </template>

                    <!-- Langkah 3: konfirmasi penutupan laporan -->
                    <template v-else>
                        <h3 class="text-lg font-bold text-uin-blue">Barang sudah kembali?</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">
                            Pastikan barang sudah diserahkan ke pemilik yang tepat. Setelah ini laporan ditutup.
                        </p>
                        <div v-if="namaPenerima" class="mt-3 rounded-xl bg-gray-100 px-3 py-2 text-sm text-gray-700">
                            Penerima akhir: <span class="font-bold text-uin-blue">{{ namaPenerima }}</span>
                        </div>
                        <p class="mt-3 rounded-xl bg-emerald-50 p-3 text-xs text-emerald-900">
                            Foto bukti tersimpan privat dan dapat dibuka oleh admin serta Anda sebagai penemu laporan.
                        </p>
                        <InputError class="mt-1" :message="form.errors.penerima_id || form.errors.foto_bukti" />

                        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button type="button" class="btn btn-light" :disabled="form.processing" @click="langkah = 'foto'">Kembali</button>
                            <button type="button" class="btn btn-primary" :disabled="form.processing" @click="kirim">
                                {{ form.processing ? 'Menyimpan...' : 'Ya, tutup laporan' }}
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
