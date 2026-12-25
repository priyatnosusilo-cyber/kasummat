@extends('layouts.app')
@section('judul', 'Pengguna dan akses')
@section('subjudul')
<span class="kal-judul-m">Pengaturan · peran dan tab yang boleh dibuka</span>
@endsection
@section('kembali', route('modul'))
@section('kembali_teks', 'Modul')

@section('isi')
<p class="kal-catatan" style="margin:14px 0 0">Ketua selalu bisa membuka semua tab. Untuk pengguna lain, centang tab yang boleh mereka buka. Peran menentukan apa yang boleh diubah di dalam tab itu.</p>

@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

@if ($kunciBaru)
    <section class="ff-kunci-baru" aria-labelledby="kunci-baru-judul" style="margin:14px var(--pad) 0;padding:16px;border:1px solid var(--border, #d5e6ec);border-radius:12px;display:flex;gap:18px;flex-wrap:wrap;align-items:center">
        <img src="{{ $kunciBaru['qr'] }}" width="170" height="170" alt="QR tautan masuk {{ $kunciBaru['nama'] }}" style="background:#fff;border-radius:8px">
        <div style="flex:1 1 260px;display:grid;gap:8px">
            <h2 id="kunci-baru-judul" style="margin:0;font-size:16px">Tautan masuk untuk {{ $kunciBaru['nama'] }}</h2>
            <p class="kal-catatan" style="margin:0">Minta {{ $kunciBaru['nama'] }} memindai QR ini dengan kamera HP-nya, atau kirim tautannya lewat WhatsApp. Berlaku {{ \App\Services\KunciHpService::JAM_TAUTAN }} jam dan hanya sekali pakai. Tautan hanya tampil sekali di sini; bila hilang, buat lagi.</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a href="{{ $kunciBaru['wa'] }}" target="_blank" rel="noopener" class="btn btn-masuk" style="min-height:44px">Kirim lewat WhatsApp</a>
                <button type="button" class="btn-garis" style="min-height:44px" onclick="var b=this;navigator.clipboard?navigator.clipboard.writeText('{{ $kunciBaru['url'] }}').then(function(){b.textContent='Tautan disalin'}):window.prompt('Salin tautan ini:','{{ $kunciBaru['url'] }}')">Salin tautan</button>
            </div>
        </div>
    </section>
