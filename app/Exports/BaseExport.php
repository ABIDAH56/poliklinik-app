<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Dasar export Excel data admin (dokter, pasien, obat).
 * Data selalu diambil langsung dari database lewat query() setiap kali diunduh.
 * WithStrictNullComparison: angka 0 (stok habis, belum pernah diresepkan) tetap ditulis 0, bukan sel kosong.
 */
abstract class BaseExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle, WithCustomValueBinder, WithStrictNullComparison
{
    // Nomor urut baris (kolom "No").
    protected int $nomor = 0;

    /**
     * Semua nilai teks disimpan sebagai teks apa adanya:
     * - No. KTP / No. HP tidak berubah menjadi angka (digit tidak hilang, nol di depan tetap ada);
     * - teks yang diawali "=" tidak dijalankan sebagai formula.
     * Nilai angka (harga, stok, jumlah) tetap disimpan sebagai angka.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    // Baris judul tebal berlatar biru, dibekukan saat menggulir.
    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '2D4499']],
            ],
        ];
    }
}
