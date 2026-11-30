<?php

namespace App\Models;

use App\Traits\RecordsSyncOutbox;
use Illuminate\Database\Eloquent\Model;

class RiwayatJabatan extends Model
{
    use RecordsSyncOutbox;
    // Mengunci nama tabel sesuai database
    protected $table = 'riwayat_jabatan';

    protected $fillable = [
        'pegawai_id',
        'jabatan_id',
        'unit_kerja_id',
        'nomor_sk',
        'tanggal_sk',
        'tmt_jabatan',
        'keterangan', // Ditambahkan sesuai temuan audit
        'status',
        'file_sk'
    ];

    protected $casts = [
        'tanggal_sk' => 'date',
        'tmt_jabatan' => 'date',
    ];

    protected static function booted(): void
    {
        static::created(function (RiwayatJabatan $riwayat) {
            \App\Services\TalentScoringService::syncByPegawaiId((int) ($riwayat->pegawai_id ?? 0));
        });

        static::updated(function (RiwayatJabatan $riwayat) {
            \App\Services\TalentScoringService::syncOnModelUpdated($riwayat, [
                'pegawai_id',
                'jabatan_id',
                'unit_kerja_id',
                'tmt_jabatan',
                'status',
            ]);
        });

        static::deleted(function (RiwayatJabatan $riwayat) {
            \App\Services\TalentScoringService::syncByPegawaiId((int) ($riwayat->pegawai_id ?? 0));
        });
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    /**
     * Accessor URL File SK Digital
     */
    public function getFileSkUrlAttribute(): ?string
    {
        return (!empty($this->file_sk) && $this->file_sk !== '-') 
            ? route('document.preview', ['path' => $this->file_sk]) 
            : null;
    }
}