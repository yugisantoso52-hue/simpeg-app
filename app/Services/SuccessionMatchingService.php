<?php

namespace App\Services;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\StandarKompetensiJabatan;
use App\Models\TalentMapping;
use App\Models\SuccessionPlan;
use Illuminate\Support\Collection;

class SuccessionMatchingService
{
    /**
     * Urutan bobot pangkat/golongan PNS (I/a s.d. IV/e)
     */
    private const PNS_RANK_ORDER = [
        'I/A' => 1, 'I/B' => 2, 'I/C' => 3, 'I/D' => 4,
        'II/A' => 5, 'II/B' => 6, 'II/C' => 7, 'II/D' => 8,
        'III/A' => 9, 'III/B' => 10, 'III/C' => 11, 'III/D' => 12,
        'IV/A' => 13, 'IV/B' => 14, 'IV/C' => 15, 'IV/D' => 16, 'IV/E' => 17,
    ];

    /**
     * Urutan bobot golongan PPPK (I s.d. XVII - Perpres No. 11/2024)
     */
    private const PPPK_RANK_ORDER = [
        'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5,
        'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10,
        'XI' => 11, 'XII' => 12, 'XIII' => 13, 'XIV' => 14, 'XV' => 15,
        'XVI' => 16, 'XVII' => 17,
    ];

    /**
     * Urutan jenjang Jabatan Fungsional Dosen
     */
    private const JAFUNG_DOSEN_ORDER = [
        'ASISTEN AHLI'  => 1,
        'LEKTOR'        => 2,
        'LEKTOR KEPALA' => 3,
        'GURU BESAR'    => 4,
        'PROFESOR'      => 4,
    ];

    /**
     * Cari dan rangking kandidat suksesi terbaik untuk jabatan target tertentu
     */
    public function findCandidatePool(Jabatan $jabatanTarget, ?int $year = null): Collection
    {
        $year = $year ?? (int) date('Y');

        $jabatanTarget->loadMissing(['analisisJabatan', 'standarKompetensi']);

        // Ambil ID pegawai yang saat ini sedang menduduki jabatan target (inkumben)
        $incumbentIds = $jabatanTarget->pegawai()
            ->where('status_pegawai', 'Aktif')
            ->pluck('id')
            ->toArray();

        // Ambil data pemetaan talenta ASN pada tahun tersebut dari Talent Pool terpusat (Kotak 9, 8, 7)
        $baseQuery = fn (array $boxes) => TalentMapping::with([
            'pegawai.golongan',
            'pegawai.unitKerja',
            'pegawai.jabatan',
            'pegawai.riwayatDiklat',
            'pegawai.riwayatPenghargaan',
            'pegawai.talentAssessments',
            'pegawai.riwayatJabatan.jabatan',
        ])
        ->where('tahun', $year)
        ->whereNotIn('pegawai_id', $incumbentIds)
        ->whereIn('kuadran_box', $boxes)
        ->whereHas('pegawai', fn ($q) => $q->where('status_pegawai', 'Aktif')->hanyaAsn())
        ->orderByDesc('kuadran_box')
        ->orderByDesc('sumbu_kinerja_nilai')
        ->orderByDesc('sumbu_potensi_nilai')
        ->get();

        $talentMappings = $baseQuery(TalentScoringService::TALENT_POOL_BOXES);

        // Fallback ke kuadran menengah (Kotak 6, 5, 4) apabila pada tahun berjalan belum ada pegawai di Kotak 7-9
        if ($talentMappings->isEmpty()) {
            $talentMappings = $baseQuery(array_merge(TalentScoringService::TALENT_POOL_BOXES, [6, 5, 4]));
        }

        $anjab = $jabatanTarget->analisisJabatan;

        $results = collect();

        foreach ($talentMappings as $tm) {
            $pegawai = $tm->pegawai;
            if (!$pegawai || $pegawai->status_pegawai !== 'Aktif') {
                continue;
            }

            $scoreDetail = $this->calculateMatchScore($pegawai, $tm, $jabatanTarget, $anjab);

            $results->push((object) [
                'pegawai'          => $pegawai,
                'mapping'          => $tm,
                'match_score'      => $scoreDetail['total_score'],
                'score_breakdown'  => $scoreDetail['breakdown'],
                'gap_analysis'     => $scoreDetail['gap_items'],
                'status_kesiapan'  => $scoreDetail['status_kesiapan'],
                'kuadran_box'      => $tm->kuadran_box,
                'is_current_plan'  => SuccessionPlan::where('jabatan_target_id', $jabatanTarget->id)
                                        ->where('pegawai_id', $pegawai->id)
                                        ->where('tahun', $year)
                                        ->exists(),
            ]);
        }

        return $results->sortByDesc('match_score')->values();
    }

