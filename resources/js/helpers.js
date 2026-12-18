// Fungsi kecil yang dipakai di banyak halaman

/** "2026-12-02" -> "2 Desember 2026" */
export function tanggalIndo(teks) {
    if (!teks) return '';
    return new Date(`${teks}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

/** Waktu lengkap dari timestamp ISO: "17 Des 2026, 14.05" */
export function waktuIndo(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

/** Tanggal hari ini (zona waktu perangkat) dalam format YYYY-MM-DD, untuk atribut max pada input date. */
export function hariIni() {
    const d = new Date();
    const dua = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${dua(d.getMonth() + 1)}-${dua(d.getDate())}`;
}

/**
 * Mengecilkan foto dari kamera HP (sering 3-8 MB) sebelum diunggah,
 * supaya lolos batas 1 MB dan database/penyimpanan tetap ringan.
 * Hanya memakai canvas bawaan browser.
 */
export async function kompresFoto(file, sisiMaks = 1280) {
    if (!file.type.startsWith('image/')) return file;

    const gambar = await new Promise((resolve, reject) => {
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
            URL.revokeObjectURL(url);
            resolve(img);
        };
        img.onerror = reject;
        img.src = url;
    });

    const skala = Math.min(1, sisiMaks / Math.max(gambar.width, gambar.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(gambar.width * skala);
    canvas.height = Math.round(gambar.height * skala);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(gambar, 0, 0, canvas.width, canvas.height);

    // Turunkan kualitas bertahap sampai di bawah 900 KB
    let blob = null;
    for (const kualitas of [0.85, 0.75, 0.65, 0.5]) {
        blob = await new Promise((r) => canvas.toBlob(r, 'image/jpeg', kualitas));
        if (blob && blob.size <= 900 * 1024) break;
    }
    if (!blob) return file;

    const namaBaru = file.name.replace(/\.[^.]+$/, '') + '.jpg';
    return new File([blob], namaBaru, { type: 'image/jpeg' });
}

/** Ambil token warna dari :root (mis. 'uin-blue') sebagai string rgb untuk canvas/Chart.js. */
export function warnaToken(nama, cadangan) {
    if (typeof document === 'undefined') return cadangan;
    const nilai = getComputedStyle(document.documentElement).getPropertyValue(`--${nama}`).trim();
    return nilai ? `rgb(${nilai.split(/\s+/).join(', ')})` : cadangan;
}
