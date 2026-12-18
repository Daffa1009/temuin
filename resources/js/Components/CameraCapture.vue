<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import Icon from '@/Components/Icon.vue';
import { kompresFoto } from '@/helpers';

const props = defineProps({
    modelValue: { type: Object, default: null },
    // 'user' untuk selfie (kamera depan), 'environment' untuk kartu (kamera belakang)
    facing: { type: String, default: 'environment' },
    judul: { type: String, required: true },
    petunjuk: { type: String, default: '' },
    nonaktif: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const mode = ref('awal'); // 'awal' | 'kamera' | 'pratinjau'
const error = ref('');
const siap = ref(false);
const memproses = ref(false);
const video = ref(null);
const pratinjauUrl = ref('');

let stream = null;
let sesi = 0;

function hentikanKamera() {
    sesi += 1;
    if (stream) {
        stream.getTracks().forEach((t) => t.stop());
        stream = null;
    }
    if (video.value) video.value.srcObject = null;
    siap.value = false;
}

function lepasPratinjau() {
    if (pratinjauUrl.value) {
        URL.revokeObjectURL(pratinjauUrl.value);
        pratinjauUrl.value = '';
    }
}

async function mulaiKamera() {
    if (props.nonaktif) return;

    hentikanKamera();
    const id = sesi;
    error.value = '';
    siap.value = false;
    memproses.value = false;
    mode.value = 'kamera';

    await nextTick();

    if (typeof navigator === 'undefined' || !navigator.mediaDevices?.getUserMedia) {
        mode.value = 'awal';
        error.value = 'Kamera tidak tersedia di perangkat ini. Verifikasi identitas tidak bisa dilanjutkan.';
        return;
    }

    try {
        const hasil = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: props.facing },
                width: { ideal: 1280 },
                height: { ideal: 960 },
            },
            audio: false,
        });

        // Komponen ditutup/diulang saat izin masih menunggu
        if (id !== sesi) {
            hasil.getTracks().forEach((t) => t.stop());
            return;
        }

        stream = hasil;
        if (video.value) {
            video.value.srcObject = stream;
            await video.value.play().catch(() => {});
        }
        siap.value = true;
    } catch (e) {
        if (id !== sesi) return;

        hentikanKamera();
        mode.value = 'awal';

        const nama = e?.name ?? '';
        if (nama === 'NotAllowedError' || nama === 'SecurityError' || nama === 'PermissionDeniedError') {
            error.value = 'Izin kamera ditolak. Verifikasi identitas tidak bisa dilanjutkan tanpa kamera. Aktifkan izin kamera di pengaturan browser, lalu coba lagi.';
        } else if (nama === 'NotFoundError' || nama === 'DevicesNotFoundError') {
            error.value = 'Kamera tidak ditemukan di perangkat ini. Verifikasi identitas tidak bisa dilanjutkan.';
        } else {
            error.value = 'Kamera tidak bisa dibuka. Verifikasi identitas tidak bisa dilanjutkan. Periksa izin kamera lalu coba lagi.';
        }
    }
}

async function jepret() {
    const el = video.value;
    if (!el || !el.videoWidth || !el.videoHeight || memproses.value) return;

    memproses.value = true;
    error.value = '';

    try {
        const skala = Math.min(1, 1280 / Math.max(el.videoWidth, el.videoHeight));
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.round(el.videoWidth * skala);
        kanvas.height = Math.round(el.videoHeight * skala);

        const ctx = kanvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, kanvas.width, kanvas.height);
        ctx.drawImage(el, 0, 0, kanvas.width, kanvas.height);

        const blob = await new Promise((resolve) => kanvas.toBlob(resolve, 'image/jpeg', 0.85));
        if (!blob) {
            error.value = 'Foto gagal diambil. Coba lagi.';
            memproses.value = false;
            return;
        }

        let file = new File([blob], `verifikasi-${Date.now()}.jpg`, { type: 'image/jpeg' });

        // Kompres ulang bila masih di atas 1 MB
        for (const sisi of [1280, 1024, 800]) {
            if (file.size <= 1024 * 1024) break;
            try {
                file = await kompresFoto(file, sisi);
            } catch {
                break;
            }
        }

        if (file.size > 1024 * 1024) {
            error.value = 'Foto terlalu besar (maksimal 1 MB). Coba ambil ulang.';
            memproses.value = false;
            return;
        }

        hentikanKamera();
        lepasPratinjau();
        pratinjauUrl.value = URL.createObjectURL(file);
        mode.value = 'pratinjau';
        emit('update:modelValue', file);
    } finally {
        memproses.value = false;
    }
}

