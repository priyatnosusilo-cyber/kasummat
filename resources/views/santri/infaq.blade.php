@extends('layouts.app')
@section('judul', 'Infaq pendidikan')
@section('subjudul')
<span class="kal-judul-m">{{ \App\Support\SubLembaga::nama('santri') ?? 'Data santri' }} · tahun ajaran {{ $ta }}/{{ $ta + 1 }}</span>
@endsection
@section('kelas_isi', 'penuh')

@php
    $ringkas = function (int $n): string {
        if ($n >= 1000000) { return rtrim(rtrim(number_format($n / 1000000, 2, ',', ''), '0'), ',').'jt'; }
        if ($n >= 1000) { return rtrim(rtrim(number_format($n / 1000, 1, ',', ''), '0'), ',').'rb'; }
        return (string) $n;
    };
    $namaBulan = fn (string $b) => \Carbon\Carbon::createFromFormat('Y-m-d', $b.'-01')->translatedFormat('F Y');
    $singkatBulan = fn (string $b) => \Carbon\Carbon::createFromFormat('Y-m-d', $b.'-01')->translatedFormat('M');
@endphp

@section('kpi')
<div class="ff-kpi-band" style="--n: {{ $rekap['target'] !== null ? 3 : 2 }}">
    <x-kpi label="Terkumpul" :nilai="\App\Support\Rupiah::format($rekap['terkumpul'])" catatan="Tahun ajaran ini, kuitansi aktif" />
    @if ($rekap['target'] !== null)
        <x-kpi label="Patokan s.d. bulan ini" :nilai="\App\Support\Rupiah::format($rekap['target'])" catatan="Dari tarif kelas, tanpa santri bebas" />
    @endif
    <x-kpi label="Menunggak" :nilai="$rekap['target'] !== null ? $rekap['menunggak'].' santri' : '—'" :catatan="$rekap['target'] !== null ? 'Dari '.count($rekap['baris']).' santri aktif' : 'Isi tarif kelas untuk menghitung'" :tier="$rekap['menunggak'] > 0 ? 'tunggak' : null" />
</div>
@endsection

@section('filter')
    <form method="GET" action="{{ route('santri.infaq') }}" class="ff-aksi inf-filter">
        <label for="ta" class="sr-only">Tahun ajaran</label>
        <select id="ta" class="input" name="ta" onchange="this.form.submit()">
            @foreach ($daftarTa as $t)
                <option value="{{ $t }}" @selected($t === $ta)>TA {{ $t }}/{{ $t + 1 }}</option>
            @endforeach
        </select>
        <label for="kelas-filter" class="sr-only">Filter kelas</label>
        <select id="kelas-filter" class="input" name="kelas" onchange="this.form.submit()">
            <option value="">Semua kelas</option>
            @foreach ($kelas as $k)
                <option value="{{ $k->id }}" @selected($kelasId === $k->id)>{{ $k->nama }}</option>
            @endforeach
        </select>
        <label for="cari" class="sr-only">Cari nama santri</label>
        <input id="cari" class="input" name="cari" value="{{ $cari }}" placeholder="Cari nama">
        <button class="btn-garis" type="submit">Tampilkan</button>
    </form>
    <div class="ff-aksi ff-spacer"><a href="{{ route('santri.daftar') }}" class="btn-garis">Daftar santri</a></div>
@endsection

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

@if ($rekap['baris'] === [])
    <x-kosong apa="Belum ada santri aktif" lalu="Tambahkan santri di menu Data santri dan guru" />
