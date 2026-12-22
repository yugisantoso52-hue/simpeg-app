<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\TalentMapping;
use App\Models\TalentAssessment;
use App\Models\RiwayatSkp;
use App\Models\RiwayatDiklat;
use App\Models\Attendance;
use App\Models\Logbook;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TalentScoringService
{
    /**
     * Konstanta terpusat Kuadran Talent Pool & Kandidat Suksesi (PermenPAN-RB No. 3 Tahun 2020)
     * Mencakup Kotak 9, 8, dan 7.
     */
    public const TALENT_POOL_BOXES = [9, 8, 7];

    /**
     * Ambang minimal jumlah rekaman presensi/logbook dalam 1 tahun evaluasi
     * agar data penunjang dihitung dalam bobot 9-Box (mencegah distorsi dari 1-4 data percobaan).
     * Jika di bawah ambang, bobot Sumbu Kinerja (X) otomatis dialihkan 100% ke SKP.
     */
    public const MIN_RECORDS_FOR_SCORING = 5;

    /**
     * Guard pencegahan loop / re-entry saat auto-trigger sinkronisasi 9-Box berjalan.
     *
     * @var array<string, bool>
     */
    protected static array $recalculatingGuards = [];

    /**
     * Trigger sinkronisasi 9-Box saat model riwayat diperbarui hanya jika
     * atribut strategis penentu skor talenta benar-benar berubah (wasChanged).
     * Memisahkan event created vs updated menghindari jebakan Eloquent di mana
     * $wasRecentlyCreated tetap bernilai true pada pemanggilan update() berikutnya
     * di instance PHP yang sama.
     *
     * @param  array<int, string>  $watchedFields
     */
    public static function syncOnModelUpdated(\Illuminate\Database\Eloquent\Model $model, array $watchedFields): void
    {
        if (! $model->wasChanged($watchedFields)) {
            return;
        }

        if ($model->wasChanged('pegawai_id') && $model->getOriginal('pegawai_id')) {
            self::syncByPegawaiId((int) $model->getOriginal('pegawai_id'));
        }

        self::syncByPegawaiId((int) ($model->pegawai_id ?? 0));
    }

    /**
     * Sinkronkan skor/kotak 9-Box berdasarkan ID pegawai secara aman (untuk event hook model).
     */
    public static function syncByPegawaiId(?int $pegawaiId, ?int $year = null): ?TalentMapping
    {
        if (! $pegawaiId) {
            return null;
        }

        try {
            $pegawai = Pegawai::find($pegawaiId);
            if (! $pegawai) {
                return null;
            }

            return app(self::class)->syncIfEligibleAsn($pegawai, $year);
        } catch (\Throwable $e) {
            // Abaikan jika tabel talent_mappings belum tersedia pada lingkungan terisolasi
            return null;
        }
    }

    /**
     * Sinkronkan skor & kuadran 9-Box hanya untuk pegawai ASN aktif.
     * Jika pegawai bukan ASN aktif (mis. PHL/Honorer/Pensiun), hapus mapping tahun berjalan
     * agar populasi talent pool tetap konsisten dan cache ringkasan diinvalidasi.
     */
    public function syncIfEligibleAsn(Pegawai $pegawai, ?int $year = null): ?TalentMapping
    {
        $year = $year ?? (int) date('Y');
        $guardKey = "{$pegawai->id}:{$year}";

        if (isset(self::$recalculatingGuards[$guardKey])) {
            return null;
        }

        self::$recalculatingGuards[$guardKey] = true;

        try {
            $isEligible = Pegawai::whereKey($pegawai->id)
                ->where('status_pegawai', Pegawai::STATUS_AKTIF)
                ->hanyaAsn()
                ->exists();

            if (! $isEligible) {
                TalentMapping::where('pegawai_id', $pegawai->id)
                    ->where('tahun', $year)
                    ->delete();

                Cache::forget("talent_summary_{$year}");
                Cache::forget('total_succession_plans');

                return null;
            }

            $freshPegawai = Pegawai::with([
                'golongan',
                'jabatan',
                'unitKerja',
                'riwayatPendidikan',
                'riwayatDiklat',
                'riwayatJabatan',
                'riwayatPenghargaan',
                'riwayatSkp',
            ])->find($pegawai->id);

            if (! $freshPegawai) {
                return null;
            }

            return $this->calculatePegawaiTalent($freshPegawai, $year);
        } finally {
            unset(self::$recalculatingGuards[$guardKey]);
        }
    }

    /**
     * Hitung total Jam Pelajaran (JP) diklat pegawai khusus pada 1 tahun evaluasi ($year)
     * Sesuai PP No. 11/2017 jo. PP No. 17/2020 (Kewajiban & Hak Minimal 20 JP / Tahun).
     */
    public function getTotalJpForYear(Pegawai $pegawai, int $year): float
    {
        if ($pegawai->relationLoaded('riwayatDiklat')) {
            return (float) $pegawai->riwayatDiklat->filter(function ($d) use ($year) {
                return ($d->tanggal_selesai && (int) Carbon::parse($d->tanggal_selesai)->format('Y') === $year)
                    || ($d->tanggal_mulai && (int) Carbon::parse($d->tanggal_mulai)->format('Y') === $year)
                    || ($d->tanggal_sertifikat && (int) Carbon::parse($d->tanggal_sertifikat)->format('Y') === $year);
            })->sum('jumlah_jam');
        }

        return (float) $pegawai->riwayatDiklat()
            ->where(function ($q) use ($year) {
                $q->whereYear('tanggal_selesai', $year)
                  ->orWhereYear('tanggal_mulai', $year)
                  ->orWhereYear('tanggal_sertifikat', $year);
            })
            ->sum('jumlah_jam');
    }

    /**
     * Hitung dan simpan snapshot evaluasi talenta seorang pegawai untuk tahun tertentu.
     */
    public function calculatePegawaiTalent(Pegawai $pegawai, ?int $year = null): TalentMapping
    {
        $year = $year ?? (int) date('Y');

        // 1. Hitung Sumbu Kinerja (X)
        $kinerja = $this->calculateSumbuKinerja($pegawai, $year);

        // 2. Hitung Sumbu Potensi (Y)
        $potensi = $this->calculateSumbuPotensi($pegawai, $year);

        // 3. Tentukan Kotak 9-Box Grid PermenPAN-RB No. 3/2020
        $boxData = $this->determineNineBox($kinerja['kategori'], $potensi['kategori']);

        // 4. Simpan atau perbarui data snapshot TalentMapping
        $mapping = TalentMapping::updateOrCreate(
            [
                'pegawai_id' => $pegawai->id,
                'tahun'      => $year,
                'periode'    => 'Tahunan',
            ],
            [
                'jabatan_saat_ini_id'         => $pegawai->jabatan_id,
                'unit_kerja_saat_ini_id'      => $pegawai->unit_kerja_id,
                // Sumbu Kinerja
                'skor_skp_n'                  => $kinerja['skor_skp_n'],
                'predikat_skp_n'              => $kinerja['predikat_skp_n'],
                'skor_skp_n_minus_1'          => $kinerja['skor_skp_n_minus_1'],
                'predikat_skp_n_minus_1'      => $kinerja['predikat_skp_n_minus_1'],
                'skor_kinerja_skp'            => $kinerja['skor_kinerja_skp'],
                'skor_disiplin_kehadiran'     => $kinerja['skor_disiplin'],
                'skor_aktivitas_logbook'      => $kinerja['skor_logbook'],
                'sumbu_kinerja_nilai'         => $kinerja['nilai_akhir'],
                'sumbu_kinerja_kategori'      => $kinerja['kategori'],
                // Sumbu Potensi
                'skor_kualifikasi_pendidikan' => $potensi['skor_pendidikan'],
                'skor_pengembangan_kompetensi'=> $potensi['skor_diklat'],
                'skor_rekam_jejak'            => $potensi['skor_rekam_jejak'],
                'skor_asesmen_kompetensi'     => $potensi['skor_asesmen'],
                'sumbu_potensi_nilai'         => $potensi['nilai_akhir'],
                'sumbu_potensi_kategori'      => $potensi['kategori'],
                // Matriks 9-Kotak
                'kuadran_box'                 => $boxData['box_number'],
                'box_name'                    => $boxData['box_name'],
                'status_talenta'              => $boxData['status_talenta'],
                'rekomendasi_kebijakan'       => $boxData['rekomendasi'],
                'is_suksesi_eligible'         => $boxData['is_suksesi_eligible'],
            ]
        );

        Cache::forget("talent_summary_{$year}");

        return $mapping;
    }

    /**
     * Hitung Sumbu Kinerja (X) berdasarkan PermenPAN-RB No. 6/2022 & data penunjang
     */
    public function calculateSumbuKinerja(Pegawai $pegawai, int $year): array
    {
        // Ambil 2 tahun evaluasi SKP resmi (PermenPAN-RB No. 6/2022):
        // - Jika SKP Tahun N sudah dievaluasi final -> pakai N (60%) & N-1 (40%).
        // - Jika SKP Tahun N belum final -> otomatis pakai N-1 (60%) & N-2 (40%).
        $skpWindow = \App\Support\SkpPeriodResolver::resolveWindow($pegawai, $year);
        $skpN = $skpWindow['skp_periode_1'];
        $skpNMinus1 = $skpWindow['skp_periode_2'];

        $valSkpN = $this->convertSkpScore($skpN);
        $valSkpNMinus1 = $this->convertSkpScore($skpNMinus1);

        // Agregasi Nilai SKP (60% Thn N + 40% Thn N-1 jika ada keduanya, atau 100% jika hanya ada satu)
        if ($valSkpN !== null && $valSkpNMinus1 !== null) {
            $skorSkp = round(($valSkpN * 0.60) + ($valSkpNMinus1 * 0.40), 2);
        } elseif ($valSkpN !== null) {
            $skorSkp = $valSkpN;
        } elseif ($valSkpNMinus1 !== null) {
            $skorSkp = $valSkpNMinus1;
        } else {
            // Default moderat jika belum ada rekam SKP
            $skorSkp = 75.00;
        }

        // Hitung Indikator Disiplin Kehadiran (skor 0-100)
        $skorDisiplin = $this->calculateDisiplinKehadiran($pegawai, $year);

        // Hitung Indikator Logbook Kinerja Harian (skor 0-100)
        $skorLogbook = $this->calculateKeaktifanLogbook($pegawai, $year);

        // Komposit Nilai Sumbu Kinerja:
        // Jika data kehadiran/logbook ada: SKP 80%, Presensi 10%, Logbook 10%
        // Jika belum ada data presensi/logbook: SKP 100%
        if ($skorDisiplin !== null && $skorLogbook !== null) {
            $nilaiAkhirKinerja = round(($skorSkp * 0.80) + ($skorDisiplin * 0.10) + ($skorLogbook * 0.10), 2);
        } elseif ($skorDisiplin !== null) {
            $nilaiAkhirKinerja = round(($skorSkp * 0.85) + ($skorDisiplin * 0.15), 2);
        } else {
            $nilaiAkhirKinerja = $skorSkp;
        }

        // Kategori Kinerja PermenPAN-RB No. 3/2020:
        // Tinggi: >= 90.00, Sedang: 75.00 - 89.99, Rendah: < 75.00
        $kategori = match (true) {
            $nilaiAkhirKinerja >= 90.00 => 'Tinggi',
            $nilaiAkhirKinerja >= 75.00 => 'Sedang',
            default                     => 'Rendah',
        };

        return [
            'skor_skp_n'             => $valSkpN,
            'predikat_skp_n'         => $skpN?->predikat_kinerja ?? '-',
            'skor_skp_n_minus_1'     => $valSkpNMinus1,
            'predikat_skp_n_minus_1' => $skpNMinus1?->predikat_kinerja ?? '-',
            'skor_kinerja_skp'       => $skorSkp,
            'skor_disiplin'          => $skorDisiplin,
            'skor_logbook'           => $skorLogbook,
            'nilai_akhir'            => min(100.00, max(0.00, $nilaiAkhirKinerja)),
            'kategori'               => $kategori,
        ];
    }

    /**
     * Hitung Sumbu Potensi (Y) berdasarkan PermenPAN-RB No. 3/2020 & PP 11/2017
     */
    public function calculateSumbuPotensi(Pegawai $pegawai, int $year): array
    {
        // 1. Kualifikasi Pendidikan (Standar Indeks Profesionalitas ASN BKN)
        $skorPendidikan = $this->resolveSkorPendidikan($pegawai);

        // 2. Pengembangan Kompetensi (PP 11/2017 jo PP 17/2020: Hak 20 JP per tahun)
        // Hitung total jam diklat khusus pada 1 tahun evaluasi ($year)
        $totalJP = (int) round($this->getTotalJpForYear($pegawai, $year));

        $skorDiklat = match (true) {
            $totalJP >= 20 => 100.00,
            $totalJP >= 15 => 80.00,
            $totalJP >= 10 => 65.00,
            $totalJP >= 1  => 50.00,
            default        => 35.00,
        };

        // 3. Rekam Jejak (Kepangkatan, Masa Kerja, Penghargaan)
        $skorRekamJejak = $this->calculateRekamJejak($pegawai);

        // 4. Asesmen Kompetensi / Assessment Center (BKN / Mandiri)
        $latestAsesmen = $pegawai->talentAssessments()
            ->orderBy('tanggal_asesmen', 'desc')
            ->first();

        $skorAsesmen = $latestAsesmen?->skor_total !== null
            ? (float) $latestAsesmen->skor_total
            : null;

        // Hitung Komposit Nilai Sumbu Potensi:
        if ($skorAsesmen !== null) {
            // Jika ada data Assessment Center: Asesmen berbobot 50%, Pendidikan 20%, Diklat 15%, Rekam Jejak 15%
            $nilaiAkhirPotensi = round(
                ($skorAsesmen * 0.50) +
                ($skorPendidikan * 0.20) +
                ($skorDiklat * 0.15) +
                ($skorRekamJejak * 0.15),
                2
            );
        } else {
            // Jika belum ada Assessment Center: Pendidikan 40%, Pemenuhan 20 JP Diklat 30%, Rekam Jejak 30%
            $nilaiAkhirPotensi = round(
                ($skorPendidikan * 0.40) +
                ($skorDiklat * 0.30) +
                ($skorRekamJejak * 0.30),
                2
            );
        }

        // Kategori Potensi PermenPAN-RB No. 3/2020:
        // Tinggi: >= 90.00, Sedang: 75.00 - 89.99, Rendah: < 75.00
        $kategori = match (true) {
            $nilaiAkhirPotensi >= 90.00 => 'Tinggi',
            $nilaiAkhirPotensi >= 75.00 => 'Sedang',
            default                     => 'Rendah',
        };

        return [
            'skor_pendidikan'  => $skorPendidikan,
            'skor_diklat'      => $skorDiklat,
            'skor_rekam_jejak' => $skorRekamJejak,
            'skor_asesmen'     => $skorAsesmen,
            'nilai_akhir'      => min(100.00, max(0.00, $nilaiAkhirPotensi)),
            'kategori'         => $kategori,
        ];
    }

    /**
     * Konversi nilai / predikat SKP ke skor numerik (0-100)
     */
    private function convertSkpScore(?RiwayatSkp $skp): ?float
    {
        if (!$skp) {
            return null;
        }

        // Jika sudah ada nilai_akhir atau nilai_skp numerik
        if (!empty($skp->nilai_akhir) && $skp->nilai_akhir > 0) {
            return (float) $skp->nilai_akhir;
        }
        if (!empty($skp->nilai_skp) && $skp->nilai_skp > 0) {
            return (float) $skp->nilai_skp;
        }

        // Konversi berdasarkan predikat kinerja PermenPAN-RB No. 6/2022
        return match ($skp->predikat_kinerja) {
            'Sangat Baik'     => 100.00,
            'Baik'            => 85.00,
            'Butuh Perbaikan' => 65.00,
            'Kurang'          => 45.00,
            'Sangat Kurang'   => 25.00,
            default           => 80.00,
        };
    }

    /**
     * Tentukan skor kualifikasi pendidikan tertinggi dari kolom pendidikan_terakhir
     * dan riwayat_pendidikan milik pegawai.
     */
    private function resolveSkorPendidikan(Pegawai $pegawai): float
    {
        $riwayatJenjangs = $pegawai->relationLoaded('riwayatPendidikan')
            ? $pegawai->riwayatPendidikan->pluck('jenjang')
            : $pegawai->riwayatPendidikan()->pluck('jenjang');

        $scores = collect([$pegawai->pendidikan_terakhir])
            ->merge($riwayatJenjangs)
            ->map(fn ($label) => $this->scorePendidikanLabel(is_string($label) ? $label : null))
            ->filter(fn ($score) => $score !== null);

        return $scores->isNotEmpty() ? (float) $scores->max() : 70.00;
    }

    /**
     * Petakan label jenjang pendidikan ke skor numerik Indeks Profesionalitas ASN.
     */
    private function scorePendidikanLabel(?string $label): ?float
    {
        $val = strtoupper(trim((string) $label));
        if ($val === '') {
            return null;
        }

        return match (true) {
            str_contains($val, 'S3') || str_contains($val, 'S-3') || str_contains($val, 'DOKTOR')
                || str_contains($val, 'PHD') || str_contains($val, 'PH.D')                                          => 100.00,
            str_contains($val, 'S2') || str_contains($val, 'S-2') || str_contains($val, 'MAGISTER')
                || str_contains($val, 'SPESIALIS')                                                                   => 85.00,
            str_contains($val, 'S1') || str_contains($val, 'S-1') || str_contains($val, 'D4')
                || str_contains($val, 'D-4') || str_contains($val, 'SARJANA')
                || str_contains($val, 'NERS') || str_contains($val, 'PROFESI')                                       => 75.00,
            str_contains($val, 'D3') || str_contains($val, 'D-3') || str_contains($val, 'DIPLOMA 3')
                || str_contains($val, 'DIPLOMA III')                                                                 => 60.00,
            str_contains($val, 'D2') || str_contains($val, 'D-2') || str_contains($val, 'D1')
                || str_contains($val, 'D-1')                                                                         => 50.00,
            str_contains($val, 'SMA') || str_contains($val, 'SMK') || str_contains($val, 'SMU')
                || str_contains($val, 'SLTA') || $val === 'MA'                                                       => 40.00,
            default                                                                                                  => null,
        };
    }

    /**
     * Hitung skor rekam jejak kepangkatan, masa kerja & penghargaan
     */
    private function calculateRekamJejak(Pegawai $pegawai): float
    {
        $baseScore = 70.00;

        // Pangkat/Golongan (gunakan nama_golongan dari tabel golongan, mis. IV/a, III/d, II/b)
        $kodeGol = strtoupper(trim((string) ($pegawai->golongan?->nama_golongan ?? '')));
        if (str_starts_with($kodeGol, 'IV')) {
            $baseScore += 15.00;
        } elseif (str_starts_with($kodeGol, 'III')) {
            $baseScore += 10.00;
        } elseif (str_starts_with($kodeGol, 'II')) {
            $baseScore += 5.00;
        }

        // Masa Kerja (mkg_tahun -> tmt_sk_pertama -> tahun pengangkatan pada NIP 18 digit)
        $mkg = $this->resolveMasaKerjaTahun($pegawai);
        if ($mkg >= 15) {
            $baseScore += 10.00;
        } elseif ($mkg >= 8) {
            $baseScore += 5.00;
        }

        // Riwayat Penghargaan (Bonus +5 per penghargaan, max 10)
        $countPenghargaan = $pegawai->relationLoaded('riwayatPenghargaan')
            ? $pegawai->riwayatPenghargaan->count()
            : $pegawai->riwayatPenghargaan()->count();
        $baseScore += min(10.00, $countPenghargaan * 5.00);

        return min(100.00, $baseScore);
    }

    /**
     * Tentukan masa kerja (dalam tahun bulat) dari mkg_tahun, tmt_sk_pertama, atau NIP 18 digit.
     */
    private function resolveMasaKerjaTahun(Pegawai $pegawai): int
    {
        if ((int) ($pegawai->mkg_tahun ?? 0) > 0) {
            return (int) $pegawai->mkg_tahun;
        }

        $now = now();

        if (! empty($pegawai->tmt_sk_pertama)) {
            try {
                $tmt = Carbon::parse($pegawai->tmt_sk_pertama);
                if ($tmt->gt($now)) {
                    return 0;
                }

                return max(0, (int) floor(abs($tmt->diffInYears($now))));
            } catch (\Throwable $e) {
                // Abaikan tanggal tidak valid dan lanjut ke fallback NIP
            }
        }

        $digits = preg_replace('/\D+/', '', (string) ($pegawai->nip ?? ''));
        if (strlen($digits) === 18) {
            $year = (int) substr($digits, 8, 4);
            $month = (int) substr($digits, 12, 2);
            $currentYear = (int) $now->format('Y');

            if ($year >= 1960 && $year <= $currentYear && $month >= 1 && $month <= 12) {
                $tmtNip = Carbon::createFromDate($year, $month, 1)->startOfDay();
                if ($tmtNip->lte($now)) {
                    return max(0, (int) floor(abs($tmtNip->diffInYears($now))));
                }
            }
        }

        return 0;
    }

    /**
     * Hitung disiplin kehadiran tahun evaluasi
     */
    private function calculateDisiplinKehadiran(Pegawai $pegawai, int $year): ?float
    {
        $userId = $pegawai->user?->id;
        if (!$userId) {
            return null;
        }

        $attendanceCount = Attendance::where('user_id', $userId)
            ->whereYear('attendance_date', $year)
            ->count();

        if ($attendanceCount < self::MIN_RECORDS_FOR_SCORING) {
            return null;
        }

        $hadirTepatWaktu = Attendance::where('user_id', $userId)
            ->whereYear('attendance_date', $year)
            ->whereIn('status', ['present', 'hadir'])
            ->where(function ($q) {
                $q->whereNull('is_suspicious')->orWhere('is_suspicious', false);
            })
            ->count();

        return round(($hadirTepatWaktu / $attendanceCount) * 100, 2);
    }

    /**
     * Hitung keaktifan logbook
     */
    private function calculateKeaktifanLogbook(Pegawai $pegawai, int $year): ?float
    {
        $totalLogbook = Logbook::where('pegawai_id', $pegawai->id)
            ->whereYear('tanggal', $year)
            ->count();

        if ($totalLogbook < self::MIN_RECORDS_FOR_SCORING) {
            return null;
        }

        $approvedLogbook = Logbook::where('pegawai_id', $pegawai->id)
            ->whereYear('tanggal', $year)
            ->where('status', Logbook::STATUS_DISETUJUI)
            ->count();

        return round(($approvedLogbook / $totalLogbook) * 100, 2);
    }

    /**
     * Pemetaan Matriks 9 Kotak (9-Box Grid) Sesuai PermenPAN-RB No. 3 Tahun 2020 Lampiran
     * 
     * Sumbu X: Kinerja (Rendah, Sedang, Tinggi)
     * Sumbu Y: Potensi (Rendah, Sedang, Tinggi)
     */
    public function determineNineBox(string $kinerjaKategori, string $potensiKategori): array
    {
        // Kotak IX: Kinerja Tinggi, Potensi Tinggi
        if ($kinerjaKategori === 'Tinggi' && $potensiKategori === 'Tinggi') {
            return [
                'box_number'          => 9,
                'box_name'            => 'Kotak IX: Kinerja Tinggi & Potensi Tinggi',
                'status_talenta'      => 'Talenta Unggul (Siap Dipromosikan)',
                'rekomendasi'         => 'Masuk kelompok rencana suksesi (Talent Pool Prioritas 1), promosi jabatan struktural/fungsional target, rotasi pengayaan tugas, program retensi talenta.',
                'is_suksesi_eligible' => in_array(9, self::TALENT_POOL_BOXES, true),
            ];
        }

        // Kotak VIII: Kinerja Tinggi, Potensi Sedang
        if ($kinerjaKategori === 'Tinggi' && $potensiKategori === 'Sedang') {
            return [
                'box_number'          => 8,
                'box_name'            => 'Kotak VIII: Kinerja Tinggi & Potensi Sedang',
                'status_talenta'      => 'Kinerja Di Atas Ekspektasi (Suksesi Cadangan)',
                'rekomendasi'         => 'Masuk kelompok rencana suksesi prioritas 2, pengayaan tugas dan rotasi lintas unit, akselerasi pengembangan kompetensi untuk mendorong potensi ke Kotak IX.',
                'is_suksesi_eligible' => in_array(8, self::TALENT_POOL_BOXES, true),
            ];
        }

        // Kotak VII: Kinerja Tinggi, Potensi Rendah
        if ($kinerjaKategori === 'Tinggi' && $potensiKategori === 'Rendah') {
            return [
                'box_number'          => 7,
                'box_name'            => 'Kotak VII: Kinerja Tinggi & Potensi Rendah',
                'status_talenta'      => 'Spesialis / Solid Performer (Talent Pool)',
                'rekomendasi'         => 'Masuk kelompok rencana suksesi prioritas 3 / spesialis, pengayaan peran teknis, sertifikasi profesi lanjutan, bimbingan berkala, dan apresiasi kinerja.',
                'is_suksesi_eligible' => in_array(7, self::TALENT_POOL_BOXES, true),
            ];
        }

        // Kotak VI: Kinerja Sedang, Potensi Tinggi
        if ($kinerjaKategori === 'Sedang' && $potensiKategori === 'Tinggi') {
            return [
                'box_number'          => 6,
                'box_name'            => 'Kotak VI: Kinerja Sedang & Potensi Tinggi',
                'status_talenta'      => 'Calon Talenta Berpotensi',
                'rekomendasi'         => 'Bimbingan kinerja (coaching & mentoring intensif) oleh pimpinan/atasan langsung, penugasan proyek strategis agar capaian kinerja meningkat ke Kotak IX.',
                'is_suksesi_eligible' => false,
            ];
        }

        // Kotak V: Kinerja Sedang, Potensi Sedang
        if ($kinerjaKategori === 'Sedang' && $potensiKategori === 'Sedang') {
            return [
                'box_number'          => 5,
                'box_name'            => 'Kotak V: Kinerja Sedang & Potensi Sedang',
                'status_talenta'      => 'Pekerja Inti (Core Employee)',
                'rekomendasi'         => 'Dipertahankan pada posisi, rotasi tugas yang setara secara berkala, pemenuhan hak minimal 20 JP diklat teknis per tahun sesuai PP 11/2017.',
                'is_suksesi_eligible' => false,
            ];
        }

        // Kotak IV: Kinerja Sedang, Potensi Rendah
        if ($kinerjaKategori === 'Sedang' && $potensiKategori === 'Rendah') {
            return [
                'box_number'          => 4,
                'box_name'            => 'Kotak IV: Kinerja Sedang & Potensi Rendah',
                'status_talenta'      => 'Pekerja Efektif',
                'rekomendasi'         => 'Dipertahankan pada jabatan saat ini, pelatihan penyegaran keterampilan teknis operasional sesuai ABK, monitoring berkala.',
                'is_suksesi_eligible' => false,
            ];
        }

        // Kotak III: Kinerja Rendah, Potensi Tinggi
        if ($kinerjaKategori === 'Rendah' && $potensiKategori === 'Tinggi') {
            return [
                'box_number'          => 3,
                'box_name'            => 'Kotak III: Kinerja Rendah & Potensi Tinggi',
                'status_talenta'      => 'Kurang Selaras (Misaligned / Perlu Penataan)',
                'rekomendasi'         => 'Evaluasi kesesuaian penempatan jabatan (person-job match), konseling karier, rotasi atau mutasi ke unit kerja yang selaras dengan minat dan potensi.',
                'is_suksesi_eligible' => false,
            ];
        }

        // Kotak II: Kinerja Rendah, Potensi Sedang
        if ($kinerjaKategori === 'Rendah' && $potensiKategori === 'Sedang') {
            return [
                'box_number'          => 2,
                'box_name'            => 'Kotak II: Kinerja Rendah & Potensi Sedang',
                'status_talenta'      => 'Kurang Efektif',
                'rekomendasi'         => 'Bimbingan kinerja terstruktur, penyesuaian target SKP, penempatan di bawah supervisi ketat atasan langsung, evaluasi berkala per triwulan.',
                'is_suksesi_eligible' => false,
            ];
        }

        // Kotak I: Kinerja Rendah, Potensi Rendah
        return [
            'box_number'          => 1,
            'box_name'            => 'Kotak I: Kinerja Rendah & Potensi Rendah',
            'status_talenta'      => 'Perlu Pembinaan Khusus / Underperformer',
            'rekomendasi'         => 'Pembinaan disiplin dan kinerja intensif, konseling, pertimbangan demosi jabatan atau relokasi tugas non-kritis sesuai mekanisme PP 94/2021.',
            'is_suksesi_eligible' => false,
        ];
    }

    /**
     * Hitung evaluasi seluruh pegawai ASN aktif (PNS & PPPK) sekaligus (Batch Processing)
     */
    public function batchCalculate(?int $year = null, ?int $unitKerjaId = null): array
    {
        $year = $year ?? (int) date('Y');

        // Bersihkan snapshot lama milik pegawai Non-ASN (PHL/Honorer) jika pernah terhitung sebelumnya
        $nonAsnIds = Pegawai::phl()->pluck('id');
        if ($nonAsnIds->isNotEmpty()) {
            TalentMapping::where('tahun', $year)->whereIn('pegawai_id', $nonAsnIds)->delete();
        }

        $query = Pegawai::where('status_pegawai', 'Aktif')->hanyaAsn();
        if ($unitKerjaId) {
            $query->where('unit_kerja_id', $unitKerjaId);
        }

        $pegawais = $query->with([
            'golongan', 'unitKerja', 'jabatan', 'riwayatPendidikan', 'riwayatSkp', 'riwayatDiklat', 'talentAssessments', 'riwayatPenghargaan'
        ])->get();

        $processed = 0;
        foreach ($pegawais as $pegawai) {
            $this->calculatePegawaiTalent($pegawai, $year);
            $processed++;
        }

        Cache::forget("talent_summary_{$year}");

        return [
            'total_pegawai' => $pegawais->count(),
            'processed'     => $processed,
            'tahun'         => $year,
        ];
    }

    /**
     * Ringkasan kelengkapan data sumber pembentuk Sumbu X & Y pada Matriks 9-Box.
     */
    public function getDataCompletenessSummary(int $year, ?int $unitKerjaId = null): array
    {
        $pegawaiQuery = Pegawai::where('status_pegawai', 'Aktif')->hanyaAsn();
        if ($unitKerjaId) {
            $pegawaiQuery->where('unit_kerja_id', $unitKerjaId);
        }

        $asnIds = $pegawaiQuery->pluck('id');
        $totalAsn = $asnIds->count();

        if ($totalAsn === 0) {
            return [
                'total_asn'      => 0,
                'has_skp'        => 0,
                'has_diklat'     => 0,
                'has_asesmen'    => 0,
                'has_golongan'   => 0,
                'has_masa_kerja' => 0,
            ];
        }

        $hasSkp = RiwayatSkp::whereIn('pegawai_id', $asnIds)
            ->whereIn('tahun', [$year, $year - 1])
            ->distinct('pegawai_id')
            ->count('pegawai_id');

        $hasDiklat = RiwayatDiklat::whereIn('pegawai_id', $asnIds)
            ->where(function ($q) use ($year) {
                $q->whereYear('tanggal_selesai', $year)
                  ->orWhereYear('tanggal_mulai', $year)
                  ->orWhereYear('tanggal_sertifikat', $year);
            })
            ->distinct('pegawai_id')
            ->count('pegawai_id');

        $hasAsesmen = TalentAssessment::whereIn('pegawai_id', $asnIds)
            ->distinct('pegawai_id')
            ->count('pegawai_id');

        $hasGolongan = Pegawai::whereIn('id', $asnIds)
            ->whereNotNull('golongan_id')
            ->count();

        $hasMasaKerja = Pegawai::whereIn('id', $asnIds)
            ->where(function ($q) {
                $q->where('mkg_tahun', '>', 0)
                  ->orWhereNotNull('tmt_sk_pertama');
            })
            ->count();

        return [
            'total_asn'      => $totalAsn,
            'has_skp'        => $hasSkp,
            'has_diklat'     => $hasDiklat,
            'has_asesmen'    => $hasAsesmen,
            'has_golongan'   => $hasGolongan,
            'has_masa_kerja' => $hasMasaKerja,
        ];
    }

    /**
     * Rekap statistik distribusi 9-Kotak untuk Dashboard Pimpinan
     */
    public function getNineBoxDistribution(?int $year = null, ?int $unitKerjaId = null): array
    {
        $year = $year ?? (int) date('Y');

        $query = TalentMapping::where('tahun', $year)
            ->whereHas('pegawai', fn ($q) => $q->where('status_pegawai', 'Aktif')->hanyaAsn());
        if ($unitKerjaId) {
            $query->where('unit_kerja_saat_ini_id', $unitKerjaId);
        }

        $allMappings = $query->with(['pegawai.unitKerja', 'pegawai.jabatan'])->get();

        $distribution = [];
        for ($i = 1; $i <= 9; $i++) {
            $filtered = $allMappings->where('kuadran_box', $i)
                ->sort(function ($a, $b) {
                    $cmpX = ((float) ($b->sumbu_kinerja_nilai ?? 0)) <=> ((float) ($a->sumbu_kinerja_nilai ?? 0));
                    if ($cmpX !== 0) {
                        return $cmpX;
                    }

                    $cmpY = ((float) ($b->sumbu_potensi_nilai ?? 0)) <=> ((float) ($a->sumbu_potensi_nilai ?? 0));
                    if ($cmpY !== 0) {
                        return $cmpY;
                    }

                    $nameA = strtolower((string) ($a->pegawai?->nama_lengkap ?? $a->pegawai?->nama ?? ''));
                    $nameB = strtolower((string) ($b->pegawai?->nama_lengkap ?? $b->pegawai?->nama ?? ''));

                    return $nameA <=> $nameB;
                })
                ->values();
            $items = $filtered->map(function ($m) {
                return (object) [
                    'id'                  => $m->id,
                    'pegawai_id'          => $m->pegawai_id,
                    'kuadran_box'         => (int) $m->kuadran_box,
                    'box_name'            => $m->box_name,
                    'sumbu_kinerja_nilai' => (float) ($m->sumbu_kinerja_nilai ?? 0),
                    'sumbu_potensi_nilai' => (float) ($m->sumbu_potensi_nilai ?? 0),
                    'is_suksesi_eligible' => (bool) $m->is_suksesi_eligible,
                    'pegawai'             => $m->pegawai ? (object) [
                        'id'           => $m->pegawai->id,
                        'nama'         => $m->pegawai->nama ?? '-',
                        'nama_lengkap' => $m->pegawai->nama_lengkap ?? $m->pegawai->nama ?? '-',
                        'nip'          => $m->pegawai->nip ?? '-',
                        'foto_url'     => $m->pegawai->foto_url ?? null,
                        'unit_kerja'   => $m->pegawai->unitKerja ? (object) [
                            'id'        => $m->pegawai->unitKerja->id,
                            'nama_unit' => $m->pegawai->unitKerja->nama_unit ?? '-',
                        ] : null,
                        'jabatan'      => $m->pegawai->jabatan ? (object) [
                            'id'           => $m->pegawai->jabatan->id,
                            'nama_jabatan' => $m->pegawai->jabatan->nama_jabatan ?? 'Pegawai',
                        ] : null,
                    ] : null,
                ];
            });

            $distribution[$i] = [
                'box'   => $i,
                'count' => $items->count(),
                'items' => $items,
            ];
        }

        return [
            'tahun'              => $year,
            'total'              => $allMappings->count(),
            'eligible_suksesi'   => $allMappings->where('is_suksesi_eligible', true)->count(),
            'boxes'              => $distribution,
        ];
    }
}
