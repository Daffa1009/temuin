<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm, usePage } from '@inertiajs/vue3';

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
    no_whatsapp: user.no_whatsapp,
});
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-bold text-gray-800">Informasi profil</h2>
            <p class="mt-1 text-sm text-gray-600">Nomor WhatsApp dipakai untuk tautan chat setelah klaim disetujui.</p>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))" class="mt-6 space-y-5">
            <div>
                <InputLabel for="name" value="Nama" />
                <TextInput id="name" type="text" v-model="form.name" required autocomplete="name" />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" v-model="form.email" required autocomplete="username" />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="no_whatsapp" value="Nomor WhatsApp" />
                <TextInput id="no_whatsapp" type="tel" inputmode="tel" v-model="form.no_whatsapp" required autocomplete="tel" />
                <InputError class="mt-2" :message="form.errors.no_whatsapp" />
            </div>

            <PrimaryButton :disabled="form.processing">Simpan</PrimaryButton>
        </form>
    </section>
</template>
