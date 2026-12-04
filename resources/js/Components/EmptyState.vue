<script setup>
import Icon from '@/Components/Icon.vue';

defineProps({
    judul: { type: String, required: true },
    pesan: { type: String, default: '' },
    ikon: { type: String, default: 'search' },
});
</script>

<template>
    <div class="flex flex-col items-center rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-500">
            <Icon :name="ikon" class="h-7 w-7" />
        </span>
        <h3 class="mt-4 text-base font-bold text-gray-800">{{ judul }}</h3>
        <p v-if="pesan" class="mt-1 max-w-sm text-sm text-gray-500">{{ pesan }}</p>
        <div class="mt-5"><slot /></div>
    </div>
</template>
