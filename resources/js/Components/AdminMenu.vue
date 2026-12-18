<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';

defineEmits(['pilih']);

const page = usePage();
const path = computed(() => page.url.split('?')[0]);
const masalahBaru = computed(() => page.props.masalah_baru || 0);

// Menu admin dikelompokkan agar mudah dipindai
const grup = [
    {
        judul: 'Ringkasan',
        menu: [{ nama: 'Statistik', alamat: '/admin/statistik', rute: 'admin.statistik', ikon: 'chart' }],
    },
    {
        judul: 'Data',
        menu: [
            { nama: 'Kelola Laporan', alamat: '/admin/laporan', rute: 'admin.laporan', ikon: 'inbox' },
            { nama: 'Kelola Klaim', alamat: '/admin/klaim', rute: 'admin.klaim', ikon: 'tag' },
            { nama: 'Kelola Pengguna', alamat: '/admin/pengguna', rute: 'admin.pengguna', ikon: 'user' },
            { nama: 'Arsip', alamat: '/admin/arsip', rute: 'admin.arsip', ikon: 'clock' },
        ],
    },
    {
        judul: 'Keamanan',
        menu: [
            { nama: 'Verifikasi Identitas', alamat: '/admin/verifikasi', rute: 'admin.verifikasi', ikon: 'camera' },
            { nama: 'Laporan Masalah', alamat: '/admin/masalah', rute: 'admin.masalah', ikon: 'shield', badge: true },
            { nama: 'Log Akses', alamat: '/admin/log-akses', rute: 'admin.log', ikon: 'lock' },
        ],
    },
];

// Halaman detail (mis. /admin/verifikasi/12) tetap menandai menu induknya
const aktif = (alamat) => path.value === alamat || path.value.startsWith(`${alamat}/`);
</script>

<template>
    <nav class="flex-1 space-y-5 px-3 py-4" aria-label="Navigasi panel admin">
        <div v-for="g in grup" :key="g.judul">
            <p class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                {{ g.judul }}
            </p>
            <div class="space-y-1">
                <Link
                    v-for="m in g.menu"
                    :key="m.rute"
                    :href="route(m.rute)"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition"
                    :class="
                        aktif(m.alamat)
                            ? 'bg-uin-gold text-uin-blue'
                            : 'text-gray-300 hover:bg-white/5 hover:text-white'
                    "
                    :aria-current="aktif(m.alamat) ? 'page' : undefined"
                    @click="$emit('pilih')"
                >
                    <Icon
                        :name="m.ikon"
                        class="h-5 w-5"
                        :class="aktif(m.alamat) ? 'text-uin-blue' : 'text-gray-400'"
                    />
                    <span class="min-w-0 flex-1 truncate">{{ m.nama }}</span>
                    <span
                        v-if="m.badge && masalahBaru > 0"
                        class="inline-flex min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-bold leading-none"
                        :class="aktif(m.alamat) ? 'bg-uin-blue-dark text-uin-gold' : 'bg-rose-500 text-white'"
                    >{{ masalahBaru }}</span>
                </Link>
            </div>
        </div>
    </nav>
</template>
