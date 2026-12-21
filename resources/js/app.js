import './bootstrap';

// Pemilih berkas (x-berkas): tampilkan nama berkas yang dipilih, atau teks "belum dipilih".
document.addEventListener('change', (e) => {
    if (!(e.target instanceof HTMLInputElement) || !e.target.matches('.ff-berkas-input')) return;
    const wadah = e.target.closest('[data-berkas]');
    const nama = wadah?.querySelector('[data-berkas-nama]');
    if (!nama) return;
    const berkas = e.target.files?.[0];
    const jumlah = e.target.files?.length ?? 0;
    nama.textContent = berkas ? (jumlah > 1 ? `${jumlah} berkas dipilih` : berkas.name) : 'Belum ada berkas dipilih';
    nama.classList.toggle('ada', Boolean(berkas));
});

// Tombol "Ambil foto": foto dari kamera dipindah ke kolom berkas utama (ditambahkan bila kolom itu menerima banyak berkas).
document.addEventListener('change', (e) => {
    const kamera = e.target;
    if (!(kamera instanceof HTMLInputElement) || !kamera.matches('.ff-berkas-kamera') || !kamera.files?.length) return;
    const utama = kamera.closest('[data-berkas]')?.querySelector('.ff-berkas-input');
    if (!(utama instanceof HTMLInputElement)) return;
    const wadah = new DataTransfer();
    if (utama.multiple) Array.from(utama.files ?? []).forEach((f) => wadah.items.add(f));
    Array.from(kamera.files).forEach((f) => wadah.items.add(f));
    utama.files = wadah.files;
    kamera.value = '';
    utama.dispatchEvent(new Event('change', { bubbles: true }));
});

// Pilih jamaah dengan mengetik nama. Daftar saran dibuat sendiri (bukan <datalist>) supaya muncul di semua
// browser, termasuk di HP. Memilih saran mengisi kolom tersembunyi [data-jamaah-id]; mengetik ulang mengosongkannya.
const SARAN_MAKS = 8;
const saranJamaah = (wadah) => ({
    isian: wadah.querySelector('[data-cari-jamaah]'),
    id: wadah.querySelector('[data-jamaah-id]'),
    daftar: wadah.querySelector('.ff-saran'),
});
const tutupSaran = (wadah) => {
    const { isian, daftar } = saranJamaah(wadah);
    if (!daftar) return;
    daftar.hidden = true;
    isian?.setAttribute('aria-expanded', 'false');
    daftar.querySelectorAll('.aktif').forEach((o) => o.classList.remove('aktif'));
};
const tampilkanSaran = (wadah) => {
    const { isian, daftar } = saranJamaah(wadah);
    if (!isian || !daftar) return;
    const kata = isian.value.trim().toLowerCase();
    let tampil = 0;
    daftar.querySelectorAll('[role="option"]').forEach((o) => {
        const cocok = tampil < SARAN_MAKS && (kata === '' || o.dataset.nama.toLowerCase().includes(kata));
        o.hidden = !cocok;
        if (cocok) tampil += 1;
        o.classList.remove('aktif');
    });
    daftar.hidden = tampil === 0;
    isian.setAttribute('aria-expanded', String(tampil > 0));
};
const pilihSaran = (wadah, opsi) => {
    const { isian, id } = saranJamaah(wadah);
    isian.value = opsi.dataset.nama;
    id.value = opsi.dataset.id;
    tutupSaran(wadah);
};
document.addEventListener('input', (e) => {
    const isian = e.target.closest?.('[data-cari-jamaah]');
    if (!isian) return;
    const wadah = isian.closest('[data-pilih-jamaah]');
    saranJamaah(wadah).id.value = '';
    tampilkanSaran(wadah);
});
document.addEventListener('focusin', (e) => {
    const isian = e.target.closest?.('[data-cari-jamaah]');
    if (isian) tampilkanSaran(isian.closest('[data-pilih-jamaah]'));
});
// pointerdown (bukan click) agar pilihan terbaca sebelum kolom kehilangan fokus.
document.addEventListener('pointerdown', (e) => {
    const opsi = e.target.closest?.('.ff-saran [role="option"]');
    if (opsi) {
        e.preventDefault();
        pilihSaran(opsi.closest('[data-pilih-jamaah]'), opsi);
        return;
    }
    document.querySelectorAll('[data-pilih-jamaah]').forEach((w) => {
        if (!w.contains(e.target)) tutupSaran(w);
    });
});
document.addEventListener('keydown', (e) => {
    const isian = e.target.closest?.('[data-cari-jamaah]');
    if (!isian) return;
    const wadah = isian.closest('[data-pilih-jamaah]');
    const { daftar } = saranJamaah(wadah);
    if (e.key === 'Escape') { tutupSaran(wadah); return; }
    if (daftar.hidden && e.key === 'ArrowDown') { tampilkanSaran(wadah); return; }
    if (daftar.hidden) return;
    const nampak = [...daftar.querySelectorAll('[role="option"]')].filter((o) => !o.hidden);
    const sekarang = nampak.findIndex((o) => o.classList.contains('aktif'));
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        const berikut = e.key === 'ArrowDown' ? (sekarang + 1) % nampak.length : (sekarang - 1 + nampak.length) % nampak.length;
        nampak.forEach((o) => o.classList.remove('aktif'));
        nampak[berikut].classList.add('aktif');
        nampak[berikut].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter' && sekarang >= 0) {
        e.preventDefault();
        pilihSaran(wadah, nampak[sekarang]);
    }
});

