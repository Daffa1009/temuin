<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashToast from '@/Components/FlashToast.vue';
import Icon from '@/Components/Icon.vue';
import Logo from '@/Components/Logo.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => user.value?.role === 'admin');
const klaimMasuk = computed(() => page.props.klaim_masuk || 0);
const path = computed(() => page.url.split('?')[0]);

// Menu aktif ditandai dari alamat halaman saat ini
const aktif = (alamat) => (alamat === '/' ? path.value === '/' : path.value.startsWith(alamat));

const menu = [
    { nama: 'Beranda', alamat: '/', rute: 'home' },
    { nama: 'Laporan Saya', alamat: '/laporan-saya', rute: 'laporan.saya' },
    { nama: 'Klaim Masuk', alamat: '/klaim-masuk', rute: 'claims.masuk', badge: true },
    { nama: 'Klaim Saya', alamat: '/klaim-saya', rute: 'claims.saya' },
];
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <FlashToast />

        <!-- Navbar desktop -->
        <header class="sticky top-0 z-30 hidden bg-uin-blue md:block">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4">
                <div class="flex min-w-0 items-center gap-3">
                    <Link :href="route('home')" class="shrink-0"><Logo /></Link>
                    <nav class="flex items-center gap-0.5 overflow-x-auto">
                        <Link
                            v-for="m in menu"
                            :key="m.rute"
                            :href="route(m.rute)"
                            class="relative shrink-0 rounded-lg px-2 py-2 text-sm font-semibold transition"
                            :class="
                                aktif(m.alamat) ? 'bg-white/10 text-white' : 'text-gray-300 hover:bg-white/5 hover:text-white'
                            "
                        >
                            {{ m.nama }}
                            <span
                                v-if="m.badge && klaimMasuk > 0"
                                class="ml-1.5 inline-flex min-w-5 items-center justify-center rounded-full bg-uin-gold px-1.5 py-0.5 text-xs font-bold leading-none text-uin-blue"
                            >{{ klaimMasuk }}</span>
                        </Link>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <Link :href="route('items.create')" class="btn btn-primary">
                        <Icon name="plus" class="h-4 w-4" /> Lapor Barang
                    </Link>

                    <Dropdown v-if="user" width="56">
                        <template #trigger>
                            <button type="button" class="flex items-center gap-2 rounded-xl px-2 py-1.5 text-sm font-semibold text-white hover:bg-white/10">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-uin-gold text-sm font-extrabold text-uin-blue">
                                    {{ user.name.charAt(0).toUpperCase() }}
                                </span>
                                <span class="max-w-32 truncate">{{ user.name }}</span>
                                <Icon name="chevron" class="h-4 w-4 text-gray-400" />
                            </button>
                        </template>
                        <template #content>
                            <DropdownLink v-if="isAdmin" :href="route('admin.statistik')">Panel Admin</DropdownLink>
                            <DropdownLink :href="route('profile.edit')">Profil</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">Keluar</DropdownLink>
                        </template>
                    </Dropdown>
                    <template v-else>
                        <Link :href="route('login')" class="rounded-lg px-3 py-2 text-sm font-semibold text-gray-200 hover:text-white">Masuk</Link>
                        <Link :href="route('register')" class="btn btn-light !py-2">Daftar</Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- Top bar mobile -->
        <header class="sticky top-0 z-30 flex h-14 items-center justify-between bg-uin-blue px-4 md:hidden">
            <Link :href="route('home')"><Logo /></Link>

            <Dropdown v-if="user" width="56">
                <template #trigger>
                    <button type="button" class="flex items-center gap-1.5 rounded-xl py-1 pl-1 pr-2 text-white" aria-label="Menu akun">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-uin-gold text-sm font-extrabold text-uin-blue">
                            {{ user.name.charAt(0).toUpperCase() }}
                        </span>
                        <Icon name="chevron" class="h-4 w-4 text-gray-400" />
                    </button>
                </template>
                <template #content>
                    <div class="border-b border-gray-100 px-4 py-2.5">
                        <p class="truncate text-sm font-bold text-uin-blue">{{ user.name }}</p>
                        <p class="truncate text-xs text-gray-500">{{ user.email }}</p>
                    </div>
                    <DropdownLink :href="route('laporan.saya')">Laporan Saya</DropdownLink>
                    <DropdownLink :href="route('claims.masuk')">Klaim Masuk</DropdownLink>
                    <DropdownLink :href="route('claims.saya')">Klaim Saya</DropdownLink>
                    <DropdownLink v-if="isAdmin" :href="route('admin.statistik')">Panel Admin</DropdownLink>
                    <DropdownLink :href="route('profile.edit')">Profil</DropdownLink>
                    <DropdownLink :href="route('logout')" method="post" as="button">Keluar</DropdownLink>
                </template>
            </Dropdown>
            <div v-else class="flex items-center gap-2">
                <Link :href="route('login')" class="px-2 py-1.5 text-sm font-semibold text-gray-200">Masuk</Link>
                <Link :href="route('register')" class="btn btn-primary !px-3 !py-1.5">Daftar</Link>
            </div>
        </header>

        <main class="pb-28 md:pb-14">
            <slot />
        </main>

        <footer class="hidden border-t border-gray-200 py-6 text-center text-xs text-gray-500 md:block">
            <span class="text-uin-blue">Tem<span class="text-uin-gold">UIN</span></span> · UIN Mahmud Yunus Batusangkar
        </footer>

        <!-- Navigasi bawah (mobile) -->
        <nav
            class="fixed inset-x-0 bottom-0 z-30 grid h-16 grid-cols-4 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden"
            aria-label="Navigasi utama"
        >
            <Link :href="route('home')" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold" :class="aktif('/') ? 'text-uin-blue' : 'text-gray-400'">
                <Icon name="home" class="h-6 w-6" /> Beranda
            </Link>
            <Link :href="route('items.create')" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold text-uin-blue">
                <span class="-mt-5 flex h-12 w-12 items-center justify-center rounded-full bg-uin-gold shadow-lg ring-4 ring-gray-100">
                    <Icon name="plus" class="h-6 w-6" />
                </span>
                <span class="-mt-0.5">Lapor</span>
            </Link>
            <Link :href="route('claims.masuk')" class="relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold" :class="aktif('/klaim') ? 'text-uin-blue' : 'text-gray-400'">
                <span class="relative">
                    <Icon name="inbox" class="h-6 w-6" />
                    <span
                        v-if="klaimMasuk > 0"
                        class="absolute -right-2.5 -top-1.5 flex min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 py-0.5 text-[10px] font-bold leading-none text-white"
                    >{{ klaimMasuk }}</span>
                </span>
                Klaim
            </Link>
            <Link :href="route('laporan.saya')" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold" :class="aktif('/laporan-saya') ? 'text-uin-blue' : 'text-gray-400'">
                <Icon name="user" class="h-6 w-6" /> Saya
            </Link>
        </nav>
    </div>
</template>