@else
    <p class="kal-catatan" style="margin-top:12px">
        Juli sampai Juni.
        @if ($bisaCatat) Ketuk kotak bulan untuk mencatat pembayaran; setiap pembayaran menerbitkan kuitansi dan masuk kas. @else Ketuk kotak bulan untuk melihat riwayat. @endif
        Nominal bebas, tarif kelas hanya patokan.
    </p>
    <div style="overflow-x:auto;margin-top:10px;padding:0 var(--pad)">
        <table class="inf-mat">
            <thead>
                <tr>
                    <th class="inf-nama">Santri</th>
                    @foreach ($rekap['bulan'] as $b)<th>{{ $singkatBulan($b) }}</th>@endforeach
                    <th>Tunggakan</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($rekap['baris'] as $r)
                @php $s = $r['santri']; $tarif = $s->kelas?->tarif_infaq; @endphp
                <tr>
                    <td class="inf-nama">
                        <strong>{{ $s->nama }}</strong>@if ($s->bebas_infaq) <span class="inf-bebas">Bebas</span>@endif
                        <div class="kal-catatan" style="margin:0">{{ $s->kelas?->nama ?? 'Tanpa kelas' }} · {{ $s->nama_wali }}</div>
                    </td>
                    @foreach ($rekap['bulan'] as $b)
                        @php
                            $sel = $r['per_bulan'][$b];
                            $tempo = $b <= $bulanIni;
                            if ($sel['total'] > 0) { $kelasSel = ($tarif !== null && $sel['total'] < $tarif && ! $s->bebas_infaq) ? 'kurang' : 'ok'; $teks = $ringkas($sel['total']); }
                            elseif ($s->bebas_infaq) { $kelasSel = 'diam'; $teks = '·'; }
                            elseif ($tempo && $tarif !== null) { $kelasSel = 'belum'; $teks = '—'; }
                            else { $kelasSel = 'diam'; $teks = '·'; }
                        @endphp
                        <td data-bln="{{ $singkatBulan($b) }}">
                            <button type="button" class="inf-sel {{ $kelasSel }}" data-inf-buka
                                    data-santri="{{ $s->id }}" data-nama="{{ $s->nama }}" data-wali="{{ $s->nama_wali }}"
                                    data-bulan="{{ $b }}" data-bulan-label="{{ $namaBulan($b) }}"
                                    data-tarif="{{ $tarif ?? '' }}" data-total="{{ $sel['total'] }}"
                                    data-riwayat="{{ json_encode(array_map(fn ($h) => ['tanggal' => $h['tanggal'], 'jumlah' => \App\Support\Rupiah::format($h['jumlah']), 'nomor' => $h['nomor'], 'url' => route('kuitansi.lihat', $h['kuitansi_id']), 'catatan' => $h['catatan']], $sel['riwayat']), JSON_UNESCAPED_UNICODE) }}"
                                    aria-label="{{ $s->nama }}, {{ $namaBulan($b) }}: {{ $sel['total'] > 0 ? \App\Support\Rupiah::format($sel['total']) : 'belum ada pembayaran' }}">{{ $teks }}</button>
                        </td>
                    @endforeach
                    <td class="inf-tung" data-bln="Tunggakan">
                        @if ($r['tunggakan'] === null)
                            <span class="kal-catatan" style="margin:0">{{ $s->bebas_infaq ? 'dibebaskan' : '—' }}</span>
                        @elseif ($r['tunggakan'] > 0)
                            <strong style="color:var(--tunggak-ink)">{{ \App\Support\Rupiah::format($r['tunggakan']) }}</strong>
                        @else
                            <span style="color:var(--lunas-ink)">Lunas</span>
                        @endif
                        @if ($bisaAtur)
                            <form method="POST" action="{{ route('santri.infaq.bebas', $s) }}" style="margin:4px 0 0">
                                @csrf @method('PUT')
                                <button type="submit" class="inf-tautan">{{ $s->bebas_infaq ? 'Cabut bebas' : 'Bebaskan' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="kal-catatan" style="margin-top:8px">Hijau: sudah dibayar. Kuning: kurang dari tarif. Merah (—): belum bayar sampai bulan ini. Titik: belum jatuh tempo atau dibebaskan. Tunggakan dihitung dari awal tahun ajaran.</p>
@endif

@if ($bisaAtur)
    <div class="ff-seksi" style="margin-top:26px"><h2>Tarif per kelas</h2><span class="meta">Opsional, per bulan</span></div>
    <div style="padding:0 var(--pad);margin-top:10px;display:grid;gap:8px;max-width:620px">
        @forelse ($kelas as $k)
            <form method="POST" action="{{ route('santri.infaq.tarif', $k) }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                @csrf @method('PUT')
                <span style="min-width:140px">{{ $k->nama }}</span>
                <label class="sr-only" for="tarif-{{ $k->id }}">Tarif {{ $k->nama }}</label>
                <input id="tarif-{{ $k->id }}" class="input" type="number" min="0" step="1" name="tarif_infaq" value="{{ $k->tarif_infaq }}" placeholder="Tanpa tarif" style="width:160px">
                <button class="btn-garis" type="submit" style="min-height:36px">Simpan</button>
            </form>
        @empty
            <span class="kal-catatan">Belum ada kelas.</span>
        @endforelse
        <p class="kal-catatan" style="margin:0">Kosongkan bila infaq sukarela. Tanpa tarif, kolom tunggakan tidak dihitung.</p>
    </div>
@endif

<dialog id="dlg-inf" class="ff-dialog" aria-labelledby="dlg-inf-judul">
    <h2 id="dlg-inf-judul" style="margin:0;font-size:17px"></h2>
    <p id="dlg-inf-sub" class="kal-catatan" style="margin:2px 0 0"></p>
    <ul id="dlg-inf-riwayat" style="list-style:none;margin:12px 0 0;padding:0;display:grid;gap:6px"></ul>
    @if ($bisaCatat)
        <form method="POST" action="{{ route('santri.infaq.catat') }}" id="dlg-inf-form" style="display:grid;gap:10px;margin-top:14px">
            @csrf
            <input type="hidden" name="santri_id" id="inf-santri">
            <input type="hidden" name="bulan" id="inf-bulan">
            <div class="ff-field"><label for="inf-tanggal">Tanggal bayar</label><input id="inf-tanggal" class="input" type="date" name="tanggal" required value="{{ now()->toDateString() }}"></div>
            <div class="ff-field"><label for="inf-jumlah">Jumlah (rupiah)</label><input id="inf-jumlah" class="input" type="number" min="1" step="1" name="jumlah" required></div>
            <div class="ff-field"><label for="inf-akun">Masuk ke akun</label>
                <select id="inf-akun" class="input" name="akun_id" required>
                    @foreach ($akun as $a)<option value="{{ $a->id }}">{{ $a->nama }}</option>@endforeach
                </select>
            </div>
            <div class="ff-field"><label for="inf-catatan">Catatan (opsional)</label><input id="inf-catatan" class="input" name="catatan" maxlength="200" autocomplete="off" placeholder="Mis. dicicil, titip lewat guru"></div>
            <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap">
                <button type="button" class="btn-garis" data-inf-tutup>Batal</button>
                <button type="submit" class="btn">Catat dan terbitkan kuitansi</button>
            </div>
        </form>
    @else
        <div style="display:flex;justify-content:flex-end;margin-top:14px"><button type="button" class="btn" data-inf-tutup>Tutup</button></div>
    @endif
</dialog>
<script>
(function () {
    var dlg = document.getElementById('dlg-inf');
    if (!dlg) { return; }
    var riwayat = document.getElementById('dlg-inf-riwayat');
    function buka(t) {
        document.getElementById('dlg-inf-judul').textContent = t.getAttribute('data-nama') + ' · ' + t.getAttribute('data-bulan-label');
        var tarif = t.getAttribute('data-tarif');
        var total = parseInt(t.getAttribute('data-total') || '0', 10);
        document.getElementById('dlg-inf-sub').textContent = 'Wali: ' + t.getAttribute('data-wali') + (tarif ? ' · tarif Rp ' + parseInt(tarif, 10).toLocaleString('id-ID') + ' per bulan' : '');
        riwayat.textContent = '';
        JSON.parse(t.getAttribute('data-riwayat') || '[]').forEach(function (h) {
            var li = document.createElement('li');
            li.appendChild(document.createTextNode(h.tanggal + ' · ' + h.jumlah + ' · '));
            var a = document.createElement('a');
            a.href = h.url; a.textContent = h.nomor || 'kuitansi'; a.style.textDecoration = 'underline';
            li.appendChild(a);
            if (h.catatan) { li.appendChild(document.createTextNode(' · ' + h.catatan)); }
            riwayat.appendChild(li);
        });
        if (!riwayat.children.length) {
            var kosong = document.createElement('li');
            kosong.className = 'kal-catatan'; kosong.style.margin = '0';
            kosong.textContent = 'Belum ada pembayaran bulan ini.';
            riwayat.appendChild(kosong);
        }
        var form = document.getElementById('dlg-inf-form');
        if (form) {
            document.getElementById('inf-santri').value = t.getAttribute('data-santri');
            document.getElementById('inf-bulan').value = t.getAttribute('data-bulan');
            var sisa = tarif ? Math.max(0, parseInt(tarif, 10) - total) : 0;
            document.getElementById('inf-jumlah').value = sisa > 0 ? sisa : '';
            document.getElementById('inf-catatan').value = '';
        }
        dlg.showModal();
    }
    document.querySelectorAll('[data-inf-buka]').forEach(function (t) { t.addEventListener('click', function () { buka(t); }); });
    dlg.querySelectorAll('[data-inf-tutup]').forEach(function (b) { b.addEventListener('click', function () { dlg.close(); }); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
})();
</script>
@endsection
