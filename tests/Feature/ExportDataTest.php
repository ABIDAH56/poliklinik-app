<?php

namespace Tests\Feature;

use App\Exports\BaseExport;
use App\Exports\DokterExport;
use App\Exports\ObatExport;
use App\Exports\PasienExport;
use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

// Tes export Excel (Laravel Excel) & PDF (DOMPDF) data dokter, pasien, dan obat. Data di-rollback.
class ExportDataTest extends TestCase
{
    use DatabaseTransactions;

    private const URL_EXPORT = [
        '/admin/dokter/export/excel', '/admin/dokter/export/pdf',
        '/admin/pasien/export/excel', '/admin/pasien/export/pdf',
        '/admin/obat/export/excel', '/admin/obat/export/pdf',
    ];

    private User $admin;
    private Poli $poli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->user('admin', ['nama' => 'Admin Export']);
        $this->poli = Poli::create(['nama_poli' => 'Poli Export']);
    }

    private function user(string $role, array $data = []): User
    {
        return User::create(array_merge([
            'nama' => ucfirst($role) . uniqid(), 'email' => uniqid($role) . '@test.local',
            'password' => 'secret', 'role' => $role,
        ], $data));
    }

    // Membuat file .xlsx sungguhan lalu membacanya kembali dengan PhpSpreadsheet.
    private function bacaExcel(BaseExport $export): Worksheet
    {
        $path = tempnam(sys_get_temp_dir(), 'export') . '.xlsx';
        file_put_contents($path, Excel::raw($export, ExcelFormat::XLSX));

        // Laravel Excel memasang value binder export secara global (static). Kembalikan ke default
        // agar pembacaan file netral dan hasil tes mencerminkan isi file yang sebenarnya.
        Cell::setValueBinder(new DefaultValueBinder());
        $sheet = IOFactory::load($path)->getActiveSheet();
        @unlink($path);

        return $sheet;
    }

    // Nomor baris Excel yang kolom tertentunya bernilai $nilai.
    private function cariBaris(Worksheet $sheet, string $kolom, string $nilai): int
    {
        for ($baris = 2; $baris <= $sheet->getHighestRow(); $baris++) {
            if ($sheet->getCell($kolom . $baris)->getValue() === $nilai) {
                return $baris;
            }
        }
        $this->fail("Baris dengan {$kolom} = {$nilai} tidak ditemukan.");
    }

    private function nilaiKolom(Worksheet $sheet, string $kolom): array
    {
        return array_map(fn ($b) => $sheet->getCell($kolom . $b)->getValue(), range(2, max(2, $sheet->getHighestRow())));
    }

    // ---------- Akses: hanya Admin ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach (self::URL_EXPORT as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_dokter_dan_pasien_ditolak(): void
    {
        $dokter = $this->user('dokter', ['id_poli' => $this->poli->id]);
        $pasien = User::buatPasien(['nama' => 'Pasien Akses', 'email' => uniqid('p') . '@test.local', 'password' => 'secret']);

        foreach ([$dokter, $pasien] as $bukanAdmin) {
            foreach (self::URL_EXPORT as $url) {
                $this->actingAs($bukanAdmin)->get($url)->assertForbidden();
            }
        }
    }

    // ---------- Tombol ----------

    public function test_tombol_export_tampil_di_halaman_manajemen(): void
    {
        foreach (['dokter', 'pasien', 'obat'] as $halaman) {
            $this->actingAs($this->admin)->get("/admin/{$halaman}")
                ->assertOk()
                ->assertSee('href="' . route("{$halaman}.export.excel") . '"', false)
                ->assertSee('href="' . route("{$halaman}.export.pdf") . '"', false)
                ->assertSee('Export Excel')
                ->assertSee('Export PDF')
                ->assertSee('href="' . route("{$halaman}.create") . '"', false); // tombol Tambah tetap ada
        }
    }

    // ---------- Excel: unduhan ----------

    public function test_excel_diunduh_sebagai_xlsx_dengan_nama_file_berwaktu_wib(): void
    {
        Excel::fake();
        $this->travelTo('2026-12-10 03:04:05'); // UTC -> 10:04:05 WIB

        $this->actingAs($this->admin)->get('/admin/dokter/export/excel')->assertOk();
        $this->actingAs($this->admin)->get('/admin/pasien/export/excel')->assertOk();
        $this->actingAs($this->admin)->get('/admin/obat/export/excel')->assertOk();

        Excel::assertDownloaded('data-dokter-20261210-100405.xlsx', fn ($e) => $e instanceof DokterExport);
        Excel::assertDownloaded('data-pasien-20261210-100405.xlsx', fn ($e) => $e instanceof PasienExport);
        Excel::assertDownloaded('data-obat-20261210-100405.xlsx', fn ($e) => $e instanceof ObatExport);
    }

    public function test_unduhan_excel_sungguhan_berupa_file_xlsx(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/obat/export/excel')->assertOk();

        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('content-type'));
    }

    // ---------- Excel: isi ----------

    public function test_excel_dokter_berisi_kolom_dan_data_yang_benar(): void
    {
        $this->user('dokter', [
            'nama' => 'drg. Export Uji', 'email' => 'dokter-export@test.local', 'id_poli' => $this->poli->id,
            'no_ktp' => '3175091234567890', 'no_hp' => '081234567890', 'alamat' => 'Jl. Melati No. 5',
        ]);
        $pasien = User::buatPasien(['nama' => 'Pasien Bukan Dokter', 'email' => 'pasien-bukan-dokter@test.local', 'password' => 'secret']);

        $sheet = $this->bacaExcel(new DokterExport);

        $this->assertSame(['No', 'Nama Dokter', 'Email', 'No. KTP', 'No. HP', 'Alamat', 'Poli'], $sheet->rangeToArray('A1:G1')[0]);
        $baris = $this->cariBaris($sheet, 'C', 'dokter-export@test.local');
        $this->assertSame('drg. Export Uji', $sheet->getCell("B{$baris}")->getValue());
        $this->assertSame('Jl. Melati No. 5', $sheet->getCell("F{$baris}")->getValue());
        $this->assertSame('Poli Export', $sheet->getCell("G{$baris}")->getValue());

        // Hanya role dokter.
        $this->assertNotContains($pasien->email, $this->nilaiKolom($sheet, 'C'));
        $this->assertNotContains($this->admin->email, $this->nilaiKolom($sheet, 'C'));
    }

    public function test_ktp_dan_hp_disimpan_sebagai_teks_tanpa_kehilangan_digit(): void
    {
        $this->user('dokter', ['email' => 'ktp@test.local', 'id_poli' => $this->poli->id, 'no_ktp' => '3175091234567899', 'no_hp' => '081298765432']);
        User::buatPasien(['nama' => 'Pasien KTP', 'email' => 'ktp-pasien@test.local', 'password' => 'secret', 'no_ktp' => '0012345678901234', 'no_hp' => '085700001111']);

        $dokter = $this->bacaExcel(new DokterExport);
        $b = $this->cariBaris($dokter, 'C', 'ktp@test.local');
        $this->assertSame('3175091234567899', $dokter->getCell("D{$b}")->getValue()); // 16 digit utuh (bukan ...890)
        $this->assertSame(DataType::TYPE_STRING, $dokter->getCell("D{$b}")->getDataType());
        $this->assertSame('081298765432', $dokter->getCell("E{$b}")->getValue()); // nol di depan tetap ada
        $this->assertSame(DataType::TYPE_STRING, $dokter->getCell("E{$b}")->getDataType());

        $pasien = $this->bacaExcel(new PasienExport);
        $b = $this->cariBaris($pasien, 'D', 'ktp-pasien@test.local');
        $this->assertSame('0012345678901234', $pasien->getCell("E{$b}")->getValue());
        $this->assertSame('085700001111', $pasien->getCell("F{$b}")->getValue());
    }

    public function test_teks_diawali_sama_dengan_tidak_menjadi_formula(): void
    {
        User::buatPasien([
            'nama' => '=HYPERLINK("http://contoh.invalid","klik")', 'email' => 'formula@test.local',
            'password' => 'secret', 'alamat' => '=1+1', 'no_hp' => '=2*3',
        ]);
        Obat::create(['nama_obat' => '=SUM(1,2)', 'kemasan' => '=A1', 'harga' => 1000, 'stok' => 5]);

        $pasien = $this->bacaExcel(new PasienExport);
        $b = $this->cariBaris($pasien, 'D', 'formula@test.local');
        foreach (['C' => '=HYPERLINK("http://contoh.invalid","klik")', 'F' => '=2*3', 'G' => '=1+1'] as $kolom => $teks) {
            $this->assertSame($teks, $pasien->getCell("{$kolom}{$b}")->getValue());
            $this->assertSame(DataType::TYPE_STRING, $pasien->getCell("{$kolom}{$b}")->getDataType());
        }

        $obat = $this->bacaExcel(new ObatExport);
        $b = $this->cariBaris($obat, 'B', '=SUM(1,2)');
        $this->assertSame(DataType::TYPE_STRING, $obat->getCell("B{$b}")->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $obat->getCell("C{$b}")->getDataType());
    }

    public function test_excel_pasien_menyertakan_no_rm_dan_hanya_role_pasien(): void
    {
        $pasien = User::buatPasien(['nama' => 'Pasien RM', 'email' => 'rm@test.local', 'password' => 'secret', 'alamat' => 'Semarang']);
        $dokter = $this->user('dokter', ['id_poli' => $this->poli->id]);

        $sheet = $this->bacaExcel(new PasienExport);

        $this->assertSame(['No', 'No. RM', 'Nama Pasien', 'Email', 'No. KTP', 'No. HP', 'Alamat'], $sheet->rangeToArray('A1:G1')[0]);
        $b = $this->cariBaris($sheet, 'D', 'rm@test.local');
        $this->assertSame($pasien->fresh()->no_rm, $sheet->getCell("B{$b}")->getValue());
        $this->assertSame('Pasien RM', $sheet->getCell("C{$b}")->getValue());
        $this->assertSame('-', $sheet->getCell("E{$b}")->getValue()); // KTP kosong
        $this->assertNotContains($dokter->email, $this->nilaiKolom($sheet, 'D'));
        $this->assertNotContains($this->admin->email, $this->nilaiKolom($sheet, 'D'));
    }

    public function test_excel_obat_berisi_harga_dan_stok_sebagai_angka(): void
    {
        $obat = Obat::create(['nama_obat' => 'Obat Export Uji', 'kemasan' => 'Botol', 'harga' => 12500, 'stok' => 7]);
        Obat::create(['nama_obat' => 'Obat Export Habis', 'kemasan' => 'Strip', 'harga' => 3000, 'stok' => 0]);
        Obat::create(['nama_obat' => 'Obat Export Banyak', 'kemasan' => 'Strip', 'harga' => 3000, 'stok' => 40]);
        $this->resepkan($obat);

        $sheet = $this->bacaExcel(new ObatExport);

        $this->assertSame(['No', 'Nama Obat', 'Kemasan', 'Harga', 'Stok', 'Status Stok', 'Dipakai di Resep'], $sheet->rangeToArray('A1:G1')[0]);
        $b = $this->cariBaris($sheet, 'B', 'Obat Export Uji');
        $this->assertSame('Botol', $sheet->getCell("C{$b}")->getValue());
        $this->assertSame(12500, $sheet->getCell("D{$b}")->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell("D{$b}")->getDataType());
        $this->assertSame('"Rp" #,##0', $sheet->getStyle("D{$b}")->getNumberFormat()->getFormatCode());
        $this->assertSame(7, $sheet->getCell("E{$b}")->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell("E{$b}")->getDataType());
        $this->assertSame('Menipis', $sheet->getCell("F{$b}")->getValue());
        $this->assertSame(1, $sheet->getCell("G{$b}")->getValue());
        $habis = $this->cariBaris($sheet, 'B', 'Obat Export Habis');
        $this->assertSame('Habis', $sheet->getCell("F{$habis}")->getValue());
        $this->assertSame(0, $sheet->getCell("E{$habis}")->getValue()); // stok 0 ditulis 0, bukan sel kosong
        $this->assertSame(0, $sheet->getCell("G{$habis}")->getValue()); // belum pernah diresepkan = 0
        $this->assertSame('Tersedia', $sheet->getCell('F' . $this->cariBaris($sheet, 'B', 'Obat Export Banyak'))->getValue());
    }

    public function test_export_selalu_memakai_data_terbaru(): void
    {
        $obat = Obat::create(['nama_obat' => 'Obat Versi Lama', 'kemasan' => 'Strip', 'harga' => 1000, 'stok' => 50]);
        $this->cariBaris($this->bacaExcel(new ObatExport), 'B', 'Obat Versi Lama');

        $obat->update(['nama_obat' => 'Obat Versi Baru', 'harga' => 2000, 'stok' => 3]);
        $sheet = $this->bacaExcel(new ObatExport);
        $b = $this->cariBaris($sheet, 'B', 'Obat Versi Baru');
        $this->assertSame(2000, $sheet->getCell("D{$b}")->getValue());
        $this->assertSame(3, $sheet->getCell("E{$b}")->getValue());
        $this->assertNotContains('Obat Versi Lama', $this->nilaiKolom($sheet, 'B'));

        $obat->delete();
        $this->assertNotContains('Obat Versi Baru', $this->nilaiKolom($this->bacaExcel(new ObatExport), 'B'));
    }

    // ---------- PDF ----------

    public function test_pdf_diunduh_sebagai_file_pdf(): void
    {
        $this->travelTo('2026-12-10 03:04:05');

        foreach (['dokter', 'pasien', 'obat'] as $data) {
            $response = $this->actingAs($this->admin)->get("/admin/{$data}/export/pdf")->assertOk();

            $this->assertSame('application/pdf', $response->headers->get('content-type'));
            $disposition = $response->headers->get('content-disposition');
            $this->assertStringStartsWith('attachment', $disposition); // unduh, bukan dibuka di tab
            $this->assertStringContainsString("data-{$data}-20261210-100405.pdf", $disposition);
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    public function test_pdf_dokter_berisi_judul_dan_data(): void
    {
        $this->user('dokter', ['nama' => 'drg. Pdf Uji', 'id_poli' => $this->poli->id, 'no_ktp' => '3175091234567890']);
        $html = $this->renderPdf('admin.dokter.pdf', ['dokters' => (new DokterExport)->query()->get()]);

        $this->assertStringContainsString('<h1>Data Dokter</h1>', $html);
        $this->assertStringContainsString('Dicetak 10/12/2026 10:04 WIB', $html);
        $this->assertStringContainsString('drg. Pdf Uji', $html);
        $this->assertStringContainsString('3175091234567890', $html);
        $this->assertStringContainsString('Poli Export', $html);
    }

    public function test_pdf_pasien_berisi_no_rm_dan_nilai_di_escape(): void
    {
        $pasien = User::buatPasien(['nama' => '<b>Pasien Pdf</b>', 'email' => 'pdf@test.local', 'password' => 'secret']);
        $html = $this->renderPdf('admin.pasien.pdf', ['pasiens' => (new PasienExport)->query()->get()]);

        $this->assertStringContainsString('<h1>Data Pasien</h1>', $html);
        $this->assertStringContainsString('No. RM', $html);
        $this->assertStringContainsString($pasien->fresh()->no_rm, $html);
        $this->assertStringContainsString('&lt;b&gt;Pasien Pdf&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Pasien Pdf</b>', $html);
    }

    public function test_pdf_obat_berisi_harga_dan_stok(): void
    {
        Obat::create(['nama_obat' => 'Obat Pdf Uji', 'kemasan' => 'Tube', 'harga' => 12500, 'stok' => 0]);
        $html = $this->renderPdf('admin.obat.pdf', ['obats' => (new ObatExport)->query()->get()]);

        $this->assertStringContainsString('<h1>Data Obat</h1>', $html);
        $this->assertStringContainsString('Obat Pdf Uji', $html);
        $this->assertStringContainsString('Rp 12.500', $html);
        $this->assertStringContainsString('Habis', $html);
    }

    // HTML yang diberikan ke DOMPDF (isi PDF terkompresi, jadi isi diperiksa dari view-nya).
    private function renderPdf(string $view, array $data): string
    {
        return view($view, $data + ['dicetak' => '10/12/2026 10:04 WIB'])->render();
    }

    private function resepkan(Obat $obat): void
    {
        $dokter = $this->user('dokter', ['id_poli' => $this->poli->id]);
        $pasien = User::buatPasien(['nama' => 'Pasien Resep', 'email' => uniqid('r') . '@test.local', 'password' => 'secret']);
        $jadwal = JadwalPeriksa::create(['id_dokter' => $dokter->id, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '09:00']);
        $daftar = DaftarPoli::create(['id_pasien' => $pasien->id, 'id_jadwal' => $jadwal->id, 'keluhan' => 'x', 'no_antrian' => 1]);
        $periksa = Periksa::create(['id_daftar_poli' => $daftar->id, 'tgl_periksa' => now(), 'catatan' => null, 'biaya_periksa' => 150000 + $obat->harga]);
        DetailPeriksa::create(['id_periksa' => $periksa->id, 'id_obat' => $obat->id, 'harga' => $obat->harga]);
    }
}
