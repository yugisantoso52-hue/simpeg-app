<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class MkgCalculator
{
    public const MAX_TAHUN = 50;

    /**
     * Tentukan tanggal acuan terbaik sesuai aturan akumulasi BKN (Opsi A):
     * 1. TMT SK CPNS / SK Pertama (atau SK Pengangkatan PPPK)
     * 2. Tanggal Masuk / TMT Awal
     * 3. TMT KGB Terakhir
     * 4. TMT Pangkat Terakhir (khusus PNS)
     *
     * @param  array<string, mixed>  $data
     * @return array{source_key: string|null, source_label: string, source_date: string|null}
     */
    public static function resolveSource(array $data, bool $isAsn = true, bool $isPns = true): array
    {
        if (!$isAsn) {
            return [
                'source_key'   => null,
                'source_label' => 'Non-ASN (tidak berlaku)',
                'source_date'  => null,
            ];
        }

        $candidates = [
            'tmt_sk_pertama'   => $isPns ? 'TMT SK CPNS / SK Pertama' : 'TMT SK Pengangkatan PPPK',
            'tanggal_masuk'    => 'Tanggal Masuk / TMT Awal',
            'tmt_kgb_terakhir' => 'TMT KGB Terakhir',
        ];

        if ($isPns) {
            $candidates['tmt_pangkat_terakhir'] = 'TMT Pangkat Terakhir';
        }

        foreach ($candidates as $key => $label) {
            $parsed = self::parseDate($data[$key] ?? null);
            if ($parsed !== null) {
                return [
                    'source_key'   => $key,
                    'source_label' => $label,
                    'source_date'  => $parsed->format('Y-m-d'),
                ];
            }
        }

        return [
            'source_key'   => null,
            'source_label' => 'Belum ada tanggal TMT acuan',
            'source_date'  => null,
        ];
    }

    /**
     * Hitung MKG (tahun >= 0, bulan 0-11) dari sumber tanggal terbaik hingga tanggal referensi.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     tahun: int,
     *     bulan: int,
     *     source_key: string|null,
     *     source_label: string,
     *     source_date: string|null,
     *     reference_date: string,
     *     is_future: bool
     * }
     */
    public static function calculate(
        array $data,
        bool $isAsn = true,
        bool $isPns = true,
        Carbon|string|null $referenceDate = null
    ): array {
        $ref = self::parseDate($referenceDate) ?? Carbon::today();
        $ref = $ref->copy()->startOfDay();

        $source = self::resolveSource($data, $isAsn, $isPns);

        if (!$isAsn || $source['source_date'] === null) {
            return [
                'tahun'          => 0,
                'bulan'          => 0,
                'source_key'     => $source['source_key'],
                'source_label'   => $source['source_label'],
                'source_date'    => $source['source_date'],
                'reference_date' => $ref->format('Y-m-d'),
                'is_future'      => false,
            ];
        }

        $start = Carbon::parse($source['source_date'])->startOfDay();

        if ($start->gt($ref)) {
            return [
                'tahun'          => 0,
                'bulan'          => 0,
                'source_key'     => $source['source_key'],
                'source_label'   => $source['source_label'],
                'source_date'    => $source['source_date'],
                'reference_date' => $ref->format('Y-m-d'),
                'is_future'      => true,
            ];
        }

        $diff = $start->diff($ref);

        return [
            'tahun'          => min(self::MAX_TAHUN, max(0, (int) $diff->y)),
            'bulan'          => max(0, min(11, (int) $diff->m)),
            'source_key'     => $source['source_key'],
            'source_label'   => $source['source_label'],
            'source_date'    => $source['source_date'],
            'reference_date' => $ref->format('Y-m-d'),
            'is_future'      => false,
        ];
    }

    private static function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        try {
            return Carbon::parse((string) $value)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