// Menu samping di tablet dan HP: tombol tiga garis membuka sidebar penuh.
// Latar gelap, tombol tutup, atau tombol Esc menutupnya. CSS-nya ada di app.css (kelas rail-open).
const aturMenu = (buka) => {
    document.body.classList.toggle('rail-open', buka);
    document.querySelector('[data-rail-buka]')?.setAttribute('aria-expanded', String(buka));
};

document.addEventListener('click', (e) => {
    if (e.target.closest('[data-rail-buka]')) aturMenu(true);
    if (e.target.closest('[data-rail-tutup]')) aturMenu(false);
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') aturMenu(false);
});

// HP: keyboard virtual menutupi kolom yang sedang diketik. Kolom itu digulir ke tengah layar
// saat dipilih, dan digulir ulang setiap kali tinggi layar yang terlihat berubah (keyboard muncul/hilang).
const kolomIsian = (el) => el instanceof HTMLElement
    && el.matches('input, select, textarea')
    && !['hidden', 'checkbox', 'radio', 'file', 'button', 'submit'].includes(el.type)
    // Kolom tanggal/jam dan pilihan membuka popup bawaan browser; menggulir halaman menutupnya seketika.
    && !['date', 'month', 'week', 'time', 'datetime-local', 'select-one', 'select-multiple'].includes(el.type)
    // Kolom tanggal buatan sendiri (tanggal-id.js) berupa teks tanpa keyboard dan membuka popupnya sendiri;
    // menggulirnya ke tengah layar akan menutup popup itu.
    && el.getAttribute('inputmode') !== 'none';

const pusatkan = (el) => el.scrollIntoView({ block: 'center', behavior: 'smooth' });

document.addEventListener('focusin', (e) => {
    if (kolomIsian(e.target)) setTimeout(() => pusatkan(e.target), 300);
});

window.visualViewport?.addEventListener('resize', () => {
    if (kolomIsian(document.activeElement)) pusatkan(document.activeElement);
});

