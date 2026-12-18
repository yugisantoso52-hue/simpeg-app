<?php

namespace App\Models;

use App\Traits\RecordsSyncOutbox;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PegawaiPenugasan extends Model
{
    use RecordsSyncOutbox;

    public const PERAN = ['Ketua', 'Sekretaris', 'Koordinator', 'Anggota', 'Staf'];

    protected $table = 'pegawai_penugasan';

    protected $fillable = ['pegawai_id', 'kelompok_penugasan_id', 'peran', 'keterangan'];

    protected static function booted(): void
    {
        $flush = fn () => Cache::forget('dashboard_penugasan_summary');
        static::saved($flush);
        static::deleted($flush);
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function kelompok()
    {
        return $this->belongsTo(KelompokPenugasan::class, 'kelompok_penugasan_id');
    }
}
