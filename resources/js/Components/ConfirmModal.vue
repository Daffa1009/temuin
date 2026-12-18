<script setup>
defineProps({
    show: { type: Boolean, default: false },
    judul: { type: String, default: 'Yakin?' },
    pesan: { type: String, default: '' },
    tombol: { type: String, default: 'Ya, lanjutkan' },
    bahaya: { type: Boolean, default: false },
    memproses: { type: Boolean, default: false },
    nonaktif: { type: Boolean, default: false },
});
defineEmits(['ya', 'batal']);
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
                @click.self="$emit('batal')"
                @keydown.esc="$emit('batal')"
            >
                <div role="dialog" aria-modal="true" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-bold text-uin-blue">{{ judul }}</h3>
                    <p v-if="pesan" class="mt-2 text-sm leading-relaxed text-gray-600">{{ pesan }}</p>
                    <slot />
                    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" class="btn btn-light" @click="$emit('batal')">Batal</button>
                        <button
                            type="button"
                            class="btn"
                            :class="bahaya ? 'btn-danger' : 'btn-primary'"
                            :disabled="memproses || nonaktif"
                            @click="$emit('ya')"
                        >
                            {{ tombol }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
