{{-- Isian data santri. Dipakai di halaman daftar (tambah) dan halaman ubah. --}}
@php
    $s = $santri ?? null;
    $awalan = $awalan ?? 'tambah';
@endphp
<form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));align-items:end">
    @csrf
    @if ($metode === 'PUT')
        @method('PUT')
    @endif

    <div class="ff-field"><label for="{{ $awalan }}-nama">Nama santri</label>
        <input id="{{ $awalan }}-nama" class="input" name="nama" required maxlength="120" value="{{ old('nama', $s?->nama) }}" autocomplete="off">
    </div>
    <div class="ff-field"><label for="{{ $awalan }}-jk">Jenis kelamin</label>
        <select id="{{ $awalan }}-jk" class="input" name="jenis_kelamin">
            <option value="">— belum diisi —</option>
            <option value="L" @selected(old('jenis_kelamin', $s?->jenis_kelamin) === 'L')>Laki-laki</option>
            <option value="P" @selected(old('jenis_kelamin', $s?->jenis_kelamin) === 'P')>Perempuan</option>
        </select>
    </div>
    <div class="ff-field"><label for="{{ $awalan }}-lahir">Tanggal lahir</label>
        <input id="{{ $awalan }}-lahir" class="input" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $s?->tanggal_lahir?->toDateString()) }}">
    </div>
    <div class="ff-field"><label for="{{ $awalan }}-kelas">Kelas</label>
        <select id="{{ $awalan }}-kelas" class="input" name="kelas_id">
            <option value="">— belum dipilih —</option>
            @foreach ($kelas as $k)
                <option value="{{ $k->id }}" @selected((string) old('kelas_id', $s?->kelas_id) === (string) $k->id)>{{ $k->nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="ff-field"><label for="{{ $awalan }}-wali">Nama orang tua / wali</label>
        <input id="{{ $awalan }}-wali" class="input" name="nama_wali" required maxlength="120" value="{{ old('nama_wali', $s?->nama_wali) }}" autocomplete="off">
    </div>
    <div class="ff-field"><label for="{{ $awalan }}-telp">No. telepon wali</label>
        <input id="{{ $awalan }}-telp" class="input" name="telp_wali" maxlength="30" inputmode="tel" value="{{ old('telp_wali', $s?->telp_wali) }}">
    </div>
    <div class="ff-field"><label for="{{ $awalan }}-foto">Foto (ambil langsung atau pilih JPG/PNG, maks. 5 MB)</label>
        <x-berkas id="{{ $awalan }}-foto" name="foto" accept=".jpg,.jpeg,.png" />
    </div>
    <div><button class="btn" type="submit" style="min-height:48px;white-space:nowrap">{{ $tombol }}</button></div>
</form>
