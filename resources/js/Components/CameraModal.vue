<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'foto', 'galeri']);

const video = ref(null);
const siap = ref(false);
const error = ref('');
let stream = null;
let sesi = 0;

// Hentikan semua track kamera. Aman dipanggil berkali-kali.
function hentikanKamera() {
    sesi += 1;
    if (stream) {
        stream.getTracks().forEach((t) => t.stop());
        stream = null;
    }
    if (video.value) video.value.srcObject = null;
}

async function mulaiKamera() {
    hentikanKamera();
    const id = sesi;
    siap.value = false;
    error.value = '';

    if (!navigator.mediaDevices?.getUserMedia) {
        error.value = 'Kamera tidak bisa dibuka. Pilih dari galeri saja.';
        return;
    }

    try {
        const hasil = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' } },
            audio: false,
        });

        // Modal sudah ditutup saat izin/kamera masih dimuat.
        if (id !== sesi || !props.show) {
            hasil.getTracks().forEach((t) => t.stop());
            return;
        }

        stream = hasil;
        if (video.value) {
            video.value.srcObject = stream;
            await video.value.play().catch(() => {});
        }
        siap.value = true;
    } catch {
        if (id !== sesi || !props.show) return;
        error.value = 'Kamera tidak bisa dibuka. Pilih dari galeri saja.';
        hentikanKamera();
    }
}

function tutup() {
    if (!props.show) return;
    emit('close');
}

function pilihGaleri() {
    emit('galeri');
}

async function ambilFoto() {
    const el = video.value;
    if (!el || !el.videoWidth || !el.videoHeight) return;

    const kanvas = document.createElement('canvas');
    kanvas.width = el.videoWidth;
    kanvas.height = el.videoHeight;
    const ctx = kanvas.getContext('2d');
    ctx.drawImage(el, 0, 0, kanvas.width, kanvas.height);

    const blob = await new Promise((resolve) => kanvas.toBlob(resolve, 'image/jpeg', 0.9));
    if (!blob) {
        error.value = 'Foto gagal diambil. Coba lagi.';
        return;
    }

    const file = new File([blob], `kamera-${Date.now()}.jpg`, { type: 'image/jpeg' });

    // Matikan kamera segera setelah foto diambil.
    hentikanKamera();
    emit('foto', file);
    emit('close');
}

function onKeydown(e) {
    if (e.key === 'Escape') {
        e.preventDefault();
        tutup();
    }
}

watch(
    () => props.show,
    async (tampil) => {
        if (tampil) {
            await nextTick();
            if (props.show) mulaiKamera();
        } else {
            hentikanKamera();
            siap.value = false;
            error.value = '';
        }
    },
    { immediate: true },
);

onMounted(() => document.addEventListener('keydown', onKeydown));

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
    hentikanKamera();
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
                class="fixed inset-0 z-[70] flex items-end justify-center bg-uin-blue-dark/60 p-4 sm:items-center"
                @click.self="tutup"
            >
                <div role="dialog" aria-modal="true" aria-label="Ambil foto" class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                        <h3 class="text-base font-bold text-uin-blue">Ambil foto</h3>
                        <button type="button" class="rounded-full p-1.5 text-gray-500 transition hover:bg-gray-100 hover:text-uin-blue" aria-label="Tutup" @click="tutup">
                            <Icon name="x" class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="p-5">
                        <div v-if="error" class="rounded-2xl bg-gray-100 p-4 text-center">
                            <p class="text-sm font-semibold text-uin-blue">{{ error }}</p>
                            <button type="button" class="btn btn-dark mt-4" @click="pilihGaleri">
                                <Icon name="photo" class="h-5 w-5" />
                                Pilih dari galeri
                            </button>
                        </div>

                        <template v-else>
                            <div class="relative overflow-hidden rounded-2xl bg-uin-blue-dark">
                                <video ref="video" autoplay playsinline muted class="aspect-video w-full object-cover"></video>
                                <span v-if="!siap" class="absolute inset-0 flex items-center justify-center text-sm font-semibold text-white">Membuka kamera...</span>
                            </div>
                            <p class="mt-3 text-xs text-gray-500">Posisikan barang di dalam bingkai, lalu tekan Ambil.</p>
                        </template>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-gray-100 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" class="btn btn-light" @click="tutup">Batal</button>
                        <button v-if="!error" type="button" class="btn btn-primary" :disabled="!siap" @click="ambilFoto">Ambil</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
