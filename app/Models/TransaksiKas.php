<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu transaksi masuk atau keluar. Jumlah dalam rupiah bulat. */
class TransaksiKas extends Model
{
    protected $table = 'transaksi_kas';

    protected $fillable = ['tanggal', 'akun_id', 'jenis', 'kategori_id', 'proyek_id', 'pos_id', 'unit_id', 'jumlah', 'uraian', 'bukti_path', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'integer'];

    public function akun(): BelongsTo
    {
        return $this->belongsTo(AkunKas::class, 'akun_id');
    }

    public function pos(): BelongsTo
    {
        return $this->belongsTo(PosAnggaran::class, 'pos_id');
    }

    /** Pos sub lembaga; kosong berarti pos umum. */
    public function unit(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriKas::class, 'kategori_id');
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    /**
     * Transaksi yang dibuat otomatis dari Tabungan qurban atau kuitansi tidak boleh diubah di buku kas:
     * nilainya harus tetap sama dengan catatan asalnya (titipan atau kuitansi), kalau tidak saldo jadi tidak cocok.
     * Mengembalikan alasan penguncian, atau null bila boleh diubah.
     */
    public function alasanTerkunci(): ?string
    {
        if (TitipanQurban::query()->where('transaksi_id', $this->id)->exists()) {
            return 'Transaksi ini dicatat dari Tabungan qurban dan tidak bisa diubah di buku kas. Koreksi lewat menu Tabungan qurban.';
        }

        $nomor = Kuitansi::query()->where('transaksi_id', $this->id)->value('nomor');
        if ($nomor !== null) {
            return 'Transaksi ini dicatat dari kuitansi '.$nomor.' dan tidak bisa diubah di buku kas. Batalkan kuitansinya bila ada kesalahan.';
        }

        return null;
    }

    /** Kas keluar yang dibuat otomatis saat kuitansi dibatalkan; membatalkannya akan membuat saldo tidak cocok. */
    public function koreksiKuitansi(): bool
    {
        return $this->jenis === 'keluar' && str_starts_with($this->uraian, 'Pembatalan kuitansi ');
    }

    /** Id transaksi yang terkunci (untuk daftar), sebagai kunci array agar mudah dicek dengan isset(). @return array<int, true> */
    public static function idTerkunci(): array
    {
        $ids = TitipanQurban::query()->whereNotNull('transaksi_id')->pluck('transaksi_id')
            ->merge(Kuitansi::query()->whereNotNull('transaksi_id')->pluck('transaksi_id'));

        return $ids->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }
}
