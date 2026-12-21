@extends('layouts.app')
@section('judul', 'Kuitansi')
@section('subjudul')
<span class="kal-judul-m">Keuangan · {{ $mencari ? 'Hasil pencarian kuitansi' : 'Kuitansi '.$tahun }}</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <form method="GET" action="{{ route('kuitansi.daftar') }}" class="ff-aksi">
        <label for="tahun" class="sr-only">Tahun</label>
        <input id="tahun" class="input" type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" style="width:120px" onchange="this.form.submit()">
        <label for="jenis" class="sr-only">Jenis</label>
        <select id="jenis" class="input" name="jenis" style="width:180px" onchange="this.form.submit()">
            <option value="">Semua jenis</option>
            @foreach (\App\Services\KuitansiService::JENIS as $kunci => $j)
                <option value="{{ $kunci }}" @selected($jenis === $kunci)>{{ $j['nama'] }}</option>
            @endforeach
        </select>
        <label for="cari" class="sr-only">Cari</label>
        <input id="cari" class="input" type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama, nomor, atau jumlah" style="width:240px">
        <label for="dari" class="sr-only">Dari tanggal</label>
        <input id="dari" class="input" type="date" name="dari" value="{{ $dari }}" title="Dari tanggal" style="width:150px">
        <label for="sampai" class="sr-only">Sampai tanggal</label>
        <input id="sampai" class="input" type="date" name="sampai" value="{{ $sampai }}" title="Sampai tanggal" style="width:150px">
        <button class="btn-garis" type="submit">Cari</button>
        @if ($mencari)<a href="{{ route('kuitansi.daftar', ['tahun' => $tahun]) }}" class="btn-garis">Hapus pencarian</a>@endif
    </form>
    <div class="ff-aksi"><a href="{{ route('kuitansi.rekap') }}" class="btn-garis">Rekap per nama</a></div>
    @if ($bisaTerbitkan && $bisaKas)
        <div class="ff-aksi ff-spacer">
            <a href="{{ route('kas.baru', ['jenis' => 'masuk', 'kuitansi' => 1]) }}" class="btn btn-masuk">+ Kas masuk berkuitansi</a>
        </div>
    @elseif ($bisaTerbitkan)
        <div class="ff-aksi ff-spacer">
            <a href="{{ route('kuitansi.baru', ['jenis' => 'infaq']) }}" class="btn-garis">+ Kuitansi infaq</a>
            <a href="{{ route('kuitansi.baru', ['jenis' => 'sedekah']) }}" class="btn">+ Kuitansi sedekah</a>
        </div>
    @endif
@endsection

@section('isi')
<div class="ff-seksi"><h2>{{ $mencari ? 'Hasil pencarian' : 'Daftar kuitansi' }}</h2><span class="meta">{{ $daftar->count() }} kuitansi · terbaru di atas{{ $mencari ? ' · semua tahun' : '' }}</span></div>
<p class="kal-catatan" style="padding:0 var(--pad)">Kuitansi baru diterbitkan dari Buku kas: saat mencatat kas masuk, atau lewat "Buat kuitansi" pada kas masuk yang belum berkuitansi. Di sini untuk mencari, mencetak ulang, dan mengirim ke penyetor.</p>
@if ($daftar->isEmpty())
    <x-kosong :apa="$mencari ? 'Kuitansi tidak ditemukan' : 'Belum ada kuitansi tahun ini'" :lalu="$mencari ? 'Coba kata lain, atau hapus rentang tanggal' : 'Terbitkan dari Buku kas saat mencatat kas masuk'" />
@else
    <table class="tabel">
        <thead><tr><th>Nomor</th><th>Tanggal</th><th class="c-hidden">Donatur</th><th class="num">Jumlah</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($daftar as $k)
            <tr>
                <td class="mono c-utama">{{ $k->nomor }}</td>
                <td>{{ $k->tanggal->format('d/m/Y') }}</td>
                <td class="c-hidden">{{ $k->anonim ? 'Hamba Allah' : ($k->donatur ?? '—') }}</td>
                <td class="num c-kanan">{{ \App\Support\Rupiah::format($k->jumlah) }}</td>
                <td>{{ $k->status === 'aktif' ? 'Aktif' : 'Dibatalkan' }}</td>
                <td class="c-aksi" style="white-space:nowrap">
                    <a href="{{ route('kuitansi.lihat', $k) }}" style="color:var(--primary);text-decoration:underline;font-size:12.5px">Buka</a>
                    <a href="{{ route('kuitansi.pdf', $k) }}" target="_blank" rel="noopener" style="color:var(--primary);text-decoration:underline;font-size:12.5px;margin-left:8px">Cetak</a>
                    @if ($k->status === 'aktif')
                        <a href="https://wa.me/?text={{ rawurlencode('Terima kasih atas '.strtolower(\App\Services\KuitansiService::JENIS[$k->jenis]['nama']).' Anda sebesar '.\App\Support\Rupiah::format($k->jumlah).'. Kuitansi: '.route('kuitansi.unduh', ['token' => $k->token])) }}" target="_blank" rel="noopener" style="color:var(--primary);text-decoration:underline;font-size:12.5px;margin-left:8px">WhatsApp</a>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($bisaAtur)
    <div class="ff-seksi" style="margin-top:28px"><h2>Pengaturan kuitansi</h2></div>
    <form method="POST" action="{{ route('kuitansi.pengaturan') }}" style="display:grid;gap:12px;grid-template-columns:1fr 1fr;max-width:720px;padding:0 var(--pad)">
        @csrf
        <div class="ff-field"><label for="kode">Kode lembaga pada nomor</label><input id="kode" class="input" name="kode_kuitansi" required maxlength="20" value="{{ $kodeLembaga }}"></div>
        <div class="ff-field"><label for="bend">Nama bendahara (tanda tangan)</label><input id="bend" class="input" name="bendahara_nama" maxlength="120" value="{{ $bendahara }}"></div>
        <div class="ff-field"><label for="ambang">Ambang materai (rupiah, 0 = tanpa materai)</label><input id="ambang" class="input" type="number" min="0" name="ambang_materai" required value="{{ $ambangMaterai }}"></div>
        <div style="align-self:end"><button class="btn" type="submit" style="min-height:48px">Simpan pengaturan</button></div>
    </form>
    <p class="kal-catatan" style="padding:0 var(--pad)">Materai bawaannya mati (0), jadi kuitansi infaq tidak diberi materai. Isi ambang hanya bila lembaga memang memerlukannya, sesuai ketentuan yang berlaku.</p>
@endif
@endsection
