<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';
import { kompresFoto } from '@/helpers';

const props = defineProps({
    show: { type: Boolean, default: false },
    itemId: { type: Number, required: true },
});
const emit = defineEmits(['close']);

const MAKS_FOTO = 3;
const form = useForm({
    uraian: '',
    bukti: [],
    setuju: false,
});

const inputFoto = ref(null);
const pratinjau = ref([]);
const mengolah = ref(false);
const galatFoto = ref('');
const urlSementara = new Set();

const totalFoto = computed(() => form.bukti.length + pratinjau.value.length);
const errorFoto = computed(() => {
    if (galatFoto.value) return galatFoto.value;
    if (form.errors.bukti) return form.errors.bukti;
    const perFile = Object.entries(form.errors).find(([key]) => key.startsWith('bukti.'));
    return perFile?.[1] ?? null;
});

function bersihkanPratinjau() {
    pratinjau.value.forEach((p) => {
        URL.revokeObjectURL(p.url);
        urlSementara.delete(p.url);
    });
    pratinjau.value = [];
    urlSementara.clear();
}

function resetForm() {
    form.clearErrors();
    form.uraian = '';
    form.bukti = [];
    form.setuju = false;
    galatFoto.value = '';
    bersihkanPratinjau();
    if (inputFoto.value) inputFoto.value.value = '';
}

watch(
    () => props.show,
    (tampil) => {
        if (tampil) resetForm();
    },
);

async function pilihFoto(e) {
    const files = Array.from(e.target.files ?? []);
    e.target.value = '';
    if (!files.length) return;

    galatFoto.value = '';
    form.clearErrors('bukti');
    const sisa = MAKS_FOTO - form.bukti.length;
    if (sisa <= 0) {
        galatFoto.value = `Maksimal ${MAKS_FOTO} foto bukti.`;
        return;
    }

    const dipakai = files.slice(0, sisa);
    if (files.length > sisa) {
        galatFoto.value = `Maksimal ${MAKS_FOTO} foto bukti. Hanya ${sisa} foto yang ditambahkan.`;
    }

    mengolah.value = true;
    for (const file of dipakai) {
        try {
            const hasil = await kompresFoto(file);
            if (!hasil.type.startsWith('image/') || !['image/jpeg', 'image/png'].includes(hasil.type)) {
                galatFoto.value = 'Foto bukti harus berformat JPG atau PNG.';
                continue;
            }
            if (hasil.size > 1024 * 1024) {
                galatFoto.value = 'Ukuran setiap foto bukti maksimal 1 MB.';
                continue;
            }
            form.bukti.push(hasil);
            const url = URL.createObjectURL(hasil);
            urlSementara.add(url);
            pratinjau.value.push({ url, file: hasil });
        } catch {
            galatFoto.value = 'Ada foto yang tidak bisa dibaca. Coba foto lain.';
        }
    }
    mengolah.value = false;
}

function hapusFoto(i) {
    const [dibuang] = pratinjau.value.splice(i, 1);
    if (dibuang) {
        URL.revokeObjectURL(dibuang.url);
        urlSementara.delete(dibuang.url);
    }
    form.bukti.splice(i, 1);
}

function tutup() {
    if (form.processing) return;
    emit('close');
}

function kirim() {
    form.clearErrors();
    galatFoto.value = '';

    if (form.uraian.trim().length < 20) {
        form.setError('uraian', 'Uraian masalah minimal 20 karakter.');
        return;
    }
    if (!form.bukti.length) {
        form.setError('bukti', 'Lampirkan minimal 1 foto bukti.');
        return;
    }
    if (!form.setuju) {
        form.setError('setuju', 'Anda harus menyetujui pemakaian data terlebih dahulu.');
        return;
    }

    form.post(route('items.masalah', props.itemId), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            resetForm();
            emit('close');
        },
    });
}

