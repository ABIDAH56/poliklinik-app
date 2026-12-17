<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use Illuminate\Support\Facades\Auth;

class RiwayatController extends Controller
{
    // Seluruh pendaftaran milik pasien yang sedang login, terbaru lebih dulu.
    public function index()
    {
        $riwayat = $this->pendaftaranMilikSaya()
            ->with(['jadwalPeriksa.dokter.poli', 'periksas'])
            ->latest()
            ->latest('id')
            ->get();

        return view('pasien.riwayat.index', compact('riwayat'));
    }

    // Detail pemeriksaan sebuah pendaftaran. Pendaftaran pasien lain dijawab 404.
    public function show($id)
    {
        $daftarPoli = $this->pendaftaranMilikSaya()
            ->with(['jadwalPeriksa.dokter.poli', 'periksas.detailPeriksas.obat'])
            ->findOrFail($id);

        $periksa = $daftarPoli->periksas->first();

        if (! $periksa) {
            return redirect()->route('pasien.riwayat.index')
                ->with('error', 'Pendaftaran ini belum diperiksa. Detail tersedia setelah pemeriksaan selesai.');
        }

        return view('pasien.riwayat.show', compact('daftarPoli', 'periksa'));
    }

    // Identitas pasien selalu dari sesi login, bukan dari input.
    private function pendaftaranMilikSaya()
    {
        return DaftarPoli::where('id_pasien', Auth::id());
    }
}
