<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AnalisisJabatan extends Model
{
    use HasFactory;

    protected $table = 'analisis_jabatan';

    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget('dashboard_abk_summary_v2');
        });

        static::deleted(function () {
            Cache::forget('dashboard_abk_summary_v2');
        });
    }

    protected $fillable = [
        'jabatan_id',
        'unit_kerja_id',
        'kode_anjab',
        'ikhtisar_jabatan',
        'kualifikasi_pendidikan',
        'kualifikasi_pelatihan',
        'kualifikasi_pengalaman',
        'bahan_kerja',
        'perangkat_kerja',
        'tanggung_jawab',
        'wewenang',
        'korelasi_jabatan',
        'kondisi_lingkungan',
        'resiko_bahaya',
        'syarat_keterampilan',
        'syarat_bakat',
        'syarat_temperamen',
        'syarat_minat',
        'syarat_upaya_fisik',
        'kondisi_fisik',
        'prestasi_diharapkan',
        'hasil_kerja',
        'kelas_jabatan',
        'fes_faktor_1',
        'fes_faktor_2',
        'fes_faktor_3',
        'fes_faktor_4',
        'fes_faktor_5',
        'fes_faktor_6',
        'fes_faktor_7',
        'fes_faktor_8',
        'fes_faktor_9',
        'fes_total_poin',
        'catatan_evaluasi',
        'file_dokumen',
        'status',
    ];

    protected $casts = [
        'kelas_jabatan'  => 'integer',
        'fes_faktor_1'   => 'integer',
        'fes_faktor_2'   => 'integer',
        'fes_faktor_3'   => 'integer',
        'fes_faktor_4'   => 'integer',
        'fes_faktor_5'   => 'integer',
        'fes_faktor_6'   => 'integer',
        'fes_faktor_7'   => 'integer',
        'fes_faktor_8'   => 'integer',
        'fes_faktor_9'   => 'integer',
        'fes_total_poin' => 'integer',
    ];

    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function uraianTugas()
    {
        return $this->hasMany(AbkUraianTugas::class, 'analisis_jabatan_id')->orderBy('urutan');
    }

    /**
     * Total Waktu Beban Kerja dalam Menit (Norma Waktu * Volume)
     */
    public function getTotalWaktuBebanMenitAttribute(): float
    {
        return (float) $this->uraianTugas->sum('waktu_beban_menit');
    }

    /**
     * Total Waktu Beban Kerja dalam Jam
     */
    public function getTotalJamBebanAttribute(): float
    {
        return round($this->total_waktu_beban_menit / 60, 2);
    }

    /**
     * Kebutuhan Pegawai berdasarkan Standar WKE 1.250 Jam (75.000 Menit/Tahun)
     */
    public function getKebutuhanPegawaiAttribute(): float
    {
        return round($this->total_waktu_beban_menit / 75000, 2);
    }

    /**
     * Apakah dokumen Anjab ini sudah memiliki perhitungan rincian tugas ABK
     */
    public function getIsAbkCalculatedAttribute(): bool
    {
        return $this->uraianTugas->isNotEmpty() && $this->total_waktu_beban_menit > 0;
    }

    /**
     * Pembulatan Formasi BKN (0 jika belum ada rincian tugas ABK)
     */
    public function getFormasiPembulatanAttribute(): int
    {
        if (!$this->is_abk_calculated) {
            return 0;
        }

        $kebutuhan = $this->kebutuhan_pegawai;
        return (int) max(1, round($kebutuhan));
    }

    /**
     * Query pegawai aktif yang menduduki jabatan ini (Single Source of Truth untuk ABK, Peta Jabatan & Simulasi Formasi).
     * Mencegah double-counting jika terdapat beberapa dokumen Anjab untuk jabatan_id yang sama di unit berbeda,
     * sekaligus tetap menghitung pegawai lintas sub-unit jika ini adalah satu-satunya dokumen Anjab untuk jabatan tersebut.
     */
    public function pegawaiAktifQuery(): Builder
    {
        if (!$this->jabatan_id) {
            return Pegawai::query()->whereRaw('1 = 0');
        }

        $baseQuery = Pegawai::where('jabatan_id', $this->jabatan_id)
            ->where('status_pegawai', 'Aktif');

        $hasSiblingAnjab = self::where('jabatan_id', $this->jabatan_id)
            ->when($this->exists, fn ($q) => $q->where('id', '!=', $this->id))
            ->whereNotNull('unit_kerja_id')
            ->exists();

        if ($this->unit_kerja_id && $hasSiblingAnjab) {
            return $baseQuery->where('unit_kerja_id', $this->unit_kerja_id);
        }

        return $baseQuery;
    }

    /**
     * Daftar koleksi pegawai aktif yang terhitung pada bezetting dokumen Anjab ini.
     */
    public function pegawaiAktif(): Collection
    {
        return $this->pegawaiAktifQuery()->orderBy('nama')->get();
    }

    /**
     * Jumlah Pegawai Riil Saat Ini (Bezetting) tersinkronisasi melalui pegawaiAktifQuery().
     */
    public function getBezettingAttribute(): int
    {
        return (int) $this->pegawaiAktifQuery()->count();
    }

    /**
     * Selisih Formasi: Bezetting - Formasi Pembulatan
     */
    public function getSelisihFormasiAttribute(): int
    {
        if (!$this->is_abk_calculated) {
            return 0;
        }

        return $this->bezetting - $this->formasi_pembulatan;
    }

    /**
     * Status Formasi Pegawai
     */
    public function getStatusFormasiAttribute(): string
    {
        if (!$this->is_abk_calculated) {
            return 'Belum Dihitung ABK';
        }

        $selisih = $this->selisih_formasi;

        if ($selisih < 0) {
            return 'Kurang Pegawai (' . abs($selisih) . ')';
        }

        if ($selisih > 0) {
            return 'Kelebihan Pegawai (+' . $selisih . ')';
        }

        return 'Ideal / Cukup';
    }

    /**
     * Warna Indikator Status Formasi
     */
    public function getStatusColorAttribute(): string
    {
        if (!$this->is_abk_calculated) {
            return 'slate';
        }

        $selisih = $this->selisih_formasi;

        if ($selisih < 0) {
            return 'rose'; // Merah / Kurang
        }

        if ($selisih > 0) {
            return 'amber'; // Kuning / Lebih
        }

        return 'emerald'; // Hijau / Ideal
    }

    /**
     * Rekomendasi Formasi Resmi CASN/PPPK / Penataan
     */
    public function getRekomendasiPengadaanAttribute(): string
    {
        if (!$this->is_abk_calculated) {
            return 'Belum Dihitung ABK';
        }

        $selisih = $this->selisih_formasi;

        if ($selisih < 0) {
            return '+' . abs($selisih) . ' Formasi CASN/PPPK';
        }

        if ($selisih > 0) {
            return 'Redistribusi Pegawai (+' . $selisih . ')';
        }

        return 'Formasi Optimal';
    }

    /**
     * Hitung bobot hierarki jabatan struktural & fungsional
     * Acuan: Bagan Struktur Organisasi Fakultas Keperawatan UNRI & PermenPAN-RB No. 1/2020
     */
    public static function hierarchyOrderWeight(?string $namaJabatan, $kelasJabatan = 0): int
    {
        $nama = strtolower(trim($namaJabatan ?? ''));
        $kelas = (int) $kelasJabatan;

        // 1. Pimpinan Tertinggi Fakultas (Dekan)
        if ($nama === 'dekan') {
            return 1000;
        }

        // 2. Wakil Dekan (Cek III dan II sebelum I untuk kehati-hatian substring)
        if (str_contains($nama, 'wakil dekan iii') || str_contains($nama, 'wakil dekan 3') || (str_contains($nama, 'wakil dekan') && str_contains($nama, 'kemahasiswaan'))) {
            return 970;
        }
        if (str_contains($nama, 'wakil dekan ii') || str_contains($nama, 'wakil dekan 2') || (str_contains($nama, 'wakil dekan') && str_contains($nama, 'keuangan'))) {
            return 980;
        }
        if (str_contains($nama, 'wakil dekan i') || str_contains($nama, 'wakil dekan 1') || (str_contains($nama, 'wakil dekan') && str_contains($nama, 'akademik'))) {
            return 990;
        }

        // 3. Kepala Bagian Umum (Pimpinan Administrasi Fakultas)
        if (str_contains($nama, 'kepala bagian') || str_contains($nama, 'kabag umum')) {
            return 950;
        }

        // 4. Jurusan Keperawatan (Kajur & Sekjur Utama Fakultas)
        if ($nama === 'ketua jurusan (kajur)' || $nama === 'ketua jurusan keperawatan') {
            return 920;
        }
        if ($nama === 'sekretaris jurusan' || $nama === 'sekretaris jurusan keperawatan') {
            return 910;
        }

        // 5. Jurusan Preklinik & Jurusan Klinik
        if (str_contains($nama, 'ketua jurusan preklinik')) {
            return 880;
        }
        if (str_contains($nama, 'sekretaris jurusan preklinik')) {
            return 870;
        }
        if (str_contains($nama, 'ketua jurusan klinik')) {
            return 860;
        }
        if (str_contains($nama, 'sekretaris jurusan klinik')) {
            return 850;
        }

        // 6. Koordinator Program Studi (S1, S2, S3, Profesi Ners)
        if (str_contains($nama, 'prodi s1')) {
            return 800;
        }
        if (str_contains($nama, 'prodi s2')) {
            return 790;
        }
        if (str_contains($nama, 'prodi s3')) {
            return 780;
        }
        if (str_contains($nama, 'prodi ners')) {
            return 770;
        }

        // 7. Penjaminan Mutu (SPMF & GPM)
        if (str_contains($nama, 'spmf') || str_contains($nama, 'penjamin mutu')) {
            return 750;
        }
        if (str_contains($nama, 'gpm')) {
            return 740;
        }

        // 8. Kepala Pokja / Sub-Koordinator
        if (str_contains($nama, 'ka pokja akademik') || str_contains($nama, 'ketua pokja akademik')) {
            return 700;
        }
        if (str_contains($nama, 'ka pokja keu') || str_contains($nama, 'ketua pokja keu')) {
            return 690;
        }
        if (str_contains($nama, 'ka pokja umum') || str_contains($nama, 'ketua pokja umum')) {
            return 680;
        }

        // 9. Kepala Laboratorium & Unit-Unit Fungsional / Khusus
        if (str_contains($nama, 'kepala upt laboratorium') || str_contains($nama, 'kepala laboratorium')) {
            return 650;
        }
        if (str_contains($nama, 'komite etik')) {
            return 640;
        }
        if (str_contains($nama, 'cbt')) {
            return 630;
        }
        if (str_contains($nama, 'kerjasama')) {
            return 620;
        }
        if (str_contains($nama, 'penelitian') || str_contains($nama, 'pengabmasy')) {
            return 610;
        }
        if (str_contains($nama, 'nedu')) {
            return 600;
        }
        if (str_contains($nama, 'konseling') || str_contains($nama, 'bimbingan')) {
            return 590;
        }

        // 10. Jabatan Fungsional Dosen
        if (str_contains($nama, 'dosen') || str_contains($nama, 'lektor') || str_contains($nama, 'asisten ahli') || str_contains($nama, 'profesor') || str_contains($nama, 'guru besar')) {
            return 500;
        }

        // 11. Jabatan Fungsional PLP / Laboran
        if (str_contains($nama, 'plp') || str_contains($nama, 'pranata laboratorium') || str_contains($nama, 'laboran')) {
            return 400;
        }

        // 12. Pelaksana / Staf Administrasi
        if (str_contains($nama, 'staff pokja akademik') || str_contains($nama, 'staf pokja akademik')) {
            return 300;
        }
        if (str_contains($nama, 'staff pokja keu') || str_contains($nama, 'staf pokja keu')) {
            return 290;
        }
        if (str_contains($nama, 'staff') || str_contains($nama, 'staf') || str_contains($nama, 'pelaksana') || str_contains($nama, 'pengadministrasi')) {
            return 280;
        }

        return $kelas > 0 ? ($kelas * 10) : 100;
    }

    /**
     * Kode Hash Token Verifikasi Digital Dokumen Anjab
     */
    public function getVerificationTokenAttribute(): string
    {
        $seed = $this->id . '|' . ($this->kode_anjab ?? 'ANJAB') . '|' . ($this->updated_at ? $this->updated_at->timestamp : '2026');
        return 'VERIF-ANJAB-' . strtoupper(substr(hash('sha256', $seed), 0, 10));
    }

    /**
     * Cek apakah dokumen sudah disetujui/disahkan
     */
    public function isVerified(): bool
    {
        return $this->status === 'disetujui';
    }

    /**
     * Bobot hierarki model instance untuk keperluan sorting koleksi
     */
    public function getHierarchyOrderAttribute(): int
    {
        return self::hierarchyOrderWeight(
            $this->jabatan?->nama_jabatan,
            $this->kelas_jabatan ?? $this->jabatan?->kelas_jabatan ?? 0
        );
    }
}

