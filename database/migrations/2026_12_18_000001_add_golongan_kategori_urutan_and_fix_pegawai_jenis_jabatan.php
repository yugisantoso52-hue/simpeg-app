<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kategori (PNS/PPPK) & urutan pada master golongan, seed Golongan PPPK I-XVII (Perpres No. 11/2024),
     * serta perbaiki kolom pegawai.jenis_jabatan agar tidak terjadi ENUM truncation pada MySQL.
     */
    public function up(): void
    {
        if (Schema::hasTable('golongan')) {
            Schema::table('golongan', function (Blueprint $table) {
                if (!Schema::hasColumn('golongan', 'kategori')) {
                    $table->string('kategori', 10)->default('PNS')->after('nama_pangkat')->index();
                }
                if (!Schema::hasColumn('golongan', 'urutan')) {
                    $table->unsignedSmallInteger('urutan')->nullable()->after('kategori')->index();
                }
            });

            // Backfill kategori = 'PNS' & urutan (1..17) untuk golongan PNS eksisting (tanpa menyisipkan baris PNS baru)
            $pnsOrder = [
                'I/A' => 1, 'I/B' => 2, 'I/C' => 3, 'I/D' => 4,
                'II/A' => 5, 'II/B' => 6, 'II/C' => 7, 'II/D' => 8,
                'III/A' => 9, 'III/B' => 10, 'III/C' => 11, 'III/D' => 12,
                'IV/A' => 13, 'IV/B' => 14, 'IV/C' => 15, 'IV/D' => 16, 'IV/E' => 17,
            ];

            $existingRows = DB::table('golongan')->get();
            foreach ($existingRows as $row) {
                $upper = strtoupper(trim((string) ($row->nama_golongan ?? '')));
                if (isset($pnsOrder[$upper])) {
                    DB::table('golongan')
                        ->where('id', $row->id)
                        ->update([
                            'kategori' => 'PNS',
                            'urutan'   => $pnsOrder[$upper],
                        ]);
                }
            }

            // Seed 17 Golongan PPPK (I s.d. XVII) sesuai Perpres No. 11 Tahun 2024
            $pppkGolongans = [
                ['I',    'Golongan I (SD / Sederajat)',               1],
                ['II',   'Golongan II (PPPK Dasar)',                  2],
                ['III',  'Golongan III (PPPK Dasar)',                 3],
                ['IV',   'Golongan IV (SLTP / Sederajat)',            4],
                ['V',    'Golongan V (SLTA / Diploma I)',             5],
                ['VI',   'Golongan VI (Diploma II)',                  6],
                ['VII',  'Golongan VII (Diploma III)',                7],
                ['VIII', 'Golongan VIII (Teknis / Terampil Lanjutan)', 8],
                ['IX',   'Golongan IX (Sarjana S-1 / D-IV)',          9],
                ['X',    'Golongan X (Magister S-2 / Profesi)',       10],
                ['XI',   'Golongan XI (Doktor S-3)',                  11],
                ['XII',  'Golongan XII (PPPK Lanjutan XII)',          12],
                ['XIII', 'Golongan XIII (PPPK Lanjutan XIII)',        13],
                ['XIV',  'Golongan XIV (PPPK Lanjutan XIV)',          14],
                ['XV',   'Golongan XV (PPPK Lanjutan XV)',            15],
                ['XVI',  'Golongan XVI (PPPK Lanjutan XVI)',          16],
                ['XVII', 'Golongan XVII (PPPK Lanjutan XVII)',        17],
            ];

            $now = now();
            foreach ($pppkGolongans as [$namaGolongan, $namaPangkat, $urutan]) {
                $existingPppk = DB::table('golongan')
                    ->where('nama_golongan', $namaGolongan)
                    ->where('kategori', 'PPPK')
                    ->first();

                if ($existingPppk) {
                    DB::table('golongan')
                        ->where('id', $existingPppk->id)
                        ->update([
                            'nama_pangkat' => $namaPangkat,
                            'keterangan'   => 'Golongan PPPK (Perpres No. 11/2024)',
                            'urutan'       => $urutan,
                            'updated_at'   => $now,
                        ]);
                } else {
                    DB::table('golongan')->insert([
                        'nama_golongan' => $namaGolongan,
                        'nama_pangkat'  => $namaPangkat,
                        'keterangan'    => 'Golongan PPPK (Perpres No. 11/2024)',
                        'kategori'      => 'PPPK',
                        'urutan'        => $urutan,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                }
            }
        }

        // Perbaiki kolom jenis_jabatan pada MySQL/MariaDB dari ENUM sempit ke VARCHAR(100) NULL
        if (Schema::hasTable('pegawai') && Schema::hasColumn('pegawai', 'jenis_jabatan')) {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE pegawai MODIFY COLUMN jenis_jabatan VARCHAR(100) NULL');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('golongan') && Schema::hasColumn('golongan', 'kategori')) {
            DB::table('golongan')->where('kategori', 'PPPK')->delete();

            Schema::table('golongan', function (Blueprint $table) {
                if (Schema::hasColumn('golongan', 'urutan')) {
                    $table->dropColumn('urutan');
                }
                if (Schema::hasColumn('golongan', 'kategori')) {
                    $table->dropColumn('kategori');
                }
            });
        }
    }
};
