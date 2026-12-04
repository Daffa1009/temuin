<script setup>
import Icon from '@/Components/Icon.vue';

// terang=true : tulisan putih (di atas charcoal); false : tulisan charcoal (di atas putih)
defineProps({ terang: { type: Boolean, default: true } });
</script>

<template>
    <span class="inline-flex items-center gap-2 text-lg font-extrabold tracking-tight">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-lime-400 text-gray-900">
            <Icon name="search" class="h-4 w-4" />
        </span>
        <span :class="terang ? 'text-white' : 'text-gray-800'">Temu<span :class="terang ? 'text-lime-400' : 'text-gray-500'">.In</span></span>
    </span>
</template>
