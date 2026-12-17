<?php

namespace App\Exports;

use App\Models\User;

// Export data pasien (halaman Manajemen Pasien), termasuk No. RM.
class PasienExport extends BaseExport
{
    public function query()
    {
        return User::where('role', 'pasien')->orderBy('id');
    }

    public function headings(): array
    {
        return ['No', 'No. RM', 'Nama Pasien', 'Email', 'No. KTP', 'No. HP', 'Alamat'];
    }

    public function map($pasien): array
    {
        return [
            ++$this->nomor,
            $pasien->no_rm ?? '-',
            $pasien->nama,
            $pasien->email,
            $pasien->no_ktp ?? '-',
            $pasien->no_hp ?? '-',
            $pasien->alamat ?? '-',
        ];
    }

    public function title(): string
    {
        return 'Data Pasien';
    }
}
