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
const masalahBaru = computed(() => page.props.masalah_baru || 0);
const path = computed(() => page.url.split('?')[0]);

// Menu aktif ditandai dari alamat halaman saat ini
const aktif = (alamat) => (alamat === '/' ? path.value === '/' : path.value.startsWith(alamat));

const menu = computed(() =>
    isAdmin.value
        ? [
              { nama: 'Beranda', alamat: '/', rute: 'home' },
              { nama: 'Statistik', alamat: '/admin/statistik', rute: 'admin.statistik' },
              { nama: 'Kelola Laporan', alamat: '/admin/laporan', rute: 'admin.laporan' },
              { nama: 'Kelola Klaim', alamat: '/admin/klaim', rute: 'admin.klaim' },
              { nama: 'Arsip', alamat: '/admin/arsip', rute: 'admin.arsip' },
              { nama: 'Laporan Masalah', alamat: '/admin/masalah', rute: 'admin.masalah', badge: 'masalah' },
              { nama: 'Verifikasi Identitas', alamat: '/admin/verifikasi', rute: 'admin.verifikasi' },
              { nama: 'Log Akses', alamat: '/admin/log-akses', rute: 'admin.log' },
              { nama: 'Kelola Pengguna', alamat: '/admin/pengguna', rute: 'admin.pengguna' },
          ]
        : [
              { nama: 'Beranda', alamat: '/', rute: 'home' },
              { nama: 'Laporan Saya', alamat: '/laporan-saya', rute: 'laporan.saya' },
              { nama: 'Klaim Masuk', alamat: '/klaim-masuk', rute: 'claims.masuk', badge: 'klaim' },
              { nama: 'Klaim Saya', alamat: '/klaim-saya', rute: 'claims.saya' },
          ],
);
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <FlashToast />

        <!-- Navbar desktop -->
        <header class="sticky top-0 z-30 hidden bg-gray-800 md:block">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4">
                <div class="flex min-w-0 items-center gap-3">
                    <Link :href="route('home')" class="shrink-0"><Logo /></Link>
                    <nav class="flex items-center gap-0.5 overflow-x-auto">
                        <Link
                            v-for="m in menu"
                            :key="m.rute"
                            :href="route(m.rute)"
                            class="relative shrink-0 rounded-lg px-2 py-2 font-semibold transition"
                            :class="[
                                isAdmin ? 'text-[12px]' : 'text-sm',
                                aktif(m.alamat) ? 'bg-white/10 text-white' : 'text-gray-300 hover:bg-white/5 hover:text-white',
                            ]"
                        >
                            {{ m.nama }}
                            <span
                                v-if="m.badge === 'klaim' && klaimMasuk > 0"
                                class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-lime-400 px-1.5 py-0.5 text-xs font-bold leading-none text-gray-900"
                            >{{ klaimMasuk }}</span>
                            <span
                                v-if="m.badge === 'masalah' && masalahBaru > 0"
                                class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-xs font-bold leading-none text-white"
                            >{{ masalahBaru }}</span>
                        </Link>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <Link v-if="!isAdmin" :href="route('items.create')" class="btn btn-primary">
                        <Icon name="plus" class="h-4 w-4" /> Lapor Barang
                    </Link>

                    <Dropdown v-if="user" width="56">
                        <template #trigger>
                            <button type="button" class="flex items-center gap-2 rounded-xl px-2 py-1.5 text-sm font-semibold text-white hover:bg-white/10">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-lime-400 text-sm font-extrabold text-gray-900">
                                    {{ user.name.charAt(0).toUpperCase() }}
                                </span>
                                <span class="max-w-32 truncate">{{ user.name }}</span>
                                <Icon name="chevron" class="h-4 w-4 text-gray-400" />
                            </button>
                        </template>
                        <template #content>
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
        <header class="sticky top-0 z-30 flex h-14 items-center justify-between bg-gray-800 px-4 md:hidden">
            <Link :href="route('home')"><Logo /></Link>

            <Dropdown v-if="user" width="56">
                <template #trigger>
                    <button type="button" class="flex items-center gap-1.5 rounded-xl py-1 pl-1 pr-2 text-white" aria-label="Menu akun">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-lime-400 text-sm font-extrabold text-gray-900">
                            {{ user.name.charAt(0).toUpperCase() }}
                        </span>
                        <Icon name="chevron" class="h-4 w-4 text-gray-400" />
                    </button>
                </template>
                <template #content>
                    <div class="border-b border-gray-100 px-4 py-2.5">
                        <p class="truncate text-sm font-bold text-gray-800">{{ user.name }}</p>
                        <p class="truncate text-xs text-gray-500">{{ user.email }}</p>
                    </div>
                    <template v-if="isAdmin">
                        <DropdownLink :href="route('admin.statistik')">Statistik</DropdownLink>
                        <DropdownLink :href="route('admin.laporan')">Kelola Laporan</DropdownLink>
                        <DropdownLink :href="route('admin.klaim')">Kelola Klaim</DropdownLink>
                        <DropdownLink :href="route('admin.arsip')">Arsip</DropdownLink>
                        <DropdownLink :href="route('admin.masalah')">
                            Laporan Masalah
                            <span v-if="masalahBaru > 0" class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-xs font-bold leading-none text-white">{{ masalahBaru }}</span>
                        </DropdownLink>
                        <DropdownLink :href="route('admin.verifikasi')">Verifikasi Identitas</DropdownLink>
                        <DropdownLink :href="route('admin.log')">Log Akses</DropdownLink>
                        <DropdownLink :href="route('admin.pengguna')">Kelola Pengguna</DropdownLink>
                    </template>
                    <template v-else>
                        <DropdownLink :href="route('laporan.saya')">Laporan Saya</DropdownLink>
                        <DropdownLink :href="route('claims.masuk')">Klaim Masuk</DropdownLink>
                        <DropdownLink :href="route('claims.saya')">Klaim Saya</DropdownLink>
                    </template>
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
            Temu.In · Pencarian dan pelaporan barang hilang dan temuan di lingkungan kampus
        </footer>

        <!-- Navigasi bawah (mobile) -->
        <nav
            class="fixed inset-x-0 bottom-0 z-30 grid h-16 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden"
            :class="isAdmin ? 'grid-cols-5' : 'grid-cols-4'"
            aria-label="Navigasi utama"
        >
            <template v-if="isAdmin">
                <Link :href="route('home')" class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold" :class="aktif('/') ? 'text-gray-900' : 'text-gray-400'">
                    <Icon name="home" class="h-6 w-6" /> Beranda
                </Link>
                <Link :href="route('admin.statistik')" class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold" :class="aktif('/admin/statistik') ? 'text-gray-900' : 'text-gray-400'">
                    <Icon name="chart" class="h-6 w-6" /> Statistik
                </Link>
                <Link :href="route('admin.laporan')" class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold" :class="aktif('/admin/laporan') ? 'text-gray-900' : 'text-gray-400'">
                    <Icon name="inbox" class="h-6 w-6" /> Laporan
                </Link>
                <Link :href="route('admin.masalah')" class="relative flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold" :class="aktif('/admin/masalah') ? 'text-gray-900' : 'text-gray-400'">
                    <span class="relative">
                        <Icon name="shield" class="h-6 w-6" />
                        <span v-if="masalahBaru > 0" class="absolute -right-2.5 -top-1.5 flex min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 py-0.5 text-[10px] font-bold leading-none text-white">{{ masalahBaru }}</span>
                    </span>
                    Masalah
                </Link>
                <Link :href="route('admin.pengguna')" class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold" :class="aktif('/admin/pengguna') ? 'text-gray-900' : 'text-gray-400'">
                    <Icon name="user" class="h-6 w-6" /> Pengguna
                </Link>
            </template>

            <template v-else>
                <Link :href="route('home')" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold" :class="aktif('/') ? 'text-gray-900' : 'text-gray-400'">
                    <Icon name="home" class="h-6 w-6" /> Beranda
                </Link>
                <Link :href="route('items.create')" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold text-gray-900">
                    <span class="-mt-5 flex h-12 w-12 items-center justify-center rounded-full bg-lime-400 shadow-lg ring-4 ring-gray-100">
                        <Icon name="plus" class="h-6 w-6" />
                    </span>
                    <span class="-mt-0.5">Lapor</span>
                </Link>
                <Link :href="route('claims.masuk')" class="relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold" :class="aktif('/klaim') ? 'text-gray-900' : 'text-gray-400'">
                    <span class="relative">
                        <Icon name="inbox" class="h-6 w-6" />
                        <span
                            v-if="klaimMasuk > 0"
                            class="absolute -right-2.5 -top-1.5 flex min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 py-0.5 text-[10px] font-bold leading-none text-white"
                        >{{ klaimMasuk }}</span>
                    </span>
                    Klaim
                </Link>
                <Link :href="route('laporan.saya')" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold" :class="aktif('/laporan-saya') ? 'text-gray-900' : 'text-gray-400'">
                    <Icon name="user" class="h-6 w-6" /> Saya
                </Link>
            </template>
        </nav>
    </div>
</template>
