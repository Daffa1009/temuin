<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ItemForm from '@/Components/ItemForm.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    item: Object,
    kategori: Array,
    lokasi: Array,
});

const form = useForm({
    jenis: props.item.jenis,
    nama: props.item.nama,
    kategori: props.item.kategori,
    lokasi: props.item.lokasi,
    latitude: props.item.latitude ?? null,
    longitude: props.item.longitude ?? null,
    tanggal_kejadian: props.item.tanggal_kejadian,
    deskripsi: props.item.deskripsi,
    foto: [],
    hapus_foto: [],
    pertanyaan_verifikasi: props.item.pertanyaan_verifikasi ?? '',
    jawaban_verifikasi: props.item.jawaban_verifikasi ?? '',
});

// Kirim lewat POST + _method: 'put' karena PHP tidak membaca file dari PUT asli
const kirim = () =>
    form
        .transform((data) => ({ ...data, _method: 'put' }))
        .post(route('items.update', props.item.id), { forceFormData: true });
</script>

<template>
    <Head title="Edit Laporan" />

    <AppLayout>
        <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6 md:py-10">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-extrabold text-uin-blue">Edit laporan</h1>
                <StatusBadge :tipe="item.jenis" />
            </div>

            <div class="card mt-6">
                <ItemForm :form="form" :kategori="kategori" :lokasi="lokasi" mode="edit" :foto-lama="item.foto_urls ?? []" tombol="Simpan perubahan" @kirim="kirim">
                    <template #batal>
                        <Link :href="route('items.show', item.id)" class="btn btn-light">Batal</Link>
                    </template>
                </ItemForm>
            </div>
        </div>
    </AppLayout>
</template>
