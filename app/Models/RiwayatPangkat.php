<?php

namespace App\Models;

use App\Traits\RecordsSyncOutbox;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class RiwayatPangkat extends Model
{
    use HasFactory, RecordsSyncOutbox;

    protected $table = 'riwayat_pangkat';

    protected $fillable = [
        'pegawai_id',
        'golongan_id',
        'tmt',
        'nomor_sk',
        'tanggal_sk',
        'file_sk',
        'status',
        'tanggal_berakhir',
        'keterangan',
    ];

    protected $casts = [
        'tmt' => 'date',
        'tanggal_sk' => 'date',
        'tanggal_berakhir' => 'date',
    ];

    protected static function booted(): void
    {
        static::created(function (RiwayatPangkat $riwayat) {
            \App\Services\TalentScoringService::syncByPegawaiId((int) ($riwayat->pegawai_id ?? 0));
        });

        static::updated(function (RiwayatPangkat $riwayat) {
            \App\Services\TalentScoringService::syncOnModelUpdated($riwayat, [
                'pegawai_id',
                'golongan_id',
                'tmt',
                'status',
            ]);
        });

        static::deleted(function (RiwayatPangkat $riwayat) {
            \App\Services\TalentScoringService::syncByPegawaiId((int) ($riwayat->pegawai_id ?? 0));
        });
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function golongan()
    {
        return $this->belongsTo(Golongan::class, 'golongan_id');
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