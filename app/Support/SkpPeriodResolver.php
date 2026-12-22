<?php

namespace App\Support;

use App\Models\Pegawai;
use App\Models\RiwayatSkp;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Single Source of Truth untuk perhitungan jendela tahun SKP (PermenPAN-RB No. 6/2022 & PP No. 30/2019)
 * serta penyediaan opsi dropdown Pejabat Penilai Kinerja berbasis data kepegawaian.
 *
 * Aturan baku:
 * - Sepanjang Tahun Berjalan (N) sebelum Evaluasi Akhir Tahun N terbit:
 *   2 tahun evaluasi final yang diwajibkan untuk KP/KGB/Satyalancana adalah Tahun N-1 dan Tahun N-2,
 *   sedangkan Tahun N ditampilkan sebagai slot Tahun Berjalan (Rencana SKP / Evaluasi Akhir Tahun).
 * - Begitu SKP Tahun Berjalan (N) telah memiliki evaluasi final (predikat_kinerja atau file_evaluasi_skp),
 *   ATAU otomatis saat kalender memasuki 1 Januari Tahun N+1,
 *   jendela 2 tahun evaluasi wajib otomatis bergeser maju (N & N-1, atau pada tahun baru menjadi N-1 & N-2 baru).
 */
class SkpPeriodResolver
{
    public static function currentYear(?Carbon $now = null): int
    {
        return (int) ($now ?? Carbon::now('Asia/Jakarta'))->year;
    }

    /**
     * Apakah arsip SKP sudah memiliki evaluasi kinerja final (predikat atau berkas evaluasi akhir tahun)?
     * Dokumen Rencana SKP saja pada awal tahun berjalan belum dihitung sebagai evaluasi final.
     */
    public static function isEvaluatedFinal(?RiwayatSkp $skp): bool
    {
        if (!$skp) {
            return false;
        }

        $hasPredikat = trim((string) ($skp->predikat_kinerja ?? '')) !== '';
        $hasEvaluasi = !empty($skp->file_evaluasi_skp) && $skp->file_evaluasi_skp !== '-';

        return $hasPredikat || $hasEvaluasi;
    }

    /**
     * Hitung jendela tahun SKP aktif (2 tahun evaluasi wajib + slot tahun berjalan opsional + arsip terdahulu).
     */
    public static function resolveWindow(?Pegawai $pegawai = null, ?int $referenceYear = null): array
    {
        $currentYear = $referenceYear ?? self::currentYear();
        $records = collect();

        if ($pegawai) {
            $records = $pegawai->relationLoaded('riwayatSkp')
                ? $pegawai->riwayatSkp->sortByDesc('tahun')->values()
                : $pegawai->riwayatSkp()->orderByDesc('tahun')->get();
        }

        $findByYear = fn (int $year): ?RiwayatSkp => $records->first(fn ($s) => (int) $s->tahun === $year);

        $skpCurrent = $findByYear($currentYear);
        $hasFinalCurrent = self::isEvaluatedFinal($skpCurrent);

        if ($hasFinalCurrent) {
            $year1 = $currentYear;
            $year2 = $currentYear - 1;
            $label1 = 'Tahun Berjalan (Final)';
            $label2 = 'Periode N-1';
        } else {
            $year1 = $currentYear - 1;
            $year2 = $currentYear - 2;
            $label1 = 'Periode N-1';
            $label2 = 'Periode N-2';
        }

        $skp1 = $findByYear($year1);
        $skp2 = $findByYear($year2);

        $featuredYears = $hasFinalCurrent
            ? [$year1, $year2]
            : [$currentYear, $year1, $year2];

        $arsipLainnya = $records
            ->filter(fn ($s) => !in_array((int) $s->tahun, $featuredYears, true))
            ->values();

        return [
            'current_year'           => $currentYear,
            'has_final_current_year' => $hasFinalCurrent,
            'periode_1_year'         => $year1,
            'periode_2_year'         => $year2,
            'periode_1_label'        => $label1,
            'periode_2_label'        => $label2,
            'skp_periode_1'          => $skp1,
            'skp_periode_2'          => $skp2,
            'show_running_year_slot' => !$hasFinalCurrent,
            'skp_running_year'       => $hasFinalCurrent ? null : $skpCurrent,
            'arsip_lainnya'          => $arsipLainnya,
            'next_rollover_year'     => $currentYear + 1,
        ];
    }

