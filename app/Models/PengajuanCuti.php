<?php

namespace App\Models;

use App\Traits\RecordsSyncOutbox;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PengajuanCuti extends Model
{
    use HasFactory, RecordsSyncOutbox;

    protected $table = 'pengajuan_cuti';

    public const STATUS_MENUNGGU_ATASAN = 'Menunggu Pertimbangan Atasan';
    public const STATUS_DISETUJUI_ATASAN = 'Disetujui Atasan (Menunggu PYBMC)';
    public const STATUS_DISETUJUI        = 'Disetujui';
    public const STATUS_DITOLAK          = 'Ditolak';
    public const STATUS_DIBATALKAN       = 'Dibatalkan';

    public const PENDING_STATUSES = [
        'Menunggu Persetujuan',
        'Menunggu Pertimbangan Atasan',
        'Menunggu Persetujuan Atasan',
        'Disetujui Atasan (Menunggu PYBMC)',
        'Disetujui Atasan (Menunggu Keputusan Akhir)',
    ];

    public const INITIAL_PENDING_STATUSES = [
        'Menunggu Persetujuan',
        'Menunggu Pertimbangan Atasan',
        'Menunggu Persetujuan Atasan',
    ];

    public const APPROVED_STATUSES = [
        'Disetujui',
        'Selesai',
    ];

    protected $fillable = [
        'pegawai_id',
        'jenis_cuti',
        'nomor_surat',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_hari',
        'alasan',
        'alamat_selama_cuti',
        'nomor_telepon',
        'file_lampiran',
        'status',
        'metode_ttd',
        'file_arsip_final',
        'status_arsip',
        'diarsipkan_at',
        'diarsipkan_by',
        'atasan_langsung_id',
        'pertimbangan_atasan',
        'catatan_atasan_langsung',
        'pertimbangan_atasan_at',
        'pybmc_id',
        'approved_by',
        'approved_at',
        'catatan_pimpinan',
        'verifikasi_admin_at',
        'verifikasi_admin_by',
        'paraf_kapokja_at',
        'paraf_kapokja_by',
        'paraf_kabag_at',
        'paraf_kabag_by',
        'catatan_verifikator',
    ];

    protected $casts = [
        'tanggal_mulai'          => 'date',
        'tanggal_selesai'        => 'date',
        'verifikasi_admin_at'    => 'datetime',
        'paraf_kapokja_at'       => 'datetime',
        'paraf_kabag_at'         => 'datetime',
        'pertimbangan_atasan_at' => 'datetime',
        'approved_at'            => 'datetime',
        'diarsipkan_at'          => 'datetime',
        'jumlah_hari'            => 'integer',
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

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function verifikatorAdmin()
    {
        return $this->belongsTo(User::class, 'verifikasi_admin_by');
    }

    public function verifikatorKaPokja()
    {
        return $this->belongsTo(Pegawai::class, 'paraf_kapokja_by');
    }

    public function verifikatorKabag()
    {
        return $this->belongsTo(Pegawai::class, 'paraf_kabag_by');
    }

    public function atasanLangsung()
    {
        return $this->belongsTo(User::class, 'atasan_langsung_id');
    }

    public function pybmc()
    {
        return $this->belongsTo(User::class, 'pybmc_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getFileLampiranUrlAttribute(): ?string
    {
        return (!empty($this->file_lampiran) && $this->file_lampiran !== '-') 
            ? route('pengajuan-cuti.lampiran', $this->id) 
            : null;
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->status === 'Disetujui Atasan (Menunggu PYBMC)' || $this->status === 'Disetujui Atasan (Menunggu Keputusan Akhir)') {
            return 'Disetujui Atasan (Menunggu Keputusan Akhir)';
        }

        return (string)$this->status;
    }

    public function getIsManualMetodeAttribute(): bool
    {
        return strtolower((string) ($this->metode_ttd ?? 'elektronik')) === 'manual';
    }

    public function getIsApprovedAttribute(): bool
    {
        return in_array($this->status, self::APPROVED_STATUSES, true);
    }

    public function getHasScanFinalAttribute(): bool
    {
        return !empty($this->file_arsip_final) && $this->file_arsip_final !== '-';
    }

    public function getIsArsipLengkapAttribute(): bool
    {
        return $this->status_arsip === 'terarsip'
            || ($this->is_approved && !$this->is_manual_metode)
            || $this->has_scan_final;
    }

    public function getMetodeLabelAttribute(): string
    {
        return $this->is_manual_metode ? 'TTD Manual' : 'TTE Elektronik';
    }

    public function getDokumenStatusInfoAttribute(): array
    {
        if (in_array($this->status, [self::STATUS_DITOLAK, self::STATUS_DIBATALKAN], true)) {
            return [
                'code'  => 'closed',
                'label' => 'Tidak Diterbitkan',
                'short' => 'Tdk Terbit',
                'class' => 'bg-slate-100 text-slate-600 border-slate-300',
            ];
        }

        if ($this->is_approved && $this->is_manual_metode && $this->has_scan_final) {
            return [
                'code'  => 'arsip_manual',
                'label' => 'Scan TTD Basah Terarsip',
                'short' => 'Scan Terarsip',
                'class' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            ];
        }

        if ($this->is_approved && $this->is_manual_metode && !$this->has_scan_final) {
            return [
                'code'  => 'menunggu_scan',
                'label' => 'Disetujui • Belum Upload Scan',
                'short' => 'Perlu Scan',
                'class' => 'bg-amber-50 text-amber-900 border-amber-300',
            ];
        }

        if ($this->is_approved && !$this->is_manual_metode) {
            return [
                'code'  => 'tte_sah',
                'label' => 'PDF TTE Sah & Terarsip',
                'short' => 'TTE Sah',
                'class' => 'bg-indigo-50 text-indigo-800 border-indigo-300',
            ];
        }

        if ($this->is_manual_metode) {
            return [
                'code'  => 'proses_manual',
                'label' => 'Draft Manual • Menunggu TTD Basah & Scan',
                'short' => 'Menunggu TTD Basah',
                'class' => 'bg-amber-50 text-amber-800 border-amber-300',
            ];
        }

        return [
            'code'  => 'proses_tte',
            'label' => 'Dalam Alur TTE Digital',
            'short' => 'Proses TTE',
            'class' => 'bg-sky-50 text-sky-800 border-sky-300',
        ];
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'Disetujui'                                                 => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'Disetujui Atasan (Menunggu PYBMC)',
            'Disetujui Atasan (Menunggu Keputusan Akhir)'               => 'bg-blue-100 text-blue-800 border-blue-300 animate-pulse',
            'Ditolak'                                                   => 'bg-rose-100 text-rose-800 border-rose-300',
            'Dibatalkan'                                                => 'bg-gray-100 text-gray-700 border-gray-300',
            default                                                     => 'bg-amber-100 text-amber-800 border-amber-300 animate-pulse',
        };
    }
}
