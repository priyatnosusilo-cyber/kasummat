{{-- Isian infaq barang, dipakai untuk tambah dan ubah. Variabel: $infaq (boleh baru), $jamaah, $awalan. --}}
@php $v = fn (string $k, $bawaan = null) => old($k, $infaq->{$k} ?? $bawaan); @endphp
<div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));align-items:end;padding:0 var(--pad);max-width:960px">
    <div class="ff-field"><label for="{{ $awalan }}-tgl">Tanggal diterima</label><input id="{{ $awalan }}-tgl" class="input" type="date" name="tanggal" required max="{{ now()->toDateString() }}" value="{{ old('tanggal', $infaq->tanggal?->toDateString() ?? now()->toDateString()) }}"></div>
    <x-pilih-jamaah :jamaah="$jamaah" :id="$awalan.'-jm'" label="Donatur dari data jamaah (ketik untuk mencari)" />
    <div class="ff-field"><label for="{{ $awalan }}-dn">Atau tulis nama donatur</label><input id="{{ $awalan }}-dn" class="input" name="donatur" maxlength="120" autocomplete="off" value="{{ $v('donatur') }}"></div>
    <label style="display:flex;gap:8px;align-items:center;font-size:14px;min-height:44px"><input type="hidden" name="anonim" value="0"><input type="checkbox" name="anonim" value="1" @checked($v('anonim', false))> Atas nama Hamba Allah</label>
    <div class="ff-field"><label for="{{ $awalan }}-brg">Nama barang</label><input id="{{ $awalan }}-brg" class="input" name="nama_barang" required maxlength="150" autocomplete="off" placeholder="Mis. Semen, beras, karpet" value="{{ $v('nama_barang') }}"></div>
    <div class="ff-field"><label for="{{ $awalan }}-jml">Jumlah</label><input id="{{ $awalan }}-jml" class="input" type="number" min="1" step="1" name="jumlah" required inputmode="numeric" value="{{ $v('jumlah') }}"></div>
    <div class="ff-field"><label for="{{ $awalan }}-sat">Satuan</label><input id="{{ $awalan }}-sat" class="input" name="satuan" required maxlength="30" autocomplete="off" placeholder="sak, kg, buah, unit" value="{{ $v('satuan') }}"></div>
    <div class="ff-field"><label for="{{ $awalan }}-nil">Perkiraan nilai (Rp, opsional)</label><input id="{{ $awalan }}-nil" class="input" type="number" min="0" step="1" name="perkiraan_nilai" inputmode="numeric" value="{{ $v('perkiraan_nilai') }}"></div>
    <div class="ff-field"><label for="{{ $awalan }}-trm">Diterima oleh (nama pengurus)</label><input id="{{ $awalan }}-trm" class="input" name="penerima" maxlength="120" autocomplete="off" value="{{ old('penerima', $infaq->penerima ?? auth()->user()?->name) }}"></div>
    @if (($proyekAktif ?? collect())->isNotEmpty())
        <div class="ff-field"><label for="{{ $awalan }}-pry">Untuk proyek (opsional)</label>
            <select id="{{ $awalan }}-pry" class="input" name="proyek_id"><option value="">Tidak untuk proyek tertentu</option>@foreach ($proyekAktif as $p)<option value="{{ $p->id }}" @selected((string) old('proyek_id', $infaq->proyek_id) === (string) $p->id)>{{ $p->nama }}</option>@endforeach</select>
        </div>
    @endif
    <div class="ff-field" style="grid-column:1/-1"><label for="{{ $awalan }}-per">Untuk apa (tujuan donatur atau rencana alokasi, opsional)</label><input id="{{ $awalan }}-per" class="input" name="peruntukan" maxlength="255" autocomplete="off" placeholder="Mis. Untuk renovasi serambi, atau dibagikan ke warga yang membutuhkan" value="{{ $v('peruntukan') }}"></div>
    <div class="ff-field" style="grid-column:1/-1"><label for="{{ $awalan }}-cat">Catatan (opsional)</label><textarea id="{{ $awalan }}-cat" class="input" name="catatan" rows="2" maxlength="2000">{{ $v('catatan') }}</textarea></div>
    <div class="ff-field"><label for="{{ $awalan }}-foto">Foto barang (opsional)</label><x-berkas :id="$awalan.'-foto'" name="foto" accept=".jpg,.jpeg,.png" /></div>
</div>
<p class="kal-catatan" style="margin:8px var(--pad) 0">Infaq barang tidak masuk buku kas. Perkiraan nilai hanya untuk catatan.</p>
