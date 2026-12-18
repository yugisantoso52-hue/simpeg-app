<?php

namespace Tests\Unit;

use App\Support\MkgCalculator;
use Carbon\Carbon;
use Tests\TestCase;

class MkgCalculatorTest extends TestCase
{
    public function test_pns_prioritizes_tmt_sk_pertama_over_tanggal_masuk_kgb_and_pangkat(): void
    {
        $result = MkgCalculator::calculate([
            'tmt_sk_pertama'       => '2010-12-01',
            'tanggal_masuk'        => '2012-01-01',
            'tmt_kgb_terakhir'     => '2024-12-01',
            'tmt_pangkat_terakhir' => '2024-12-01',
        ], isAsn: true, isPns: true, referenceDate: Carbon::create(2026, 12, 18));

        $this->assertSame('tmt_sk_pertama', $result['source_key']);
        $this->assertSame('2010-12-01', $result['source_date']);
        $this->assertSame(16, $result['tahun']);
        $this->assertSame(0, $result['bulan']);
        $this->assertFalse($result['is_future']);
    }

    public function test_pns_fallback_sequence_to_tanggal_masuk_kgb_then_pangkat(): void
    {
        $ref = Carbon::create(2026, 12, 18);

        $fromMasuk = MkgCalculator::calculate([
            'tanggal_masuk'        => '2015-03-01',
            'tmt_kgb_terakhir'     => '2024-03-01',
            'tmt_pangkat_terakhir' => '2024-04-01',
        ], isAsn: true, isPns: true, referenceDate: $ref);
        $this->assertSame('tanggal_masuk', $fromMasuk['source_key']);
        $this->assertSame(11, $fromMasuk['tahun']);
        $this->assertSame(9, $fromMasuk['bulan']);

        $fromKgb = MkgCalculator::calculate([
            'tmt_kgb_terakhir'     => '2024-06-01',
            'tmt_pangkat_terakhir' => '2022-04-01',
        ], isAsn: true, isPns: true, referenceDate: $ref);
        $this->assertSame('tmt_kgb_terakhir', $fromKgb['source_key']);
        $this->assertSame(2, $fromKgb['tahun']);
        $this->assertSame(6, $fromKgb['bulan']);

        $fromPangkat = MkgCalculator::calculate([
            'tmt_pangkat_terakhir' => '2024-12-01',
        ], isAsn: true, isPns: true, referenceDate: $ref);
        $this->assertSame('tmt_pangkat_terakhir', $fromPangkat['source_key']);
        $this->assertSame(2, $fromPangkat['tahun']);
        $this->assertSame(0, $fromPangkat['bulan']);
    }

    public function test_pppk_uses_sk_pertama_then_masuk_then_kgb_and_ignores_pangkat_terakhir(): void
    {
        $ref = Carbon::create(2026, 12, 18);

        $onlyPangkat = MkgCalculator::calculate([
            'tmt_pangkat_terakhir' => '2020-01-01',
        ], isAsn: true, isPns: false, referenceDate: $ref);
        $this->assertNull($onlyPangkat['source_key']);
        $this->assertSame(0, $onlyPangkat['tahun']);
        $this->assertSame(0, $onlyPangkat['bulan']);

        $fromKgb = MkgCalculator::calculate([
            'tmt_kgb_terakhir'     => '2023-05-01',
            'tmt_pangkat_terakhir' => '2019-01-01',
        ], isAsn: true, isPns: false, referenceDate: $ref);
        $this->assertSame('tmt_kgb_terakhir', $fromKgb['source_key']);
        $this->assertSame(3, $fromKgb['tahun']);
        $this->assertSame(7, $fromKgb['bulan']);
    }

    public function test_calendar_month_boundary_future_date_empty_non_asn_and_max_cap(): void
    {
        $ref = Carbon::create(2026, 12, 18);

        // Hari acuan (20) > hari referensi (18) => belum genap bulan ke-24 -> 1 thn 11 bln
        $boundary = MkgCalculator::calculate([
            'tmt_sk_pertama' => '2024-12-20',
        ], isAsn: true, isPns: true, referenceDate: $ref);
        $this->assertSame(1, $boundary['tahun']);
        $this->assertSame(11, $boundary['bulan']);

        // Tanggal di masa depan => 0 thn 0 bln
        $future = MkgCalculator::calculate([
            'tmt_sk_pertama' => '2028-01-01',
        ], isAsn: true, isPns: true, referenceDate: $ref);
        $this->assertTrue($future['is_future']);
        $this->assertSame(0, $future['tahun']);
        $this->assertSame(0, $future['bulan']);

        // Semua kosong & Non-ASN => 0 thn 0 bln
        $empty = MkgCalculator::calculate([], isAsn: true, isPns: true, referenceDate: $ref);
        $this->assertSame(0, $empty['tahun']);
        $this->assertSame(0, $empty['bulan']);

        $nonAsn = MkgCalculator::calculate([
            'tanggal_masuk' => '2010-01-01',
        ], isAsn: false, isPns: false, referenceDate: $ref);
        $this->assertSame(0, $nonAsn['tahun']);
        $this->assertSame(0, $nonAsn['bulan']);

        // Cap maksimal 50 tahun
        $capped = MkgCalculator::calculate([
            'tmt_sk_pertama' => '1970-01-01',
        ], isAsn: true, isPns: true, referenceDate: $ref);
        $this->assertSame(MkgCalculator::MAX_TAHUN, $capped['tahun']);
    }
}
