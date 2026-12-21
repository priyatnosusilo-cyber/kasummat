@extends('layouts.app')
@section('judul', 'Ringkasan rapat')
@section('subjudul')
<span class="kal-judul-m">{{ $rapat->tanggal->translatedFormat('d F Y') }}</span>
@endsection
@section('kembali', route('rapat.daftar'))
@section('kembali_teks', 'Rapat')
@section('kelas_isi', 'penuh')

@section('isi')
<div class="ff-pad-rapat" style="padding:0 var(--pad);display:grid;gap:14px;margin-top:14px;max-width:760px">
    <h2 style="margin:0;font-size:18px;color:var(--text)">{{ $rapat->judul }}</h2>
    <div><div class="ff-field">Agenda</div><div style="white-space:pre-line">{{ $rapat->agenda ?: '—' }}</div></div>
    <div><div class="ff-field">Peserta</div><div style="white-space:pre-line">{{ $rapat->peserta ?: '—' }}</div></div>
    <div><div class="ff-field">Keputusan</div><div style="white-space:pre-line">{{ $rapat->keputusan ?: '—' }}</div></div>
</div>

<div class="ff-seksi" style="margin-top:24px"><h2>Tindak lanjut</h2><span class="meta">{{ $rapat->tindakLanjut->count() }} item</span></div>
@if ($rapat->tindakLanjut->isEmpty())
    <x-kosong apa="Belum ada tindak lanjut" />
@else
    <table class="tabel">
        <thead><tr><th>Uraian</th><th class="c-hidden">Penanggung jawab</th><th>Tenggat</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($rapat->tindakLanjut as $t)
            <tr>
                <td class="c-utama">{{ $t->uraian }}</td>
                <td class="c-hidden">{{ $t->penanggung_jawab ?? '—' }}</td>
                <td class="mono">{{ $t->tenggat?->format('d/m/Y') ?? '—' }}</td>
                <td>
                    @if ($bisaUbah)
                        <form method="POST" action="{{ route('rapat.tindak-lanjut.status', $t) }}" style="display:flex;gap:6px;align-items:center">
                            @csrf
                            @method('PUT')
                            <select name="status" class="input" style="width:140px" onchange="this.form.submit()" aria-label="Status tindak lanjut">
                                @foreach ($status as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected($t->status === $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    @else
                        {{ $status[$t->status] ?? $t->status }}
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($bisaUbah)
    <form method="POST" action="{{ route('rapat.tindak-lanjut.simpan', $rapat) }}" style="display:grid;gap:12px;grid-template-columns:2fr 1fr 1fr auto;align-items:end;margin:16px var(--pad) 0;max-width:900px">
        @csrf
        <div class="ff-field"><label for="uraian">Uraian</label><input id="uraian" class="input" name="uraian" required maxlength="255"></div>
        <div class="ff-field"><label for="pj">Penanggung jawab</label><input id="pj" class="input" name="penanggung_jawab" maxlength="120"></div>
        <div class="ff-field"><label for="tenggat">Tenggat</label><input id="tenggat" class="input" type="date" name="tenggat"></div>
        <button class="btn" type="submit">Tambah</button>
    </form>
@endif
@endsection
