/*
 * Pemilih tanggal berbahasa Indonesia. Menggantikan input type="date" bawaan browser
 * (yang menampilkan nama hari sesuai bahasa browser, mis. "Su Mo Tu").
 * Input asli tetap dipakai sebagai nilai (yyyy-mm-dd) dan dikirim ke server.
 */
(() => {
    const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const BULAN_SINGKAT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const HARI = ['Ahd', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const HARI_PANJANG = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    let aktif = null;

    const dua = (n) => String(n).padStart(2, '0');
    const iso = (y, m, d) => `${y}-${dua(m + 1)}-${dua(d)}`;

    const urai = (s) => {
        const c = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
        return c ? { y: +c[1], m: +c[2] - 1, d: +c[3] } : null;
    };

    const tampil = (s) => {
        const p = urai(s);
        if (!p) return '';
        const t = new Date(p.y, p.m, p.d);
        return `${HARI_PANJANG[t.getDay()]}, ${p.d} ${BULAN_SINGKAT[p.m]} ${p.y}`;
    };

    const hariIni = () => {
        const t = new Date();
        return { y: t.getFullYear(), m: t.getMonth(), d: t.getDate() };
    };

    const tutup = () => {
        if (!aktif) return;
        aktif.popup.remove();
        aktif = null;
    };

    const pilih = (nilai) => {
        const { vis, asli } = aktif;
        asli.value = nilai;
        vis.value = tampil(nilai);
        asli.dispatchEvent(new Event('change', { bubbles: true }));
        const fokus = vis;
        tutup();
        fokus.focus({ preventScroll: true });
    };

    // Popup memakai posisi tetap terhadap layar. Bila tidak muat di bawah kolom (mis. formulir di dasar halaman),
    // dipindah ke atas kolom, dan selalu dijaga tetap di dalam layar.
    const posisikan = (vis, popup) => {
        const r = vis.getBoundingClientRect();
        const lebar = popup.offsetWidth;
        const tinggi = popup.offsetHeight;
        const layarW = document.documentElement.clientWidth;
        const layarH = window.innerHeight;
        let kiri = r.left;
        const maks = layarW - lebar - 8;
        if (kiri > maks) kiri = Math.max(8, maks);
        let atas = r.bottom + 6;
        if (atas + tinggi > layarH - 8) {
            const diAtas = r.top - tinggi - 6;
            atas = diAtas >= 8 ? diAtas : Math.max(8, layarH - tinggi - 8);
        }
        popup.style.top = `${atas}px`;
        popup.style.left = `${kiri}px`;
    };

    const buka = (vis, asli) => {
        if (aktif && aktif.asli === asli) return tutup();
        tutup();

        const dipilih = urai(asli.value) || hariIni();
        const kini = hariIni();
        let tahun = dipilih.y;
        let bulan = dipilih.m;
        const min = urai(asli.min);
        const maks = urai(asli.max);

        const popup = document.createElement('div');
        popup.className = 'tgl-popup';
        popup.setAttribute('role', 'dialog');
        popup.setAttribute('aria-label', 'Pilih tanggal');
        document.body.appendChild(popup);
        aktif = { vis, asli, popup, dibuka: Date.now() };

        const render = (fokusKe = null) => {
            const awal = new Date(tahun, bulan, 1).getDay();
            const jumlah = new Date(tahun, bulan + 1, 0).getDate();
            const sel = urai(asli.value);

            let html = `<div class="tgl-kepala">
                <button type="button" data-aksi="sebelum" aria-label="Bulan sebelumnya">‹</button>
                <b>${BULAN[bulan]} ${tahun}</b>
                <button type="button" data-aksi="sesudah" aria-label="Bulan berikutnya">›</button>
            </div><div class="tgl-grid">`;
            html += HARI.map((h) => `<span class="tgl-nama">${h}</span>`).join('');
            for (let i = 0; i < awal; i++) html += '<span></span>';
            for (let d = 1; d <= jumlah; d++) {
                const nilai = iso(tahun, bulan, d);
                const kelas = ['tgl-hari'];
                if (sel && sel.y === tahun && sel.m === bulan && sel.d === d) kelas.push('tgl-pilih');
                if (kini.y === tahun && kini.m === bulan && kini.d === d) kelas.push('tgl-ini');
                const luar = (min && nilai < iso(min.y, min.m, min.d)) || (maks && nilai > iso(maks.y, maks.m, maks.d));
                html += `<button type="button" class="${kelas.join(' ')}" data-nilai="${nilai}"${luar ? ' disabled' : ''}>${d}</button>`;
            }
            html += `</div><div class="tgl-kaki">
                <button type="button" data-aksi="hariini">Hari ini</button>
                <button type="button" data-aksi="kosong">Kosongkan</button>
            </div>`;
            popup.innerHTML = html;
            posisikan(vis, popup);

            const target = fokusKe
                ? popup.querySelector(fokusKe)
                : popup.querySelector('.tgl-pilih:not(:disabled)') || popup.querySelector('.tgl-hari:not(:disabled)');
            if (target) target.focus({ preventScroll: true });
        };

        popup.addEventListener('click', (e) => {
            const tombol = e.target.closest('button');
            if (!tombol) return;
            if (tombol.dataset.nilai) return pilih(tombol.dataset.nilai);
            switch (tombol.dataset.aksi) {
                case 'sebelum':
                    bulan--;
                    if (bulan < 0) { bulan = 11; tahun--; }
                    return render('[data-aksi="sebelum"]');
                case 'sesudah':
                    bulan++;
                    if (bulan > 11) { bulan = 0; tahun++; }
                    return render('[data-aksi="sesudah"]');
                case 'hariini': {
                    const t = hariIni();
                    return pilih(iso(t.y, t.m, t.d));
                }
                case 'kosong':
                    return pilih('');
            }
        });

        popup.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                vis.focus({ preventScroll: true });
                return tutup();
            }
            const daftar = [...popup.querySelectorAll('.tgl-hari:not(:disabled)')];
            const i = daftar.indexOf(document.activeElement);
            if (i < 0) return;
            const langkah = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
            if (langkah === undefined) return;
            e.preventDefault();
            const j = i + langkah;
            if (j >= 0 && j < daftar.length) daftar[j].focus();
        });

        render();
    };

    const ubah = (asli) => {
        if (asli.dataset.tanggalId !== undefined) return;
        asli.dataset.tanggalId = '1';

        const vis = document.createElement('input');
        vis.type = 'text';
        vis.className = asli.className;
        vis.id = asli.id;
        vis.placeholder = 'Pilih tanggal';
        vis.autocomplete = 'off';
        vis.required = asli.required;
        vis.value = tampil(asli.value);
        vis.setAttribute('aria-haspopup', 'dialog');
        vis.setAttribute('inputmode', 'none');
        if (asli.getAttribute('aria-label')) vis.setAttribute('aria-label', asli.getAttribute('aria-label'));

        asli.removeAttribute('id');
        asli.type = 'hidden';
        asli.required = false;
        asli.parentNode.insertBefore(vis, asli);

        vis.addEventListener('beforeinput', (e) => e.preventDefault());
        vis.addEventListener('click', () => buka(vis, asli));
        vis.addEventListener('keydown', (e) => {
            if (['Enter', ' ', 'ArrowDown'].includes(e.key)) {
                e.preventDefault();
                buka(vis, asli);
            }
        });
    };

    document.addEventListener('mousedown', (e) => {
        if (aktif && !aktif.popup.contains(e.target) && e.target !== aktif.vis) tutup();
    });
    // Menutup popup bila halaman atau wadahnya digulir (popup tidak ikut bergerak), kecuali gulir di dalam popup
    // dan gulir sesaat setelah dibuka. HP juga mengubah tinggi layar saat bilah alamat muncul/hilang, jadi
    // hanya perubahan lebar yang dianggap mengubah ukuran.
    let lebarLayar = window.innerWidth;
    window.addEventListener('resize', () => {
        if (window.innerWidth === lebarLayar) return;
        lebarLayar = window.innerWidth;
        tutup();
    });
    window.addEventListener('scroll', (e) => {
        if (!aktif || Date.now() - aktif.dibuka < 400) return;
        if (e.target instanceof Node && aktif.popup.contains(e.target)) return;
        tutup();
    }, { capture: true, passive: true });

    document.querySelectorAll('input[type="date"]').forEach(ubah);
})();
