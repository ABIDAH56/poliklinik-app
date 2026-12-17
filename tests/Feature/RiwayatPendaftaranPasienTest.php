<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// Tes halaman Riwayat Pendaftaran Poli milik pasien (/pasien/riwayat). Data di-rollback.
class RiwayatPendaftaranPasienTest extends TestCase
{
    use DatabaseTransactions;

    private Poli $poli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->poli = Poli::create(['nama_poli' => 'Poli Riwayat']);
    }

    private function user(string $role, ?string $nama = null): User
    {
        return User::create([
            'nama' => $nama ?? ucfirst($role) . uniqid(), 'email' => uniqid($role) . '@test.local',
            'password' => 'secret', 'role' => $role, 'id_poli' => $role === 'dokter' ? $this->poli->id : null,
        ]);
    }

    private function pasien(string $nama = 'Pasien Riwayat'): User
    {
        return User::buatPasien(['nama' => $nama, 'email' => uniqid('p') . '@test.local', 'password' => 'secret']);
    }

    private function daftar(User $dokter, User $pasien, array $opsi = []): DaftarPoli
    {
        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id, 'hari' => $opsi['hari'] ?? 'Selasa',
            'jam_mulai' => '08:00', 'jam_selesai' => '10:30',
        ]);

        $daftar = DaftarPoli::create([
            'id_pasien' => $pasien->id, 'id_jadwal' => $jadwal->id,
            'keluhan' => $opsi['keluhan'] ?? 'pusing', 'no_antrian' => $opsi['no_antrian'] ?? 1,
        ]);

        if (isset($opsi['created_at'])) {
            // created_at tidak mass-assignable; disetel langsung untuk keperluan tes.
            DaftarPoli::whereKey($daftar->id)->update(['created_at' => $opsi['created_at']]);
            $daftar->refresh();
        }

        return $daftar;
    }

    private function periksa(DaftarPoli $daftar, array $obats = [], ?string $catatan = 'Istirahat cukup'): Periksa
    {
        $periksa = Periksa::create([
            'id_daftar_poli' => $daftar->id, 'tgl_periksa' => '2026-10-20 02:00:00', 'catatan' => $catatan,
            'biaya_periksa' => collect($obats)->sum('harga') + 150000,
        ]);

        foreach ($obats as $obat) {
            DetailPeriksa::create(['id_periksa' => $periksa->id, 'id_obat' => $obat->id, 'harga' => $obat->harga]);
        }

        return $periksa;
    }

    private function obat(string $nama, int $harga): Obat
    {
        return Obat::create(['nama_obat' => $nama, 'kemasan' => 'strip', 'harga' => $harga, 'stok' => 10]);
    }

    // ---------- Akses ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/pasien/riwayat')->assertRedirect('/login');
        $this->get('/pasien/riwayat/1')->assertRedirect('/login');
    }

    public function test_admin_dan_dokter_tidak_boleh_membuka_riwayat_pasien(): void
    {
        $dokter = $this->user('dokter');
        $daftar = $this->daftar($dokter, $this->pasien());

        foreach ([$dokter, $this->user('admin')] as $bukanPasien) {
            $this->actingAs($bukanPasien)->get('/pasien/riwayat')->assertForbidden();
            $this->actingAs($bukanPasien)->get("/pasien/riwayat/{$daftar->id}")->assertForbidden();
        }
    }

    // ---------- Halaman daftar riwayat ----------

    public function test_menampilkan_informasi_pendaftaran_lengkap(): void
    {
        $dokter = $this->user('dokter', 'Dr Andi Riwayat');
        $pasien = $this->pasien();
        // 17:30 UTC = 00:30 WIB tanggal berikutnya: tanggal daftar harus mengikuti WIB.
        $this->daftar($dokter, $pasien, ['hari' => 'Kamis', 'no_antrian' => 7, 'created_at' => '2026-10-17 17:30:00']);

        $this->actingAs($pasien)->get('/pasien/riwayat')
            ->assertOk()
            ->assertSee('Riwayat Pendaftaran')
            ->assertSee('Poli Riwayat')
            ->assertSee('Dr Andi Riwayat')
            ->assertSee('Kamis')
            ->assertSee('08:00 - 10:30')
            ->assertSee('Tanggal Daftar')
            ->assertSee('18/10/2026')
            ->assertDontSee('17/10/2026')
            ->assertSee('Menunggu')
            ->assertDontSee('Tanggal Kunjungan');
    }

    public function test_hanya_menampilkan_pendaftaran_milik_pasien_yang_login(): void
    {
        $pasienA = $this->pasien('Pasien A');
        $pasienB = $this->pasien('Pasien B');
        $this->daftar($this->user('dokter', 'Dokter Milik A'), $pasienA);
        $this->daftar($this->user('dokter', 'Dokter Milik B'), $pasienB);

        $this->actingAs($pasienA)->get('/pasien/riwayat')
            ->assertOk()
            ->assertSee('Dokter Milik A')
            ->assertDontSee('Dokter Milik B');
    }

    public function test_urut_dari_pendaftaran_terbaru(): void
    {
        $pasien = $this->pasien();
        $this->daftar($this->user('dokter', 'Dokter Paling Lama'), $pasien, ['created_at' => '2026-09-01 03:00:00']);
        $this->daftar($this->user('dokter', 'Dokter Paling Baru'), $pasien, ['created_at' => '2026-11-01 03:00:00']);
        $this->daftar($this->user('dokter', 'Dokter Tengah'), $pasien, ['created_at' => '2026-10-01 03:00:00']);

        $this->actingAs($pasien)->get('/pasien/riwayat')
            ->assertOk()
            ->assertSeeInOrder(['Dokter Paling Baru', 'Dokter Tengah', 'Dokter Paling Lama']);
    }

    public function test_tombol_detail_hanya_aktif_untuk_pendaftaran_yang_sudah_diperiksa(): void
    {
        $dokter = $this->user('dokter');
        $pasien = $this->pasien();
        $sudah = $this->daftar($dokter, $pasien);
        $belum = $this->daftar($dokter, $pasien);
        $this->periksa($sudah);

        $this->actingAs($pasien)->get('/pasien/riwayat')
            ->assertOk()
            ->assertSee('Sudah Diperiksa')
            ->assertSee('Menunggu')
            ->assertSee('href="' . route('pasien.riwayat.show', $sudah->id) . '"', false)
            ->assertDontSee('href="' . route('pasien.riwayat.show', $belum->id) . '"', false)
            ->assertSee('Detail tersedia setelah pemeriksaan selesai');
    }

    public function test_pesan_kosong_jika_belum_ada_pendaftaran(): void
    {
        $this->actingAs($this->pasien())->get('/pasien/riwayat')
            ->assertOk()
            ->assertSee('Belum ada pendaftaran');
    }

    // ---------- Halaman detail ----------

    public function test_detail_menampilkan_catatan_obat_dan_total_biaya(): void
    {
        $pasien = $this->pasien();
        $daftar = $this->daftar($this->user('dokter', 'Dr Detail'), $pasien);
        $this->periksa($daftar, [$this->obat('Paracetamol Uji', 12000), $this->obat('Amoxicillin Uji', 25500)], 'Minum obat setelah makan');

        $this->actingAs($pasien)->get("/pasien/riwayat/{$daftar->id}")
            ->assertOk()
            ->assertSee('Dr Detail')
            ->assertSee('Catatan Dokter')
            ->assertSee('Minum obat setelah makan')
            ->assertSee('Paracetamol Uji')
            ->assertSee('Rp 12.000')
            ->assertSee('Amoxicillin Uji')
            ->assertSee('Rp 25.500')
            ->assertSee('Total Biaya Pemeriksaan')
            ->assertSee('Rp 187.500')
            ->assertSee('20/10/2026 09:00 WIB'); // tgl_periksa 02:00 UTC
    }

    public function test_detail_memakai_harga_saat_pemeriksaan_bukan_harga_obat_terkini(): void
    {
        $pasien = $this->pasien();
        $daftar = $this->daftar($this->user('dokter'), $pasien);
        $obat = $this->obat('Obat Naik Harga', 10000);
        $this->periksa($daftar, [$obat]);
        $obat->update(['harga' => 99000]);

        $this->actingAs($pasien)->get("/pasien/riwayat/{$daftar->id}")
            ->assertOk()
            ->assertSee('Rp 10.000')
            ->assertDontSee('Rp 99.000')
            ->assertSee('Rp 160.000');
    }

    public function test_detail_tanpa_obat_dan_tanpa_catatan(): void
    {
        $pasien = $this->pasien();
        $daftar = $this->daftar($this->user('dokter'), $pasien);
        $this->periksa($daftar, [], null);

        $this->actingAs($pasien)->get("/pasien/riwayat/{$daftar->id}")
            ->assertOk()
            ->assertSee('Tidak ada catatan')
            ->assertSee('Tidak ada obat yang diresepkan')
            ->assertSee('Rp 150.000');
    }

    public function test_detail_pendaftaran_yang_belum_diperiksa_dialihkan_dengan_pesan(): void
    {
        $pasien = $this->pasien();
        $daftar = $this->daftar($this->user('dokter'), $pasien);

        $this->actingAs($pasien)->get("/pasien/riwayat/{$daftar->id}")
            ->assertRedirect(route('pasien.riwayat.index'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'belum diperiksa'));
    }

    // ---------- Keamanan antar-pasien ----------

    public function test_pasien_tidak_bisa_membuka_detail_milik_pasien_lain(): void
    {
        $pemilik = $this->pasien('Pemilik Data');
        $daftar = $this->daftar($this->user('dokter'), $pemilik);
        $this->periksa($daftar, [$this->obat('Obat Rahasia', 5000)], 'Catatan rahasia pemilik');

        $this->actingAs($this->pasien('Penyusup'))->get("/pasien/riwayat/{$daftar->id}")
            ->assertNotFound()
            ->assertDontSee('Catatan rahasia pemilik')
            ->assertDontSee('Obat Rahasia');
    }

    public function test_pasien_lain_mendapat_404_juga_untuk_pendaftaran_yang_belum_diperiksa(): void
    {
        // Tidak boleh ada beda respons (redirect vs 404) yang membocorkan status pendaftaran orang lain.
        $daftar = $this->daftar($this->user('dokter'), $this->pasien('Pemilik'));

        $this->actingAs($this->pasien('Penyusup'))->get("/pasien/riwayat/{$daftar->id}")->assertNotFound();
    }

    public function test_detail_yang_tidak_ada_mendapat_404(): void
    {
        $this->actingAs($this->pasien())->get('/pasien/riwayat/999999999')->assertNotFound();
        $this->actingAs($this->pasien())->get('/pasien/riwayat/bukan-angka')->assertNotFound();
    }

    // ---------- Navigasi dan fitur lama ----------

    public function test_sidebar_pasien_memiliki_menu_riwayat_pendaftaran(): void
    {
        $pasien = $this->pasien();

        foreach (['/pasien/dashboard', '/pasien/daftar', '/pasien/riwayat'] as $url) {
            $this->actingAs($pasien)->get($url)
                ->assertOk()
                ->assertSee('href="' . route('pasien.riwayat.index') . '"', false)
                ->assertSee('Riwayat Pendaftaran');
        }
    }

    public function test_riwayat_di_halaman_daftar_poli_tetap_tersedia(): void
    {
        $pasien = $this->pasien();
        $this->daftar($this->user('dokter', 'Dokter Halaman Daftar'), $pasien, ['keluhan' => 'keluhan-lama-tetap-ada']);

        $this->actingAs($pasien)->get('/pasien/daftar')
            ->assertOk()
            ->assertSee('Riwayat Pendaftaran Saya')
            ->assertSee('Dokter Halaman Daftar')
            ->assertSee('keluhan-lama-tetap-ada');
    }
}
