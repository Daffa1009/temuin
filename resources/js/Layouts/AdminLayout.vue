<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AdminMenu from '@/Components/AdminMenu.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashToast from '@/Components/FlashToast.vue';
import Icon from '@/Components/Icon.vue';
import Logo from '@/Components/Logo.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);

// Panel menu kiri untuk layar kecil
const buka = ref(false);

const tutup = () => {
    buka.value = false;
};

const jagaEsc = (e) => {
    if (e.key === 'Escape') {
        tutup();
    }
};

onMounted(() => {
    document.addEventListener('keydown', jagaEsc);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', jagaEsc);
    document.body.style.overflow = '';
});

// Cegah halaman di belakang ikut bergulir selama panel menu terbuka
watch(buka, (terbuka) => {
    document.body.style.overflow = terbuka ? 'hidden' : '';
});

// Tutup otomatis saat pindah halaman
watch(
    () => page.url,
    () => {
        tutup();
    },
);
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <FlashToast />

        <!-- Navbar atas admin: logo, Beranda, dan menu akun -->
        <header class="no-print sticky top-0 z-30 border-b border-white/10 bg-uin-blue">
            <div class="flex h-14 items-center justify-between gap-2 px-2 sm:px-4 md:h-16 md:px-6">
                <div class="flex min-w-0 items-center gap-1 sm:gap-2">
                    <button
                        type="button"
                        class="-ml-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-gray-200 transition hover:bg-white/10 md:hidden"
                        aria-label="Buka menu admin"
                        :aria-expanded="buka"
                        @click="buka = true"
                    >
                        <Icon name="menu" class="h-6 w-6" />
                    </button>

                    <Link :href="route('home')" class="shrink-0">
                        <Logo />
                    </Link>

                    <Link
                        :href="route('home')"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2 py-2 text-sm font-semibold text-gray-300 transition hover:bg-white/5 hover:text-white"
                    >
                        <Icon name="home" class="hidden h-4 w-4 sm:block" />
                        Beranda
                    </Link>
                </div>

                <div class="shrink-0">
                    <Dropdown v-if="user" width="56">
                        <template #trigger>
                            <button
                                type="button"
                                class="flex items-center gap-1.5 rounded-xl px-1.5 py-1.5 text-sm font-semibold text-white transition hover:bg-white/10 sm:gap-2 sm:px-2"
                                aria-label="Menu akun"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-uin-gold text-sm font-extrabold text-uin-blue">
                                    {{ user.name.charAt(0).toUpperCase() }}
                                </span>
                                <span class="hidden max-w-32 truncate sm:inline">{{ user.name }}</span>
                                <Icon name="chevron" class="h-4 w-4 shrink-0 text-gray-400" />
                            </button>
                        </template>
                        <template #content>
                            <div class="border-b border-gray-100 px-4 py-2.5">
                                <p class="truncate text-sm font-bold text-uin-blue">{{ user.name }}</p>
                                <p class="truncate text-xs text-gray-500">{{ user.email }}</p>
                            </div>
                            <DropdownLink :href="route('profile.edit')">Profil</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">Keluar</DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </div>
        </header>

        <!-- Sidebar kiri (desktop) -->
        <aside
            class="no-print fixed bottom-0 left-0 top-16 z-20 hidden w-64 flex-col border-r border-white/10 bg-uin-blue md:flex"
            aria-label="Menu admin"
        >
            <div class="min-h-0 flex-1 overflow-y-auto">
                <AdminMenu />
            </div>
        </aside>

        <!-- Latar gelap transparan di belakang panel menu (mobile) -->
        <div
            v-if="buka"
            class="no-print fixed inset-0 z-40 bg-uin-blue-dark/60 md:hidden"
            aria-hidden="true"
            @click="tutup"
        ></div>

        <!-- Panel menu dari kiri (mobile) -->
        <Transition
            enter-active-class="transition-transform duration-200 ease-out"
            enter-from-class="-translate-x-full"
            enter-to-class="translate-x-0"
            leave-active-class="transition-transform duration-150 ease-in"
            leave-from-class="translate-x-0"
            leave-to-class="-translate-x-full"
        >
            <aside
                v-if="buka"
                class="no-print fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-uin-blue shadow-2xl md:hidden"
                aria-label="Menu admin"
            >
                <div class="flex h-14 shrink-0 items-center justify-between border-b border-white/10 px-4">
                    <Link :href="route('home')" @click="tutup"><Logo /></Link>
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-gray-300 transition hover:bg-white/10 hover:text-white"
                        aria-label="Tutup menu admin"
                        @click="tutup"
                    >
                        <Icon name="x" class="h-6 w-6" />
                    </button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto">
                    <AdminMenu @pilih="tutup" />
                </div>
            </aside>
        </Transition>

        <main class="min-w-0 pb-14 md:pl-64">
            <slot />
        </main>
    </div>
</template>