    /**
     * Hitung Indeks Kecocokan Kompetensi (Job Person Match / JPM) berbasis SKJ PermenPAN-RB No. 38/2017 & Anjab
     */
    public function calculateMatchScore(Pegawai $pegawai, TalentMapping $mapping, Jabatan $target, $anjab = null): array
    {
        $target->loadMissing('standarKompetensi');
        $skj = $target->standarKompetensi;
        $gapItems = [];

        // =====================================================================
        // 1. SKOR TALENTA 9-BOX & JOB PERSON MATCH (JPM) ASESMEN SKJ (Bobot 35%)
        // =====================================================================
        $boxBaseScore = match ((int) $mapping->kuadran_box) {
            9       => 100.00,
            8       => 90.00,
            7       => 80.00,
            6       => 75.00,
            5       => 70.00,
            default => 60.00,
        };

        $latestAssessment = $pegawai->relationLoaded('talentAssessments')
            ? $pegawai->talentAssessments->first()
            : $pegawai->talentAssessments()->orderBy('tanggal_asesmen', 'desc')->first();

        $jpmAssessment = $skj ? $skj->calculateJpmFromAssessment($latestAssessment) : null;

        if ($jpmAssessment !== null) {
            // Kombinasikan 60% Kuadran 9-Box + 40% JPM Asesmen terhadap Level 1-5 SKJ PermenPAN 38/2017
            $talentBaseScore = round(($boxBaseScore * 0.60) + ($jpmAssessment * 0.40), 2);
        } else {
            $talentBaseScore = $boxBaseScore;
        }

        $weightedTalent = round($talentBaseScore * 0.35, 2);
        $isInTalentPool = in_array((int) $mapping->kuadran_box, TalentScoringService::TALENT_POOL_BOXES, true);

        $detailTalent = "Berada di {$mapping->box_name} (Kinerja: {$mapping->sumbu_kinerja_nilai}, Potensi: {$mapping->sumbu_potensi_nilai}).";
        if ($skj && $latestAssessment) {
            $detailTalent .= " JPM Asesmen terhadap SKJ (Manajerial Lv.{$skj->rata_level_manajerial}, Sosio Lv.{$skj->lvl_perekat_bangsa}, Teknis Lv.{$skj->lvl_teknis}): {$jpmAssessment}%.";
        } elseif ($skj) {
            $detailTalent .= " Target SKJ: Manajerial Lv.{$skj->rata_level_manajerial}, Sosio-Kultural Lv.{$skj->lvl_perekat_bangsa}, Teknis Lv.{$skj->lvl_teknis} (Belum ada rekaman Assessment Center).";
        }

        $gapItems[] = [
            'aspek'   => 'Kotak Talenta (9-Box) & JPM Kompetensi (SKJ 38/2017)',
            'status'  => ($isInTalentPool && ($jpmAssessment === null || $jpmAssessment >= 75)) ? 'Memenuhi' : 'Perlu Peningkatan',
            'detail'  => $detailTalent,
            'is_pass' => $isInTalentPool && ($jpmAssessment === null || $jpmAssessment >= 75),
        ];

        // =====================================================================
        // 2. KECOCOKAN PENDIDIKAN & SYARAT JABATAN FUNGSIONAL DOSEN (Bobot 25%)
        // =====================================================================
        $syaratPendidikan = strtoupper($skj?->min_pendidikan ?? $anjab?->kualifikasi_pendidikan ?? 'S-1');
        $pendidikanPegawai = strtoupper($pegawai->pendidikan_terakhir ?? '');

        $levelPendSyarat = $this->parseEducationLevel($syaratPendidikan);
        $levelPendPegawai = $this->parseEducationLevel($pendidikanPegawai);

        $scorePendidikan = 100.00;
        $isPassPendidikan = true;
        $detailPendidikan = "Pendidikan pegawai: {$pegawai->pendidikan_terakhir} (Syarat SKJ: " . ($skj?->min_pendidikan ?? 'S-1/D-IV') . ").";

        if ($levelPendPegawai < $levelPendSyarat) {
            $scorePendidikan = 60.00;
            $isPassPendidikan = false;
            $detailPendidikan .= " Kualifikasi pendidikan masih di bawah standar minimal jabatan target.";
        }

        // Cek syarat Jabatan Fungsional Dosen jika jabatan target merupakan Tugas Tambahan Dosen / JF Dosen
        if (!empty($skj?->min_jafung_dosen)) {
            $minJfUpper = strtoupper(trim($skj->min_jafung_dosen));
            $reqJfRank = self::JAFUNG_DOSEN_ORDER[$minJfUpper] ?? 1;
            $candJfName = $this->detectPegawaiJafungDosen($pegawai);
            $candJfRank = self::JAFUNG_DOSEN_ORDER[strtoupper($candJfName)] ?? 0;

            if ($candJfRank >= $reqJfRank) {
                $detailPendidikan .= " Memenuhi syarat Jabatan Fungsional Dosen ({$candJfName} >= {$skj->min_jafung_dosen}).";
            } else {
                $scorePendidikan = max(45.00, $scorePendidikan - 30.00);
                $isPassPendidikan = false;
                $labelCand = $candJfName ?: 'Non-Jafung Dosen';
                $detailPendidikan .= " Syarat SKJ mewajibkan Jabatan Fungsional Dosen minimal {$skj->min_jafung_dosen} (Saat ini: {$labelCand}).";
            }
        }

        $weightedPendidikan = round($scorePendidikan * 0.25, 2);

        $gapItems[] = [
            'aspek'   => 'Kualifikasi Pendidikan & Jabatan Fungsional',
            'status'  => $isPassPendidikan ? 'Memenuhi' : 'Kesenjangan (Gap)',
            'detail'  => $detailPendidikan,
            'is_pass' => $isPassPendidikan,
        ];

        // =====================================================================
        // 3. KECOCOKAN DIKLAT KEPEMIMPINAN & HAK 20 JP TAHUNAN (Bobot 20%)
        // =====================================================================
        $syaratPelatihan = strtoupper($anjab?->kualifikasi_pelatihan ?? '');
        $wajibPim = (bool) ($skj?->wajib_diklat_kepemimpinan ?? (str_contains($syaratPelatihan, 'PIM') || str_contains($syaratPelatihan, 'PKA') || str_contains($syaratPelatihan, 'PKP')));

        $riwayatDiklatText = strtoupper($pegawai->riwayatDiklat->pluck('nama_diklat')->implode(' '));
        $hasDiklatPim = str_contains($riwayatDiklatText, 'PKA')
            || str_contains($riwayatDiklatText, 'PKP')
            || str_contains($riwayatDiklatText, 'KEPEMIMPINAN')
            || str_contains($riwayatDiklatText, 'PIM')
            || str_contains($riwayatDiklatText, 'PEKERTI');

        $totalJP = (int) round(app(TalentScoringService::class)->getTotalJpForYear($pegawai, (int) $mapping->tahun));
        $scoreDiklat = 80.00;
        $isPassDiklat = true;

        if ($wajibPim) {
            if ($hasDiklatPim) {
                $scoreDiklat = $totalJP >= 20 ? 100.00 : 90.00;
                $detailDiklat = "Telah memiliki sertifikasi Diklat Kepemimpinan/Manajerial & realisasi {$totalJP} JP pada tahun {$mapping->tahun}.";
            } else {
                $scoreDiklat = 65.00;
                $isPassDiklat = false;
                $detailDiklat = "Jabatan mensyaratkan Diklat Kepemimpinan (PKP/PKA/PIM). Realisasi diklat tahun {$mapping->tahun}: {$totalJP} JP.";
            }
        } else {
            if ($totalJP >= 20) {
                $scoreDiklat = 100.00;
                $detailDiklat = "Memenuhi kewajiban minimal 20 JP pengembangan kompetensi tahun {$mapping->tahun} (Total: {$totalJP} JP).";
            } else {
                $scoreDiklat = 75.00;
                $detailDiklat = "Realisasi pengembangan kompetensi tahun {$mapping->tahun} tercatat {$totalJP} JP (Target: 20 JP/Tahun).";
            }
        }
        $weightedDiklat = round($scoreDiklat * 0.20, 2);

        $gapItems[] = [
            'aspek'   => 'Diklat Kepemimpinan & Pengembangan 20 JP',
            'status'  => $isPassDiklat ? 'Memenuhi' : 'Kesenjangan (Gap)',
            'detail'  => $detailDiklat,
            'is_pass' => $isPassDiklat,
        ];

        // =====================================================================
        // 4. KECOCOKAN PANGKAT PNS & GOLONGAN PPPK (UU No. 20/2023) (Bobot 20%)
        // =====================================================================
        $kodeGolongan = strtoupper(trim($pegawai->golongan?->kode ?? $pegawai->golongan?->nama_golongan ?? ''));
        $isPppk = $pegawai->isPppk();

        $scorePangkat = 90.00;
        $isPassPangkat = true;

        if ($isPppk) {
            $minGolPppk = strtoupper(trim($skj?->min_golongan_pppk ?? 'IX'));
            $candRank = self::PPPK_RANK_ORDER[str_replace(['GOL.', 'GOLONGAN', ' '], '', $kodeGolongan)] ?? 9;
            $reqRank = self::PPPK_RANK_ORDER[$minGolPppk] ?? 9;

            if ($candRank >= $reqRank) {
                $scorePangkat = 100.00;
                $detailPangkat = "Status PPPK (Golongan {$kodeGolongan}) memenuhi syarat minimal Golongan PPPK {$minGolPppk} pada SKJ.";
            } else {
                $scorePangkat = 65.00;
                $isPassPangkat = false;
                $detailPangkat = "Status PPPK (Golongan {$kodeGolongan}) berada di bawah syarat minimal Golongan PPPK {$minGolPppk}.";
            }
        } else {
            $minPangkatPns = strtoupper(trim($skj?->min_pangkat_pns ?? 'III/A'));
            $candRank = self::PNS_RANK_ORDER[$kodeGolongan] ?? 9;
            $reqRank = self::PNS_RANK_ORDER[$minPangkatPns] ?? 9;

            if ($candRank >= $reqRank) {
                $scorePangkat = 100.00;
                $detailPangkat = "Status PNS (Golongan {$kodeGolongan}) memenuhi syarat minimal Golongan {$minPangkatPns} untuk Kelas Jabatan " . ($target->kelas_jabatan ?? '-') . ".";
            } else {
                $scorePangkat = 65.00;
                $isPassPangkat = false;
                $detailPangkat = "Status PNS (Golongan {$kodeGolongan}) belum mencapai syarat minimal Golongan {$minPangkatPns} pada SKJ.";
            }
        }

        $weightedPangkat = round($scorePangkat * 0.20, 2);

        $gapItems[] = [
            'aspek'   => 'Pangkat / Golongan ASN (PNS & PPPK - UU 20/2023)',
            'status'  => $isPassPangkat ? 'Memenuhi' : 'Kesenjangan (Gap)',
            'detail'  => $detailPangkat,
            'is_pass' => $isPassPangkat,
        ];

        // TOTAL SKOR AKHIR KECOCOKAN (0 - 100%)
        $totalScore = round($weightedTalent + $weightedPendidikan + $weightedDiklat + $weightedPangkat, 1);
        $totalScore = min(100.0, max(0.0, $totalScore));

        // STATUS KESIAPAN SUKSESI (PermenPAN-RB No. 3/2020)
        $statusKesiapan = match (true) {
            $totalScore >= 85.0 && $isInTalentPool => 'Siap Sekarang',
            $totalScore >= 72.0                    => 'Siap 1-2 Tahun',
            default                                => 'Potensial Jangka Panjang',
        };

        return [
            'total_score'     => $totalScore,
            'status_kesiapan' => $statusKesiapan,
            'breakdown'       => [
                'talent'     => ['score' => $talentBaseScore, 'weighted' => $weightedTalent],
                'pendidikan' => ['score' => $scorePendidikan, 'weighted' => $weightedPendidikan],
                'diklat'     => ['score' => $scoreDiklat, 'weighted' => $weightedDiklat],
                'pangkat'    => ['score' => $scorePangkat, 'weighted' => $weightedPangkat],
            ],
            'gap_items'       => $gapItems,
        ];
    }

