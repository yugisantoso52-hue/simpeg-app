<?php

namespace App\Models;

use App\Traits\RecordsSyncOutbox;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class RiwayatPendidikan extends Model
{
    use HasFactory, RecordsSyncOutbox;

    protected $table = 'riwayat_pendidikan';

    protected $fillable = [
        'pegawai_id',
        'jenjang',
        'institusi',
        'fakultas',
        'jurusan',
        'tahun_lulus',
        'ijazah'
    ];

    protected static function booted(): void
    {
        static::created(function (RiwayatPendidikan $riwayat) {
            \App\Services\TalentScoringService::syncByPegawaiId((int) ($riwayat->pegawai_id ?? 0));
            \App\Services\PegawaiCompletenessService::clearCache();
        });

        static::updated(function (RiwayatPendidikan $riwayat) {
            \App\Services\TalentScoringService::syncOnModelUpdated($riwayat, [
                'pegawai_id',
                'jenjang',
                'tahun_lulus',
            ]);
            \App\Services\PegawaiCompletenessService::clearCache();
        });

        static::deleted(function (RiwayatPendidikan $riwayat) {
            \App\Services\TalentScoringService::syncByPegawaiId((int) ($riwayat->pegawai_id ?? 0));
            \App\Services\PegawaiCompletenessService::clearCache();
        });
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /**
     * Accessor URL Ijazah Digital
     */
    public function getIjazahUrlAttribute(): ?string
    {
        return (!empty($this->ijazah) && $this->ijazah !== '-') 
            ? route('document.preview', ['path' => $this->ijazah]) 
            : null;
    }
}