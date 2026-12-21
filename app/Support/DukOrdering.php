<?php

namespace App\Support;

use App\Models\Pegawai;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DukOrdering
{
    public const RELATIONS = [
        'golongan',
        'unitKerja',
        'jabatan',
        'riwayatPendidikan',
        'riwayatDiklat',
        'riwayatJabatan.jabatan',
        'riwayatPangkat.golongan',
    ];

    public const LIGHT_RELATIONS = [
        'golongan',
        'jabatan',
    ];

    public const NULL_DATE = '9999-12-31';

    /**
     * Ringkasan dasar hukum pengurutan DUK resmi yang berlaku.
     */
    public static function legalBasisSummary(): string
    {
        return 'PP No. 15/1979 (PNS), UU No. 20/2023 (ASN), PP No. 49/2018 & Perpres No. 11/2024 (PPPK) — '
            . 'Urutan: Pangkat/Golongan → TMT → Jabatan → Masa Kerja → Diklat → Pendidikan → Usia';
    }

    /**
     * Kelompok kategori resmi:
     * 1 = Dosen PNS, 2 = Dosen PPPK, 3 = Tendik PNS, 4 = Tendik PPPK, 5 = Non-ASN (PHL/ULP)
     */
    public static function categoryGroupRank(Pegawai $pegawai): int
    {
        if ($pegawai->isNonAsn()) {
            return 5;
        }

        if ($pegawai->isDosen()) {
            return $pegawai->isPppk() ? 2 : 1;
        }

        return $pegawai->isPppk() ? 4 : 3;
    }

    /**
     * Hasilkan tuple pengurutan deterministik (semakin kecil semakin atas / prioritas).
     * Tidak memicu query lazy-loading apabila relasi belum di-eager-load.
     *
     * @return array<int, int|string>
     */
    public static function sortKey(Pegawai $pegawai, bool $groupByCategory = false): array
    {
        $statusRank = in_array($pegawai->status_pegawai, [Pegawai::STATUS_NON_AKTIF, Pegawai::STATUS_PENSIUN], true)
            ? 1
            : 0;

        $golUrutan = 0;
        if ($pegawai->relationLoaded('golongan') && $pegawai->golongan) {
            $golUrutan = (int) ($pegawai->golongan->urutan ?? $pegawai->golongan->id ?? 0);
        }

        $tmtGolongan = self::resolveTmtGolongan($pegawai);
        $jabatanRank = self::resolveJabatanRank($pegawai);
        $tmtJabatan  = self::resolveTmtJabatan($pegawai);
        $mkgMonths   = self::resolveMasaKerjaMonths($pegawai);
        [$diklatJp, $diklatCount, $diklatEarliest] = self::resolveDiklatMetrics($pegawai);
        [$pendLevel, $pendTahunLulus] = self::resolvePendidikanMetrics($pegawai);
        $dob         = self::resolveEffectiveDob($pegawai);

        $key = [];
        if ($groupByCategory) {
            $key[] = self::categoryGroupRank($pegawai);
        }

        $key[] = $statusRank;
        $key[] = -$golUrutan;
        $key[] = $tmtGolongan;
        $key[] = -$jabatanRank;
        $key[] = $tmtJabatan;
        $key[] = -$mkgMonths;
        $key[] = -$diklatJp;
        $key[] = -$diklatCount;
        $key[] = $diklatEarliest;
        $key[] = -$pendLevel;
        $key[] = $pendTahunLulus;
        $key[] = $dob;
        $key[] = (string) ($pegawai->nip ?? '');
        $key[] = strtolower(trim((string) ($pegawai->nama ?? '')));
        $key[] = (int) ($pegawai->id ?? 0);

        return $key;
    }

    public static function compare(Pegawai $a, Pegawai $b, bool $groupByCategory = false): int
    {
        return self::compareKeys(
            self::sortKey($a, $groupByCategory),
            self::sortKey($b, $groupByCategory)
        );
    }

    /**
     * Urutkan Collection Pegawai menggunakan Schwartzian transform (O(n log n), hitung key sekali per item).
     */
    public static function sort(Collection $collection, bool $groupByCategory = false): Collection
    {
        if ($collection->isEmpty()) {
            return $collection->values();
        }

        $keyed = [];
        foreach ($collection->values() as $idx => $item) {
            if ($item instanceof Pegawai) {
                $keyed[] = [
                    'key'  => self::sortKey($item, $groupByCategory),
                    'item' => $item,
                    'idx'  => $idx,
                ];
            } else {
                $keyed[] = [
                    'key'  => [PHP_INT_MAX],
                    'item' => $item,
                    'idx'  => $idx,
                ];
            }
        }

        usort($keyed, static function (array $x, array $y): int {
            $cmp = self::compareKeys($x['key'], $y['key']);
            return $cmp !== 0 ? $cmp : ($x['idx'] <=> $y['idx']);
        });

        $sortedItems = array_column($keyed, 'item');

        if ($collection instanceof \Illuminate\Database\Eloquent\Collection) {
            return (new \Illuminate\Database\Eloquent\Collection($sortedItems))->values();
        }

        return collect($sortedItems)->values();
    }

    /**
     * Urutkan Collection Pegawai sesuai DUK lalu paginasi dalam LengthAwarePaginator.
     */
    public static function paginate(
        Collection $collection,
        int $perPage = 10,
        ?Request $request = null,
        string $pageName = 'page',
        bool $groupByCategory = true
    ): LengthAwarePaginator {
        $sorted = self::sort($collection, $groupByCategory);
        $req = $request ?? request();
        $currentPage = max(1, (int) $req->input($pageName, 1));

        $paginator = new LengthAwarePaginator(
            $sorted->forPage($currentPage, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $currentPage,
            [
                'path'     => $req->url(),
                'pageName' => $pageName,
            ]
        );

        return $paginator->appends($req->except($pageName));
    }

    /**
     * Ekstrak tanggal lahir (YYYY-MM-DD) dari 8 digit pertama NIP BKN 18 digit.
     */
    public static function extractDobFromNip(?string $nip): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $nip);
        if (strlen($digits) !== 18) {
            return null;
        }

        $y = (int) substr($digits, 0, 4);
        $m = (int) substr($digits, 4, 2);
        $d = (int) substr($digits, 6, 2);

        if ($y >= 1940 && $y <= 2010 && checkdate($m, $d, $y)) {
            return sprintf('%04d-%02d-%02d', $y, $m, $d);
        }

        return null;
    }

    /**
     * Ekstrak TMT Pengangkatan CPNS / PPPK (YYYY-MM-DD) dari digit 9..14 NIP BKN 18 digit.
     */
    public static function extractTmtFromNip(?string $nip, bool $isPppk = false): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $nip);
        if (strlen($digits) !== 18) {
            return null;
        }

        $y = (int) substr($digits, 8, 4);
        $m = (int) substr($digits, 12, 2);

        if ($y < 1960 || $y > 2035) {
            return null;
        }

        if ($isPppk || $m === 21) {
            return sprintf('%04d-01-01', $y);
        }

        if ($m >= 1 && $m <= 12) {
            return sprintf('%04d-%02d-01', $y, $m);
        }

        return null;
    }

    /**
     * Konversi level pendidikan ke skor numerik agar pengurutan akurat lintas penulisan gelar.
     */
    public static function pendidikanLevel(?string $text): int
    {
        $upper = strtoupper(trim((string) $text));
        if ($upper === '' || $upper === '-') {
            return 0;
        }

        if (preg_match('/\bS\s*-?\s*3\b|DOKTOR|\bDR\b|PH\.?D/', $upper)) {
            return 10;
        }
        if (preg_match('/SP\.?\s*2|SUBSPESIALIS/', $upper)) {
            return 9;
        }
        if (preg_match('/\bS\s*-?\s*2\b|MAGISTER|SPESIALIS|\bSP\.?\s*1?\b|M\.?KEP|M\.?SI|M\.?KES|M\.?PH|M\.?SC/', $upper)) {
            return 8;
        }
        if (preg_match('/PROFESI|\bNERS\b/', $upper)) {
            return 7;
        }
        if (preg_match('/\bS\s*-?\s*1\b|\bD\s*-?\s*4\b|\bD-?IV\b|SARJANA/', $upper)) {
            return 6;
        }
        if (preg_match('/\bD\s*-?\s*3\b|\bD-?III\b|DIPLOMA\s*3/', $upper)) {
            return 5;
        }
        if (preg_match('/\bD\s*-?\s*2\b|\bD-?II\b|DIPLOMA\s*2/', $upper)) {
            return 4;
        }
        if (preg_match('/\bD\s*-?\s*1\b|\bD-?I\b|DIPLOMA\s*1/', $upper)) {
            return 3;
        }
        if (preg_match('/SMA|SMU|SMK|\bMA\b|SLTA/', $upper)) {
            return 2;
        }
        if (preg_match('/SMP|SLTP/', $upper)) {
            return 1;
        }

        return 0;
    }

    /**
     * @param  array<int, int|string>  $a
     * @param  array<int, int|string>  $b
     */
    private static function compareKeys(array $a, array $b): int
    {
        $len = min(count($a), count($b));
        for ($i = 0; $i < $len; $i++) {
            $cmp = is_int($a[$i]) && is_int($b[$i])
                ? ($a[$i] <=> $b[$i])
                : strcmp((string) $a[$i], (string) $b[$i]);
            if ($cmp !== 0) {
                return $cmp;
            }
        }

        return count($a) <=> count($b);
    }

    private static function normalizeDateString(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private static function resolveTmtGolongan(Pegawai $pegawai): string
    {
        if ($pegawai->isNonAsn()) {
            return self::normalizeDateString($pegawai->tanggal_masuk)
                ?? self::normalizeDateString($pegawai->tmt_sk_pertama)
                ?? self::normalizeDateString($pegawai->tanggal_kontrak_mulai)
                ?? self::NULL_DATE;
        }

        if ($pegawai->isPppk()) {
            return self::normalizeDateString($pegawai->tmt_sk_pertama)
                ?? self::normalizeDateString($pegawai->tanggal_masuk)
                ?? self::normalizeDateString($pegawai->tanggal_kontrak_mulai)
                ?? self::extractTmtFromNip($pegawai->nip, true)
                ?? self::NULL_DATE;
        }

        // PNS
        $tmt = self::normalizeDateString($pegawai->tmt_pangkat_terakhir);
        if ($tmt !== null) {
            return $tmt;
        }

        if ($pegawai->relationLoaded('riwayatPangkat')) {
            $active = $pegawai->riwayatPangkat
                ->filter(fn ($rp) => strtolower((string) ($rp->status ?? '')) === 'aktif' && !empty($rp->tmt))
                ->sortByDesc(fn ($rp) => self::normalizeDateString($rp->tmt) ?? '')
                ->first();
            if ($active) {
                return self::normalizeDateString($active->tmt) ?? self::NULL_DATE;
            }
        }

        return self::NULL_DATE;
    }

    private static function resolveJabatanRank(Pegawai $pegawai): int
    {
        $jabObj = $pegawai->relationLoaded('jabatan') ? $pegawai->jabatan : null;
        $jab = strtolower(trim((string) ($jabObj?->nama_jabatan ?? $pegawai->jenis_jabatan ?? '')));
        $gelar = strtolower(trim((string) ($pegawai->gelar_depan ?? '')));
        $kelas = (int) ($jabObj?->kelas_jabatan ?? 0);

        $tier = 0;
        if (str_contains($jab, 'dekan') && !str_contains($jab, 'wakil') && !str_contains($jab, 'wadek')) {
            $tier = 100;
        } elseif (str_contains($jab, 'wakil dekan iii') || str_contains($jab, 'wadek iii')) {
            $tier = 93;
        } elseif (str_contains($jab, 'wakil dekan ii') || str_contains($jab, 'wadek ii')) {
            $tier = 94;
        } elseif (str_contains($jab, 'wakil dekan i') || str_contains($jab, 'wadek i')) {
            $tier = 95;
        } elseif (str_contains($jab, 'wakil dekan') || str_contains($jab, 'wadek')) {
            $tier = 92;
        } elseif (str_contains($jab, 'profesor') || str_contains($jab, 'guru besar') || str_contains($gelar, 'prof')) {
            $tier = 90;
        } elseif (str_contains($jab, 'kepala bagian') || str_contains($jab, 'kabag')) {
            $tier = 85;
        } elseif (str_contains($jab, 'ketua jurusan') || str_contains($jab, 'kajur')) {
            $tier = 84;
        } elseif (str_contains($jab, 'ketua senat')) {
            $tier = 83;
        } elseif (
            str_contains($jab, 'sekretaris jurusan')
            || str_contains($jab, 'sekjur')
            || str_contains($jab, 'sekretaris senat')
            || str_contains($jab, 'koordinator prodi')
            || str_contains($jab, 'koordinator program studi')
            || str_contains($jab, 'kaprodi')
        ) {
            $tier = 80;
        } elseif (
            str_contains($jab, 'kepala spmf')
            || str_contains($jab, 'ketua gpm')
            || str_contains($jab, 'ketua pokja')
            || str_contains($jab, 'ka pokja')
            || str_contains($jab, 'kepala pokja')
            || str_contains($jab, 'kepala upt')
            || str_contains($jab, 'kepala lab')
            || str_contains($jab, 'ketua kjfd')
            || str_contains($jab, 'ketua komite')
        ) {
            $tier = 75;
        } elseif (str_contains($jab, 'lektor kepala')) {
            $tier = 70;
        } elseif (str_contains($jab, 'ahli utama')) {
            $tier = 68;
        } elseif (str_contains($jab, 'ahli madya')) {
            $tier = 65;
        } elseif (str_contains($jab, 'lektor')) {
            $tier = 60;
        } elseif (str_contains($jab, 'ahli muda')) {
            $tier = 55;
        } elseif (str_contains($jab, 'asisten ahli')) {
            $tier = 50;
        } elseif (str_contains($jab, 'ahli pertama')) {
            $tier = 45;
        } elseif (str_contains($jab, 'dosen') || str_contains($jab, 'tenaga pengajar')) {
            $tier = 40;
        } elseif (str_contains($jab, 'penata layanan') || str_contains($jab, 'pengolah data') || str_contains($jab, 'pranata')) {
            $tier = 30;
        } elseif (str_contains($jab, 'pengelola layanan')) {
            $tier = 25;
        } elseif (str_contains($jab, 'pengadministrasi') || str_contains($jab, 'operator')) {
            $tier = 20;
        }

        return $tier * 100 + $kelas;
    }

    private static function resolveTmtJabatan(Pegawai $pegawai): string
    {
        if (!$pegawai->relationLoaded('riwayatJabatan') || $pegawai->riwayatJabatan->isEmpty()) {
            return self::NULL_DATE;
        }

        $active = $pegawai->riwayatJabatan
            ->filter(fn ($rj) => strtolower((string) ($rj->status ?? '')) === 'aktif' && !empty($rj->tmt_jabatan))
            ->map(fn ($rj) => self::normalizeDateString($rj->tmt_jabatan))
            ->filter()
            ->sort()
            ->first();

        return $active ?? self::NULL_DATE;
    }

    private static function resolveMasaKerjaMonths(Pegawai $pegawai): int
    {
        $mkgMonths = max(0, ((int) ($pegawai->mkg_tahun ?? 0)) * 12 + (int) ($pegawai->mkg_bulan ?? 0));
        if ($mkgMonths > 0) {
            return $mkgMonths;
        }

        $startStr = self::normalizeDateString($pegawai->tmt_sk_pertama)
            ?? self::normalizeDateString($pegawai->tanggal_masuk)
            ?? ($pegawai->isNonAsn() ? null : self::extractTmtFromNip($pegawai->nip, $pegawai->isPppk()));

        if ($startStr === null) {
            return 0;
        }

        try {
            $start = Carbon::parse($startStr)->startOfDay();
            $today = Carbon::today();
            if ($start->gt($today)) {
                return 0;
            }
            return (int) $start->diffInMonths($today);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * @return array{0: int, 1: int, 2: string}
     */
    private static function resolveDiklatMetrics(Pegawai $pegawai): array
    {
        if (!$pegawai->relationLoaded('riwayatDiklat') || $pegawai->riwayatDiklat->isEmpty()) {
            return [0, 0, self::NULL_DATE];
        }

        $diklats = $pegawai->riwayatDiklat;
        $totalJp = (int) $diklats->sum(fn ($d) => max(0, (int) ($d->jumlah_jam ?? 0)));
        $count = $diklats->count();
        $earliest = $diklats
            ->map(fn ($d) => self::normalizeDateString($d->tanggal_mulai ?? $d->tanggal_selesai ?? null))
            ->filter()
            ->sort()
            ->first() ?? self::NULL_DATE;

        return [$totalJp, $count, $earliest];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function resolvePendidikanMetrics(Pegawai $pegawai): array
    {
        $maxLevel = self::pendidikanLevel($pegawai->pendidikan_terakhir ?? null);
        $minTahun = 9999;

        if ($pegawai->relationLoaded('riwayatPendidikan') && $pegawai->riwayatPendidikan->isNotEmpty()) {
            foreach ($pegawai->riwayatPendidikan as $rp) {
                $lvl = self::pendidikanLevel($rp->jenjang ?? null);
                $thn = (!empty($rp->tahun_lulus) && (int) $rp->tahun_lulus > 1900) ? (int) $rp->tahun_lulus : 9999;

                if ($lvl > $maxLevel) {
                    $maxLevel = $lvl;
                    $minTahun = $thn;
                } elseif ($lvl === $maxLevel && $lvl > 0 && $thn < $minTahun) {
                    $minTahun = $thn;
                }
            }
        }

        return [$maxLevel, $minTahun];
    }

    private static function resolveEffectiveDob(Pegawai $pegawai): string
    {
        $dob = self::normalizeDateString($pegawai->tanggal_lahir);
        if ($dob !== null) {
            return $dob;
        }

        return self::extractDobFromNip($pegawai->nip) ?? self::NULL_DATE;
    }
}
