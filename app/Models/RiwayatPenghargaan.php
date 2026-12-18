<?php

namespace App\Models;

use App\Traits\RecordsSyncOutbox;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class RiwayatPenghargaan extends Model
{
    use HasFactory, RecordsSyncOutbox;

    protected $table = 'riwayat_penghargaan';

    protected $fillable = [
        'pegawai_id',
        'nama_penghargaan',
        'jenis_penghargaan',
        'instansi_pemberi',
        'tanggal_terima',
        'nomor_sk',
        'file_sk',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_terima' => 'date',
    ];

    protected static function booted(): void
    {
        static::created(function (RiwayatPenghargaan $riwayat) {
            \App\Services\TalentScoringService::syncByPegawaiId((int) ($riwayat->pegawai_id ?? 0));
            Cache::forget('dashboard_nominasi_satya_count');
            Cache::forget('dashboard_reminder');
        });

        static::updated(function (RiwayatPenghargaan $riwayat) {
            \App\Services\TalentScoringService::syncOnModelUpdated($riwayat, [
                'pegawai_id',
                'nama_penghargaan',
                'jenis_penghargaan',
                'tanggal_terima',
            ]);
            Cache::forget('dashboard_nominasi_satya_count');
            Cache::forget('dashboard_reminder');
        });

        static::deleted(function (RiwayatPenghargaan $riwayat) {
            \App\Services\TalentScoringService::syncByPegawaiId((int) ($riwayat->pegawai_id ?? 0));
            Cache::forget('dashboard_nominasi_satya_count');
            Cache::forget('dashboard_reminder');
        });
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function getFileSkUrlAttribute(): ?string
    {
        return (!empty($this->file_sk) && $this->file_sk !== '-')
            ? route('document.preview', ['path' => $this->file_sk])
            : null;
    }
}
