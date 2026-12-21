@props(['nama'])
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>
@switch($nama)
    @case('beranda') <path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/> @break
    @case('pelanggan') <circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.3c2 .8 3.5 2.6 3.5 5.7"/> @break
    @case('meter') <path d="M4 17a9 9 0 1 1 16 0"/><path d="M12 13.5l4-4"/><circle cx="12" cy="13.5" r="1.2"/> @break
    @case('tagihan') <path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/> @break
    @case('barang') <path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/> @break
    @case('kas') <rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="15" r="1.2"/> @break
    @case('tarif') <path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/> @break
    @case('import') <path d="M12 16V4"/><path d="M7 9l5-5 5 5"/><path d="M4 20h16"/> @break
    @case('menu') <path d="M4 7h16M4 12h16M4 17h16"/> @break
    @case('kembali') <path d="M15 5l-7 7 7 7"/> @break
    @case('kamera') <path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/> @break
    @case('galeri') <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 9"/> @break
    @case('telegram') <path d="M21 4L3 11l6 2.5L11.5 20l3-4.5L19 19z"/><path d="M9 13.5L21 4"/> @break
    @case('pengguna') <path d="M12 3l8 3v6c0 4.5-3.3 7.8-8 9-4.7-1.2-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/> @break
    @case('cadangan') <ellipse cx="12" cy="6" rx="7" ry="3"/><path d="M5 6v12c0 1.7 3.1 3 7 3s7-1.3 7-3V6"/><path d="M5 12c0 1.7 3.1 3 7 3s7-1.3 7-3"/> @break
    @case('pasang') <path d="M4 9h9a3 3 0 0 1 3 3v3"/><path d="M4 9V6M16 15h3v3"/><circle cx="7" cy="18" r="2.2"/><path d="M9.2 18H12"/> @break
    @case('scan') <path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3"/><path d="M7 12h10"/> @break
    @case('keluar') <path d="M9 4H5v16h4"/><path d="M16 8l4 4-4 4"/><path d="M20 12H9"/> @break
    @case('lembaga') <path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-6h6v6"/><path d="M9 11h.01M15 11h.01"/> @break
    @case('kalender') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/> @break
    @case('modul') <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/> @break
    @case('agenda') <rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 3h6v3H9z"/><path d="M9 12h6M9 16h6"/> @break
    @case('jadwal') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
    @case('takmir') <path d="M12 3l2.6 5.3 5.9.9-4.2 4.1 1 5.8L12 16.4l-5.3 2.7 1-5.8-4.2-4.1 5.9-.9z"/> @break
    @case('rapat') <circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 11a3 3 0 0 0 0-6"/><path d="M21 20c0-2.6-1.6-4.8-4-5.6"/> @break
    @case('jamaah') <circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/> @break
    @case('santri') <path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5"/><path d="M22 9v6"/> @break
    @case('megafon') <path d="M3 10v4h4l8 4V6L7 10z"/><path d="M18 9a4 4 0 0 1 0 6"/> @break
    @case('halaman') <path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/> @break
    @case('dana') <path d="M4 20V4"/><path d="M4 20h16"/><rect x="8" y="11" width="3" height="6"/><rect x="13" y="7" width="3" height="10"/> @break
    @case('buku') <path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/><path d="M9 7h6"/> @break
    @case('tabungan') <circle cx="12" cy="13" r="7"/><path d="M9 4h6v3H9z"/><path d="M19 12h2"/><circle cx="15" cy="12" r=".8"/> @break
    @case('zakat') <rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8h14v-8"/><path d="M12 8v12"/><path d="M12 8c-1.5-3-5-3-5-1s3.5 1 5 1zM12 8c1.5-3 5-3 5-1s-3.5 1-5 1z"/> @break
    @case('kunci') <rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/> @break
    @case('proyek') <path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/> @break
@endswitch
</svg>
