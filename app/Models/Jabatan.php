<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jabatan extends Model
{
    protected $table = 'jabatan';

    protected $fillable = [
        'unit_kerja_id',
        'kode_jabatan',
        'nama_jabatan',
        'kelas_jabatan',
        'kelompok_jabatan',
        'ikhtisar_jabatan',
        'keterangan'
    ];

    protected static function booted()
    {
        static::deleting(function ($model) {
            if ($model->pegawai()->where('status_pegawai', 'Aktif')->exists()) {
                throw new \Exception("Jabatan ini sedang digunakan oleh pegawai aktif.");
            }
        });
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function pegawai()
    {
        return $this->hasMany(Pegawai::class);
    }

    public function analisisJabatan()
    {
        return $this->hasOne(AnalisisJabatan::class, 'jabatan_id');
    }

    public function standarKompetensi()
    {
        return $this->hasOne(StandarKompetensiJabatan::class, 'jabatan_id');
    }

    public function successionPlans()
    {
        return $this->hasMany(SuccessionPlan::class, 'jabatan_target_id');
    }

    /**
     * Bobot hierarki jabatan untuk pengurutan struktur organisasi
     */
    public function getHierarchyOrderAttribute(): int
    {
        return AnalisisJabatan::hierarchyOrderWeight($this->nama_jabatan, $this->kelas_jabatan ?? 0);
    }

    /**
     * Cek apakah jabatan termasuk jabatan struktural / pimpinan / otoritas kelembagaan
     * yang memengaruhi hak akses (Pimpinan, Verifikator, Senat, SPMF) sehingga
     * penetapannya hanya boleh dilakukan oleh Admin atau melalui verifikasi SK.
     */
    public function isStructuralPimpinan(): bool
    {
        return self::isStructuralPimpinanName(
            $this->nama_jabatan,
            $this->kelompok_jabatan ?? null,
            $this->getAttribute('jenis_jabatan')
        );
    }

    public static function isStructuralPimpinanName(
        ?string $namaJabatan,
        ?string $kelompokJabatan = null,
        ?string $jenisJabatan = null
    ): bool {
        $jenisUpper = strtoupper(trim((string) $jenisJabatan));
        if ($jenisUpper === 'STRUKTURAL') {
            return true;
        }

        $kelompokUpper = strtoupper(trim((string) $kelompokJabatan));
        foreach (['PIMPINAN', 'STRUKTURAL', 'SENAT', 'PENJAMINAN MUTU', 'KOORDINATOR PROGRAM STUDI'] as $kelompokKw) {
            if ($kelompokUpper !== '' && str_contains($kelompokUpper, $kelompokKw)) {
                return true;
            }
        }

        $namaUpper = strtoupper(trim((string) $namaJabatan));
        if ($namaUpper === '' || str_contains($namaUpper, 'STAFF') || str_contains($namaUpper, 'STAF')) {
            return false;
        }

        $structuralKeywords = [
            'DEKAN',
            'WAKIL DEKAN',
            'WADEK',
            'WD ',
            'KETUA JURUSAN',
            'KAJUR',
            'SEKRETARIS JURUSAN',
            'SEKJUR',
            'KOORDINATOR PRODI',
            'KOORPRODI',
            'KOORDINATOR PROGRAM STUDI',
            'KEPALA BAGIAN',
            'KABAG',
            'KA POKJA',
            'KEPALA POKJA',
            'KETUA POKJA',
            'KEPALA UPT',
            'KEPALA LABORATORIUM',
            'KEPALA LAB',
            'KEPALA RUANG LABORATORIUM',
            'KEPALA UNIT FUNGSIONAL',
            'KETUA SENAT',
            'SEKRETARIS SENAT',
            'KEPALA SPMF',
            'KETUA SPMF',
            'KETUA GPM',
        ];

        foreach ($structuralKeywords as $kw) {
            if (str_contains($namaUpper, $kw)) {
                return true;
            }
        }

        return false;
    }
}