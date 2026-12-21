@extends('layouts.app')
@section('judul', 'Tabungan qurban')
@section('subjudul')
<span class="kal-judul-m">{{ \App\Support\SubLembaga::nama('qurban') ?? 'Keuangan' }} · titipan penabung</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <form method="GET" action="{{ route('qurban.daftar') }}" class="ff-aksi" style="flex-wrap:wrap">
        <label for="cari" class="sr-only">Cari nama penabung</label>
        <input id="cari" class="input" name="cari" value="{{ $cari }}" placeholder="Ketik nama penabung" style="flex:1 1 190px;max-width:240px">
        <label for="saring" class="sr-only">Saring penabung</label>
        <select id="saring" class="input" name="saring" style="flex:1 1 170px;max-width:210px">
            <option value="">Semua penabung</option>
            <option value="belum" @selected($saring === 'belum')>Belum penuh target</option>
            <option value="lunas" @selected($saring === 'lunas')>Target terpenuhi</option>
            <option value="kosong" @selected($saring === 'kosong')>Belum menyetor</option>
        </select>
        <label for="urut" class="sr-only">Urutan nama</label>
        <select id="urut" class="input" name="urut" style="flex:1 1 130px;max-width:160px">
            <option value="a-z" @selected($urut === 'a-z')>Nama A-Z</option>
            <option value="z-a" @selected($urut === 'z-a')>Nama Z-A</option>
        </select>
        <button class="btn-garis" type="submit">Tampilkan</button>
        @if ($cari !== '' || $saring !== '' || $urut !== 'a-z')<a href="{{ route('qurban.daftar') }}" class="btn-garis">Bersihkan</a>@endif
    </form>
    <div class="ff-aksi ff-spacer">
        @if ($bisaUbah)<a href="{{ route('impor') }}#impor-qurban" class="btn-garis">Impor dari Excel</a>@endif
        <a href="{{ route('qurban.laporan.pdf') }}" class="btn-garis">Unduh laporan PDF</a>
    </div>
@endsection

@section('kpi')
<div class="ff-kpi-band" style="--n: 2">
    <x-kpi label="Titipan qurban" :nilai="\App\Support\Rupiah::format($totalTitipan)" catatan="Dana penabung, bukan pendapatan" />
    <x-kpi label="Penabung" :nilai="(string) $jumlahSemua" catatan="Orang" />
</div>
@endsection

@section('isi')
<div style="padding:0 var(--pad)">
    @if ($errors->any())<p class="ff-galat" role="alert">{{ $errors->first() }}</p>@endif
    <p class="kal-catatan" style="margin:14px 0 0">Setoran penabung adalah titipan, bukan pendapatan. Saat hewan dibeli, dana titipan dipindah ke proyek kurban.</p>
</div>

<div class="ff-seksi" style="margin-top:14px"><h2>Daftar penabung</h2><span class="meta">{{ $daftar->count() }} dari {{ $jumlahSemua }} orang</span></div>
@if ($daftar->isEmpty())
    <x-kosong apa="{{ $jumlahSemua > 0 ? 'Tidak ada penabung yang cocok' : 'Belum ada penabung qurban' }}" lalu="{{ $jumlahSemua > 0 ? 'Ubah saringan di atas' : 'Tambahkan penabung di bawah' }}" />
