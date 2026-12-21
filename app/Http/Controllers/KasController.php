<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\SimpanBerkas;
use App\Models\AkunKas;
use App\Models\AuditLog;
use App\Models\KategoriKas;
use App\Models\PindahPos;
use App\Models\TransaksiKas;
use App\Models\Unit;
use App\Services\KasEksporService;
use App\Services\KasService;
use App\Services\KuitansiService;
use App\Support\Rupiah;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class KasController extends Controller
{
    public function __construct(private readonly KasService $kas)
    {
    }

    /**
     * Buku kas per bulan (bawaan) atau per minggu (?mode=minggu&minggu=YYYY-MM-DD, minggu Senin–Minggu).
     */
    public function index(Request $request): View
    {
        $periode = $this->periodeDipilih($request);
        $awal = $periode['awal'];
        $akhir = $periode['akhir'];
        $mingguan = $periode['mode'] === 'minggu';
        $bulan = $periode['bulan'];

        $transaksi = TransaksiKas::query()
            ->with(['akun', 'kategori', 'unit'])
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            // Saringan pos sub lembaga: "umum" untuk transaksi tanpa unit.
            ->when($request->query('pos_unit') === 'umum', fn ($q) => $q->whereNull('unit_id'))
            ->when(ctype_digit((string) $request->query('pos_unit')), fn ($q) => $q->where('unit_id', (int) $request->query('pos_unit')))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        // Rekonsil: kas masuk yang dicatat langsung, tanpa kuitansi (setoran qurban tidak dihitung).
        $terkunci = TransaksiKas::idTerkunci();
        $pakaiKuitansi = (bool) tenant()?->punyaModul('B2');
        $tanpaKuitansi = $pakaiKuitansi
            ? $transaksi->filter(fn (TransaksiKas $t) => $t->jenis === 'masuk' && ! isset($terkunci[$t->id]))->values()
            : $transaksi->take(0);
        $saringKuitansi = $pakaiKuitansi && $request->query('kuitansi') === 'tanpa';
        if ($saringKuitansi) {
            $transaksi = $tanpaKuitansi;
        }

        $akun = AkunKas::query()->orderBy('nama')->get();

        // Minggu bisa melewati dua bulan: kalau salah satunya sudah ditutup, ubah dan catat tetap dikunci.
        $sudahDitutup = $mingguan
            ? $this->kas->sudahDitutup($awal->format('Y-m')) || $this->kas->sudahDitutup($akhir->format('Y-m'))
            : $this->kas->sudahDitutup($bulan->format('Y-m'));

        return view('kas.index', [
            'mode' => $periode['mode'],
            'bulan' => $bulan,
            'awal' => $awal,
            'akhir' => $akhir,
            'label' => $periode['label'],
            'sebelumnya' => $bulan->copy()->subMonth()->format('Y-m'),
            'berikutnya' => $bulan->copy()->addMonth()->format('Y-m'),
            'mingguSebelumnya' => $awal->copy()->subWeek()->format('Y-m-d'),
            'mingguBerikutnya' => $awal->copy()->addWeek()->format('Y-m-d'),
            'transaksi' => $transaksi,
            'daftarUnit' => \App\Models\Unit::query()->orderBy('nama')->get(),
            'posUnit' => (string) $request->query('pos_unit', ''),
            'saldoUnit' => \App\Support\SubLembaga::saldo($this->kas->saldoKasUmum(now()), now(), 'Umum ('.tenant()?->nama.')'),
            'rekap' => $this->kas->rekapRentang($awal, $akhir),
            'akun' => $akun,
            'saldoAkun' => $akun->mapWithKeys(fn (AkunKas $a) => [$a->id => $this->kas->saldoAkun($a, now())]),
            'sudahDitutup' => $sudahDitutup,
            'pindah' => PindahPos::query()->with(['dari', 'ke', 'dariProyek', 'keProyek'])
                ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'mutasi' => \App\Models\MutasiAkun::query()->with(['dari', 'ke'])
                ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'bisaPindahDana' => (bool) $request->user()?->hasRole('ketua'),
            'arusPinjaman' => \App\Support\ArusPinjaman::daftar($awal, $akhir),
            'sisaPinjaman' => \App\Support\ArusPinjaman::sisa(),
            'terkunci' => $terkunci,
            'dibatalkan' => \App\Models\TransaksiBatal::query()
                ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'bisaBatal' => (bool) $request->user()?->hasRole('ketua'),
            'pakaiKuitansi' => $pakaiKuitansi,
            'saringKuitansi' => $saringKuitansi,
            'idTanpaKuitansi' => $tanpaKuitansi->pluck('id')->flip(),
            'totalTanpaKuitansi' => (int) $tanpaKuitansi->sum('jumlah'),
            // Tautan ke kuitansi dari baris kas masuk, dan tombol buat kuitansi untuk yang belum punya.
            'kuitansiTransaksi' => $pakaiKuitansi
                ? \App\Models\Kuitansi::query()->whereIn('transaksi_id', $transaksi->pluck('id'))->get(['id', 'transaksi_id', 'nomor', 'status'])->keyBy('transaksi_id')
                : collect(),
            'bisaKuitansi' => $this->bisaKuitansi($request),
            'bisaCatat' => $this->bisaCatat($request),
            'bisaAtur' => $this->bisaAtur($request),
        ]);
    }

    public function ekspor(Request $request, string $format): Response
    {
        $periode = $this->periodeDipilih($request);
        $ekspor = app(KasEksporService::class);

        if ($format === 'xlsx') {
            return response($ekspor->excelRentang($periode['awal'], $periode['akhir']), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$periode['berkas'].'.xlsx"',
            ]);
        }

        return response($ekspor->pdfRentang($periode['awal'], $periode['akhir'], $periode['label'], (string) tenant()?->nama), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$periode['berkas'].'.pdf"',
        ]);
    }

    public function tambahForm(Request $request): View
    {
        $jenis = $request->query('jenis') === 'keluar' ? 'keluar' : 'masuk';

        return view('kas.form', [
            'transaksi' => new TransaksiKas(['jenis' => $jenis, 'tanggal' => now()->toDateString()]),
            'akun' => AkunKas::query()->where('aktif', true)->orderBy('nama')->get(),
            'kategori' => KategoriKas::query()->orderBy('nama')->get(),
            'proyek' => \App\Models\Proyek::query()->where('status', '!=', 'ditutup')->orderBy('nama')->get(),
            'pos' => \App\Models\PosAnggaran::query()->with('proyek')->get(),
            'unit' => \App\Models\Unit::query()->orderBy('nama')->get(),
            'judul' => $jenis === 'masuk' ? 'Catat kas masuk' : 'Catat kas keluar',
            'aksi' => route('kas.simpan'),
            'metode' => 'POST',
            // Satu pintu: kas masuk bisa langsung diberi kuitansi.
            'pakaiKuitansi' => $jenis === 'masuk' && $this->bisaKuitansi($request),
            'kuitansiDipilih' => $request->boolean('kuitansi'),
            'jenisKuitansi' => $request->query('jenis_kuitansi') === 'sedekah' ? 'sedekah' : 'infaq',
            'namaDonatur' => $this->namaDonatur(),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $this->validasiTransaksi($request);
        unset($data['bukti']);

        $denganKuitansi = $data['jenis'] === 'masuk' && $request->boolean('terbitkan_kuitansi') && $this->bisaKuitansi($request);
        $isiKuitansi = $denganKuitansi ? $this->validasiKuitansi($request) : null;

        $data['bukti_path'] = $this->simpanBukti($request);

        if ($isiKuitansi !== null) {
            $kuitansi = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $isiKuitansi, $request) {
                $transaksi = $this->kas->catat($data, $request->user()?->id);

                return app(KuitansiService::class)->terbitkanUntuk($transaksi, $isiKuitansi, $request->user()?->id, KuitansiService::kodeLembaga());
            });

            return redirect()
                ->route('kuitansi.lihat', $kuitansi)
                ->with('ok', 'Kas masuk '.Rupiah::format($kuitansi->jumlah).' disimpan dan kuitansi '.$kuitansi->nomor.' diterbitkan.');
        }

        $transaksi = $this->kas->catat($data, $request->user()?->id);

        return redirect()
            ->route('kas', ['bulan' => $transaksi->tanggal->format('Y-m')])
            ->with('ok', 'Transaksi '.($transaksi->jenis === 'masuk' ? 'masuk' : 'keluar').' '.Rupiah::format($transaksi->jumlah).' disimpan.');
    }

    public function ubahForm(TransaksiKas $transaksi): View|RedirectResponse
    {
        if (($alasan = $transaksi->alasanTerkunci()) !== null) {
            return redirect()->route('kas', ['bulan' => $transaksi->tanggal->format('Y-m')])->withErrors(['transaksi' => $alasan]);
        }

        return view('kas.form', [
            'transaksi' => $transaksi,
            'akun' => AkunKas::query()->orderBy('nama')->get(),
            'kategori' => KategoriKas::query()->orderBy('nama')->get(),
            'proyek' => \App\Models\Proyek::query()->where('status', '!=', 'ditutup')->orderBy('nama')->get(),
            'pos' => \App\Models\PosAnggaran::query()->with('proyek')->get(),
            'unit' => \App\Models\Unit::query()->orderBy('nama')->get(),
            'judul' => 'Ubah transaksi',
            'aksi' => route('kas.simpan.ubah', $transaksi),
            'metode' => 'PUT',
        ]);
    }

    public function ubah(Request $request, TransaksiKas $transaksi): RedirectResponse
    {
        $data = $this->validasiTransaksi($request);
        unset($data['bukti']);
        if ($buktiBaru = $this->simpanBukti($request)) {
            $data['bukti_path'] = $buktiBaru;
        }

        $this->kas->ubah($transaksi, $data, $request->user()?->id);

        return redirect()
            ->route('kas', ['bulan' => $transaksi->tanggal->format('Y-m')])
            ->with('ok', 'Transaksi diubah.');
    }

    public function batalkan(Request $request, TransaksiKas $transaksi): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:255']], ['alasan.required' => 'Isi alasan pembatalan.']);
        $bulan = $transaksi->tanggal->format('Y-m');

        $this->kas->batalkan($transaksi, $data['alasan'], $request->user()?->id, $request->user()?->name);

        return redirect()->route('kas', ['bulan' => $bulan])->with('ok', 'Transaksi dibatalkan.');
    }

    public function pindahForm(): View
    {
        return view('kas.pindah', [
            'pilihan' => \App\Support\DanaKas::pilihanPindah('Kas umum ('.tenant()?->nama.')'),
            'riwayat' => PindahPos::query()->with(['dari', 'ke', 'dariProyek', 'keProyek'])->orderByDesc('tanggal')->orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function pindahSimpan(Request $request): RedirectResponse
    {
        // Kode pilihan: "umum", "u:{id unit}", atau "p:{id proyek}". Dari pos, yang bisa dipindah hanya dana bebasnya.
        $pilihan = collect(\App\Support\DanaKas::pilihanPindah(''));
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'dari' => ['required', Rule::in($pilihan->pluck('kode')->all())],
            'ke' => ['required', Rule::in($pilihan->where('tujuan', true)->pluck('kode')->all())],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $dari = \App\Support\DanaKas::urai($data['dari']);
        $ke = \App\Support\DanaKas::urai($data['ke']);
        abort_if($dari === null || $ke === null, 422);

        $pindah = $this->kas->pindahPos([
            'tanggal' => Carbon::parse($data['tanggal'])->toDateString(),
            'dari_unit_id' => $dari['unit_id'],
            'ke_unit_id' => $ke['unit_id'],
            'dari_proyek_id' => $dari['proyek_id'],
            'ke_proyek_id' => $ke['proyek_id'],
            'jumlah' => (int) $data['jumlah'],
            'alasan' => $data['alasan'],
        ], $request->user()?->id);

        return redirect()->route('kas.pindah')->with('ok', Rupiah::format($pindah->jumlah).' dipindahkan dari '.$pindah->namaDari().' ke '.$pindah->namaKe().'.');
    }

    public function pindahHapus(Request $request, PindahPos $pindah): RedirectResponse
    {
        $this->kas->batalPindah($pindah, $request->user()?->id);

        return redirect()->route('kas.pindah')->with('ok', 'Pemindahan dibatalkan.');
    }

    public function mutasiForm(): View
    {
        $akun = AkunKas::query()->orderBy('nama')->get();

        return view('kas.mutasi', [
            'akun' => $akun,
            'saldo' => $akun->mapWithKeys(fn (AkunKas $a) => [$a->id => $this->kas->saldoAkun($a, now())]),
            'riwayat' => \App\Models\MutasiAkun::query()->with(['dari', 'ke'])->orderByDesc('tanggal')->orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function mutasiSimpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'dari_akun_id' => ['required', Rule::exists('akun_kas', 'id')],
            'ke_akun_id' => ['required', Rule::exists('akun_kas', 'id')->where('aktif', true)],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $mutasi = $this->kas->mutasiAkun([
            'tanggal' => Carbon::parse($data['tanggal'])->toDateString(),
            'dari_akun_id' => (int) $data['dari_akun_id'],
            'ke_akun_id' => (int) $data['ke_akun_id'],
            'jumlah' => (int) $data['jumlah'],
            'catatan' => $data['catatan'] ?? null,
        ], $request->user()?->id);

        return redirect()->route('kas.mutasi')->with('ok', Rupiah::format($mutasi->jumlah).' dipindahkan dari '.$mutasi->dari->nama.' ke '.$mutasi->ke->nama.'.');
    }

    public function mutasiHapus(Request $request, \App\Models\MutasiAkun $mutasi): RedirectResponse
    {
        $this->kas->batalMutasi($mutasi, $request->user()?->id);

        return redirect()->route('kas.mutasi')->with('ok', 'Mutasi dibatalkan.');
    }

    public function tutupBuku(Request $request): RedirectResponse
    {
        $data = $request->validate(['bulan' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);

        $this->kas->tutupBuku($data['bulan'], $request->user()?->id);

        return redirect()
            ->route('kas', ['bulan' => $data['bulan']])
            ->with('ok', 'Buku kas '.Carbon::createFromFormat('Y-m', $data['bulan'])->translatedFormat('F Y').' ditutup.');
    }

    public function pengaturan(Request $request): View
    {
        return view('kas.pengaturan', [
            'akun' => AkunKas::query()->orderBy('nama')->get(),
            'kategori' => KategoriKas::query()->orderBy('kelompok')->orderBy('nama')->get(),
            'riwayat' => AuditLog::query()->where('tabel', 'transaksi_kas')->latest('id')->limit(20)->get(),
        ]);
    }

    public function simpanAkun(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'jenis' => ['required', Rule::in(['kas', 'bank'])],
            'saldo_awal' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);

        AkunKas::create($data + ['aktif' => true]);

        return back()->with('ok', 'Akun '.$data['nama'].' ditambahkan.');
    }

    public function simpanKategori(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80'],
            'kelompok' => ['nullable', 'string', 'max:80'],
        ]);

        KategoriKas::create($data);

        return back()->with('ok', 'Kategori '.$data['nama'].' ditambahkan.');
    }

    /** @return array<string, mixed> */
    private function validasiTransaksi(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date'],
            'akun_id' => ['required', Rule::exists('akun_kas', 'id')->where('aktif', true)],
            'jenis' => ['required', Rule::in(['masuk', 'keluar'])],
            'kategori_id' => ['nullable', Rule::exists('kategori_kas', 'id')],
            'unit_id' => ['nullable', Rule::exists('unit', 'id')],
            'proyek_id' => ['nullable', Rule::exists('proyek', 'id')],
            'pos_id' => ['nullable', Rule::exists('pos_anggaran', 'id')],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'uraian' => ['required', 'string', 'max:255'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
    }

    /** Menyimpan lampiran bukti di penyimpanan privat lembaga. Mengembalikan path, atau null bila tidak ada berkas. */
    private function simpanBukti(Request $request): ?string
    {
        return ($bukti = $request->file('bukti')) ? SimpanBerkas::simpan($bukti, 'bukti-kas') : null;
    }

    public function bukti(TransaksiKas $transaksi): \Symfony\Component\HttpFoundation\StreamedResponse|\Illuminate\Http\Response
    {
        abort_unless($transaksi->bukti_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($transaksi->bukti_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($transaksi->bukti_path);
    }

    /** Formulir kuitansi untuk kas masuk lama yang belum berkuitansi. */
    public function kuitansiForm(Request $request, TransaksiKas $transaksi): View|RedirectResponse
    {
        if ($transaksi->jenis !== 'masuk' || isset(TransaksiKas::idTerkunci()[$transaksi->id])) {
            return redirect()->route('kas', ['bulan' => $transaksi->tanggal->format('Y-m')])
                ->withErrors(['transaksi' => 'Transaksi ini tidak bisa diberi kuitansi baru.']);
        }

        return view('kas.kuitansi', [
            'transaksi' => $transaksi->load(['akun', 'kategori', 'unit', 'proyek']),
            'namaDonatur' => $this->namaDonatur(),
        ]);
    }

    public function kuitansiSimpan(Request $request, TransaksiKas $transaksi): RedirectResponse
    {
        $isi = $this->validasiKuitansi($request);

        $kuitansi = app(KuitansiService::class)->terbitkanUntuk($transaksi, $isi, $request->user()?->id, KuitansiService::kodeLembaga());

        return redirect()->route('kuitansi.lihat', $kuitansi)->with('ok', 'Kuitansi '.$kuitansi->nomor.' diterbitkan untuk kas masuk tanggal '.$transaksi->tanggal->format('d/m/Y').'.');
    }

    /** @return array{jenis: string, donatur: ?string, anonim: bool, uraian: ?string} */
    private function validasiKuitansi(Request $request): array
    {
        $d = $request->validate([
            'jenis_kuitansi' => ['required', Rule::in(['infaq', 'sedekah'])],
            'donatur' => ['nullable', 'string', 'max:120'],
            'anonim' => ['nullable', 'boolean'],
            'uraian_kuitansi' => ['nullable', 'string', 'max:255'],
        ], ['jenis_kuitansi.required' => 'Pilih kuitansi infaq atau sedekah.']);

        $anonim = (bool) ($d['anonim'] ?? false);
        if (! $anonim && trim((string) ($d['donatur'] ?? '')) === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['donatur' => 'Isi nama penyetor, atau centang Hamba Allah.']);
        }

        return ['jenis' => $d['jenis_kuitansi'], 'donatur' => $d['donatur'] ?? null, 'anonim' => $anonim, 'uraian' => $d['uraian_kuitansi'] ?? null];
    }

    private function bisaKuitansi(Request $request): bool
    {
        return (bool) tenant()?->punyaModul('B2') && $this->bisaCatat($request)
            && \App\Support\TabAkses::boleh($request->user(), 'kuitansi');
    }

    /** Saran nama supaya orang yang sama tidak tercatat dengan ejaan berbeda. */
    private function namaDonatur(): \Illuminate\Support\Collection
    {
        return \App\Models\Kuitansi::query()->whereNotNull('donatur')->distinct()->orderBy('donatur')->limit(500)->pluck('donatur');
    }

    private function bisaCatat(Request $request): bool
    {
        return (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara', 'petugas-kas']);
    }

    private function bisaAtur(Request $request): bool
    {
        return (bool) $request->user()?->hasAnyRole(['ketua', 'bendahara']);
    }

    private function bulanDipilih(?string $nilai): CarbonInterface
    {
        if ($nilai !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $nilai) === 1) {
            return Carbon::createFromFormat('Y-m', $nilai)->startOfMonth();
        }

        return now()->startOfMonth();
    }

    /** Senin dari minggu yang memuat tanggal pilihan. Tanpa pilihan (atau tidak valid), minggu ini. */
    private function mingguDipilih(?string $nilai): CarbonInterface
    {
        $tanggal = $nilai !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) === 1
            ? Carbon::createFromFormat('Y-m-d', $nilai)
            : now();

        return $tanggal->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    /**
     * Periode yang sedang dilihat: bulan (bawaan) atau minggu. Dipakai bersama oleh layar dan ekspor supaya isinya sama.
     *
     * @return array{mode: string, awal: CarbonInterface, akhir: CarbonInterface, bulan: CarbonInterface, label: string, berkas: string}
     */
    private function periodeDipilih(Request $request): array
    {
        $bulan = $this->bulanDipilih($request->query('bulan'));

        if ($request->query('mode') === 'minggu') {
            $awal = $this->mingguDipilih($request->query('minggu'));
            $akhir = $awal->copy()->addDays(6);

            return [
                'mode' => 'minggu',
                'awal' => $awal,
                'akhir' => $akhir,
                'bulan' => $bulan,
                'label' => $awal->translatedFormat('j M').' – '.$akhir->translatedFormat('j M Y'),
                'berkas' => 'buku-kas-minggu-'.$awal->format('Y-m-d'),
            ];
        }

        return [
            'mode' => 'bulan',
            'awal' => $bulan->copy()->startOfMonth(),
            'akhir' => $bulan->copy()->endOfMonth(),
            'bulan' => $bulan,
            'label' => $bulan->translatedFormat('F Y'),
            'berkas' => 'buku-kas-'.$bulan->format('Y-m'),
        ];
    }
}
