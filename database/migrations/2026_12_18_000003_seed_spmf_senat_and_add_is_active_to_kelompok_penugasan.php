<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const INDEX_NAME = 'uniq_kelompok_kategori_nama';

    public function up(): void
    {
        if (!Schema::hasTable('kelompok_penugasan')) {
            return;
        }

        if (!Schema::hasColumn('kelompok_penugasan', 'is_active')) {
            Schema::table('kelompok_penugasan', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('urutan');
            });
        }

        if (!$this->indexExists('kelompok_penugasan', self::INDEX_NAME)) {
            Schema::table('kelompok_penugasan', function (Blueprint $table) {
                $table->unique(['kategori', 'nama'], self::INDEX_NAME);
            });
        }

        $this->seedSpmfAndSenat();
    }

    public function down(): void
    {
        if (!Schema::hasTable('kelompok_penugasan')) {
            return;
        }

        if ($this->indexExists('kelompok_penugasan', self::INDEX_NAME)) {
            Schema::table('kelompok_penugasan', function (Blueprint $table) {
                $table->dropUnique(self::INDEX_NAME);
            });
        }

        if (Schema::hasColumn('kelompok_penugasan', 'is_active')) {
            Schema::table('kelompok_penugasan', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }

    private function seedSpmfAndSenat(): void
    {
        $items = [
            [
                'kode'      => 'SPMF-KETUA',
                'kategori'  => 'spmf',
                'nama'      => 'Kepala / Ketua SPMF',
                'kebutuhan' => 1,
                'urutan'    => 1,
                'is_active' => true,
            ],
            [
                'kode'      => 'SPMF-GPM-S1',
                'kategori'  => 'spmf',
                'nama'      => 'GPM S1',
                'kebutuhan' => 1,
                'urutan'    => 2,
                'is_active' => true,
            ],
            [
                'kode'      => 'SPMF-GPM-S2',
                'kategori'  => 'spmf',
                'nama'      => 'GPM S2',
                'kebutuhan' => 1,
                'urutan'    => 3,
                'is_active' => true,
            ],
            [
                'kode'      => 'SPMF-GPM-NERS',
                'kategori'  => 'spmf',
                'nama'      => 'GPM NERS',
                'kebutuhan' => 1,
                'urutan'    => 4,
                'is_active' => true,
            ],
            [
                'kode'      => 'SPMF-GPM-S3',
                'kategori'  => 'spmf',
                'nama'      => 'GPM S3',
                'kebutuhan' => 1,
                'urutan'    => 5,
                'is_active' => false,
            ],
            [
                'kode'      => 'SENAT-KETUA',
                'kategori'  => 'senat',
                'nama'      => 'Ketua Senat',
                'kebutuhan' => 1,
                'urutan'    => 1,
                'is_active' => true,
            ],
            [
                'kode'      => 'SENAT-SEK',
                'kategori'  => 'senat',
                'nama'      => 'Sekretaris Senat',
                'kebutuhan' => 1,
                'urutan'    => 2,
                'is_active' => true,
            ],
            [
                'kode'      => 'SENAT-KOMISI',
                'kategori'  => 'senat',
                'nama'      => 'Komisi Akademik & Etik',
                'kebutuhan' => 3,
                'urutan'    => 3,
                'is_active' => true,
            ],
        ];

        $hasSyncUuid = Schema::hasColumn('kelompok_penugasan', 'sync_uuid');
        $now = now();

        foreach ($items as $row) {
            $existing = DB::table('kelompok_penugasan')
                ->where('kode', $row['kode'])
                ->orWhere(function ($q) use ($row) {
                    $q->where('kategori', $row['kategori'])
                        ->where('nama', $row['nama']);
                })
                ->first();

            if ($existing) {
                $update = [
                    'nama'       => $row['nama'],
                    'kebutuhan'  => $row['kebutuhan'],
                    'urutan'     => $row['urutan'],
                    'is_active'  => $row['is_active'],
                    'updated_at' => $now,
                ];

                if ($hasSyncUuid && empty($existing->sync_uuid)) {
                    $update['sync_uuid'] = (string) Str::uuid();
                }

                DB::table('kelompok_penugasan')
                    ->where('id', $existing->id)
                    ->update($update);
            } else {
                $insert = [
                    'kode'       => $row['kode'],
                    'nama'       => $row['nama'],
                    'kategori'   => $row['kategori'],
                    'kebutuhan'  => $row['kebutuhan'],
                    'urutan'     => $row['urutan'],
                    'is_active'  => $row['is_active'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($hasSyncUuid) {
                    $insert['sync_uuid'] = (string) Str::uuid();
                }

                DB::table('kelompok_penugasan')->insert($insert);
            }
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $rows = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
            return !empty($rows);
        }

        if ($driver === 'sqlite') {
            $rows = DB::select("PRAGMA index_list('{$table}')");
            foreach ($rows as $row) {
                if (($row->name ?? '') === $indexName) {
                    return true;
                }
            }
            return false;
        }

        return Schema::hasIndex($table, $indexName);
    }
};
