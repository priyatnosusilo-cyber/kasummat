{{-- Isian kuitansi yang dipakai bersama: formulir kas masuk dan "Buat kuitansi" untuk kas masuk lama. --}}
<div class="ff-field">
    <label for="jenis_kuitansi">Jenis kuitansi</label>
    <select id="jenis_kuitansi" class="input" name="jenis_kuitansi">
        <option value="infaq" @selected(old('jenis_kuitansi', $jenisAwal) === 'infaq')>Infaq</option>
        <option value="sedekah" @selected(old('jenis_kuitansi', $jenisAwal) === 'sedekah')>Sedekah</option>
    </select>
    @error('jenis_kuitansi')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
</div>
<div class="ff-field">
    <label for="donatur">Nama penyetor</label>
    <input id="donatur" class="input" name="donatur" maxlength="120" value="{{ old('donatur') }}" autocomplete="off" list="daftar-donatur">
    <datalist id="daftar-donatur">@foreach ($namaDonatur as $n)<option value="{{ $n }}"></option>@endforeach</datalist>
    @error('donatur')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
</div>
<label style="display:flex;gap:8px;align-items:center;font-size:14px">
    <input type="checkbox" name="anonim" value="1" @checked(old('anonim'))> Atas nama Hamba Allah (nama tidak dicetak)
</label>
<div class="ff-field">
    <label for="uraian_kuitansi">Untuk (opsional, dicetak di kuitansi)</label>
    <input id="uraian_kuitansi" class="input" name="uraian_kuitansi" maxlength="255" value="{{ old('uraian_kuitansi') }}" autocomplete="off" placeholder="Kosongkan untuk memakai uraian kas">
</div>
