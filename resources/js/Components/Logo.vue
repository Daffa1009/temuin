<script setup>
// terang=true : tulisan putih (di atas biru UIN); false : tulisan biru UIN (di atas putih)
// besar=true dipakai di panel merek halaman login/registrasi.
defineProps({
    terang: { type: Boolean, default: true },
    besar: { type: Boolean, default: false },
});
</script>

<template>
    <span class="inline-flex items-center gap-2 font-extrabold tracking-tight">
        <img
            src="/images/logo-uin-badge.png"
            alt=""
            aria-hidden="true"
            class="shrink-0 object-contain"
            :class="besar ? 'h-14 w-auto lg:h-16' : 'h-8 w-auto sm:h-9'"
        />
        <span :class="[terang ? 'text-white' : 'text-uin-blue', besar ? 'text-xl lg:text-2xl' : 'text-lg']">
            Tem<span class="text-uin-gold">UIN</span>
        </span>
    </span>
</template>
