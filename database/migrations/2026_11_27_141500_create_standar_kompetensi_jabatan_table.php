<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Standar Kompetensi Jabatan (SKJ) ASN sesuai PermenPAN-RB No. 38 Tahun 2017 & UU No. 20 Tahun 2023.
     */
    public function up(): void
    {
        if (!Schema::hasTable('standar_kompetensi_jabatan')) {
            Schema::create('standar_kompetensi_jabatan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jabatan_id')->unique()->constrained('jabatan')->cascadeOnDelete();
                $table->string('kode_skj', 50)->nullable();
                $table->string('kategori_jabatan_asn', 80)->default('Jabatan Pelaksana')
                    ->comment('Klasifikasi UU 20/2023: JPT, Administrator, Pengawas, Tugas Tambahan Dosen, JF Dosen, JF Keahlian/Keterampilan, Pelaksana');

                // 8 Kompetensi Manajerial (Level 1 s.d. 5 - PermenPAN-RB No. 38/2017)
                $table->unsignedTinyInteger('lvl_integritas')->default(2);
                $table->unsignedTinyInteger('lvl_kerjasama')->default(2);
                $table->unsignedTinyInteger('lvl_komunikasi')->default(2);
                $table->unsignedTinyInteger('lvl_orientasi_hasil')->default(2);
                $table->unsignedTinyInteger('lvl_pelayanan_publik')->default(2);
                $table->unsignedTinyInteger('lvl_pengembangan_diri')->default(2);
                $table->unsignedTinyInteger('lvl_mengelola_perubahan')->default(2);
                $table->unsignedTinyInteger('lvl_pengambilan_keputusan')->default(2);

                // 1 Kompetensi Sosial Kultural (Level 1 s.d. 5)
                $table->unsignedTinyInteger('lvl_perekat_bangsa')->default(2);

                // Kompetensi Teknis Bidang (Level 1 s.d. 5)
                $table->unsignedTinyInteger('lvl_teknis')->default(2);
                $table->text('indikator_kompetensi_teknis')->nullable();

                // Syarat Jabatan Terstruktur (Mendukung PNS & PPPK - UU No. 20/2023)
                $table->string('min_pendidikan', 50)->default('S-1/D-IV');
                $table->string('min_pangkat_pns', 20)->default('III/a');
                $table->string('min_golongan_pppk', 20)->default('IX');
                $table->string('min_jafung_dosen', 50)->nullable()->comment('Asisten Ahli, Lektor, Lektor Kepala, Guru Besar');
                $table->boolean('wajib_diklat_kepemimpinan')->default(false);
                $table->decimal('min_skor_asesmen', 5, 2)->default(75.00);

                $table->timestamps();
            });
        }

        // Seed otomatis SKJ awal untuk seluruh Master Jabatan berdasarkan Kelas & Kelompok Jabatan
        $jabatans = DB::table('jabatan')->get();
        foreach ($jabatans as $jab) {
            if (DB::table('standar_kompetensi_jabatan')->where('jabatan_id', $jab->id)->exists()) {
                continue;
            }

            $nama = strtolower(trim($jab->nama_jabatan ?? ''));
            $kelas = (int) ($jab->kelas_jabatan ?? 7);

            // Default (Pelaksana / Kelas 6-7)
            $kategori = 'Jabatan Pelaksana';
            $lvlMan = 2;
            $lvlSos = 2;
            $lvlTek = 2;
            $minPend = 'S-1/D-IV';
            $minPns = 'III/a';
            $minPppk = 'IX';
            $minJafung = null;
            $wajibPim = false;
            $minSkor = 72.00;
            $indikatorTeknis = 'Penguasaan prosedur operasional standar (SOP) administrasi kepegawaian/akademik, pengolahan data SIMPEG, dan tata naskah dinas elektronik.';

            if ($nama === 'dekan' || str_contains($nama, 'wakil dekan')) {
                $kategori = 'Tugas Tambahan Dosen (Pimpinan Tinggi Fakultas)';
                $lvlMan = $nama === 'dekan' ? 4 : 4;
                $lvlSos = 4;
                $lvlTek = 4;
                $minPend = $nama === 'dekan' ? 'S-3/Doktor' : 'S-2/Magister';
                $minPns = $nama === 'dekan' ? 'IV/b' : 'IV/a';
                $minPppk = $nama === 'dekan' ? 'XIII' : 'XI';
                $minJafung = 'Lektor Kepala';
                $wajibPim = false;
                $minSkor = 85.00;
                $indikatorTeknis = 'Kepemimpinan strategis perguruan tinggi, tata kelola tridharma fakultas, manajemen anggaran dan SDM akademik, serta jejaring kemitraan nasional/internasional.';
            } elseif (str_contains($nama, 'guru besar') || str_contains($nama, 'profesor')) {
                $kategori = 'Jabatan Fungsional Dosen (Keahlian Utama)';
                $lvlMan = 4;
                $lvlSos = 4;
                $lvlTek = 5;
                $minPend = 'S-3/Doktor';
                $minPns = 'IV/d';
                $minPppk = 'XV';
                $minJafung = 'Guru Besar';
                $minSkor = 88.00;
                $indikatorTeknis = 'Kepakaran puncak ilmu keperawatan, kepemimpinan riset translasional bereputasi internasional (Scopus Q1/Q2), dan pembimbingan doktoral.';
            } elseif (str_contains($nama, 'lektor kepala')) {
                $kategori = 'Jabatan Fungsional Dosen (Keahlian Madya)';
                $lvlMan = 3;
                $lvlSos = 3;
                $lvlTek = 4;
                $minPend = 'S-2/Magister';
                $minPns = 'IV/a';
                $minPppk = 'XI';
                $minJafung = 'Lektor Kepala';
                $minSkor = 82.00;
                $indikatorTeknis = 'Pengembangan kurikulum keperawatan berbasis OBE, metodologi riset klinik/komunitas, publikasi jurnal terakreditasi/internasional, dan pembimbingan skripsi/tesis.';
            } elseif (str_contains($nama, 'ketua jurusan') || str_contains($nama, 'sekretaris jurusan') || str_contains($nama, 'koordinator prodi') || str_contains($nama, 'senat') || str_contains($nama, 'spmf') || str_contains($nama, 'gpm') || str_contains($nama, 'kepala upt') || str_contains($nama, 'kepala laboratorium')) {
                $kategori = 'Tugas Tambahan Dosen (Manajerial Akademik)';
                $lvlMan = 3;
                $lvlSos = 3;
                $lvlTek = 4;
                $minPend = str_contains($nama, 's3') || str_contains($nama, 's2') ? 'S-3/Doktor' : 'S-2/Magister';
                $minPns = 'III/c';
                $minPppk = 'X';
                $minJafung = str_contains($nama, 's3') || str_contains($nama, 's2') ? 'Lektor Kepala' : 'Lektor';
                $minSkor = 80.00;
                $indikatorTeknis = 'Penjaminan mutu akademik program studi/jurusan, manajemen akreditasi LAM-PTKes, koordinasi kurikulum dan kepaniteraan klinik keperawatan.';
            } elseif (str_contains($nama, 'kepala bagian') || str_contains($nama, 'kabag')) {
                $kategori = 'Jabatan Administrator (Eselon III)';
                $lvlMan = 3;
                $lvlSos = 3;
                $lvlTek = 3;
                $minPend = 'S-1/D-IV';
                $minPns = 'III/d';
                $minPppk = 'XI';
                $wajibPim = true;
                $minSkor = 80.00;
                $indikatorTeknis = 'Manajemen administrasi umum, perencanaan anggaran fakultas, pembinaan kepegawaian ASN, ketatausahaan, dan pengelolaan BMN.';
            } elseif (str_contains($nama, 'ka pokja') || str_contains($nama, 'ketua pokja') || str_contains($nama, 'subbag')) {
                $kategori = 'Jabatan Pengawas / Sub-Koordinator (Eselon IV)';
                $lvlMan = 3;
                $lvlSos = 3;
                $lvlTek = 3;
                $minPend = 'S-1/D-IV';
                $minPns = 'III/c';
                $minPppk = 'IX';
                $wajibPim = true;
                $minSkor = 78.00;
                $indikatorTeknis = 'Supervisi teknis kelompok kerja (akademik, keuangan & kepegawaian, atau umum & sarana), verifikasi dokumen berjenjang, dan pengendalian mutu layanan.';
            } elseif (str_contains($nama, 'lektor') || str_contains($nama, 'asisten ahli') || str_contains($nama, 'dosen')) {
                $kategori = 'Jabatan Fungsional Dosen (Keahlian Muda/Pertama)';
                $lvlMan = 2;
                $lvlSos = 3;
                $lvlTek = 3;
                $minPend = 'S-2/Magister';
                $minPns = str_contains($nama, 'lektor') ? 'III/c' : 'III/b';
                $minPppk = 'X';
                $minJafung = str_contains($nama, 'lektor') ? 'Lektor' : 'Asisten Ahli';
                $minSkor = 76.00;
                $indikatorTeknis = 'Pelaksanaan pengajaran, praktikum laboratorium/klinik keperawatan, penelitian ilmiah, dan pengabdian kepada masyarakat.';
            } elseif (str_contains($nama, 'plp') || str_contains($nama, 'pranata laboratorium') || str_contains($nama, 'laboran') || str_contains($nama, 'arsiparis') || str_contains($nama, 'pustakawan')) {
                $kategori = 'Jabatan Fungsional Keahlian / Keterampilan';
                $lvlMan = 2;
                $lvlSos = 2;
                $lvlTek = 3;
                $minPend = 'D-III';
                $minPns = 'II/c';
                $minPppk = 'VII';
                $minSkor = 75.00;
                $indikatorTeknis = 'Pengelolaan peralatan laboratorium keperawatan, kalibrasi manikin & instrumen medis, penerapan K3 laboratorium, dan pendampingan praktikum.';
            } elseif ($kelas >= 11) {
                $lvlMan = 3;
                $lvlSos = 3;
                $lvlTek = 3;
                $minPns = 'III/d';
                $minSkor = 80.00;
            }

            DB::table('standar_kompetensi_jabatan')->insert([
                'jabatan_id'                  => $jab->id,
                'kode_skj'                    => 'SKJ-' . str_pad((string) $jab->id, 3, '0', STR_PAD_LEFT),
                'kategori_jabatan_asn'        => $kategori,
                'lvl_integritas'              => $lvlMan,
                'lvl_kerjasama'               => $lvlMan,
                'lvl_komunikasi'              => $lvlMan,
                'lvl_orientasi_hasil'         => $lvlMan,
                'lvl_pelayanan_publik'        => $lvlMan,
                'lvl_pengembangan_diri'       => $lvlMan,
                'lvl_mengelola_perubahan'     => max(1, $lvlMan - ($lvlMan >= 3 ? 0 : 1)),
                'lvl_pengambilan_keputusan'   => $lvlMan,
                'lvl_perekat_bangsa'          => $lvlSos,
                'lvl_teknis'                  => $lvlTek,
                'indikator_kompetensi_teknis' => $indikatorTeknis,
                'min_pendidikan'              => $minPend,
                'min_pangkat_pns'             => $minPns,
                'min_golongan_pppk'           => $minPppk,
                'min_jafung_dosen'            => $minJafung,
                'wajib_diklat_kepemimpinan'   => $wajibPim,
                'min_skor_asesmen'            => $minSkor,
                'created_at'                  => now(),
                'updated_at'                  => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('standar_kompetensi_jabatan');
    }
};
