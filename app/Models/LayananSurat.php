<?php

namespace App\Models;

use App\Traits\RecordsSyncOutbox;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LayananSurat extends Model
{
    use HasFactory, RecordsSyncOutbox;

    protected $table = 'layanan_surat';

    protected $fillable = [
        'sync_uuid',
        'pegawai_id',
        'jenis_surat',
        'nomor_surat',
        'keperluan',
        'tanggal_surat',
        'status',
        'metode_ttd',
        'file_arsip_final',
        'status_arsip',
        'diarsipkan_at',
        'diarsipkan_by',
        'penandatangan_nama',
        'penandatangan_nip',
        'penandatangan_jabatan',
        'qr_token',
        'verifikasi_admin_at',
        'verifikasi_admin_by',
        'paraf_kabag_at',
        'paraf_kabag_by',
        'paraf_kapokja_at',
        'paraf_kapokja_by',
        'ttd_pimpinan_at',
        'ttd_pimpinan_by',
        'catatan',
        'created_by',
    ];

    protected $casts = [
        'tanggal_surat'       => 'date',
        'verifikasi_admin_at' => 'datetime',
        'paraf_kabag_at'      => 'datetime',
        'paraf_kapokja_at'    => 'datetime',
        'ttd_pimpinan_at'     => 'datetime',
        'diarsipkan_at'       => 'datetime',
    ];

    protected static function booted(): void
    {
        $flush = function () {
            \Illuminate\Support\Facades\Cache::forget('dashboard_workflow_stats');
            \Illuminate\Support\Facades\Cache::forget('dashboard_workflow_stage_lists');
        };
        static::saved($flush);
        static::deleted($flush);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function pimpinan(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'ttd_pimpinan_by');
    }

    public function kabag(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'paraf_kabag_by');
    }

    public function kaPokja(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'paraf_kapokja_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
