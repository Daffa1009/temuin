<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Profil" />

    <AppLayout>
        <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
            <h1 class="text-2xl font-extrabold text-gray-800">Profil</h1>

            <div class="card">
                <UpdateProfileInformationForm class="max-w-xl" />
            </div>

            <div class="card">
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <div class="card">
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AppLayout>
</template>
