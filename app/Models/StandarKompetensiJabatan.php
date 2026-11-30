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

    /**
     * Pastikan setiap Master Jabatan memiliki Standar Kompetensi Jabatan (SKJ)
     * default sesuai PermenPAN-RB No. 38 Tahun 2017.
     */
    public static function ensureDefaultForJabatan(Jabatan $jab): self
    {
        $nama = strtolower(trim($jab->nama_jabatan ?? ''));
        $kelas = (int) ($jab->kelas_jabatan ?? 7);

        $kategori = 'Jabatan Pelaksana';
        $lvlMan = 2;
        $lvlSos = 2;
        $lvlTek = 2;
        $minPend = 'S-1/D-IV';
        $minPns = 'III/a';
        $minPppk = 'IX';
        $minJafung = null;
        $wajibPim = false;
        $minSkor = 72.00;
        $indikatorTeknis = 'Penguasaan prosedur operasional standar (SOP) administrasi kepegawaian/akademik, pengolahan data SIMPEG, dan tata naskah dinas elektronik.';

        if ($nama === 'dekan' || str_contains($nama, 'wakil dekan')) {
            $kategori = 'Tugas Tambahan Dosen (Pimpinan Tinggi Fakultas)';
            $lvlMan = 4;
            $lvlSos = 4;
            $lvlTek = 4;
            $minPend = $nama === 'dekan' ? 'S-3/Doktor' : 'S-2/Magister';
            $minPns = $nama === 'dekan' ? 'IV/b' : 'IV/a';
            $minPppk = $nama === 'dekan' ? 'XIII' : 'XI';
            $minJafung = 'Lektor Kepala';
            $minSkor = 85.00;
            $indikatorTeknis = 'Kepemimpinan strategis perguruan tinggi, tata kelola tridharma fakultas, manajemen anggaran dan SDM akademik, serta jejaring kemitraan nasional/internasional.';
        } elseif (str_contains($nama, 'guru besar') || str_contains($nama, 'profesor')) {
            $kategori = 'Jabatan Fungsional Dosen (Keahlian Utama)';
            $lvlMan = 4;
            $lvlSos = 4;
            $lvlTek = 5;
            $minPend = 'S-3/Doktor';
            $minPns = 'IV/d';
            $minPppk = 'XV';
            $minJafung = 'Guru Besar';
            $minSkor = 88.00;
            $indikatorTeknis = 'Kepakaran puncak ilmu keperawatan, kepemimpinan riset translasional bereputasi internasional (Scopus Q1/Q2), dan pembimbingan doktoral.';
        } elseif (str_contains($nama, 'lektor kepala')) {
            $kategori = 'Jabatan Fungsional Dosen (Keahlian Madya)';
            $lvlMan = 3;
            $lvlSos = 3;
            $lvlTek = 4;
            $minPend = 'S-2/Magister';
            $minPns = 'IV/a';
            $minPppk = 'XI';
            $minJafung = 'Lektor Kepala';
            $minSkor = 82.00;
            $indikatorTeknis = 'Pengembangan kurikulum keperawatan berbasis OBE, metodologi riset klinik/komunitas, publikasi jurnal terakreditasi/internasional, dan pembimbingan skripsi/tesis.';
        } elseif (str_contains($nama, 'ketua jurusan') || str_contains($nama, 'sekretaris jurusan') || str_contains($nama, 'koordinator prodi') || str_contains($nama, 'koordinator program studi') || str_contains($nama, 'senat') || str_contains($nama, 'spmf') || str_contains($nama, 'gpm') || str_contains($nama, 'kepala upt') || str_contains($nama, 'kepala laboratorium')) {
            $kategori = 'Tugas Tambahan Dosen (Manajerial Akademik)';
            $lvlMan = 3;
            $lvlSos = 3;
            $lvlTek = 4;
            $minPend = str_contains($nama, 's3') || str_contains($nama, 's2') ? 'S-3/Doktor' : 'S-2/Magister';
            $minPns = 'III/c';
            $minPppk = 'X';
            $minJafung = str_contains($nama, 's3') || str_contains($nama, 's2') ? 'Lektor Kepala' : 'Lektor';
            $minSkor = 80.00;
            $indikatorTeknis = 'Penjaminan mutu akademik program studi/jurusan, manajemen akreditasi LAM-PTKes, koordinasi kurikulum dan kepaniteraan klinik keperawatan.';
        } elseif (str_contains($nama, 'kepala bagian') || str_contains($nama, 'kabag')) {
            $kategori = 'Jabatan Administrator (Eselon III)';
            $lvlMan = 3;
            $lvlSos = 3;
            $lvlTek = 3;
            $minPend = 'S-1/D-IV';
            $minPns = 'III/d';
            $minPppk = 'XI';
            $wajibPim = true;
            $minSkor = 80.00;
            $indikatorTeknis = 'Manajemen administrasi umum, perencanaan anggaran fakultas, pembinaan kepegawaian ASN, ketatausahaan, dan pengelolaan BMN.';
        } elseif (str_contains($nama, 'ka pokja') || str_contains($nama, 'ketua pokja') || str_contains($nama, 'subbag')) {
            $kategori = 'Jabatan Pengawas / Sub-Koordinator (Eselon IV)';
            $lvlMan = 3;
            $lvlSos = 3;
            $lvlTek = 3;
            $minPend = 'S-1/D-IV';
            $minPns = 'III/c';
            $minPppk = 'IX';
            $wajibPim = true;
            $minSkor = 78.00;
            $indikatorTeknis = 'Supervisi teknis kelompok kerja (akademik, keuangan & kepegawaian, atau umum & sarana), verifikasi dokumen berjenjang, dan pengendalian mutu layanan.';
        } elseif (str_contains($nama, 'lektor') || str_contains($nama, 'asisten ahli') || str_contains($nama, 'dosen')) {
            $kategori = 'Jabatan Fungsional Dosen (Keahlian Muda/Pertama)';
            $lvlMan = 2;
            $lvlSos = 3;
            $lvlTek = 3;
            $minPend = 'S-2/Magister';
            $minPns = str_contains($nama, 'lektor') ? 'III/c' : 'III/b';
            $minPppk = 'X';
            $minJafung = str_contains($nama, 'lektor') ? 'Lektor' : 'Asisten Ahli';
            $minSkor = 76.00;
            $indikatorTeknis = 'Pelaksanaan pengajaran, praktikum laboratorium/klinik keperawatan, penelitian ilmiah, dan pengabdian kepada masyarakat.';
        } elseif (str_contains($nama, 'plp') || str_contains($nama, 'pranata laboratorium') || str_contains($nama, 'laboran') || str_contains($nama, 'arsiparis') || str_contains($nama, 'pustakawan')) {
            $kategori = 'Jabatan Fungsional Keahlian / Keterampilan';
            $lvlMan = 2;
            $lvlSos = 2;
            $lvlTek = 3;
            $minPend = 'D-III';
            $minPns = 'II/c';
            $minPppk = 'VII';
            $minSkor = 75.00;
            $indikatorTeknis = 'Pengelolaan peralatan laboratorium keperawatan, kalibrasi manikin & instrumen medis, penerapan K3 laboratorium, dan pendampingan praktikum.';
        } elseif ($kelas >= 11) {
            $lvlMan = 3;
            $lvlSos = 3;
            $lvlTek = 3;
            $minPns = 'III/d';
            $minSkor = 80.00;
        }

        return self::firstOrCreate(
            ['jabatan_id' => $jab->id],
            [
                'kode_skj'                    => 'SKJ-' . str_pad((string) $jab->id, 3, '0', STR_PAD_LEFT),
                'kategori_jabatan_asn'        => $kategori,
                'lvl_integritas'              => $lvlMan,
                'lvl_kerjasama'               => $lvlMan,
                'lvl_komunikasi'              => $lvlMan,
                'lvl_orientasi_hasil'         => $lvlMan,
                'lvl_pelayanan_publik'        => $lvlMan,
                'lvl_pengembangan_diri'       => $lvlMan,
                'lvl_mengelola_perubahan'     => max(1, $lvlMan - ($lvlMan >= 3 ? 0 : 1)),
                'lvl_pengambilan_keputusan'   => $lvlMan,
                'lvl_perekat_bangsa'          => $lvlSos,
                'lvl_teknis'                  => $lvlTek,
                'indikator_kompetensi_teknis' => $indikatorTeknis,
                'min_pendidikan'              => $minPend,
                'min_pangkat_pns'             => $minPns,
                'min_golongan_pppk'           => $minPppk,
                'min_jafung_dosen'            => $minJafung,
                'wajib_diklat_kepemimpinan'   => $wajibPim,
                'min_skor_asesmen'            => $minSkor,
            ]
        );
    }
}
