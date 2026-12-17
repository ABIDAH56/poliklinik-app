<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Poli;
use App\Models\User;
use Database\Seeders\PoliGiziSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

// DatabaseTransactions: semua data uji di-rollback, database pengujian tidak direset.
class PoliGiziSeederTest extends TestCase
{
    use DatabaseTransactions;

    private Poli $poliGigi;
    private User $dokterGigi;
    private JadwalPeriksa $jadwalGigi;

    protected function setUp(): void
    {
        parent::setUp();

        // Tiruan data yang sudah ada di database kerja: Poli Gigi dengan drg. Abelia dan jadwal Senin.
        $this->poliGigi = Poli::create(['nama_poli' => 'poli gigi', 'keterangan' => 'gigi']);
        $this->dokterGigi = User::create([
            'nama' => 'drg. Abelia Dwiva Mareta', 'email' => uniqid('gigi') . '@test.local',
            'password' => 'dokter', 'role' => 'dokter', 'id_poli' => $this->poliGigi->id,
            'no_ktp' => '123456', 'no_hp' => '0811235436', 'alamat' => 'waru baki',
        ]);
        $this->jadwalGigi = JadwalPeriksa::create([
            'id_dokter' => $this->dokterGigi->id, 'hari' => 'Senin',
            'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'status' => true,
        ]);
    }

    private function poliGizi(): ?Poli
    {
        return Poli::where('nama_poli', 'Poli Gizi')->first();
    }

    private function dokterGizi(): ?User
    {
        return User::where('email', 'doktergizi@gmail.com')->first();
    }

    /** Isi lengkap tabel poli, users, dan jadwal_periksa per id, untuk membandingkan sebelum dan sesudah. */
    private function snapshot(): array
    {
        return collect(['poli', 'users', 'jadwal_periksa'])->mapWithKeys(fn ($tabel) => [
            $tabel => DB::table($tabel)->orderBy('id')->get()->keyBy('id')->map(fn ($r) => (array) $r)->all(),
        ])->all();
    }

    private function pasien(): User
    {
        return User::buatPasien([
            'nama' => 'Pasien Gizi', 'email' => uniqid('pasien') . '@test.local', 'password' => 'secret',
        ]);
    }

    public function test_membuat_poli_gizi_dokter_dan_jadwal_yang_saling_terhubung(): void
    {
        $this->seed(PoliGiziSeeder::class);

        $poli = $this->poliGizi();
        $this->assertNotNull($poli);
        $this->assertSame('Konsultasi gizi klinik', $poli->keterangan);

        $dokter = $this->dokterGizi();
        $this->assertNotNull($dokter);
        $this->assertSame('dr. Kinandira, Sp.GK', $dokter->nama);
        $this->assertSame('dokter', $dokter->role);
        $this->assertSame($poli->id, (int) $dokter->id_poli);
        $this->assertTrue($dokter->poli->is($poli));
        $this->assertTrue($poli->dokters()->whereKey($dokter->id)->exists());

        $jadwal = $dokter->jadwalPeriksa()->get();
        $this->assertCount(1, $jadwal);
        $this->assertSame('Rabu', $jadwal[0]->hari);
        $this->assertSame('08:00:00', $jadwal[0]->jam_mulai);
        $this->assertSame('12:00:00', $jadwal[0]->jam_selesai);
        $this->assertTrue($jadwal[0]->status);
        $this->assertTrue(JadwalPeriksa::tersedia()->whereKey($jadwal[0]->id)->exists());
    }

    public function test_password_disimpan_sebagai_hash_dan_bisa_dipakai_login(): void
    {
        $this->seed(PoliGiziSeeder::class);

        $hash = DB::table('users')->where('email', 'doktergizi@gmail.com')->value('password');
        $this->assertNotSame('doktergizi', $hash);
        $this->assertTrue(Hash::isHashed($hash));
        $this->assertTrue(Hash::check('doktergizi', $hash));
        $this->assertFalse(Hash::check('salah', $hash));

        $this->post('/login', ['email' => 'doktergizi@gmail.com', 'password' => 'doktergizi'])
            ->assertRedirect(route('dokter.dashboard'));
        $this->assertAuthenticatedAs($this->dokterGizi());
    }

    public function test_aman_dijalankan_berulang_tanpa_duplikat_dan_tanpa_mengubah_data_sendiri(): void
    {
        $this->seed(PoliGiziSeeder::class);
        $setelahPertama = $this->snapshot();

        $this->seed(PoliGiziSeeder::class);
        $this->seed(PoliGiziSeeder::class);

        $this->assertSame($setelahPertama, $this->snapshot());
        $this->assertSame(1, Poli::where('nama_poli', 'Poli Gizi')->count());
        $this->assertSame(1, User::where('email', 'doktergizi@gmail.com')->count());
        $this->assertSame(1, JadwalPeriksa::where('id_dokter', $this->dokterGizi()->id)->count());
    }

    public function test_seeder_ulang_tidak_menimpa_perubahan_yang_dibuat_lewat_aplikasi(): void
    {
        $this->seed(PoliGiziSeeder::class);
        $dokter = $this->dokterGizi();
        $jadwal = $dokter->jadwalPeriksa()->first();

        // Misalnya dokter menonaktifkan jadwal dan mengganti password setelah seeder pertama.
        $jadwal->update(['status' => false]);
        $dokter->update(['password' => 'passwordbaru']);

        $this->seed(PoliGiziSeeder::class);

        $this->assertFalse($jadwal->fresh()->status);
        $this->assertTrue(Hash::check('passwordbaru', $dokter->fresh()->password));
        $this->assertSame(1, JadwalPeriksa::where('id_dokter', $dokter->id)->count());
    }

