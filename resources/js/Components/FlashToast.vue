<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';

const page = usePage();
const tampil = ref(false);
const pesan = ref('');
const galat = ref(false);
let timer = null;

// Setiap perpindahan halaman membawa objek flash baru; kalau ada isinya, tampilkan 4 detik
watch(
    () => page.props.flash,
    (flash) => {
        const isi = flash?.success || flash?.error;
        if (!isi) return;
        pesan.value = isi;
        galat.value = !!flash.error;
        tampil.value = true;
        clearTimeout(timer);
        timer = setTimeout(() => (tampil.value = false), 4000);
    },
    { immediate: true },
);
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 top-16 z-50 flex justify-center px-4 md:top-20 md:justify-end md:px-8">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="-translate-y-3 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="tampil"
                role="status"
                class="pointer-events-auto flex max-w-md items-start gap-3 rounded-2xl px-4 py-3 text-sm font-medium shadow-lg"
                :class="galat ? 'bg-rose-600 text-white' : 'bg-gray-800 text-white'"
            >
                <span
                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full"
                    :class="galat ? 'bg-white text-rose-600' : 'bg-lime-400 text-gray-900'"
                >
                    <Icon :name="galat ? 'x' : 'check'" class="h-3 w-3" />
                </span>
                <span>{{ pesan }}</span>
                <button type="button" class="ml-1 opacity-70 hover:opacity-100" aria-label="Tutup" @click="tampil = false">
                    <Icon name="x" class="h-4 w-4" />
                </button>
            </div>
        </Transition>
    </div>
</template>
