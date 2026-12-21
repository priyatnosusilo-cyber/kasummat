@extends('layouts.app')
@section('judul', 'Data lembaga')
@section('subjudul')
<span class="kal-judul-m">Pengaturan · {{ $lembaga->nama }}</span>
@endsection
@section('kelas_isi', 'penuh')

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

<div class="ff-seksi" id="data"><h2>Data lembaga</h2><span class="meta">Perbaiki bila ada yang salah tulis saat mendaftar</span></div>
<form method="POST" action="{{ route('lembaga.data.simpan') }}" style="padding:0 var(--pad) 8px;max-width:720px;display:grid;gap:12px">
    @csrf
    @method('PUT')
    <div class="ff-field">
        <label for="nama_lembaga">Nama lembaga</label>
        <input id="nama_lembaga" class="input" name="nama" value="{{ old('nama', $lembaga->nama) }}" required maxlength="150" autocomplete="off">
    </div>
    <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
        <div class="ff-field">
            <label for="tipe">Tipe lembaga</label>
            <select id="tipe" class="input" name="tipe" required>
                @foreach (\App\Support\Lembaga::TIPE as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(old('tipe', $lembaga->tipe) === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="ff-field">
            <label for="ormas">Ormas</label>
            <select id="ormas" class="input" name="ormas">
                <option value="">Belum dipilih</option>
                @foreach (\App\Support\Lembaga::ORMAS as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(old('ormas', $lembaga->ormas) === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="ff-field">
            <label for="sistem_hijriah">Kalender Hijriah</label>
            <select id="sistem_hijriah" class="input" name="sistem_hijriah" required>
                @foreach (\App\Support\Lembaga::HIJRIAH as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(old('sistem_hijriah', $lembaga->sistem_hijriah) === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @if ($indukPilihan->isNotEmpty())
            <div class="ff-field">
                <label for="induk_id">Induk lembaga (opsional)</label>
                <select id="induk_id" class="input" name="induk_id">
                    <option value="">Tanpa induk</option>
                    @foreach ($indukPilihan as $induk)
                        <option value="{{ $induk->id }}" @selected(old('induk_id', $lembaga->parent_id) === $induk->id)>{{ $induk->nama }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>
    <div class="ff-field">
        <label for="alamat">Alamat rumah / gedung</label>
        <input id="alamat" class="input" name="alamat" value="{{ old('alamat', $lembaga->alamat) }}" maxlength="255" autocomplete="off">
    </div>
    <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
        <div class="ff-field">
            <label for="lintang">Lintang (opsional)</label>
            <input id="lintang" class="input" type="number" step="any" name="lintang" value="{{ old('lintang', $lembaga->lintang) }}">
        </div>
        <div class="ff-field">
            <label for="bujur">Bujur (opsional)</label>
            <input id="bujur" class="input" type="number" step="any" name="bujur" value="{{ old('bujur', $lembaga->bujur) }}">
        </div>
        <div class="ff-field">
            <label for="penyalur">Penyalur zakat fitrah</label>
            <input id="penyalur" class="input" name="penyalur" value="{{ old('penyalur', $lembaga->penyalur) }}" maxlength="120" autocomplete="off">
        </div>
        <div class="ff-field">
            <label for="nomor_mandat">Nomor mandat (jika ada)</label>
            <input id="nomor_mandat" class="input" name="nomor_mandat" value="{{ old('nomor_mandat', $lembaga->nomor_mandat) }}" maxlength="60" autocomplete="off">
        </div>
    </div>
    <p class="kal-catatan" style="margin:0;overflow-wrap:anywhere">Alamat web (link) <b>{{ url('l/'.$lembaga->getTenantKey()) }}</b> tidak bisa diubah, karena link yang sudah dibagikan akan putus.</p>
    <div><button class="btn" type="submit" style="min-height:48px">Simpan data lembaga</button></div>
</form>

<div class="ff-seksi" id="warna"><h2>Warna tampilan</h2><span class="meta">Dipakai semua pengurus dan halaman publik</span></div>
<form method="POST" action="{{ route('lembaga.warna.simpan') }}" style="padding:0 var(--pad) 8px;max-width:720px;display:grid;gap:12px">
    @csrf
    <fieldset class="ff-warna">
        <legend class="kal-catatan" style="margin-bottom:8px;padding:0">Menu samping dan tombol ikut warna ini. PDF dan kuitansi tidak berubah.</legend>
        @foreach (\App\Support\TemaWarna::PILIHAN as $kunci => [$label, $samping, $tombol])
            <label>
                <input type="radio" name="warna" value="{{ $kunci }}" @checked(\App\Support\TemaWarna::aktif() === $kunci) required>
                <i aria-hidden="true" style="background:linear-gradient(90deg, {{ $samping }} 50%, {{ $tombol === $samping ? $samping : $tombol }} 50%)"></i>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </fieldset>
    <div><button class="btn" type="submit" style="min-height:48px">Simpan warna</button></div>
</form>

<div class="ff-seksi"><h2>Logo lembaga</h2><span class="meta">PNG atau JPG, maks. 2 MB</span></div>
<div style="padding:0 var(--pad) 8px;max-width:720px;display:grid;gap:12px">
    <p class="kal-catatan" style="margin:0">Logo tampil di menu kiri menggantikan inisial nama lembaga. PNG dengan latar transparan dan berbentuk persegi paling rapi.</p>
    @if ($adaLogo)
        <div style="display:flex;align-items:center;gap:14px">
            <img src="{{ route('lembaga.logo') }}" alt="Logo {{ $lembaga->nama }}" style="width:72px;height:72px;object-fit:contain;border:1px solid var(--hairline-strong);border-radius:10px;padding:4px;background:#fff">
            <form method="POST" action="{{ route('lembaga.logo.hapus') }}">
                @csrf
                @method('DELETE')
                <button class="btn-garis bahaya" type="submit" style="min-height:44px">Hapus logo</button>
            </form>
        </div>
    @endif
    <form method="POST" action="{{ route('lembaga.logo.simpan') }}" enctype="multipart/form-data" style="display:grid;gap:10px;grid-template-columns:1fr auto;align-items:end">
        @csrf
        <div class="ff-field">
            <label for="logo">{{ $adaLogo ? 'Ganti logo' : 'Unggah logo' }}</label>
            <x-berkas id="logo" name="logo" accept=".png,.jpg,.jpeg" required :kamera="false" />
            @error('logo')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
        </div>
        <button class="btn" type="submit" style="min-height:48px">Simpan logo</button>
    </form>
</div>

<div class="ff-seksi" style="margin-top:28px" id="sub-lembaga"><h2>Sub lembaga</h2><span class="meta">Mis. masjid dan TPQ di bawah lembaga ini</span></div>
<p class="kal-catatan" style="margin:8px var(--pad) 0">Keuangan tetap satu buku kas. Tiap sub lembaga punya pos dan saldo sendiri. Namanya tampil di bawah nama lembaga pada kuitansi dan halaman terkait.</p>
@error('unit')<p class="ff-galat" role="alert" style="margin:8px var(--pad) 0">{{ $message }}</p>@enderror
@error('nama')<p class="ff-galat" role="alert" style="margin:8px var(--pad) 0">{{ $message }}</p>@enderror

@foreach ($daftarUnit as $u)
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:10px;padding:0 var(--pad)">
        <form method="POST" action="{{ route('lembaga.unit.ubah', $u) }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            @csrf @method('PUT')
            <label class="sr-only" for="unit-nama-{{ $u->id }}">Nama sub lembaga</label>
            <input id="unit-nama-{{ $u->id }}" class="input" name="nama" required maxlength="120" value="{{ $u->nama }}" style="width:220px">
            <label class="sr-only" for="unit-jenis-{{ $u->id }}">Jenis</label>
            <select id="unit-jenis-{{ $u->id }}" class="input" name="jenis" style="width:170px">
                @foreach (\App\Models\Unit::JENIS as $kunci => $label)<option value="{{ $kunci }}" @selected($u->jenis === $kunci)>{{ $label }}</option>@endforeach
            </select>
            <label style="display:flex;gap:6px;align-items:center;font-size:13px"><input type="checkbox" name="aktif" value="1" @checked($u->aktif)> Aktif</label>
            <button class="btn-garis" type="submit">Simpan</button>
        </form>
        <form method="POST" action="{{ route('lembaga.unit.hapus', $u) }}">
            @csrf @method('DELETE')
            <button class="btn-garis bahaya" type="submit" aria-label="Hapus {{ $u->nama }}">Hapus</button>
        </form>
    </div>
@endforeach

<form method="POST" action="{{ route('lembaga.unit.simpan') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;margin:12px var(--pad) 0">
    @csrf
    <div class="ff-field" style="width:220px"><label for="unit-baru">Nama sub lembaga baru</label><input id="unit-baru" class="input" name="nama" required maxlength="120" placeholder="Mis. TPQ Al Falah"></div>
    <div class="ff-field" style="width:170px"><label for="unit-baru-jenis">Jenis</label>
        <select id="unit-baru-jenis" class="input" name="jenis">
            @foreach (\App\Models\Unit::JENIS as $kunci => $label)<option value="{{ $kunci }}">{{ $label }}</option>@endforeach
        </select>
    </div>
    <button class="btn" type="submit">+ Tambah</button>
</form>

@if ($daftarUnit->where('aktif', true)->isNotEmpty() && $kegiatanUnit !== [])
    <form method="POST" action="{{ route('lembaga.unit-kegiatan.simpan') }}" style="display:grid;gap:10px;margin:18px var(--pad) 0;max-width:560px">
        @csrf
        <b>Nama per kegiatan</b>
        @foreach ($kegiatanUnit as $kunci => $k)
            <div class="ff-field">
                <label for="keg-{{ $kunci }}">{{ $k[0] }}</label>
                <select id="keg-{{ $kunci }}" class="input" name="kegiatan[{{ $kunci }}]">
                    <option value="">Nama lembaga saja</option>
                    @foreach ($daftarUnit->where('aktif', true) as $u)<option value="{{ $u->id }}" @selected($unitKegiatan[$kunci] === $u->id)>{{ $u->nama }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <p class="kal-catatan" style="margin:0">Infaq pendidikan yang dicatat setelah ini masuk ke pos unit santri. Transaksi lama tetap di pos semula.</p>
        <div><button class="btn" type="submit">Simpan nama per kegiatan</button></div>
    </form>
@endif

<div class="ff-seksi" style="margin-top:28px"><h2>Halaman depan publik</h2><span class="meta">Tanpa login</span></div>
<form method="POST" action="{{ route('lembaga.halaman-publik.simpan') }}" style="display:grid;gap:8px;padding:0 var(--pad) 8px;max-width:720px">
    @csrf
    <p class="kal-catatan" style="margin:0">Pilih bagian yang boleh dilihat siapa saja saat membuka alamat lembaga. Bagian yang modulnya belum aktif tidak akan tampil walau dicentang.</p>
    <label style="display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border:1px solid var(--hairline-strong);border-radius:var(--r-control);cursor:pointer">
        <input type="checkbox" name="depan" value="1" @checked($publikDepan) style="margin-top:4px">
        <span><b>Halaman depan jadi halaman pertama</b><br><span class="kal-catatan">Alamat lembaga membuka halaman publik lebih dulu, dengan tombol Masuk pengurus. Bila dimatikan, alamat lembaga langsung ke halaman masuk.</span></span>
    </label>
    @foreach ($bagianPublik as $kunci => [$namaBagian, $ketBagian])
        <label style="display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border:1px solid var(--hairline-strong);border-radius:var(--r-control);cursor:pointer">
            <input type="checkbox" name="bagian[]" value="{{ $kunci }}" @checked(in_array($kunci, $publikAktif, true)) style="margin-top:4px">
            <span><b>{{ $namaBagian }}</b>@unless ($publikTersedia[$kunci]) <span class="kal-catatan">(modul belum aktif)</span>@endunless<br><span class="kal-catatan">{{ $ketBagian }}</span></span>
        </label>
    @endforeach
    <label style="display:flex;gap:12px;align-items:flex-start;padding:10px 14px;cursor:pointer">
        <input type="checkbox" name="santri_kelas" value="1" @checked($publikSantriKelas) style="margin-top:4px">
        <span>Jumlah santri dirinci per kelas</span>
    </label>
    @if ($daftarProyek->isNotEmpty())
        <p class="kal-catatan" style="margin:6px 0 0"><b>Proyek yang ditampilkan</b> (berlaku bila bagian Proyek dicentang)</p>
        @foreach ($daftarProyek as $p)
            <label style="display:flex;gap:10px;align-items:center;padding:6px 14px;cursor:pointer">
                <input type="checkbox" name="proyek[]" value="{{ $p->id }}" @checked($p->tampil_publik)>
                <span>{{ $p->nama }} <span class="kal-catatan">({{ \App\Models\Proyek::STATUS[$p->status] ?? $p->status }})</span></span>
            </label>
        @endforeach
    @endif
    <div><button class="btn" type="submit" style="min-height:48px">Simpan halaman publik</button></div>
</form>

<div class="ff-seksi" style="margin-top:28px"><h2>Laporan untuk jamaah</h2><span class="meta">Bisa dilihat tanpa login</span></div>
<form method="POST" action="{{ route('lembaga.laporan-jamaah.simpan') }}" style="display:grid;gap:10px;padding:0 var(--pad) 8px;max-width:720px">
    @csrf
    <p class="kal-catatan" style="margin:0">Jamaah membuka laporan bulanan lewat halaman jamaah. Pilih seberapa rinci laporan yang boleh mereka lihat. Nama donatur tidak pernah ditampilkan.</p>
    @foreach ([
        ['ringkasan', 'Ringkasan saja', 'Saldo dan total per kelompok. Pilihan bawaan dan cocok untuk lembaga yang belum siap.'],
        ['rincian', 'Rincian transaksi', 'Setiap transaksi dengan tanggal, uraian, kategori, dan saldo berjalan. Tanpa bukti.'],
        ['rincian_bukti', 'Rincian + bukti', 'Seperti rincian, ditambah tautan untuk membuka nota atau PDF bukti setiap transaksi.'],
    ] as [$nilaiLevel, $namaLevel, $keteranganLevel])
        <label style="display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border:1px solid {{ $levelLaporan === $nilaiLevel ? 'var(--primary)' : 'var(--hairline-strong)' }};border-radius:var(--r-control);cursor:pointer">
            <input type="radio" name="level" value="{{ $nilaiLevel }}" @checked($levelLaporan === $nilaiLevel) style="margin-top:4px">
            <span><b>{{ $namaLevel }}</b><br><span class="kal-catatan">{{ $keteranganLevel }}</span></span>
        </label>
    @endforeach
    <div><button class="btn" type="submit" style="min-height:48px">Simpan pilihan</button></div>
</form>

<div class="ff-seksi" style="margin-top:28px"><h2>Unduh semua data</h2><span class="meta">ZIP berisi Excel dan PDF</span></div>
<div style="padding:0 var(--pad) 8px;max-width:720px">
    <p class="kal-catatan" style="margin:0 0 12px">Berkas ZIP berisi buku data (Excel: akun, kategori, transaksi, kuitansi, takmir, petugas, jadwal, dan pengumuman), laporan kas per bulan (PDF), dan salinan kuitansi (PDF).</p>
    <a href="{{ route('lembaga.ekspor') }}" class="btn" style="min-height:48px;display:inline-flex;align-items:center">Unduh semua data (ZIP)</a>
</div>

<div class="ff-seksi" style="margin-top:28px"><h2>Hapus lembaga</h2><span class="meta">Masa tenggang {{ \App\Http\Controllers\LembagaController::MASA_TENGGANG_HARI }} hari</span></div>
<div style="padding:0 var(--pad);max-width:720px">
    @if ($dihapusPada)
        <p class="ff-galat" role="alert" style="margin:0 0 12px;padding-left:0;padding-right:0">
            Lembaga ini dijadwalkan dihapus pada {{ $dihapusPada->translatedFormat('d F Y') }}. Database dan semua datanya akan dihapus pada tanggal itu.
        </p>
        <form method="POST" action="{{ route('lembaga.batal-hapus') }}">
            @csrf
            @method('DELETE')
            <button class="btn-garis" type="submit" style="min-height:48px">Batalkan penghapusan</button>
        </form>
    @else
        <p class="kal-catatan" style="margin:0 0 12px">Hapus lembaga hanya dilakukan ketua. Setelah diajukan, lembaga masih bisa dibatalkan selama {{ \App\Http\Controllers\LembagaController::MASA_TENGGANG_HARI }} hari. Unduh data dulu bila ingin menyimpan salinan.</p>
        <form method="POST" action="{{ route('lembaga.hapus') }}" style="display:grid;gap:12px;max-width:420px">
            @csrf
            <div class="ff-field">
                <label for="konfirmasi">Ketik kode lembaga <b>{{ $lembaga->getTenantKey() }}</b> untuk konfirmasi</label>
                <input id="konfirmasi" class="input" name="konfirmasi" required autocomplete="off">
            </div>
            <div><button class="btn-garis bahaya" type="submit" style="min-height:48px">Ajukan hapus lembaga</button></div>
        </form>
    @endif
</div>
@endsection
