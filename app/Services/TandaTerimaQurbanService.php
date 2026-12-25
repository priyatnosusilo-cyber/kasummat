<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TitipanQurban;
use App\Support\PengaturanLembaga;
use App\Support\Rupiah;
use App\Support\SubLembaga;
use App\Support\Terbilang;
use Dompdf\Dompdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Generator;

/**
 * Tanda terima setoran tabungan qurban: nomor, saldo setelah setoran, PDF, dan tautan untuk penabung.
 * Bukan kuitansi infaq: uangnya titipan penabung.
 */
class TandaTerimaQurbanService
{
    /**
     * Semua setoran beserta nomor, urutan setoran penabung, dan saldo tepat setelah setoran itu.
     * Nomor QRB/KODE/tahun/urut dihitung dari urutan pencatatan (id), sehingga setoran baru atau
     * bertanggal mundur tidak menggeser nomor yang sudah terbit. Saldo juga mengikuti urutan id.
     *
     * @return Collection<int, array{t: TitipanQurban, nomor: string, ke: int, saldo: int, sisa: ?int}>
     */
    public function daftar(string $kodeLembaga): Collection
    {
        $urutTahun = [];
        $saldo = [];
        $ke = [];
        $hasil = [];

        $semua = TitipanQurban::query()->with('penabung.jamaah')->orderBy('id')->get();

        foreach ($semua as $t) {
            $pid = $t->penabung_id;
            $saldo[$pid] = ($saldo[$pid] ?? 0) + ($t->jenis === 'setor' ? $t->nilai : -$t->nilai);

            if ($t->jenis !== 'setor') {
                continue;
            }

            $tahun = $t->tanggal->year;
            $urutTahun[$tahun] = ($urutTahun[$tahun] ?? 0) + 1;
            $ke[$pid] = ($ke[$pid] ?? 0) + 1;
            $target = (int) $t->penabung?->target;

            $hasil[] = [
                't' => $t,
                'nomor' => sprintf('QRB/%s/%d/%06d', $kodeLembaga, $tahun, $urutTahun[$tahun]),
                'ke' => $ke[$pid],
                'saldo' => $saldo[$pid],
                'sisa' => $target > 0 ? max(0, $target - $saldo[$pid]) : null,
            ];
        }

        return collect($hasil);
    }

    /** @return array{t: TitipanQurban, nomor: string, ke: int, saldo: int, sisa: ?int} */
    public function baris(TitipanQurban $titipan, string $kodeLembaga): array
    {
        $baris = $this->daftar($kodeLembaga)->first(fn (array $b) => $b['t']->id === $titipan->id);
        abort_if($baris === null, 404);

        return $baris;
    }

    /** Token tautan publik; setoran lama yang belum punya diberi sekarang. */
    public function token(TitipanQurban $titipan): string
    {
        if (empty($titipan->token)) {
            $titipan->forceFill(['token' => Str::random(40)])->saveQuietly();
        }

        return (string) $titipan->token;
    }

    public function urlUnduh(TitipanQurban $titipan): string
    {
        return route('qurban.tanda-terima.unduh', ['token' => $this->token($titipan)]);
    }

    /** Nomor WhatsApp dari kontak jamaah (08…, 62…, atau +62…); null bila kontaknya bukan nomor HP. */
    public static function nomorWa(?string $kontak): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $kontak);

        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        return preg_match('/^628\d{7,12}$/', $angka) ? $angka : null;
    }

    /** @param  array{t: TitipanQurban, nomor: string, ke: int, saldo: int, sisa: ?int}  $b */
    public function pesanWa(array $b, string $namaLembaga): string
    {
        $t = $b['t'];
        $baris = [
            'Assalamu\'alaikum warahmatullahi wabarakatuh, '.$t->penabung?->nama.'.',
            '',
            'Setoran tabungan qurban sebesar '.Rupiah::format($t->nilai).' pada '.$t->tanggal->translatedFormat('d F Y').' sudah kami terima.',
            'Total tabungan: '.Rupiah::format($b['saldo']).'.',
        ];
        if ($b['sisa'] !== null) {
            $baris[] = $b['sisa'] > 0 ? 'Sisa menuju target: '.Rupiah::format($b['sisa']).'.' : 'Alhamdulillah, target tabungan sudah terpenuhi.';
        }
        $baris[] = '';
        $baris[] = 'Tanda terima '.$b['nomor'].':';
        $baris[] = $this->urlUnduh($t);
        $baris[] = '';
        $baris[] = 'Jazakumullahu khairan. '.$namaLembaga;

        return implode("\n", $baris);
    }

    /** Tautan wa.me: langsung ke nomor penabung bila kontaknya nomor HP, selain itu pilih kontak sendiri. */
    public function tautanWa(array $b, string $namaLembaga): string
    {
        $nomor = self::nomorWa($b['t']->penabung?->jamaah?->kontak);

        return 'https://wa.me/'.($nomor ?? '').'?text='.rawurlencode($this->pesanWa($b, $namaLembaga));
    }

    /**
     * PDF berisi satu tanda terima per halaman (A5 mendatar).
     *
     * @param  iterable<array{t: TitipanQurban, nomor: string, ke: int, saldo: int, sisa: ?int}>  $baris
     */
    public function pdf(iterable $baris): string
    {
        $lembaga = tenant();
        $halaman = [];

        foreach ($baris as $b) {
            $url = route('qurban.tanda-terima.verifikasi', ['token' => $this->token($b['t'])]);
            $b['qr'] = 'data:image/svg+xml;base64,'.base64_encode(
                (string) app(Generator::class)->format('svg')->size(110)->margin(0)->generate($url)
            );
            $b['terbilang'] = Terbilang::rupiah($b['t']->nilai);
            $halaman[] = $b;
        }

        $html = view('qurban.tanda-terima', [
            'halaman' => $halaman,
            'namaLembaga' => (string) $lembaga?->nama,
            'alamatLembaga' => $lembaga?->alamat,
            'namaUnit' => SubLembaga::nama('qurban'),
            'bendahara' => PengaturanLembaga::get('bendahara_nama'),
            'rupiah' => fn (int $n) => Rupiah::format($n),
        ])->render();

        $dompdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A5', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }
}
