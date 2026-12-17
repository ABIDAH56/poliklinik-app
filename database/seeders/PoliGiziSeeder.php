<?php

namespace Database\Seeders;

use App\Models\JadwalPeriksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Menambahkan Poli Gizi beserta dokter dan jadwal praktiknya.
 *
 * Dijalankan khusus (tidak dipanggil DatabaseSeeder):
 *   php artisan db:seed --class=PoliGiziSeeder
 *
 * Aman dijalankan berulang kali: data yang sudah ada dipakai ulang, tidak diubah dan tidak diduplikasi.
 * Poli, dokter, dan jadwal lain tidak disentuh.
 */
class PoliGiziSeeder extends Seeder
{
    public const NAMA_POLI = 'Poli Gizi';
    public const EMAIL_DOKTER = 'doktergizi@gmail.com';

    public function run(): void
    {
        DB::transaction(function () {
            $poli = Poli::firstOrCreate(
                ['nama_poli' => self::NAMA_POLI],
                ['keterangan' => 'Konsultasi gizi klinik']
            );

            $dokter = User::where('email', self::EMAIL_DOKTER)->lockForUpdate()->first();

            if ($dokter && ($dokter->role !== 'dokter' || (int) $dokter->id_poli !== (int) $poli->id)) {
                // Email sudah dipakai akun lain: jangan ditimpa. Transaksi dibatalkan, termasuk poli di atas.
                throw new RuntimeException(
                    'Seeder dihentikan: email ' . self::EMAIL_DOKTER . ' sudah dipakai akun lain '
                    . "(id {$dokter->id}, role {$dokter->role}). Tidak ada data yang ditambahkan atau diubah."
                );
            }

            $dokter ??= User::create([
                'nama' => 'dr. Kinandira, Sp.GK',
                'email' => self::EMAIL_DOKTER,
                'password' => Hash::make('doktergizi'),
                'role' => 'dokter',
                'id_poli' => $poli->id,
            ]);

            JadwalPeriksa::firstOrCreate(
                [
                    'id_dokter' => $dokter->id,
                    'hari' => 'Rabu',
                    'jam_mulai' => '08:00:00',
                    'jam_selesai' => '12:00:00',
                ],
                ['status' => true]
            );
        });

        $this->command?->info('Poli Gizi, dr. Kinandira, Sp.GK, dan jadwal Rabu 08:00-12:00 siap.');
    }
}