    /**
     * Ambil 2 arsip SKP evaluasi terbaik (Periode 1 & Periode 2) dengan fallback ke arsip terbaru yang tersedia.
     *
     * @return array{0: ?RiwayatSkp, 1: ?RiwayatSkp, years: array{0: int, 1: int}}
     */
    public static function resolveTwoEvaluatedRecords(Pegawai $pegawai, ?int $referenceYear = null): array
    {
        $window = self::resolveWindow($pegawai, $referenceYear);
        $skp1 = $window['skp_periode_1'];
        $skp2 = $window['skp_periode_2'];

        $all = $pegawai->relationLoaded('riwayatSkp')
            ? $pegawai->riwayatSkp->sortByDesc('tahun')->values()
            : $pegawai->riwayatSkp()->orderByDesc('tahun')->get();

        if (!$skp1 && $all->isNotEmpty()) {
            $skp1 = $all->first(fn ($s) => self::isEvaluatedFinal($s)) ?? $all->first();
        }
        if (!$skp2 && $all->count() > 1) {
            $skp2 = $all->first(fn ($s) => $s->id !== $skp1?->id && self::isEvaluatedFinal($s))
                ?? $all->first(fn ($s) => $s->id !== $skp1?->id);
        }

        return [
            0       => $skp1,
            1       => $skp2,
            'years' => [$window['periode_1_year'], $window['periode_2_year']],
        ];
    }

    /**
     * Daftar opsi dropdown Pejabat Penilai Kinerja berbasis data pegawai aktif FKp UNRI.
     * Pimpinan struktural diprioritaskan di grup teratas agar mudah dipilih.
     */
    public static function pejabatPenilaiOptions(?int $excludePegawaiId = null): Collection
    {
        $list = Pegawai::with('jabatan')
            ->where('status_pegawai', 'Aktif')
            ->when($excludePegawaiId, fn ($q) => $q->where('id', '!=', $excludePegawaiId))
            ->get();

        return $list
            ->map(function (Pegawai $p) {
                $nama = trim((string) ($p->nama_lengkap ?: $p->nama));
                $jabatanNama = trim((string) ($p->jabatan?->nama_jabatan ?? ''));
                $isPimpinan = $p->isPimpinan();
                $hierarchyWeight = $p->jabatan ? (int) $p->jabatan->hierarchy_order : 0;

                return [
                    'id'               => (int) $p->id,
                    'value'            => $nama,
                    'label'            => $jabatanNama !== '' ? "{$nama} — {$jabatanNama}" : $nama,
                    'jabatan'          => $jabatanNama,
                    'is_pimpinan'      => $isPimpinan,
                    'hierarchy_weight' => $hierarchyWeight,
                    'normalized_name'  => self::normalizeName($nama),
                ];
            })
            ->sort(function (array $a, array $b) {
                if ($a['is_pimpinan'] !== $b['is_pimpinan']) {
                    return $b['is_pimpinan'] <=> $a['is_pimpinan'];
                }
                if ($a['is_pimpinan'] && $a['hierarchy_weight'] !== $b['hierarchy_weight']) {
                    return $b['hierarchy_weight'] <=> $a['hierarchy_weight'];
                }
                return strcasecmp($a['value'], $b['value']);
            })
            ->values();
    }

    /**
     * Nama default Pejabat Penilai Kinerja dari relasi profil pegawai (pejabatPenilai -> atasan).
     */
    public static function resolveDefaultPejabatPenilai(?Pegawai $pegawai): string
    {
        if (!$pegawai) {
            return '';
        }

        $penilai = null;
        if ($pegawai->pejabat_penilai_id) {
            $penilai = $pegawai->relationLoaded('pejabatPenilai')
                ? $pegawai->pejabatPenilai
                : Pegawai::find($pegawai->pejabat_penilai_id);
        }

        if (!$penilai && $pegawai->atasan_id) {
            $penilai = $pegawai->relationLoaded('atasan')
                ? $pegawai->atasan
                : Pegawai::find($pegawai->atasan_id);
        }

        return $penilai ? trim((string) ($penilai->nama_lengkap ?: $penilai->nama)) : '';
    }

    /**
     * Cocokkan nilai teks pejabat_penilai yang tersimpan di DB terhadap opsi pegawai aktif.
     *
     * @return array{mode: string, selected: string, manual: string}
     */
    public static function matchPejabatPenilaiOption(?string $storedValue, Collection $options): array
    {
        $raw = trim((string) $storedValue);
        if ($raw === '') {
            return [
                'mode'     => 'select',
                'selected' => '',
                'manual'   => '',
            ];
        }

        $normalized = self::normalizeName($raw);
        $exactOrNormalized = $options->first(function (array $opt) use ($raw, $normalized) {
            return strcasecmp($opt['value'], $raw) === 0
                || ($normalized !== '' && $opt['normalized_name'] === $normalized);
        });

        if ($exactOrNormalized) {
            return [
                'mode'     => 'select',
                'selected' => $exactOrNormalized['value'],
                'manual'   => '',
            ];
        }

        return [
            'mode'     => 'manual',
            'selected' => '__manual__',
            'manual'   => $raw,
        ];
    }

    public static function normalizeName(?string $name): string
    {
        $clean = strtolower(trim((string) $name));
        $clean = preg_replace('/[^a-z0-9]+/u', ' ', $clean) ?? '';
        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }
}
