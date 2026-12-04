<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: { type: String },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout judul="Masuk ke Temu.In" subjudul="Masuk untuk melapor dan mengklaim barang.">
        <Head title="Masuk" />

        <div v-if="status" class="mb-4 text-sm font-medium text-green-700">{{ status }}</div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" class="mt-1" v-model="form.email" required autofocus autocomplete="username" />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Kata sandi" />
                <TextInput id="password" type="password" class="mt-1" v-model="form.password" required autocomplete="current-password" />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <label class="flex items-center gap-2">
                <Checkbox name="remember" v-model:checked="form.remember" />
                <span class="text-sm text-gray-600">Ingat saya</span>
            </label>

            <PrimaryButton class="w-full" :disabled="form.processing">Masuk</PrimaryButton>
        </form>

        <template #bawah>
            <p class="mt-6 text-center text-sm text-gray-600">
                Belum punya akun?
                <Link :href="route('register')" class="font-bold text-gray-900 underline decoration-lime-400 decoration-2 underline-offset-4">Daftar sekarang</Link>
            </p>
        </template>
    </GuestLayout>
</template>
