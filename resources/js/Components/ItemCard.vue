<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({ item: { type: Object, required: true } });
</script>

<template>
    <Link
        :href="route('items.show', item.id)"
        class="group flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-900/5 transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-400"
    >
        <div class="relative aspect-square w-full bg-gray-100">
            <img
                v-if="item.foto_url"
                :src="item.foto_url"
                :alt="item.nama"
                loading="lazy"
                class="h-full w-full object-cover"
            />
            <div v-else class="flex h-full w-full flex-col items-center justify-center gap-1 text-gray-400">
                <Icon name="photo" class="h-9 w-9" />
                <span class="text-xs font-medium">Tanpa foto</span>
            </div>
            <StatusBadge :tipe="item.jenis" class="absolute left-2.5 top-2.5 shadow-sm" />
            <StatusBadge
                v-if="item.status === 'diproses' || item.status === 'selesai'"
                :tipe="item.status"
                class="absolute right-2.5 top-2.5 shadow-sm"
            />
            <span
                v-if="item.foto_urls?.length > 1"
                class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 rounded-full bg-black/60 px-2 py-1 text-xs font-semibold text-white"
            >
                <Icon name="photo" class="h-3.5 w-3.5" /> {{ item.foto_urls.length }}
            </span>
        </div>

        <div class="flex flex-1 flex-col gap-1.5 p-3 sm:p-4">
            <h3 class="line-clamp-1 text-sm font-bold text-gray-800 sm:text-base">{{ item.nama }}</h3>
            <p class="flex items-center gap-1.5 text-xs text-gray-500 sm:text-sm">
                <Icon name="pin" class="h-4 w-4" />
                <span class="line-clamp-1">{{ item.lokasi }}</span>
            </p>
            <p class="mt-auto flex items-center justify-between gap-2 pt-1 text-xs text-gray-400">
                <span class="min-w-0 truncate">{{ item.kategori }}</span>
                <span class="shrink-0">{{ item.waktu }}</span>
            </p>
        </div>
    </Link>
</template>
