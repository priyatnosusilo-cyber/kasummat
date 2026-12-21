<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\InfaqBarang;
use App\Models\InfaqBarangPenggunaan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Aturan infaq barang: penggunaan tidak boleh melebihi sisa, dan setiap perubahan tercatat di audit log. */
class InfaqBarangService
{
    /** @param  array<string, mixed>  $data */
    public function catat(array $data, ?int $oleh): InfaqBarang
    {
        $infaq = InfaqBarang::create($data + ['dibuat_oleh' => $oleh]);

        AuditLog::catat($oleh, 'tambah', 'infaq_barang', $infaq->id, $this->ringkas($infaq));

        return $infaq;
    }

    /** @param  array<string, mixed>  $data */
    public function ubah(InfaqBarang $infaq, array $data, ?int $oleh): void
    {
        $terpakai = $infaq->terpakai();
        if ((int) $data['jumlah'] < $terpakai) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah tidak boleh kurang dari yang sudah dipakai ('.$terpakai.' '.$infaq->satuan.').',
            ]);
        }

        $sebelum = $this->ringkas($infaq);
        $infaq->update($data);

        AuditLog::catat($oleh, 'ubah', 'infaq_barang', $infaq->id, ['sebelum' => $sebelum, 'sesudah' => $this->ringkas($infaq->fresh())]);
    }

    /** @param  array{tanggal: string, jumlah: int|string, alokasi: string, proyek_id?: int|string|null, catatan?: ?string}  $data */
    public function catatPenggunaan(InfaqBarang $infaq, array $data, ?int $oleh): InfaqBarangPenggunaan
    {
        return DB::transaction(function () use ($infaq, $data, $oleh) {
            // Kunci baris induk supaya dua catatan sekaligus tidak sama-sama lolos melewati sisa.
            $terkini = InfaqBarang::query()->whereKey($infaq->id)->lockForUpdate()->firstOrFail();
            $sisa = $terkini->sisa();
            $jumlah = (int) $data['jumlah'];

            if ($jumlah > $sisa) {
                throw ValidationException::withMessages([
                    'jumlah' => $sisa === 0
                        ? 'Barang ini sudah seluruhnya dipakai.'
                        : 'Jumlah melebihi sisa barang ('.$sisa.' '.$terkini->satuan.').',
                ]);
            }

            $proyek = $data['proyek_id'] ?? null;
            $catatan = InfaqBarangPenggunaan::create([
                'infaq_barang_id' => $terkini->id,
                'tanggal' => $data['tanggal'],
                'jumlah' => $jumlah,
                'alokasi' => $data['alokasi'],
                'proyek_id' => ($proyek === null || $proyek === '') ? null : (int) $proyek,
                'catatan' => $data['catatan'] ?? null,
                'dibuat_oleh' => $oleh,
            ]);

            AuditLog::catat($oleh, 'tambah', 'infaq_barang_penggunaan', $catatan->id, [
                'infaq_barang_id' => $terkini->id, 'jumlah' => $jumlah, 'alokasi' => $data['alokasi'],
            ]);

            return $catatan;
        });
    }

    public function hapusPenggunaan(InfaqBarangPenggunaan $catatan, ?int $oleh): void
    {
        AuditLog::catat($oleh, 'hapus', 'infaq_barang_penggunaan', $catatan->id, [
            'infaq_barang_id' => $catatan->infaq_barang_id, 'jumlah' => $catatan->jumlah, 'alokasi' => $catatan->alokasi,
        ]);

        $catatan->delete();
    }

    /** @return array<string, mixed> */
    private function ringkas(InfaqBarang $i): array
    {
        return [
            'tanggal' => $i->tanggal->toDateString(),
            'donatur' => $i->donatur,
            'nama_barang' => $i->nama_barang,
            'jumlah' => $i->jumlah,
            'satuan' => $i->satuan,
            'perkiraan_nilai' => $i->perkiraan_nilai,
            'peruntukan' => $i->peruntukan,
        ];
    }
}