@endif
<div class="ff-seksi" style="margin-top:14px"><h2>Daftar pengguna</h2><span class="meta">{{ $daftar->count() }} orang</span></div>
<div style="overflow-x:auto">
<table class="tabel">
    <thead><tr><th>Nama</th><th>Peran</th><th>Tab yang boleh dibuka</th><th></th></tr></thead>
    <tbody>
    @foreach ($daftar as $u)
        @php $peranSekarang = $u->getRoleNames()->first() ?? 'petugas-kas'; $tabAktif = $u->tab_akses ?? \App\Support\TabAkses::untuk($u); @endphp
        <tr>
            <td colspan="4" style="padding:0">
                <form method="POST" action="{{ route('pengguna.ubah', $u) }}" class="ff-akses-baris">
                    @csrf
                    @method('PUT')
                    <div>
                        <div class="c-utama" style="font-weight:600">{{ $u->name }}@if ($u->nonaktif())<span class="ff-lencana-nonaktif">Nonaktif</span>@endif</div>
                        <div class="id">{{ $u->email }}</div>
                        <select class="input" name="peran" aria-label="Peran {{ $u->name }}" style="margin-top:6px">
                            @foreach ($peran as $kunci => $label)
                                <option value="{{ $kunci }}" @selected($peranSekarang === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px 16px">
                        @foreach ($tab as $kunci => $label)
                            <label style="display:flex;gap:6px;align-items:center;font-size:13.5px;white-space:nowrap">
                                <input type="checkbox" name="tabs[]" value="{{ $kunci }}" @checked(in_array($kunci, $tabAktif, true))> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <button class="btn" type="submit" style="min-height:44px">Simpan</button>
                </form>
                <div class="ff-akun-aksi">
                    @if ($u->id === auth()->id())
                        <a href="{{ route('akun.sandi') }}" class="btn-garis" style="min-height:40px">Ganti kata sandi saya</a>
                    @else
                        <details>
                            <summary>Reset kata sandi</summary>
                            <form method="POST" action="{{ route('pengguna.sandi', $u) }}">
                                @csrf
                                @method('PUT')
                                <div class="ff-field">
                                    <label for="sandi-{{ $u->id }}">Kata sandi baru {{ $u->name }} (minimal 8)</label>
                                    <input id="sandi-{{ $u->id }}" class="input" type="password" name="password" required minlength="8" autocomplete="new-password">
                                </div>
                                <button class="btn" type="submit" style="min-height:44px">Simpan kata sandi baru</button>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('pengguna.status', $u) }}" @if (! $u->nonaktif()) onsubmit="return confirm('Nonaktifkan {{ addslashes($u->name) }}? Orang ini tidak bisa masuk lagi, riwayat catatannya tetap ada.')" @endif>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="aksi" value="{{ $u->nonaktif() ? 'aktifkan' : 'nonaktifkan' }}">
                            <button class="btn-garis" type="submit" style="min-height:40px">{{ $u->nonaktif() ? 'Aktifkan kembali' : 'Nonaktifkan' }}</button>
                        </form>
                        @if (! $u->hasRole('ketua') && ! $u->nonaktif())
                            @php $kunciU = $kunciHp->get($u->id, collect()); $hpAktif = $kunciU->filter->aktif(); @endphp
                            <details @if (($kunciBaru['user_id'] ?? null) === $u->id) open @endif>
                                <summary>Kunci HP{{ $hpAktif->isNotEmpty() ? ' · '.$hpAktif->count().' HP' : '' }}</summary>
                                <div style="display:grid;gap:10px;margin-top:8px;min-width:260px">
                                    @foreach ($kunciU as $k)
                                        <div style="display:flex;gap:8px 12px;align-items:center;flex-wrap:wrap;font-size:13px">
                                            <span style="flex:1 1 180px">
                                                @if ($k->aktif())
                                                    <strong>{{ $k->label ?: 'HP' }}</strong><br>
                                                    <span class="kal-catatan" style="margin:0">Dipasang {{ $k->dipasang_at->translatedFormat('d M Y') }} · terakhir dipakai {{ $k->terakhir_dipakai?->diffForHumans() ?? '—' }}</span>
                                                @elseif ($k->cara === 'tautan')
                                                    <strong>Tautan belum dibuka</strong><br>
                                                    <span class="kal-catatan" style="margin:0">Berlaku sampai {{ $k->menunggu_sampai->translatedFormat('d M H:i') }}</span>
                                                @else
                                                    <strong>Menunggu dibuka di HP yang sudah masuk</strong><br>
                                                    <span class="kal-catatan" style="margin:0">Sampai {{ $k->menunggu_sampai->translatedFormat('d M Y') }}</span>
                                                @endif
                                            </span>
                                            <form method="POST" action="{{ route('kunci-hp.cabut', $k) }}" @if ($k->aktif()) onsubmit="return confirm('Cabut Kunci HP {{ addslashes($u->name) }} ({{ $k->label }})? HP itu langsung keluar.')" @endif>
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn-garis" type="submit" style="min-height:36px;color:#b91c1c;border-color:#b91c1c">{{ $k->aktif() ? 'Cabut' : 'Batalkan' }}</button>
                                            </form>
                                        </div>
                                    @endforeach
                                    <form method="POST" action="{{ route('kunci-hp.tautan', $u) }}">
                                        @csrf
                                        <button class="btn" type="submit" style="min-height:40px;width:100%">Buat tautan masuk</button>
                                    </form>
                                    <form method="POST" action="{{ route('kunci-hp.otomatis', $u) }}">
                                        @csrf
                                        <button class="btn-garis" type="submit" style="min-height:40px;width:100%">Ingat HP yang sudah masuk</button>
                                    </form>
                                    <p class="kal-catatan" style="margin:0">Masuk tanpa sandi, HP diingat {{ \App\Services\KunciHpService::HARI_HP }} hari. "Ingat HP yang sudah masuk" untuk orang yang saat ini masih masuk di HP-nya: begitu ia membuka Kas-UMMAT lagi, HP itu terpasang tanpa tautan.</p>
                                </div>
                            </details>
                        @endif
                        @if ($bisaHapus[$u->id] ?? false)
                            <form method="POST" action="{{ route('pengguna.hapus', $u) }}" onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}? Akun ini belum punya catatan apa pun, dan penghapusan tidak bisa dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <button class="btn-garis" type="submit" style="min-height:40px;color:#b91c1c;border-color:#b91c1c">Hapus akun</button>
                            </form>
                        @endif
                    @endif
                </div>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>

<div class="ff-seksi" style="margin-top:24px"><h2>Tambah pengguna</h2><span class="meta">Tab awal mengikuti peran jika tidak dicentang</span></div>
<form method="POST" action="{{ route('pengguna.simpan') }}" style="display:grid;gap:12px;padding:0 var(--pad);max-width:900px">
    @csrf
    <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
        <div class="ff-field"><label for="pn">Nama</label><input id="pn" class="input" name="nama" required maxlength="120"></div>
        <div class="ff-field"><label for="pe">Email</label><input id="pe" class="input" type="email" name="email" required maxlength="150"></div>
        <div class="ff-field"><label for="pp">Kata sandi (minimal 8)</label><input id="pp" class="input" type="password" name="password" required minlength="8"></div>
        <div class="ff-field"><label for="pr">Peran</label>
            <select id="pr" class="input" name="peran" required>@foreach ($peran as $kunci => $label)<option value="{{ $kunci }}">{{ $label }}</option>@endforeach</select>
        </div>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:8px 16px">
        @foreach ($tab as $kunci => $label)
            <label style="display:flex;gap:6px;align-items:center;font-size:13.5px;white-space:nowrap"><input type="checkbox" name="tabs[]" value="{{ $kunci }}"> {{ $label }}</label>
        @endforeach
    </div>
    <div><button class="btn" type="submit" style="min-height:48px">Tambah pengguna</button></div>
</form>
@endsection