    /**
     * Konversi teks jenjang pendidikan ke level numerik (1 = SMA s.d. 5 = S3/Doktor)
     */
    private function parseEducationLevel(string $text): int
    {
        $t = strtoupper($text);
        if (str_contains($t, 'S3') || str_contains($t, 'S-3') || str_contains($t, 'DOKTOR') || str_contains($t, 'PH.D')) {
            return 5;
        }
        if (str_contains($t, 'S2') || str_contains($t, 'S-2') || str_contains($t, 'MAGISTER') || str_contains($t, 'SP-') || str_contains($t, 'SPESIALIS')) {
            return 4;
        }
        if (str_contains($t, 'NERS') || str_contains($t, 'PROFESI') || str_contains($t, 'S1') || str_contains($t, 'S-1') || str_contains($t, 'D4') || str_contains($t, 'D-IV')) {
            return 3;
        }
        if (str_contains($t, 'D3') || str_contains($t, 'D-III')) {
            return 2;
        }
        return 1;
    }

    /**
     * Deteksi jenjang Jabatan Fungsional Dosen dari profil atau riwayat jabatan pegawai
     */
    private function detectPegawaiJafungDosen(Pegawai $pegawai): ?string
    {
        $texts = [
            $pegawai->jabatan?->nama_jabatan ?? '',
            $pegawai->jenis_jabatan ?? '',
            $pegawai->gelar_depan ?? '',
        ];

        if ($pegawai->relationLoaded('riwayatJabatan')) {
            foreach ($pegawai->riwayatJabatan as $rj) {
                $texts[] = $rj->jabatan?->nama_jabatan ?? '';
                $texts[] = $rj->keterangan ?? '';
            }
        }

        $combined = strtoupper(implode(' ', $texts));

        if (str_contains($combined, 'GURU BESAR') || str_contains($combined, 'PROFESOR') || str_contains($combined, 'PROF.')) {
            return 'Guru Besar';
        }
        if (str_contains($combined, 'LEKTOR KEPALA')) {
            return 'Lektor Kepala';
        }
        if (str_contains($combined, 'LEKTOR')) {
            return 'Lektor';
        }
        if (str_contains($combined, 'ASISTEN AHLI')) {
            return 'Asisten Ahli';
        }

        return null;
    }
}
