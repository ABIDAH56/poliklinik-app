<?php

namespace App\Exports;

use App\Models\Obat;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;

// Export data obat (halaman Manajemen Obat), termasuk harga dan stok.
class ObatExport extends BaseExport implements WithColumnFormatting
{
    public function query()
    {
        return Obat::withCount('detailPeriksas')->orderBy('nama_obat')->orderBy('id');
    }

    public function headings(): array
    {
        return ['No', 'Nama Obat', 'Kemasan', 'Harga', 'Stok', 'Status Stok', 'Dipakai di Resep'];
    }

    public function map($obat): array
    {
        return [
            ++$this->nomor,
            $obat->nama_obat,
            $obat->kemasan ?? '-',
            (int) $obat->harga,
            (int) $obat->stok,
            self::statusStok($obat),
            (int) $obat->detail_periksas_count,
        ];
    }

    // Harga tetap angka (bisa dijumlah di Excel), ditampilkan dengan format Rupiah.
    public function columnFormats(): array
    {
        return ['D' => '"Rp" #,##0'];
    }

    public function title(): string
    {
        return 'Data Obat';
    }

    // Sama dengan label stok pada halaman Manajemen Obat.
    public static function statusStok(Obat $obat): string
    {
        if ($obat->isStokHabis()) {
            return 'Habis';
        }

        return $obat->isStokMenipis() ? 'Menipis' : 'Tersedia';
    }
}
