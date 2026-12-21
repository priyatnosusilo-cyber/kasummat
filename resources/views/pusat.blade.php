{{-- Halaman utama KasUmmat (tanpa lembaga dipilih). Mandiri: tidak memakai Vite, huruf, atau layanan luar. --}}
@php
    $nama = config('brand.nama');
    $wa = config('brand.wa');
    $waTampil = config('brand.wa_tampil');
    $email = config('brand.email');
    $waUrl = 'https://wa.me/'.$wa.'?text='.rawurlencode('Assalamu\'alaikum, saya ingin bertanya tentang '.$nama.'.');
    $emailUrl = 'mailto:'.$email.'?subject='.rawurlencode('Pertanyaan tentang '.$nama);
    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $statistik = [
        ['kunci' => 'lembaga', 'label' => 'Lembaga yang bergabung'],
        ['kunci' => 'guru', 'label' => 'Guru dan ustadz yang terlibat'],
        ['kunci' => 'jamaah', 'label' => 'Jamaah terdata'],
        ['kunci' => 'kuitansi', 'label' => 'Kuitansi telah diterbitkan'],
    ];
    $pengalaman = [
        ['kutipan' => 'Nota yang biasanya ribet kini jauh lebih mudah. Cukup dicatat sekali, kuitansi dan laporannya langsung tersusun.', 'siapa' => 'Bendahara', 'peran' => 'Masjid di Jawa Tengah'],
        ['kutipan' => 'Koordinasi antar pengurus menjadi lebih cepat. Ketua, bendahara, dan sekretaris melihat catatan yang sama.', 'siapa' => 'Ketua takmir', 'peran' => 'Masjid di Jawa Tengah'],
        ['kutipan' => 'Dana tidak lagi tercampur. Uang proyek benar-benar terpisah dari kas harian, dan jejaknya jelas.', 'siapa' => 'Sekretaris', 'peran' => 'Yayasan di Jawa Tengah'],
    ];
    $deskripsi = 'Pencatatan kas, kuitansi, dan laporan resmi bagi masjid dan yayasan. '.config('brand.tagline');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b4f9e">
    <title>{{ $nama }} — {{ config('brand.tagline') }}</title>
    <meta name="description" content="{{ $deskripsi }}">
    <meta property="og:title" content="{{ $nama }} — {{ config('brand.tagline') }}">
    <meta property="og:description" content="{{ $deskripsi }}">
    <meta property="og:type" content="website">
    @include('layouts._ikon-merek')
    <style>
        *,*::before,*::after{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{margin:0;background:#fff;color:#26373f;font-family:system-ui,-apple-system,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;line-height:1.5;-webkit-font-smoothing:antialiased}
        a{color:inherit;text-decoration:none}
        img{max-width:100%}
        h1,h2,h3,p,figure,blockquote{margin:0}
        .serif{font-family:'Amiri','Scheherazade New','Noto Naskh Arabic',Georgia,'Times New Roman',serif}
        .pu{overflow:hidden}
        .pad{padding-left:48px;padding-right:48px}
        .tb{transition:transform .25s ease,background-color .25s ease}
        .tb:hover{transform:translateY(-2px)}
        .tb:focus-visible,.pu button:focus-visible,.pu input:focus-visible{outline:3px solid #e2c27a;outline-offset:2px}
        @keyframes naik{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:none}}
        .m1{animation:naik .9s ease both}.m2{animation:naik .9s .18s ease both}.m3{animation:naik .9s .36s ease both}.m4{animation:naik .9s .54s ease both}

        .atas{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 24px;padding-top:14px;padding-bottom:14px;background:#fff;border-bottom:1px solid #dfe7f1}
        .atas nav{display:flex;flex-wrap:wrap;align-items:center;gap:8px 24px;font-size:15px;color:#3b4a52}
        .atas nav a:not(.btn-masuk):hover{color:#0b4f9e}
        .btn-masuk{border:1px solid #0b4f9e;color:#0b4f9e;padding:9px 22px;border-radius:4px;font-weight:600}
        .btn-masuk:hover{background:#0b4f9e;color:#fff}

        .hero{position:relative;background:#0b4f9e;padding-top:64px;padding-bottom:140px;text-align:center}
        .hero svg{position:absolute;inset:0;width:100%;height:100%}
        .hero-isi{position:relative;max-width:820px;margin:0 auto}
        .bismillah{margin-bottom:16px;font-size:36px;line-height:1.5;color:#e2c27a}
        .pemisah{display:flex;align-items:center;justify-content:center;gap:14px;margin-bottom:26px}
        .pemisah i{display:block;width:70px;height:1px;background:#e2c27a;opacity:.6}
        .pemisah b{display:block;width:9px;height:9px;background:#e2c27a;transform:rotate(45deg)}
        .h1{margin-bottom:20px;font-weight:700;font-size:58px;line-height:1.18;color:#fff}
        .h1 span{display:block}.h1 span+span{color:#e2c27a}
        .sub{margin:0 auto 30px;max-width:560px;font-size:19px;line-height:1.65;color:#e1ecf8}
        .aksi{display:flex;flex-wrap:wrap;gap:14px;justify-content:center}
        .btn{display:inline-block;font-size:16px;padding:14px 30px;border-radius:4px;border:1px solid #e2c27a;text-align:center;cursor:pointer;font-family:inherit}
        .btn-emas{background:#e2c27a;color:#08305f;font-weight:600}
        .btn-emas:hover{background:#ecd08f}
        .btn-garis{background:transparent;color:#f6e7bf;padding:13px 28px}
        .btn-garis:hover{background:rgba(226,194,122,.12)}

        .angka-bungkus{position:relative;margin:-80px auto 0;max-width:1080px;padding:0 24px}
        .angka-kartu{background:#fff;border:1px solid #dfe7f1;border-top:3px solid #c9a24b;border-radius:6px;padding:26px 20px 18px;box-shadow:0 8px 24px rgba(11,79,158,.08)}
        .angka-baris{display:flex;flex-wrap:wrap}
        .angka-sel{flex:1 1 200px;text-align:center;padding:10px 12px}
        .angka-nilai{font-weight:700;font-size:50px;line-height:1.1;color:#0b4f9e;font-variant-numeric:tabular-nums}
        .angka-nilai sup{font-size:.55em;color:#c9a24b;margin-left:2px;vertical-align:.5em;line-height:0}
        .angka-label{margin-top:6px;font-size:15px;color:#4a5b63}
        .angka-catatan{margin-top:8px;text-align:center;font-size:13px;line-height:1.6;color:#5a6b73}

        .fitur{max-width:1080px;margin:0 auto;padding-top:60px;padding-bottom:16px}
        .fitur-baris{display:flex;flex-wrap:wrap;gap:28px 40px}
        .fitur-item{flex:1 1 260px;text-align:center}
        .fitur-angka{width:46px;height:46px;margin:0 auto 12px;border-radius:50%;border:1px solid #c9a24b;color:#0b4f9e;font-size:26px;display:flex;align-items:center;justify-content:center}
        .fitur-item h3{margin-bottom:6px;font-size:24px;color:#0b4f9e}
        .fitur-item p{font-size:16px;line-height:1.65;color:#4a5b63}

        .mudah{max-width:980px;margin:0 auto;padding-top:48px;padding-bottom:8px}
        .mudah-baris{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:28px 48px}
        .mudah-teks{flex:1 1 360px;max-width:520px}
        .h2{margin-bottom:12px;font-weight:700;font-size:30px;line-height:1.25;color:#0b4f9e}
        .poin{display:flex;gap:12px;margin-bottom:10px}
        .poin i{flex:0 0 auto;width:8px;height:8px;margin-top:9px;background:#c9a24b;transform:rotate(45deg)}
        .poin p{font-size:16px;line-height:1.6;color:#26373f}
        .poin b{font-weight:600;color:#0b4f9e}
        .ponsel{flex:0 0 auto;width:168px;border:6px solid #0b4f9e;border-radius:26px;overflow:hidden;background:#fff}
        .ponsel img{display:block;width:100%;height:auto}

        .masuk{max-width:560px;margin:44px auto 0;padding-left:24px;padding-right:24px;text-align:center}
        .masuk-kartu{border:1px solid #dfe7f1;border-radius:6px;padding:22px 20px;background:#fff}
        .masuk h2{margin-bottom:6px;font-size:24px;color:#0b4f9e}
        .masuk p{font-size:15px;color:#4a5b63}
        .masuk form{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:14px}
        .masuk input{flex:1 1 200px;min-width:0;min-height:46px;padding:10px 14px;font-size:16px;font-family:inherit;border:1px solid #9db4d3;border-radius:4px;color:#26373f}
        .masuk .btn{padding:12px 26px;background:#0b4f9e;color:#fff;border-color:#0b4f9e;font-weight:600}
        .masuk .btn:hover{background:#08407f}
        .masuk .galat{margin-top:10px;font-size:14px;color:#a12a1f}

        .pengalaman{margin-top:32px;background:#f1f5fb;padding-top:34px;padding-bottom:26px;text-align:center}
        .pengalaman .h2{margin-bottom:6px;font-size:28px}
        .pengalaman .cat{margin-bottom:12px;font-size:14px;color:#5a6b73}
        .gelung{position:relative;max-width:780px;margin:0 auto}
        .slide-grid{display:grid}
        .slide{grid-area:1/1;padding:6px 10px;opacity:0;transform:translateY(14px);transition:opacity .9s ease,transform .9s ease;pointer-events:none}
        .slide.aktif{opacity:1;transform:none;pointer-events:auto}
        .kutip-tanda{margin-bottom:2px;font-size:40px;line-height:.6;color:#c9a24b}
        .slide blockquote{margin-bottom:10px;font-size:20px;line-height:1.5;color:#08305f}
        .slide figcaption{font-size:14px;color:#3b4a52}
        .slide figcaption b{font-weight:600}
        .slide figcaption span{color:#5a6b73}
        .kendali{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:6px}
        .panah{width:44px;height:44px;border:1px solid #c9a24b;background:transparent;color:#0b4f9e;border-radius:50%;font-size:20px;cursor:pointer;font-family:inherit}
        .panah:hover{background:#fff}
        .titik{width:30px;height:44px;border:0;background:transparent;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0}
        .titik span{display:block;height:10px;width:10px;border-radius:5px;background:#c9a24b;transition:width .4s ease,background-color .4s ease}
        .titik.aktif span{width:30px;background:#0b4f9e}

        .kontak{background:#0b4f9e;padding-top:48px;padding-bottom:48px;text-align:center}
        .kontak-isi{max-width:680px;margin:0 auto}
        .kontak img{display:block;height:54px;width:auto;margin:0 auto 14px}
        .kontak .h2{margin-bottom:12px;font-size:36px;color:#fff}
        .kontak p{margin-bottom:26px;font-size:18px;line-height:1.7;color:#e1ecf8}

        .kaki{background:#08407f;padding-top:20px;padding-bottom:20px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;font-size:14px;color:#c4d6ec}
        .kaki .merek{display:flex;align-items:center;gap:10px}
        .kaki img{display:block;height:26px;width:auto}
        .kaki a:hover{color:#fff;text-decoration:underline}

        @media (max-width:700px){
            .pad{padding-left:20px;padding-right:20px}
            .atas nav a:not(.btn-masuk){display:none}
            .atas{flex-wrap:nowrap}
            .hero{padding-top:44px;padding-bottom:110px}
            .bismillah{font-size:30px}
            .h1{font-size:38px}
            .h2,.kontak .h2{font-size:28px}
            .angka-bungkus{margin-top:-70px;padding-left:16px;padding-right:16px}
            .angka-nilai{font-size:38px}
            .slide blockquote{font-size:18px}
            .btn{width:100%}
            .masuk .btn{width:100%}
        }
        @media (prefers-reduced-motion:reduce){
            html{scroll-behavior:auto}
            .m1,.m2,.m3,.m4{animation:none}
            .tb,.slide,.titik span{transition:none}
        }
    </style>
</head>
<body>
<div class="pu">

    <header class="atas pad">
        <a href="{{ route('pusat') }}" aria-label="{{ $nama }}, beranda"><img src="{{ asset('img/logo-mendatar.png') }}" alt="{{ $nama }}, kas-ummat.my.id" width="181" height="54" style="display:block;height:54px;width:auto"></a>
        <nav aria-label="Menu utama">
            <a href="#angka">Perkembangan</a>
            <a href="#pengalaman">Pengalaman</a>
            <a href="#kontak">Hubungi kami</a>
            <a href="#masuk" class="btn-masuk tb">Masuk</a>
        </nav>
    </header>

    <section class="hero pad">
        <svg aria-hidden="true" focusable="false">
            <defs>
                <pattern id="khatam" width="96" height="96" patternUnits="userSpaceOnUse">
                    <g fill="none" stroke="#e2c27a" stroke-width="1" opacity="0.2">
                        <rect x="24" y="24" width="48" height="48"></rect>
                        <rect x="24" y="24" width="48" height="48" transform="rotate(45 48 48)"></rect>
                        <circle cx="48" cy="48" r="9"></circle>
                        <circle cx="0" cy="0" r="9"></circle><circle cx="96" cy="0" r="9"></circle><circle cx="0" cy="96" r="9"></circle><circle cx="96" cy="96" r="9"></circle>
                    </g>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#khatam)"></rect>
        </svg>
        <div class="hero-isi">
            <p class="bismillah serif m1" dir="rtl" lang="ar">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
            <div class="pemisah m1" aria-hidden="true"><i></i><b></b><i></i></div>
            <h1 class="h1 serif m2"><span>Menjaga Amanah,</span> <span>Menguatkan Kepercayaan.</span></h1>
            <p class="sub m3">Pencatatan kas, kuitansi, dan laporan resmi bagi masjid dan yayasan.</p>
            <div class="aksi m4">
                @if ($pendaftaranTerbuka)
                    <a href="{{ route('daftar') }}" class="btn btn-emas tb">Daftarkan lembaga</a>
                    <a href="#kontak" class="btn btn-garis tb">Hubungi kami</a>
                @else
                    <a href="#kontak" class="btn btn-emas tb">Hubungi kami</a>
                @endif
            </div>
        </div>
    </section>

    <section id="angka" class="angka-bungkus" aria-label="Perkembangan {{ $nama }}">
        <div class="angka-kartu">
            <div class="angka-baris">
                @foreach ($statistik as $s)
                    <div class="angka-sel">
                        <p class="angka-nilai serif"><span data-hitung="{{ $stat[$s['kunci']] }}">{{ $angka($stat[$s['kunci']]) }}</span>@if ($stat['target'])<sup aria-hidden="true">*</sup>@endif</p>
                        <p class="angka-label">{{ $s['label'] }}</p>
                    </div>
                @endforeach
            </div>
            @if ($stat['target'])
                <p class="angka-catatan">* Target satu tahun ke depan. Akan diganti angka sebenarnya setelah minimal {{ \App\Services\StatistikPublik::AMBANG }} lembaga bergabung.</p>
            @endif
        </div>
    </section>

    <section class="fitur pad" aria-label="Keunggulan">
        <div class="fitur-baris">
            <div class="fitur-item">
                <div class="fitur-angka serif" aria-hidden="true">١</div>
                <h3 class="serif">Pencatatan yang amanah</h3>
                <p>Setiap perubahan tercatat dengan rapi, dan pembukuan bulan yang telah ditutup terkunci.</p>
            </div>
            <div class="fitur-item">
                <div class="fitur-angka serif" aria-hidden="true">٢</div>
                <h3 class="serif">Pengelolaan dana yang tertib</h3>
                <p>Dana proyek dan kas umum dikelola terpisah, jelas peruntukannya.</p>
            </div>
            <div class="fitur-item">
                <div class="fitur-angka serif" aria-hidden="true">٣</div>
                <h3 class="serif">Bukti penerimaan yang sah</h3>
                <p>Kuitansi bernomor dan ber-QR, keasliannya dapat diperiksa oleh siapa pun.</p>
            </div>
        </div>
    </section>

    <section class="mudah pad" aria-label="Kemudahan">
        <div class="mudah-baris">
            <div class="mudah-teks">
                <h2 class="h2 serif">Di era yang serba cepat, pengelolaan kas perlu dimudahkan</h2>
                <div class="poin"><i></i><p><b>Digitalisasi yang memudahkan.</b> Catatan tersimpan rapi, laporan siap dicetak kapan saja.</p></div>
                <div class="poin"><i></i><p><b>Responsif di ponsel.</b> Tampilan menyesuaikan layar, dapat dibuka di mana saja.</p></div>
                <div class="poin"><i></i><p><b>Tanpa memasang aplikasi.</b> Cukup dibuka melalui peramban.</p></div>
            </div>
            <div class="ponsel"><img src="{{ asset('img/layar-ponsel.png') }}" alt="Tampilan Ringkasan dana di ponsel" width="390" height="400" loading="lazy"></div>
        </div>
    </section>

    <section id="masuk" class="masuk" aria-label="Masuk ke lembaga">
        <div class="masuk-kartu">
            <h2 class="serif">Masuk ke lembaga Anda</h2>
            <p>Masukkan kode lembaga yang tertera pada tautan dari pengurus.</p>
            <form method="get" action="{{ route('pusat.masuk') }}">
                <label for="kode-lembaga" style="position:absolute;left:-9999px">Kode lembaga</label>
                <input id="kode-lembaga" name="kode" type="text" value="{{ old('kode') }}" placeholder="contoh: masjid-alhuda" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false" required>
                <button type="submit" class="btn tb">Masuk</button>
            </form>
            @error('kode')<p class="galat" role="alert">{{ $message }}</p>@enderror
        </div>
    </section>

    <section id="pengalaman" class="pengalaman pad" aria-label="Pengalaman para pengurus">
        <h2 class="h2 serif">Pengalaman para pengurus</h2>
        <p class="cat">Contoh kutipan; akan diganti pengalaman asli atas izin lembaga yang bersangkutan.</p>
        <div class="gelung" id="gelung">
            <div class="slide-grid">
                @foreach ($pengalaman as $i => $p)
                    <figure class="slide {{ $i === 0 ? 'aktif' : '' }}">
                        <p class="kutip-tanda serif" aria-hidden="true">“</p>
                        <blockquote class="serif">{{ $p['kutipan'] }}</blockquote>
                        <figcaption><b>{{ $p['siapa'] }}</b><br><span>{{ $p['peran'] }}</span></figcaption>
                    </figure>
                @endforeach
            </div>
            <div class="kendali">
                <button type="button" class="panah" data-arah="-1" aria-label="Pengalaman sebelumnya">‹</button>
                @foreach ($pengalaman as $i => $p)
                    <button type="button" class="titik {{ $i === 0 ? 'aktif' : '' }}" data-ke="{{ $i }}" aria-label="Pengalaman {{ $i + 1 }}"><span></span></button>
                @endforeach
                <button type="button" class="panah" data-arah="1" aria-label="Pengalaman berikutnya">›</button>
            </div>
        </div>
    </section>

    <section id="kontak" class="kontak pad" aria-label="Hubungi kami">
        <div class="kontak-isi">
            <img src="{{ asset('img/logo-ikon-putih.png') }}" alt="" width="67" height="54">
            <h2 class="h2 serif">Silakan hubungi kami</h2>
            <p>Kami siap mendampingi para pengurus masjid dan yayasan dalam memulai pencatatan kas.</p>
            <div class="aksi">
                <a href="{{ $waUrl }}" class="btn btn-emas tb" target="_blank" rel="noopener">WhatsApp: {{ $waTampil }}</a>
                <a href="{{ $emailUrl }}" class="btn btn-garis tb">Email: {{ $email }}</a>
            </div>
        </div>
    </section>

    <footer class="kaki pad">
        <span class="merek"><img src="{{ asset('img/logo-ikon-putih.png') }}" alt="" width="33" height="26">© {{ now()->year }} {{ $nama }}</span>
        <a href="{{ route('kebijakan') }}">Kebijakan privasi</a>
    </footer>

</div>

<script>
(function () {
    var kurang = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Angka berjalan: dihitung naik saat bagian angka terlihat. Tanpa JavaScript, angka akhir sudah tertulis.
    var sel = document.querySelectorAll('[data-hitung]');
    function format(n) { return Math.round(n).toLocaleString('id-ID'); }
    function hitung() {
        var t0 = Date.now();
        (function langkah() {
            var p = Math.min(1, (Date.now() - t0) / 2200), e = 1 - Math.pow(1 - p, 3);
            sel.forEach(function (el) { el.textContent = format(Number(el.getAttribute('data-hitung')) * e); });
            if (p < 1) requestAnimationFrame(langkah);
        })();
    }
    if (sel.length && !kurang && 'IntersectionObserver' in window) {
        sel.forEach(function (el) { el.textContent = '0'; });
        var io = new IntersectionObserver(function (es) {
            if (es[0].isIntersecting) { io.disconnect(); hitung(); }
        }, { threshold: 0.4 });
        io.observe(document.getElementById('angka'));
    }

    // Pengalaman bergerak: berganti tiap 5,5 detik, berhenti saat disorot atau difokuskan.
    var kotak = document.getElementById('gelung');
    if (!kotak) { return; }
    var slide = kotak.querySelectorAll('.slide'), titik = kotak.querySelectorAll('.titik'), i = 0, tahan = false;
    function tampil(n) {
        i = (n + slide.length) % slide.length;
        slide.forEach(function (s, k) { s.classList.toggle('aktif', k === i); });
        titik.forEach(function (d, k) { d.classList.toggle('aktif', k === i); });
    }
    kotak.querySelectorAll('[data-arah]').forEach(function (b) {
        b.addEventListener('click', function () { tampil(i + Number(b.getAttribute('data-arah'))); });
    });
    titik.forEach(function (d) {
        d.addEventListener('click', function () { tampil(Number(d.getAttribute('data-ke'))); });
    });
    ['mouseenter', 'focusin'].forEach(function (e) { kotak.addEventListener(e, function () { tahan = true; }); });
    ['mouseleave', 'focusout'].forEach(function (e) { kotak.addEventListener(e, function () { tahan = false; }); });
    if (!kurang) { setInterval(function () { if (!tahan && !document.hidden) { tampil(i + 1); } }, 5500); }
})();
</script>
</body>
</html>
