@props(['jamaah', 'id' => 'cari-jm', 'label' => 'Jamaah (ketik untuk mencari)', 'nama' => 'jamaah_id'])
{{-- Pilih jamaah dengan mengetik nama. Daftar saran dikelola resources/js/app.js; id terpilih masuk ke kolom tersembunyi. --}}
<div class="ff-field" data-pilih-jamaah>
    <label for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" class="input" placeholder="{{ $jamaah->isEmpty() ? 'Belum ada data jamaah' : 'Ketik nama jamaah' }}" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="{{ $id }}-daftar" aria-autocomplete="list" data-cari-jamaah @disabled($jamaah->isEmpty())>
    <ul id="{{ $id }}-daftar" class="ff-saran" role="listbox" hidden>
        @foreach ($jamaah as $j)<li role="option" data-id="{{ $j->id }}" data-nama="{{ $j->nama }}">{{ $j->nama }}</li>@endforeach
    </ul>
    <input type="hidden" name="{{ $nama }}" data-jamaah-id>
</div>
