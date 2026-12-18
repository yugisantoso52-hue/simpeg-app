<?php

namespace App\Models;

use App\Traits\RecordsSyncOutbox;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KelompokPenugasan extends Model
{
    use RecordsSyncOutbox;

    public const KATEGORI = [
        'spmf'            => 'Satuan Penjaminan Mutu (SPMF / GPM)',
        'senat'           => 'Senat Fakultas',
        'kjfd'            => 'Kelompok Jabatan Fungsional Dosen (KJFD)',
        'unit_fungsional' => 'Unit Fungsional',
        'laboratorium'    => 'Laboratorium / Ruang Keperawatan',
    ];

    public const DOSEN_ONLY_KATEGORI = ['spmf', 'senat', 'kjfd'];

    public const ADMIN_ONLY_KATEGORI = ['spmf', 'senat'];

    protected $table = 'kelompok_penugasan';

    protected $fillable = ['kode', 'nama', 'kategori', 'kebutuhan', 'urutan', 'is_active'];

    protected $casts = [
        'kebutuhan' => 'integer',
        'urutan'    => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Scope hanya kelompok penugasan yang sedang aktif secara operasional.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Apakah kategori ini hanya berlaku untuk profil Dosen.
     */
    public function isDosenOnly(): bool
    {
        return in_array($this->kategori, self::DOSEN_ONLY_KATEGORI, true);
    }

    /**
     * Apakah penugasan kategori ini dikelola khusus Admin / Pengelola Kepegawaian.
     */
    public function isAdminOnly(): bool
    {
        return in_array($this->kategori, self::ADMIN_ONLY_KATEGORI, true);
    }

    public function penugasan()
    {
        return $this->hasMany(PegawaiPenugasan::class, 'kelompok_penugasan_id');
    }

    public function pegawai()
    {
        return $this->belongsToMany(Pegawai::class, 'pegawai_penugasan', 'kelompok_penugasan_id', 'pegawai_id')
            ->withPivot('peran')
            ->withTimestamps();
    }

    /** Label gabungan, contoh: "Laboratorium - Maternitas" */
    public function getLabelAttribute(): string
    {
        $prefix = match ($this->kategori) {
            'spmf'            => 'SPMF',
            'senat'           => 'Senat',
            'kjfd'            => 'KJFD',
            'unit_fungsional' => 'Unit',
            'laboratorium'    => 'Lab',
            default           => '',
        };

        return trim($prefix . ' - ' . $this->nama, ' -');
    }
}