function ulangi() {
    lepasPratinjau();
    emit('update:modelValue', null);
    mulaiKamera();
}

function batalKamera() {
    hentikanKamera();
    mode.value = 'awal';
    error.value = '';
}

// Kalau induk mengosongkan nilainya dari luar, bersihkan pratinjau
watch(
    () => props.modelValue,
    (nilai) => {
        if (!nilai && mode.value === 'pratinjau') {
            lepasPratinjau();
            mode.value = 'awal';
        }
    },
);

onBeforeUnmount(() => {
    hentikanKamera();
    lepasPratinjau();
});
</script>

<template>
    <div class="rounded-2xl border border-gray-200 bg-white p-4">
        <div class="flex items-start justify-between gap-2">
            <div>
                <p class="text-sm font-bold text-uin-blue">{{ judul }}</p>
                <p v-if="petunjuk" class="mt-0.5 text-xs text-gray-500">{{ petunjuk }}</p>
            </div>
            <span v-if="modelValue" class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">Siap</span>
        </div>

        <!-- Pratinjau hasil jepretan -->
        <template v-if="modelValue && pratinjauUrl">
            <div class="mt-3 overflow-hidden rounded-xl bg-gray-100">
                <img :src="pratinjauUrl" :alt="`Pratinjau ${judul}`" class="aspect-[4/3] w-full object-contain" />
            </div>
            <button type="button" class="btn btn-light mt-3 w-full" :disabled="nonaktif" @click="ulangi">
                <Icon name="camera" class="h-4 w-4" /> Ulangi
            </button>
        </template>

        <!-- Kamera aktif -->
        <template v-else-if="mode === 'kamera'">
            <div class="relative mt-3 overflow-hidden rounded-xl bg-uin-blue-dark">
                <video
                    ref="video"
                    autoplay
                    playsinline
                    muted
                    class="aspect-[4/3] w-full object-cover"
                    :class="{ '-scale-x-100': facing === 'user' }"
                ></video>
                <span v-if="!siap" class="absolute inset-0 flex items-center justify-center text-sm font-semibold text-white">
                    Membuka kamera...
                </span>
            </div>
            <div class="mt-3 flex gap-2">
                <button type="button" class="btn btn-light flex-1" :disabled="memproses" @click="batalKamera">Batal</button>
                <button type="button" class="btn btn-primary flex-1" :disabled="!siap || memproses" @click="jepret">
                    <Icon name="camera" class="h-4 w-4" />
                    {{ memproses ? 'Memproses...' : 'Ambil foto' }}
                </button>
            </div>
        </template>

        <!-- Belum mulai / kamera gagal -->
        <template v-else>
            <div v-if="error" class="mt-3 rounded-xl bg-rose-50 p-3 text-sm font-medium text-rose-700">{{ error }}</div>
            <button type="button" class="btn btn-dark mt-3 w-full" :disabled="nonaktif" @click="mulaiKamera">
                <Icon name="camera" class="h-4 w-4" /> {{ error ? 'Coba lagi' : 'Nyalakan kamera' }}
            </button>
            <p class="mt-2 text-xs text-gray-500">Foto hanya bisa diambil langsung dari kamera, tidak dari galeri.</p>
        </template>

        <p v-if="!modelValue && !error" class="mt-2 text-xs text-gray-500">Belum ada foto.</p>
    </div>
</template>
