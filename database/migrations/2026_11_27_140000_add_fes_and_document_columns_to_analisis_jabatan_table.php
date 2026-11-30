<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Menambahkan kolom penyimpanan permanen 9 Faktor Evaluasi Jabatan (FES),
     * hasil kerja, catatan evaluasi, dan berkas dokumen pendukung pada tabel analisis_jabatan.
     */
    public function up(): void
    {
        Schema::table('analisis_jabatan', function (Blueprint $table) {
            if (!Schema::hasColumn('analisis_jabatan', 'hasil_kerja')) {
                $table->longText('hasil_kerja')->nullable()->after('perangkat_kerja');
            }

            for ($i = 1; $i <= 9; $i++) {
                $col = "fes_faktor_{$i}";
                if (!Schema::hasColumn('analisis_jabatan', $col)) {
                    $table->unsignedSmallInteger($col)->nullable()->after('kelas_jabatan');
                }
            }

            if (!Schema::hasColumn('analisis_jabatan', 'fes_total_poin')) {
                $table->unsignedSmallInteger('fes_total_poin')->nullable()->after('kelas_jabatan');
            }

            if (!Schema::hasColumn('analisis_jabatan', 'catatan_evaluasi')) {
                $table->text('catatan_evaluasi')->nullable()->after('fes_total_poin');
            }

            if (!Schema::hasColumn('analisis_jabatan', 'file_dokumen')) {
                $table->string('file_dokumen')->nullable()->after('catatan_evaluasi');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('analisis_jabatan', function (Blueprint $table) {
            $cols = [
                'hasil_kerja',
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
            ];

            foreach ($cols as $col) {
                if (Schema::hasColumn('analisis_jabatan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
