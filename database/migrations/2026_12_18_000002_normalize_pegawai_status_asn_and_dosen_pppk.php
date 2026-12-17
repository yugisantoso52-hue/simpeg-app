<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Normalisasi nilai kolom status_asn menjadi standar PNS, PPPK, Non-ASN
     * serta selaraskan Dosen PPPK eksisting (NIP digit 13..14 = '21').
     */
    public function up(): void
    {
        if (!Schema::hasTable('pegawai') || !Schema::hasColumn('pegawai', 'status_asn')) {
            return;
        }

        // 1. Normalisasi Non-ASN (PHL, ULP, Honorer, Tenaga Kontrak, atau kode PHL*/ULP*)
        DB::table('pegawai')
            ->where(function ($q) {
                $q->whereIn('jenis_pegawai', ['PHL', 'ULP', 'Honorer', 'Tenaga Kontrak', 'Pegawai Harian Lepas'])
                  ->orWhereIn('status_asn', ['Non ASN', 'Non-ASN', 'NonASN', 'PHL', 'ULP', 'Honorer'])
                  ->orWhereRaw("UPPER(COALESCE(nip, '')) LIKE 'PHL%'")
                  ->orWhereRaw("UPPER(COALESCE(nip, '')) LIKE 'ULP%'");
            })
            ->update(['status_asn' => 'Non-ASN']);

        // 2. Normalisasi PPPK (termasuk Dosen PPPK ber-NIP 18 digit dengan kode '21' di digit ke-13..14)
        DB::table('pegawai')
            ->where(function ($q) {
                $q->whereNull('status_asn')
                  ->orWhere('status_asn', '!=', 'Non-ASN');
            })
            ->where(function ($q) {
                $q->where('jenis_pegawai', 'PPPK')
                  ->orWhere('status_asn', 'PPPK')
                  ->orWhereRaw("LENGTH(COALESCE(nip, '')) = 18 AND SUBSTR(COALESCE(nip, ''), 13, 2) = '21'");
            })
            ->update(['status_asn' => 'PPPK']);

        // 3. Normalisasi sisa nilai lama 'ASN' atau kosong menjadi 'PNS'
        DB::table('pegawai')
            ->where(function ($q) {
                $q->whereNull('status_asn')
                  ->orWhere('status_asn', '')
                  ->orWhere('status_asn', 'ASN');
            })
            ->update(['status_asn' => 'PNS']);
    }

    /**
     * Non-destructive normalization: reverse intentionally omitted to preserve data integrity.
     */
    public function down(): void
    {
        // Intentional no-op
    }
};
