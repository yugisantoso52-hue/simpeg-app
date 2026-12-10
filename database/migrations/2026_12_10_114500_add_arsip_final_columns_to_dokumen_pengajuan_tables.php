<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom pengarsipan final terpadu (TTE Elektronik & Scan TTD/Paraf Manual)
     * pada 4 tabel surat pengajuan utama SIKAP FKP UNRI.
     */
    public function up(): void
    {
        $tables = [
            'layanan_surat',
            'pengajuan_karir',
            'usulan_satyalancana',
            'pengajuan_cuti',
        ];

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'file_arsip_final')) {
                    $table->string('file_arsip_final')->nullable()->after('metode_ttd')
                        ->comment('Path file PDF arsip final (scan TTD/paraf manual basah atau arsip TTE)');
                }
                if (!Schema::hasColumn($tableName, 'status_arsip')) {
                    $table->string('status_arsip', 30)->default('belum_diarsipkan')->after('file_arsip_final')
                        ->comment('Status arsip: belum_diarsipkan, menunggu_scan_manual, terarsip');
                }
                if (!Schema::hasColumn($tableName, 'diarsipkan_at')) {
                    $table->timestamp('diarsipkan_at')->nullable()->after('status_arsip');
                }
                if (!Schema::hasColumn($tableName, 'diarsipkan_by')) {
                    $table->foreignId('diarsipkan_by')->nullable()->after('diarsipkan_at')
                        ->constrained('users')->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'layanan_surat',
            'pengajuan_karir',
            'usulan_satyalancana',
            'pengajuan_cuti',
        ];

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'diarsipkan_by')) {
                    $table->dropForeign(['diarsipkan_by']);
                    $table->dropColumn('diarsipkan_by');
                }
                foreach (['diarsipkan_at', 'status_arsip', 'file_arsip_final'] as $col) {
                    if (Schema::hasColumn($tableName, $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
