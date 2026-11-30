<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Menyelaraskan unit_kerja_id Kepala Bagian Umum (Bakhtiar / ANJAB-KBU-001) ke "Bagian Umum"
     * serta menonaktifkan riwayat_jabatan Pokja yang sudah usang agar bezetting & modal Peta Jabatan
     * konsisten di lingkungan Offline maupun Online.
     */
    public function up(): void
    {
        if (!Schema::hasTable('unit_kerja') || !Schema::hasTable('pegawai') || !Schema::hasTable('jabatan')) {
            return;
        }

        DB::transaction(function () {
            // 1. Cari Unit Kerja "Bagian Umum" secara dinamis
            $bagianUmum = DB::table('unit_kerja')
                ->where(function ($q) {
                    $q->where('kode_unit', 'UK-010')
                      ->orWhere('nama_unit', 'Bagian Umum')
                      ->orWhere('nama_unit', 'like', '%Bagian Umum%');
                })
                ->orderByRaw("CASE WHEN nama_unit = 'Bagian Umum' THEN 0 WHEN kode_unit = 'UK-010' THEN 1 ELSE 2 END")
                ->first();

            if ($bagianUmum) {
                $kabagJabIds = DB::table('jabatan')
                    ->where(function ($q) {
                        $q->where('nama_jabatan', 'like', '%Kepala Bagian Umum%')
                          ->orWhere('nama_jabatan', 'like', '%Kabag Umum%');
                    })
                    ->pluck('id')
                    ->all();

                $kabagPegawais = DB::table('pegawai')
                    ->where(function ($q) use ($kabagJabIds) {
                        $q->where('nip', '197507122005011002');
                        if (!empty($kabagJabIds)) {
                            $q->orWhere(function ($sub) use ($kabagJabIds) {
                                $sub->where('status_pegawai', 'Aktif')
                                    ->whereIn('jabatan_id', $kabagJabIds);
                            });
                        }
                    })
                    ->get(['id', 'unit_kerja_id']);

                foreach ($kabagPegawais as $peg) {
                    if ((int) $peg->unit_kerja_id !== (int) $bagianUmum->id) {
                        DB::table('pegawai')
                            ->where('id', $peg->id)
                            ->update([
                                'unit_kerja_id' => $bagianUmum->id,
                                'updated_at'    => now(),
                            ]);
                    }
                }

                if (Schema::hasTable('analisis_jabatan')) {
                    DB::table('analisis_jabatan')
                        ->where('kode_anjab', 'ANJAB-KBU-001')
                        ->where(function ($q) use ($bagianUmum) {
                            $q->whereNull('unit_kerja_id')
                              ->orWhere('unit_kerja_id', '!=', $bagianUmum->id);
                        })
                        ->update([
                            'unit_kerja_id' => $bagianUmum->id,
                            'updated_at'    => now(),
                        ]);
                }
            }

            // 2. Tutup riwayat_jabatan usang yang masih berstatus 'aktif' untuk jabatan Ketua / Ka. Pokja
            if (Schema::hasTable('riwayat_jabatan')) {
                $classifyPokjaDomain = function (?string $namaJabatan): ?string {
                    $j = strtolower(trim((string) $namaJabatan));
                    if (
                        $j === ''
                        || str_contains($j, 'staff')
                        || str_contains($j, 'staf')
                        || str_contains($j, 'kepala bagian')
                        || str_contains($j, 'kabag')
                        || str_contains($j, 'dekan')
                        || str_contains($j, 'wadek')
                    ) {
                        return null;
                    }

                    $isChair = str_contains($j, 'ketua pokja')
                        || str_contains($j, 'ka pokja')
                        || str_contains($j, 'ka. pokja')
                        || str_contains($j, 'kepala pokja');

                    if (!$isChair) {
                        return null;
                    }

                    if (str_contains($j, 'keu')) {
                        return 'keuangan';
                    }
                    if (str_contains($j, 'sarana') || str_contains($j, 'umum')) {
                        return 'umum';
                    }
                    if (str_contains($j, 'akademik')) {
                        return 'akademik';
                    }

                    return 'pokja';
                };

                $allJabatans = DB::table('jabatan')->pluck('nama_jabatan', 'id');
                $pokjaChairJabatanIds = [];
                foreach ($allJabatans as $jabId => $jabName) {
                    if ($classifyPokjaDomain($jabName) !== null) {
                        $pokjaChairJabatanIds[] = (int) $jabId;
                    }
                }

                if (!empty($pokjaChairJabatanIds)) {
                    $activePokjaRiwayats = DB::table('riwayat_jabatan')
                        ->whereIn('jabatan_id', $pokjaChairJabatanIds)
                        ->whereRaw("LOWER(status) = 'aktif'")
                        ->get(['id', 'pegawai_id', 'jabatan_id']);

                    if ($activePokjaRiwayats->isNotEmpty()) {
                        $pegawaiIds = $activePokjaRiwayats->pluck('pegawai_id')->unique()->all();
                        $pegawaiMap = DB::table('pegawai')
                            ->whereIn('id', $pegawaiIds)
                            ->get(['id', 'status_pegawai', 'jabatan_id'])
                            ->keyBy('id');

                        foreach ($activePokjaRiwayats as $rj) {
                            $peg = $pegawaiMap->get($rj->pegawai_id);
                            $rjDomain = $classifyPokjaDomain($allJabatans[$rj->jabatan_id] ?? '');
                            $currentDomain = ($peg && $peg->jabatan_id)
                                ? $classifyPokjaDomain($allJabatans[$peg->jabatan_id] ?? '')
                                : null;

                            $isStale = !$peg
                                || strtolower((string) $peg->status_pegawai) !== 'aktif'
                                || $currentDomain === null
                                || $currentDomain !== $rjDomain;

                            if ($isStale) {
                                DB::table('riwayat_jabatan')
                                    ->where('id', $rj->id)
                                    ->update([
                                        'status'     => 'nonaktif',
                                        'updated_at' => now(),
                                    ]);
                            }
                        }
                    }
                }
            }
        });

        Cache::forget('dashboard_abk_summary_v2');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: penyelarasan data aman tidak perlu dibalikkan secara destruktif
    }
};
