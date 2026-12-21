@extends('layouts.app')
@section('judul', 'Kalender')
@php
    $hariLabel = ['Ahd', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    // Judul: bulan Masehi tebal dan gelap, bulan Hijriah miring berwarna berbeda.
    $judulMasehi = 'Jadwal · '.$bulan->translatedFormat('F Y');
@endphp
@section('subjudul')
<span class="kal-judul-m">{{ $judulMasehi }}</span>@if ($hijriahRentang) <span class="kal-judul-h">{{ $hijriahRentang }}</span>@endif
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <div class="ff-aksi">
        <a href="{{ route('kalender', ['bulan' => $sebelumnya]) }}" class="btn-garis" aria-label="Bulan sebelumnya">‹</a>
        <form method="GET" class="ff-field" style="width:170px">
            <label for="bulan" class="sr-only">Pilih bulan</label>
            <input id="bulan" type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" class="input" onchange="this.form.submit()">
        </form>
        <a href="{{ route('kalender', ['bulan' => $berikutnya]) }}" class="btn-garis" aria-label="Bulan berikutnya">›</a>
    </div>
    @if ($bulanIni !== $bulan->format('Y-m'))
        <div class="ff-aksi">
            <a href="{{ route('kalender') }}" class="btn-garis">Bulan ini</a>
        </div>
    @endif
    <form method="GET" action="{{ route('kalender') }}" class="ff-aksi">
        <label for="hijri" class="sr-only">Pilih bulan Hijriah</label>
        <select id="hijri" name="hijri" class="input" style="width:220px" onchange="this.form.submit()">
            <option value="">Bulan Hijriah</option>
            @foreach ($pilihanHijriah as $p)
                <option value="{{ $p['nilai'] }}" @selected($hijriDipilih === $p['nilai'])>{{ $p['label'] }}</option>
            @endforeach
        </select>
    </form>
    <div class="ff-aksi ff-spacer">
        @if ($bisaTambahAgenda)
            <a href="#tambah-agenda" class="btn">Tambah agenda</a>
        @endif
        <a href="{{ route('kalender.khgt') }}" class="btn-garis">Tentang KHGT</a>
    </div>
@endsection

@section('isi')
@if ($sistemKemenag)
    <p class="kal-catatan" role="note">Kalender pemerintah belum tersedia. Tanggal Hijriah di bawah mengikuti KHGT.</p>
@endif

<div class="ff-kal" role="grid" aria-label="Kalender {{ $bulan->translatedFormat('F Y') }}">
    @foreach ($hariLabel as $h)
        <div class="kal-hari {{ $loop->first ? 'kal-hari-merah' : '' }}" role="columnheader">{{ $h }}</div>
    @endforeach
    @foreach ($sel as $s)
        @php $k = $s['k']; @endphp
        @php
            $agendaHari = $agendaPerTanggal[$s['tanggal']->toDateString()] ?? [];
            $liburHari = $liburPerTanggal[$s['tanggal']->toDateString()] ?? [];
            $merah = $s['tanggal']->isSunday() || $liburHari !== [] || collect($agendaHari)->contains(fn ($a) => in_array($a['kunci'], ['libur', 'hari_besar'], true));
            // Isi popup: hari libur nasional lebih dulu, lalu agenda lembaga.
            $isiPopup = array_merge(array_map(fn ($n) => ['judul' => $n, 'jenis' => 'Hari libur nasional'], $liburHari), $agendaHari);
        @endphp
        <div role="gridcell"
             class="{{ $s['luar'] ? 'kal-luar' : '' }} {{ $s['ini'] ? 'kal-ini' : '' }} {{ $k['ramadan'] ? 'kal-ramadan' : '' }} {{ $merah ? 'kal-merah' : '' }}"
             @if ($s['ini']) aria-current="date" @endif>
            @php $labelTgl = $s['tanggal']->translatedFormat('l, j F Y'); @endphp
            <span class="kal-tgl">
                @if ($isiPopup !== [])
                    <button type="button" class="kal-buka" data-agenda-buka
                            data-tanggal="{{ $labelTgl }}"
                            data-hijriah="{{ $k['hijriah'] !== null ? \App\Support\AngkaArab::ubah($k['tglHijriah']).' '.$k['namaBlHijriah'] : '' }}"
                            data-agenda="{{ json_encode($isiPopup, JSON_UNESCAPED_UNICODE) }}"
                            @if ($bisaTambahAgenda) data-tambah="{{ route('kalender', ['bulan' => $bulan->format('Y-m'), 'tambah' => $s['tanggal']->toDateString()]) }}#tambah-agenda" @endif
                            aria-label="Lihat {{ count($isiPopup) }} keterangan tanggal {{ $labelTgl }}">{{ $s['tanggal']->day }}</button>
                @elseif ($bisaTambahAgenda)
                    <a href="{{ route('kalender', ['bulan' => $bulan->format('Y-m'), 'tambah' => $s['tanggal']->toDateString()]) }}#tambah-agenda"
                       title="Tambah agenda tanggal {{ $s['tanggal']->translatedFormat('j F Y') }}"
                       aria-label="Tambah agenda tanggal {{ $s['tanggal']->translatedFormat('j F Y') }}">{{ $s['tanggal']->day }}</a>
                @else
                    {{ $s['tanggal']->day }}
                @endif
            </span>
            @if ($k['hijriah'] !== null)
                <span class="kal-h">
                    <span class="kal-ar" lang="ar">{{ \App\Support\AngkaArab::ubah($k['tglHijriah']) }}</span>
                    @if ($loop->first || $loop->last || $k['tglHijriah'] === 1){{ $k['namaBlHijriah'] }}@endif
                    @unless ($k['pasti'])<abbr title="Taksiran, di luar tabel resmi KHGT">*</abbr>@endunless
                </span>
            @endif
            <span class="kal-p">{{ $k['pasaran'] }}</span>
            @foreach (array_slice($liburHari, 0, 1) as $namaLibur)
                <span class="kal-libur-nama">{{ $namaLibur }}</span>
            @endforeach
            @foreach (array_slice($agendaHari, 0, 2) as $a)
                <span class="kal-agenda">{{ $a['judul'] }}</span>
            @endforeach
            @if (count($agendaHari) > 2 || count($liburHari) > 1)<span class="kal-agenda kal-lagi">+{{ max(0, count($agendaHari) - 2) + max(0, count($liburHari) - 1) }} lagi</span>@endif
        </div>
    @endforeach
</div>

<dialog id="dlg-agenda" class="ff-dialog" aria-labelledby="dlg-agenda-judul">
    <h2 id="dlg-agenda-judul" style="margin:0;font-size:17px"></h2>
    <p id="dlg-agenda-hijriah" class="kal-catatan" style="margin:2px 0 0"></p>
    <ul id="dlg-agenda-isi" style="list-style:none;margin:14px 0 0;padding:0;display:grid;gap:10px"></ul>
    <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:18px;flex-wrap:wrap">
        <a id="dlg-agenda-tambah" class="btn-garis" href="#" hidden>Tambah agenda tanggal ini</a>
        <button type="button" class="btn" id="dlg-agenda-tutup">Tutup</button>
    </div>
</dialog>
<script>
(function () {
    var dlg = document.getElementById('dlg-agenda');
    if (!dlg) { return; }
    var isi = document.getElementById('dlg-agenda-isi');
    function buka(tombol) {
        var daftar = JSON.parse(tombol.getAttribute('data-agenda') || '[]');
        document.getElementById('dlg-agenda-judul').textContent = tombol.getAttribute('data-tanggal');
        document.getElementById('dlg-agenda-hijriah').textContent = tombol.getAttribute('data-hijriah') || '';
        isi.textContent = '';
        daftar.forEach(function (a) {
            var li = document.createElement('li');
            var judul = document.createElement('strong');
            judul.textContent = a.judul;
            var jenis = document.createElement('span');
            jenis.textContent = a.jenis;
            jenis.className = 'kal-catatan';
            jenis.style.display = 'block';
            jenis.style.margin = '2px 0 0';
            li.appendChild(judul);
            li.appendChild(jenis);
            isi.appendChild(li);
        });
        var tambah = document.getElementById('dlg-agenda-tambah');
        var url = tombol.getAttribute('data-tambah');
        tambah.hidden = !url;
        if (url) { tambah.setAttribute('href', url); }
        dlg.showModal();
    }
    document.querySelectorAll('[data-agenda-buka]').forEach(function (t) {
        t.addEventListener('click', function () { buka(t); });
        var sel = t.closest('.ff-kal > div');
        if (sel) {
            sel.classList.add('kal-berisi');
            sel.addEventListener('click', function (e) { if (e.target === t || t.contains(e.target)) { return; } if (e.target.closest('a')) { return; } buka(t); });
        }
    });
    document.getElementById('dlg-agenda-tutup').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
})();
</script>

<p class="kal-catatan" role="note">Merah: Ahad dan hari libur nasional menurut SKB 3 Menteri (tanpa cuti bersama). Bila tanggal hari besar Islam menurut KHGT berbeda dengan pemerintah, kedua tanggal ditandai merah.</p>

@if ($adaTaksiran)
    <p class="kal-catatan" role="note">* Tanggal bertanda * berada di luar tabel resmi KHGT (aman sampai {{ $batasTabel }}). Jangan dipakai untuk penetapan ibadah.</p>
@endif

@if ($bisaTambahAgenda)
    <div class="ff-seksi" id="tambah-agenda" style="margin-top:24px"><h2>Tambah agenda</h2><a href="{{ route('agenda.daftar', ['bulan' => $bulan->format('Y-m')]) }}" class="meta" style="color:var(--primary);text-decoration:underline">Lihat daftar agenda</a></div>
    <p class="kal-catatan" style="margin-top:8px">Ketuk angka tanggal di kalender untuk mengisi tanggal agenda secara otomatis.</p>
    <form method="POST" action="{{ route('agenda.simpan') }}" class="ff-form-baris" style="--kolom: 1fr 2fr 1fr auto; margin-top:12px">
        @csrf
        <div class="ff-field"><label for="kal-tgl">Tanggal</label><input id="kal-tgl" class="input" type="date" name="tanggal" required value="{{ $tanggalTambah }}"></div>
        <div class="ff-field"><label for="kal-jdl">Judul</label><input id="kal-jdl" class="input" name="judul" required maxlength="150" placeholder="Contoh: Libur Idul Adha"></div>
        <div class="ff-field"><label for="kal-jns">Jenis</label>
            <select id="kal-jns" class="input" name="jenis">
                @foreach ($jenisAgenda as $kunci => $label)<option value="{{ $kunci }}">{{ $label }}</option>@endforeach
            </select>
        </div>
        <button class="btn" type="submit">Tambah agenda</button>
    </form>
@endif
@endsection
