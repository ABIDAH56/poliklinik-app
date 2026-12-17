<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class DaftarPoli extends Model
{
    protected $table = 'daftar_poli';

    protected $fillable = [
        'id_jadwal',
        'id_pasien',
        'keluhan',
        'no_antrian'
    ];

    // Tanggal pendaftaran (created_at) untuk ditampilkan (WIB). Nilai di database tidak diubah.
    public function getTglDaftarLokalAttribute(): Carbon
    {
        return Carbon::parse($this->attributes['created_at'], config('app.timezone'))
            ->setTimezone(config('app.display_timezone'));
    }

    public function pasien()
    {
        return $this->belongsTo(User::class, 'id_pasien');
    }

    public function jadwalPeriksa()
    {
        return $this->belongsTo(JadwalPeriksa::class, 'id_jadwal');
    }

    public function periksas()
    {
        return $this->hasMany(Periksa::class, 'id_daftar_poli');
    }
}