@else
    <table class="tabel">
        <thead><tr><th>Penabung</th><th class="num">Target</th><th class="num">Titipan</th><th class="c-hidden">Progres</th>@if ($bisaUbah)<th>Aksi</th>@endif</tr></thead>
        <tbody>
        @foreach ($daftar as $row)
            @php $p = $row['penabung']; $saldo = $row['saldo']; @endphp
            <tr>
                <td class="c-utama">{{ $p->nama }}</td>
                <td class="num c-sub" data-label="Target">{{ \App\Support\Rupiah::format($p->target) }}</td>
                <td class="num c-kanan">{{ \App\Support\Rupiah::format($saldo) }}</td>
                <td class="c-hidden">{{ $p->target > 0 ? min(100, round($saldo / $p->target * 100)).'%' : '—' }}</td>
                @if ($bisaUbah)
                    <td class="c-aksi">
                        <details>
                            <summary style="font-size:12.5px;color:var(--primary);text-decoration:underline;cursor:pointer">Transaksi</summary>
                            <div style="display:grid;gap:10px;min-width:260px;margin-top:8px">
                                <form method="POST" action="{{ route('qurban.setor', $p) }}" enctype="multipart/form-data" style="display:grid;gap:6px">
                                    @csrf
                                    <strong style="font-size:12px">Setor</strong>
                                    <input class="input" type="date" name="tanggal" required value="{{ now()->toDateString() }}">
                                    <select class="input" name="akun_id" required>@foreach ($akun as $a)<option value="{{ $a->id }}">{{ $a->nama }}</option>@endforeach</select>
                                    <input class="input" type="number" min="1" name="nilai" required placeholder="Nilai (Rp)">
                                    <x-berkas name="bukti" accept=".jpg,.jpeg,.png,.pdf" />
                                    <button class="btn btn-masuk" type="submit">Catat setoran</button>
                                </form>
                                <form method="POST" action="{{ route('qurban.kembali', $p) }}" style="display:grid;gap:6px">
                                    @csrf
                                    <strong style="font-size:12px">Kembalikan dana</strong>
                                    <input class="input" type="date" name="tanggal" required value="{{ now()->toDateString() }}">
                                    <select class="input" name="akun_id" required>@foreach ($akun as $a)<option value="{{ $a->id }}">{{ $a->nama }}</option>@endforeach</select>
                                    <input class="input" type="number" min="1" name="nilai" required placeholder="Nilai (Rp)">
                                    <button class="btn btn-keluar" type="submit">Kembalikan</button>
                                </form>
                                @if ($proyekKurban->isNotEmpty())
                                <form method="POST" action="{{ route('qurban.pakai', $p) }}" style="display:grid;gap:6px">
                                    @csrf
                                    <strong style="font-size:12px">Dipakai beli hewan</strong>
                                    <input class="input" type="date" name="tanggal" required value="{{ now()->toDateString() }}">
                                    <select class="input" name="akun_id" required>@foreach ($akun as $a)<option value="{{ $a->id }}">{{ $a->nama }}</option>@endforeach</select>
                                    <select class="input" name="proyek_id" required>@foreach ($proyekKurban as $pk)<option value="{{ $pk->id }}">{{ $pk->nama }}</option>@endforeach</select>
                                    <input class="input" type="number" min="1" name="nilai" required placeholder="Nilai (Rp)">
                                    <button class="btn btn-keluar" type="submit">Catat pemakaian</button>
                                </form>
                                @endif
                                @if ($row['bisaHapus'])
                                    <form method="POST" action="{{ route('qurban.penabung.hapus', $p) }}" onsubmit="return confirm('Hapus penabung {{ addslashes($p->nama) }}? Belum ada setoran atas namanya.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn-garis" type="submit" style="color:#b91c1c;border-color:#b91c1c;width:100%">Hapus penabung</button>
                                    </form>
                                @endif
                            </div>
                        </details>
                    </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($setoran->isNotEmpty())
    <div class="ff-seksi" style="margin-top:24px"><h2>Riwayat setoran</h2><span class="meta">{{ $setoran->count() }} setoran</span></div>
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Penabung</th><th class="c-hidden">Nomor</th><th class="num">Nilai</th><th>Tanda terima</th></tr></thead>
        <tbody>
        @foreach ($setoran as $s)
            <tr>
                <td class="c-sub" data-label="Tanggal">{{ $s->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama">{{ $s->penabung?->nama }}</td>
                <td class="c-hidden">{{ $nomorTandaTerima[$s->id] }}</td>
                <td class="num c-kanan">{{ \App\Support\Rupiah::format($s->nilai) }}</td>
                <td class="c-aksi"><a href="{{ route('qurban.tanda-terima', $s) }}" style="color:var(--primary);text-decoration:underline;font-size:12.5px">Unduh PDF</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($bisaUbah)
    <div class="ff-seksi" style="margin-top:24px"><h2>Tambah penabung</h2></div>
    <form method="POST" action="{{ route('qurban.penabung.simpan') }}" style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));align-items:end;padding:0 var(--pad);max-width:960px">
        @csrf
        <x-pilih-jamaah :jamaah="$jamaah" id="cari-jm" />
        <div class="ff-field"><label for="nm">Atau nama</label><input id="nm" class="input" name="nama" maxlength="120"></div>
        <div class="ff-field"><label for="tg">Target (Rp)</label><input id="tg" class="input" type="number" min="0" name="target" required value="3500000"></div>
        <button class="btn" type="submit" style="min-height:48px">Tambah penabung</button>
    </form>
@endif
@endsection
