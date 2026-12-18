<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ItemForm from '@/Components/ItemForm.vue';

const props = defineProps({
    jenis_awal: String,
    kategori: Array,
    lokasi: Array,
});

const form = useForm({
    jenis: props.jenis_awal,
    nama: '',
    kategori: '',
    lokasi: '',
    latitude: null,
    longitude: null,
    tanggal_kejadian: '',
    deskripsi: '',
    foto: [],
    hapus_foto: [],
    pertanyaan_verifikasi: '',
    jawaban_verifikasi: '',
});

// File dikirim sebagai multipart/form-data
const kirim = () => form.post(route('items.store'), { forceFormData: true });
</script>

<template>
    <Head title="Buat Laporan" />

    <AppLayout>
        <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6 md:py-10">
            <h1 class="text-2xl font-extrabold text-uin-blue">Buat laporan</h1>
            <p class="mt-1 text-sm text-gray-500">Isi sejelas mungkin supaya mudah dicocokkan.</p>

            <div class="card mt-6">
                <ItemForm :form="form" :kategori="kategori" :lokasi="lokasi" tombol="Kirim laporan" @kirim="kirim">
                    <template #batal>
                        <Link :href="route('home')" class="btn btn-light">Batal</Link>
                    </template>
                </ItemForm>
            </div>
        </div>
    </AppLayout>
</template>