// Alamat web (link) lembaga saat pendaftaran: terisi otomatis dari nama, dan apa pun yang diketik langsung
// diubah ke bentuk yang diterima (huruf kecil, angka, tanda hubung), mis. "Masjid Al-Huda" -> "masjid-al-huda".
const keSlug = (teks) => teks.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/['’`.]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+/, '').slice(0, 40);
const rapikanSlug = (teks) => keSlug(teks).replace(/-+$/, '');

document.querySelectorAll('[data-slug-dari]').forEach((kode) => {
    const nama = document.getElementById(kode.dataset.slugDari);
    const pratinjau = document.querySelector(`[data-slug-pratinjau="${kode.id}"]`);
    const perbarui = () => { if (pratinjau) pratinjau.textContent = rapikanSlug(kode.value) || 'nama-lembaga'; };
    // Selama kolom link belum diketik sendiri, isinya mengikuti nama.
    let otomatis = kode.value === '' || kode.value === rapikanSlug(nama?.value ?? '');
    const dariNama = () => {
        if (!otomatis || !nama) return;
        kode.value = rapikanSlug(nama.value);
        perbarui();
    };
    nama?.addEventListener('input', dariNama);
    kode.addEventListener('input', () => {
        otomatis = kode.value === '';
        const posisi = kode.selectionStart ?? kode.value.length;
        const baru = keSlug(kode.value);
        if (baru !== kode.value) {
            const geser = keSlug(kode.value.slice(0, posisi)).length;
            kode.value = baru;
            kode.setSelectionRange(geser, geser);
        }
        perbarui();
    });
    kode.addEventListener('change', () => { kode.value = rapikanSlug(kode.value); perbarui(); });
    dariNama();
});

// Halaman jamaah: tampilkan kepala ringkas setelah logo dan nama besar tergulir ke atas.
const kepala = document.querySelector('[data-kepala]');
const lengket = document.querySelector('[data-lengket]');
if (kepala && lengket && 'IntersectionObserver' in window) {
    new IntersectionObserver(([e]) => {
        lengket.classList.toggle('tampil', !e.isIntersecting && e.boundingClientRect.top < 0);
    }).observe(kepala);
}

// Angka [data-hitung] berhitung naik dari nol, sekali, saat pertama terlihat. Teks asli dari server dipakai lagi
// di akhir, jadi angka yang tertinggal di layar selalu angka yang benar. Dilewati bila pengguna mengurangi animasi.
const LAMA_HITUNG = 900;
const hitungNaik = (el) => {
    const asli = el.textContent;
    const tujuan = Number(el.dataset.hitung);
    const awalan = el.dataset.awalan ?? '';
    const akhiran = el.dataset.akhiran ?? '';
    const mulai = performance.now();
    let selesai = false;
    const akhiri = () => {
        selesai = true;
        el.textContent = asli;
    };
    const langkah = (kini) => {
        if (selesai) return;
        const t = Math.min(1, Math.max(0, (kini - mulai) / LAMA_HITUNG));
        if (t === 1) return akhiri();
        el.textContent = awalan + Math.round(tujuan * (1 - (1 - t) ** 3)).toLocaleString('id-ID') + akhiran;
        requestAnimationFrame(langkah);
    };
    el.textContent = `${awalan}0${akhiran}`;
    requestAnimationFrame(langkah);
    // Jaring pengaman bila browser menunda animasi (mis. layar mati).
    setTimeout(akhiri, LAMA_HITUNG + 300);
};
if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const pengamat = new IntersectionObserver((daftar) => {
        daftar.filter((e) => e.isIntersecting).forEach((e) => {
            pengamat.unobserve(e.target);
            hitungNaik(e.target);
        });
    });
    document.querySelectorAll('[data-hitung]').forEach((el) => {
        if (Number(el.dataset.hitung) !== 0) pengamat.observe(el);
    });
}

