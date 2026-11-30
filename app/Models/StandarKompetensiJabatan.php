<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StandarKompetensiJabatan extends Model
{
    use HasFactory;

    protected $table = 'standar_kompetensi_jabatan';

    /**
     * Daftar 8 Kompetensi Manajerial + 1 Sosial Kultural + Teknis sesuai PermenPAN-RB No. 38 Tahun 2017
     */
    public const KOMPETENSI_MANAJERIAL_LIST = [
        'lvl_integritas'            => ['kode' => 'M.01', 'nama' => 'Integritas', 'deskripsi' => 'Konsistensi perilaku selaras dengan nilai, norma, dan etika organisasi ASN.'],
        'lvl_kerjasama'             => ['kode' => 'M.02', 'nama' => 'Kerja Sama', 'deskripsi' => 'Kemampuan menjalin, membina, dan mempertahankan hubungan kerja yang efektif.'],
        'lvl_komunikasi'            => ['kode' => 'M.03', 'nama' => 'Komunikasi', 'deskripsi' => 'Kemampuan menerangkan pandangan dan gagasan secara jelas dan sistematis.'],
        'lvl_orientasi_hasil'       => ['kode' => 'M.04', 'nama' => 'Orientasi pada Hasil', 'deskripsi' => 'Kemampuan mempertahankan komitmen pribadi yang tinggi untuk menyelesaikan tugas.'],
        'lvl_pelayanan_publik'      => ['kode' => 'M.05', 'nama' => 'Pelayanan Publik', 'deskripsi' => 'Kemampuan melaksanakan tugas pelayanan publik secara transparan dan profesional.'],
        'lvl_pengembangan_diri'     => ['kode' => 'M.06', 'nama' => 'Pengembangan Diri dan Orang Lain', 'deskripsi' => 'Kemampuan meningkatkan pengetahuan dan menyempurnakan keterampilan diri serta bawahan.'],
        'lvl_mengelola_perubahan'   => ['kode' => 'M.07', 'nama' => 'Mengelola Perubahan', 'deskripsi' => 'Kemampuan menyesuaikan diri dengan situasi yang baru atau berubah secara efektif.'],
        'lvl_pengambilan_keputusan' => ['kode' => 'M.08', 'nama' => 'Pengambilan Keputusan', 'deskripsi' => 'Kemampuan membuat keputusan yang baik secara tepat waktu dan dengan keyakinan diri.'],
    ];

    public const KATEGORI_JABATAN_ASN_OPTIONS = [
        'Tugas Tambahan Dosen (Pimpinan Tinggi Fakultas)',
        'Tugas Tambahan Dosen (Manajerial Akademik)',
        'Jabatan Fungsional Dosen (Keahlian Utama)',
        'Jabatan Fungsional Dosen (Keahlian Madya)',
        'Jabatan Fungsional Dosen (Keahlian Muda/Pertama)',
        'Jabatan Administrator (Eselon III)',
        'Jabatan Pengawas / Sub-Koordinator (Eselon IV)',
        'Jabatan Fungsional Keahlian / Keterampilan',
        'Jabatan Pelaksana',
    ];

    protected $fillable = [
        'jabatan_id',
        'kode_skj',
        'kategori_jabatan_asn',
        'lvl_integritas',
        'lvl_kerjasama',
        'lvl_komunikasi',
        'lvl_orientasi_hasil',
        'lvl_pelayanan_publik',
        'lvl_pengembangan_diri',
        'lvl_mengelola_perubahan',
        'lvl_pengambilan_keputusan',
        'lvl_perekat_bangsa',
        'lvl_teknis',
        'indikator_kompetensi_teknis',
        'min_pendidikan',
        'min_pangkat_pns',
        'min_golongan_pppk',
        'min_jafung_dosen',
        'wajib_diklat_kepemimpinan',
        'min_skor_asesmen',
    ];

    protected $casts = [
        'lvl_integritas'            => 'integer',
        'lvl_kerjasama'             => 'integer',
        'lvl_komunikasi'            => 'integer',
        'lvl_orientasi_hasil'       => 'integer',
        'lvl_pelayanan_publik'      => 'integer',
        'lvl_pengembangan_diri'     => 'integer',
        'lvl_mengelola_perubahan'   => 'integer',
        'lvl_pengambilan_keputusan' => 'integer',
        'lvl_perekat_bangsa'        => 'integer',
        'lvl_teknis'                => 'integer',
        'wajib_diklat_kepemimpinan' => 'boolean',
        'min_skor_asesmen'          => 'float',
    ];

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    /**
     * Rata-rata target level 8 Kompetensi Manajerial (1.0 - 5.0)
     */
    public function getRataLevelManajerialAttribute(): float
    {
        $sum = $this->lvl_integritas
             + $this->lvl_kerjasama
             + $this->lvl_komunikasi
             + $this->lvl_orientasi_hasil
             + $this->lvl_pelayanan_publik
             + $this->lvl_pengembangan_diri
             + $this->lvl_mengelola_perubahan
             + $this->lvl_pengambilan_keputusan;

        return round($sum / 8, 1);
    }

    /**
     * Konversi Level Kompetensi (1-5) ke Skor Standar Minimal (Skala 0-100)
     */
    public static function levelToScore(float $level): float
    {
        return match (true) {
            $level >= 4.5 => 92.0,
            $level >= 3.8 => 85.0,
            $level >= 2.8 => 78.0,
            $level >= 1.8 => 70.0,
            default       => 60.0,
        };
    }

    public function getTargetSkorManajerialAttribute(): float
    {
        return self::levelToScore($this->rata_level_manajerial);
    }

    public function getTargetSkorSosioKulturalAttribute(): float
    {
        return self::levelToScore((float) $this->lvl_perekat_bangsa);
    }

    public function getTargetSkorTeknisAttribute(): float
    {
        return self::levelToScore((float) $this->lvl_teknis);
    }

    /**
     * Hitung Job Person Match (JPM %) dari hasil TalentAssessment pegawai terhadap SKJ ini
     */
    public function calculateJpmFromAssessment(?TalentAssessment $assessment): ?float
    {
        if (!$assessment) {
            return null;
        }

        $ratios = [];

        if ($assessment->skor_manajerial !== null && $this->target_skor_manajerial > 0) {
            $ratios[] = min(110.0, ((float) $assessment->skor_manajerial / $this->target_skor_manajerial) * 100);
        }

        if ($assessment->skor_sosio_kultural !== null && $this->target_skor_sosio_kultural > 0) {
            $ratios[] = min(110.0, ((float) $assessment->skor_sosio_kultural / $this->target_skor_sosio_kultural) * 100);
        }

        if ($assessment->skor_teknis !== null && $this->target_skor_teknis > 0) {
            $ratios[] = min(110.0, ((float) $assessment->skor_teknis / $this->target_skor_teknis) * 100);
        }

        if (empty($ratios)) {
            $targetTotal = max(60.0, (float) $this->min_skor_asesmen);
            return round(min(100.0, ((float) $assessment->skor_total / $targetTotal) * 100), 1);
        }

        return round(min(100.0, array_sum($ratios) / count($ratios)), 1);
    }
}
