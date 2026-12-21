<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    no_whatsapp: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout judul="Buat akun" subjudul="Gratis. Nomor WhatsApp dipakai agar penemu dan pemilik bisa saling menghubungi.">
        <Head title="Daftar" />

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="name" value="Nama" />
                <TextInput id="name" type="text" v-model="form.name" required autofocus autocomplete="name" />
                <p class="mt-1 text-xs text-gray-500">Gunakan nama sesuai KTM agar mudah dikenali saat serah terima.</p>
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" v-model="form.email" required autocomplete="username" />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="no_whatsapp" value="Nomor WhatsApp aktif" />
                <TextInput id="no_whatsapp" type="tel" inputmode="tel" placeholder="08123456789" v-model="form.no_whatsapp" required autocomplete="tel" />
                <p class="mt-1 text-xs text-gray-500">Contoh: 08123456789. Hanya dibuka ke pengguna yang berkepentingan.</p>
                <InputError class="mt-1" :message="form.errors.no_whatsapp" />
            </div>

            <div>
                <InputLabel for="password" value="Kata sandi" />
                <TextInput id="password" type="password" v-model="form.password" required autocomplete="new-password" />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" value="Ulangi kata sandi" />
                <TextInput id="password_confirmation" type="password" v-model="form.password_confirmation" required autocomplete="new-password" />
                <InputError class="mt-2" :message="form.errors.password_confirmation" />
            </div>

            <PrimaryButton class="w-full" :disabled="form.processing">Daftar</PrimaryButton>
        </form>

        <template #bawah>
            <p class="mt-6 text-center text-sm text-gray-600">
                Sudah punya akun?
                <Link :href="route('login')" class="font-bold text-uin-blue underline decoration-uin-gold decoration-2 underline-offset-4">Masuk</Link>
            </p>
        </template>
    </GuestLayout>
</template>