onBeforeUnmount(() => {
    urlSementara.forEach((url) => URL.revokeObjectURL(url));
    urlSementara.clear();
});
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
                @click.self="tutup"
            >
                <div role="dialog" aria-modal="true" class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-5 shadow-xl sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-bold text-uin-blue">Laporkan masalah</h3>
                            <p class="mt-1 text-sm leading-relaxed text-gray-600">
                                Sampaikan masalah pada laporan yang sudah selesai. Admin akan meninjau dan dapat menghubungkan Anda dengan penemu.
                            </p>
                        </div>
                        <button type="button" class="rounded-full p-1.5 text-gray-500 hover:bg-gray-100" aria-label="Tutup" @click="tutup">
                            <Icon name="x" class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="mt-4">
                        <label for="masalah-uraian" class="mb-1.5 block text-sm font-semibold text-gray-700">Uraian masalah</label>
                        <textarea
                            id="masalah-uraian"
                            v-model="form.uraian"
                            rows="4"
                            maxlength="500"
                            class="input"
                            placeholder="Contoh: barang yang saya terima bukan milik saya, mohon dibantu menghubungi penemu..."
                        ></textarea>
                        <div class="mt-1 flex items-center justify-between gap-2">
                            <InputError :message="form.errors.uraian" />
                            <span class="ml-auto shrink-0 text-xs text-gray-400">{{ form.uraian.length }}/500 · minimal 20</span>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="flex items-end justify-between gap-2">
                            <label class="block text-sm font-semibold text-gray-700">Foto bukti (1–3 dari galeri)</label>
                            <span class="text-xs font-semibold text-gray-400">{{ form.bukti.length }}/{{ MAKS_FOTO }}</span>
                        </div>
                        <p class="mt-0.5 text-xs text-gray-500">Gunakan foto barang atau bukti kepemilikan, bukan foto identitas. JPG/PNG, maksimal 1 MB per foto.</p>

                        <div v-if="pratinjau.length" class="mt-2 grid grid-cols-3 gap-2">
                            <div v-for="(f, i) in pratinjau" :key="f.url" class="relative overflow-hidden rounded-xl ring-1 ring-gray-200">
                                <img :src="f.url" alt="Pratinjau foto bukti" class="aspect-square w-full object-cover" />
                                <button
                                    type="button"
                                    class="absolute right-1.5 top-1.5 rounded-full bg-uin-blue/80 p-1.5 text-white hover:bg-uin-blue-dark"
                                    aria-label="Hapus foto bukti"
                                    @click="hapusFoto(i)"
                                >
                                    <Icon name="x" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        <div class="mt-2">
                            <button
                                type="button"
                                class="btn btn-light"
                                :disabled="totalFoto >= MAKS_FOTO || mengolah"
                                @click="inputFoto?.click()"
                            >
                                <Icon name="photo" class="h-5 w-5" />
                                {{ mengolah ? 'Memproses foto...' : 'Pilih foto dari galeri' }}
                            </button>
                            <input
                                ref="inputFoto"
                                type="file"
                                accept="image/jpeg,image/png"
                                multiple
                                class="sr-only"
                                :disabled="mengolah"
                                @change="pilihFoto"
                            />
                            <InputError class="mt-1" :message="errorFoto" />
                        </div>
                    </div>

                    <label class="mt-4 flex items-start gap-2.5 rounded-xl bg-uin-gold-soft p-3 text-sm text-gray-700">
                        <input
                            v-model="form.setuju"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 rounded border-gray-300 text-uin-blue focus:ring-uin-gold"
                        />
                        <span>Saya setuju data laporan ini dipakai admin TemUIN untuk menindaklanjuti laporan masalah.</span>
                    </label>
                    <InputError class="mt-1" :message="form.errors.setuju" />

                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" class="btn btn-light" :disabled="form.processing" @click="tutup">Batal</button>
                        <button type="button" class="btn btn-primary" :disabled="form.processing || mengolah" @click="kirim">
                            {{ form.processing ? 'Mengirim...' : 'Kirim laporan' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