// Gambar dikecilkan di browser sebelum diunggah, supaya foto HP yang besar tidak ditolak server.
const SISI_MAKS = 1800;
const kecilkan = async (berkas) => {
    if (!berkas.type.startsWith('image/') || berkas.size < 400 * 1024) return berkas;
    try {
        const gambar = await createImageBitmap(berkas, { imageOrientation: 'from-image' });
        const skala = Math.min(1, SISI_MAKS / Math.max(gambar.width, gambar.height));
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.round(gambar.width * skala);
        kanvas.height = Math.round(gambar.height * skala);
        const konteks = kanvas.getContext('2d');
        konteks.fillStyle = '#fff';
        konteks.fillRect(0, 0, kanvas.width, kanvas.height);
        konteks.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        const blob = await new Promise((selesai) => kanvas.toBlob(selesai, 'image/jpeg', 0.8));
        if (!blob || blob.size >= berkas.size) return berkas;
        return new File([blob], berkas.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
    } catch {
        return berkas;
    }
};
document.addEventListener('change', async (e) => {
    const isian = e.target;
    if (!(isian instanceof HTMLInputElement) || !isian.matches('[data-kecilkan]') || !isian.files?.length) return;
    const tombol = isian.form?.querySelector('[type="submit"]');
    if (tombol) tombol.disabled = true;
    const wadah = new DataTransfer();
    for (const berkas of isian.files) wadah.items.add(await kecilkan(berkas));
    isian.files = wadah.files;
    if (tombol) tombol.disabled = false;
});

// Server menolak kiriman di atas 10 MB; beri tahu sebelum dikirim.
document.addEventListener('submit', (e) => {
    const formulir = e.target;
    if (!(formulir instanceof HTMLFormElement) || !formulir.matches('[data-batas-unggah]')) return;
    let total = 0;
    formulir.querySelectorAll('input[type="file"]').forEach((i) => Array.from(i.files ?? []).forEach((f) => (total += f.size)));
    const pesan = formulir.querySelector('[data-batas-pesan]');
    if (total > 9.5 * 1024 * 1024) {
        e.preventDefault();
        if (pesan) {
            pesan.hidden = false;
            pesan.textContent = 'Berkas terlalu besar untuk sekali unggah. Unggah sedikit demi sedikit (total di bawah 9 MB).';
        }
    }
});

// "Pakai lokasi saya": isi koordinat dari GPS perangkat.
document.addEventListener('click', (e) => {
    const tombol = e.target instanceof Element ? e.target.closest('[data-lokasi-saya]') : null;
    if (!tombol) return;
    const isian = document.getElementById(tombol.dataset.lokasiSaya);
    const pesan = tombol.parentElement?.querySelector('[data-lokasi-pesan]');
    const tulis = (teks) => { if (pesan) pesan.textContent = teks; };
    if (!isian || !navigator.geolocation) return tulis('Perangkat ini tidak bisa memberikan lokasi.');
    tulis('Mencari lokasi…');
    navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
            isian.value = `${coords.latitude.toFixed(6)}, ${coords.longitude.toFixed(6)}`;
            tulis(`Lokasi terisi (ketelitian sekitar ${Math.round(coords.accuracy)} m).`);
        },
        () => tulis('Lokasi tidak didapat. Izinkan akses lokasi, atau tempel tautan Google Maps.'),
        { enableHighAccuracy: true, timeout: 15000 },
    );
});


// Kolom kata sandi: tombol ikon mata untuk menampilkan atau menyembunyikan isian.
const IKON_MATA = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
const IKON_MATA_CORET = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

document.querySelectorAll('input[type="password"]').forEach((isian) => {
    if (isian.closest('.ff-sandi')) return;
    const bungkus = document.createElement('div');
    bungkus.className = 'ff-sandi';
    isian.parentNode.insertBefore(bungkus, isian);
    bungkus.appendChild(isian);

    const tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'ff-sandi-mata';
    tombol.setAttribute('aria-label', 'Tampilkan kata sandi');
    tombol.setAttribute('aria-pressed', 'false');
    tombol.innerHTML = IKON_MATA;
    tombol.addEventListener('click', () => {
        const tampak = isian.type === 'password';
        isian.type = tampak ? 'text' : 'password';
        tombol.innerHTML = tampak ? IKON_MATA_CORET : IKON_MATA;
        tombol.setAttribute('aria-label', tampak ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        tombol.setAttribute('aria-pressed', tampak ? 'true' : 'false');
    });
    bungkus.appendChild(tombol);
});