    public function test_data_poli_dan_dokter_lama_tetap_sama(): void
    {
        $sebelum = $this->snapshot();

        $this->seed(PoliGiziSeeder::class);
        $sesudah = $this->snapshot();

        // Setiap baris lama masih ada dan isinya identik; yang bertambah hanya baris Poli Gizi.
        foreach ($sebelum as $tabel => $baris) {
            foreach ($baris as $id => $isi) {
                $this->assertSame($isi, $sesudah[$tabel][$id] ?? null, "Baris {$tabel}#{$id} berubah");
            }
        }
        $this->assertCount(count($sebelum['poli']) + 1, $sesudah['poli']);
        $this->assertCount(count($sebelum['users']) + 1, $sesudah['users']);
        $this->assertCount(count($sebelum['jadwal_periksa']) + 1, $sesudah['jadwal_periksa']);

        $this->assertSame('drg. Abelia Dwiva Mareta', $this->dokterGigi->fresh()->nama);
        $this->assertSame($this->poliGigi->id, (int) $this->dokterGigi->fresh()->id_poli);
        $this->assertTrue($this->jadwalGigi->fresh()->status);
    }

    public function test_berhenti_tanpa_mengubah_apa_pun_jika_email_sudah_dipakai_akun_lain(): void
    {
        $pemilik = User::create([
            'nama' => 'Akun Lain', 'email' => 'doktergizi@gmail.com', 'password' => 'rahasia', 'role' => 'pasien',
        ]);
        $sebelum = $this->snapshot();

        try {
            $this->seed(PoliGiziSeeder::class);
            $this->fail('Seeder seharusnya berhenti karena email sudah dipakai.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('doktergizi@gmail.com sudah dipakai akun lain', $e->getMessage());
        }

        // Poli Gizi ikut dibatalkan, akun pemilik email tidak ditimpa.
        $this->assertSame($sebelum, $this->snapshot());
        $this->assertNull($this->poliGizi());
        $this->assertSame('Akun Lain', $pemilik->fresh()->nama);
        $this->assertSame('pasien', $pemilik->fresh()->role);
        $this->assertTrue(Hash::check('rahasia', $pemilik->fresh()->password));
    }

    public function test_poli_gizi_dan_jadwal_dokter_muncul_di_halaman_pendaftaran_pasien(): void
    {
        $this->seed(PoliGiziSeeder::class);
        $poli = $this->poliGizi();
        $jadwal = $this->dokterGizi()->jadwalPeriksa()->first();

        $this->actingAs($this->pasien())->get('/pasien/daftar')
            ->assertOk()
            ->assertSee('<option value="' . $poli->id . '">', false)
            ->assertSee('Poli Gizi')
            ->assertSee('<option value="' . $jadwal->id . '" data-poli="' . $poli->id . '">', false)
            ->assertSee('Rabu')
            ->assertSee('08:00:00 - 12:00:00')
            ->assertSee('dr. Kinandira, Sp.GK')
            // Jadwal Poli Gigi tetap ada.
            ->assertSee('drg. Abelia Dwiva Mareta');
    }

    public function test_pasien_bisa_mendaftar_ke_poli_gizi(): void
    {
        $this->seed(PoliGiziSeeder::class);
        $poli = $this->poliGizi();
        $jadwal = $this->dokterGizi()->jadwalPeriksa()->first();
        $pasien = $this->pasien();

        $this->actingAs($pasien)->post('/pasien/daftar', [
            'id_poli' => $poli->id, 'id_jadwal' => $jadwal->id, 'keluhan' => 'konsultasi diet',
        ])->assertSessionHasNoErrors()->assertSessionHas('message', 'Berhasil Mendaftar ke Poli');

        $daftar = DaftarPoli::where('id_pasien', $pasien->id)->sole();
        $this->assertSame($jadwal->id, (int) $daftar->id_jadwal);
        $this->assertSame(1, (int) $daftar->no_antrian);

        // Validasi aplikasi tetap berlaku: jadwal Poli Gizi tidak bisa dipakai dengan poli lain.
        $this->actingAs($this->pasien())->post('/pasien/daftar', [
            'id_poli' => $this->poliGigi->id, 'id_jadwal' => $jadwal->id, 'keluhan' => 'x',
        ])->assertSessionHasErrors('id_jadwal');
    }

    public function test_dokter_gizi_melihat_jadwal_rabu_miliknya_sendiri(): void
    {
        $this->seed(PoliGiziSeeder::class);

        $this->actingAs($this->dokterGizi())->get('/dokter/jadwal-periksa')
            ->assertOk()
            ->assertSee('Rabu')
            ->assertSee('08:00')
            ->assertSee('12:00')
            ->assertDontSee('Senin');
    }

    public function test_admin_melihat_poli_dan_dokter_baru(): void
    {
        $this->seed(PoliGiziSeeder::class);
        $admin = User::create([
            'nama' => 'Admin', 'email' => uniqid('admin') . '@test.local', 'password' => 'x', 'role' => 'admin',
        ]);

        $this->actingAs($admin)->get('/admin/polis')->assertOk()
            ->assertSee('poli gigi')->assertSee('Poli Gizi');
        $this->actingAs($admin)->get('/admin/dokter')->assertOk()
            ->assertSee('drg. Abelia Dwiva Mareta')->assertSee('dr. Kinandira, Sp.GK');
    }
}
