<script setup>
import Icon from '@/Components/Icon.vue';

// terang=true : tulisan putih (di atas biru UIN); false : tulisan biru UIN (di atas putih)
defineProps({ terang: { type: Boolean, default: true } });
</script>

<template>
    <span class="inline-flex items-center gap-2 text-lg font-extrabold tracking-tight">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-uin-gold text-uin-blue">
            <Icon name="search" class="h-4 w-4" />
        </span>
        <span :class="terang ? 'text-white' : 'text-uin-blue'">Tem<span :class="terang ? 'text-uin-gold' : 'text-uin-gold-ink'">UIN</span></span>
    </span>
</template>
