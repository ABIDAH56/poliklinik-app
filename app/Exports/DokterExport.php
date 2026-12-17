<?php

namespace App\Exports;

use App\Models\User;

// Export data dokter (halaman Manajemen Dokter).
class DokterExport extends BaseExport
{
    public function query()
    {
        return User::where('role', 'dokter')->with('poli')->orderBy('id');
    }

    public function headings(): array
    {
        return ['No', 'Nama Dokter', 'Email', 'No. KTP', 'No. HP', 'Alamat', 'Poli'];
    }

    public function map($dokter): array
    {
        return [
            ++$this->nomor,
            $dokter->nama,
            $dokter->email,
            $dokter->no_ktp ?? '-',
            $dokter->no_hp ?? '-',
            $dokter->alamat ?? '-',
            $dokter->poli->nama_poli ?? 'Belum Dipilih',
        ];
    }

    public function title(): string
    {
        return 'Data Dokter';
    }
}
