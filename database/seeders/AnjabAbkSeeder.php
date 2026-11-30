<?php

namespace Database\Seeders;

use App\Models\AnalisisJabatan;
use App\Models\AbkUraianTugas;
use App\Models\Jabatan;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnjabAbkSeeder extends Seeder
{
    public function run(): void
    {
        $unitDekanat   = UnitKerja::where('kode_unit', 'UK-001')->first();
        $unitPreklinik = UnitKerja::where('kode_unit', 'UK-005')->first();
        $unitKlinik    = UnitKerja::where('kode_unit', 'UK-006')->first();
        $unitProdiS1   = UnitKerja::where('kode_unit', 'UK-009')->first();
        $unitProdiS2   = UnitKerja::where('kode_unit', 'UK-007')->first();
        $unitProdiNers = UnitKerja::where('kode_unit', 'UK-008')->first();
        $unitBagUmum   = UnitKerja::where('kode_unit', 'UK-010')->first();
        $unitPokjaAkad = UnitKerja::where('kode_unit', 'UK-011')->first();
        $unitPokjaKeu  = UnitKerja::where('kode_unit', 'UK-012')->first();
        $unitPokjaUmum = UnitKerja::where('kode_unit', 'UK-013')->first();
        $unitLab       = UnitKerja::where('kode_unit', 'UK-014')->first();

        // 1. DEKAN
        $jabDekan = Jabatan::where('nama_jabatan', 'Dekan')->first();
        if ($jabDekan && !AnalisisJabatan::where('jabatan_id', $jabDekan->id)->exists()) {
            $anjab = AnalisisJabatan::create([
                'jabatan_id'              => $jabDekan->id,
                'unit_kerja_id'           => $unitDekanat?->id,
                'kode_anjab'              => 'ANJAB-DKN-001',
                'ikhtisar_jabatan'        => 'Memimpin penyelenggaraan tridharma perguruan tinggi, pembinaan sivitas akademika, pengelolaan keuangan, SDM, sarana prasarana, serta pengembangan mutu dan kerjasama Fakultas Keperawatan.',
                'kualifikasi_pendidikan'  => 'Doktor (S-3) Bidang Ilmu Keperawatan / Kesehatan dengan Jabatan Fungsional minimal Lektor Kepala',
                'kualifikasi_pelatihan'   => 'Pelatihan Kepemimpinan Nasional / Manajemen Pendidikan Tinggi / Good University Governance',
                'kualifikasi_pengalaman'  => 'Pernah menduduki jabatan struktural akademik minimal Ketua Jurusan / Wadek',
                'bahan_kerja'             => "1. Statuta Universitas Riau & Renstra Fakultas\n2. Rencana Kerja dan Anggaran (RKA/DIPA)\n3. Dokumen Akreditasi Nasional (LAM-PTKes) & Internasional\n4. Laporan Kinerja Fakultas",
                'perangkat_kerja'         => "1. SK Rektor & Aturan Perundang-undangan Pendidikan Tinggi\n2. Perangkat Komputer / Laptop & Akses SIMPEG / Sistem Informasi Kampus\n3. Ruang Rapat Pimpinan",
                'tanggung_jawab'          => "1. Ketercapaian Indikator Kinerja Utama (IKU) Fakultas Keperawatan\n2. Akuntabilitas penggunaan anggaran dan pembinaan kepegawaian\n3. Kelancaran suasana akademik yang kondusif dan bereputasi",
                'wewenang'                => "1. Menetapkan kebijakan operasional dan alokasi anggaran fakultas\n2. Menandatangani ijazah/transkrip dan SK Dekan\n3. Memberikan pembinaan dan penilaian kinerja bawahan",
                'korelasi_jabatan'        => "1. Rektor & Para Wakil Rektor UNRI: Pelaporan dan koordinasi kebijakan\n2. Para Wakil Dekan & Senat Fakultas: Koordinasi internal fakultas\n3. Mitra Stakeholder (RS, Dinas Kesehatan, Universitas Mitra)",
                'kondisi_lingkungan'      => "Ruang kerja pimpinan ber-AC, tenang, dengan fasilitas pertemuan representatif",
                'resiko_bahaya'           => "Stres kerja tingkat tinggi dalam pengambilan keputusan manajerial strategis",
                'syarat_keterampilan'     => "Kepemimpinan strategis, negosiasi, komunikasi publik, diplomasi institusional",
                'syarat_bakat'            => "G (Intelegensi), V (Verbal), N (Numerik)",
                'syarat_temperamen'       => "D (Memimpin), M (Menilai), P (Mempengaruhi)",
                'syarat_minat'            => "Sosial, Enterprising, Investigatif",
                'syarat_upaya_fisik'      => "Duduk, berbicara, memimpin rapat, menghadiri kegiatan institusional",
                'kondisi_fisik'           => "Sehat jasmani dan rohani",
                'prestasi_diharapkan'     => "Tercapainya 100% target IKU dan akreditasi Unggul pada seluruh program studi",
                'kelas_jabatan'           => 15,
                'status'                  => 'disetujui',
            ]);

            AbkUraianTugas::insert([
                [
                    'analisis_jabatan_id'    => $anjab->id,
                    'urutan'                 => 1,
                    'uraian_tugas'           => 'Menetapkan arah kebijakan strategis fakultas, rencana kerja tahunan, dan penganggaran berbasis IKU.',
                    'satuan_hasil'           => 'Dokumen Renja & IKU',
                    'norma_waktu_menit'      => 480,
                    'volume_1_tahun'         => 40,
                    'waktu_beban_menit'      => 19200,
                    'kebutuhan_pegawai'      => 19200 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjab->id,
                    'urutan'                 => 2,
                    'uraian_tugas'           => 'Memimpin rapat pimpinan berkala (Senat, Dekanat, Kajur, Koorprodi) dan evaluasi kinerja program.',
                    'satuan_hasil'           => 'Kegiatan Rapat',
                    'norma_waktu_menit'      => 180,
                    'volume_1_tahun'         => 96,
                    'waktu_beban_menit'      => 17280,
                    'kebutuhan_pegawai'      => 17280 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjab->id,
                    'urutan'                 => 3,
                    'uraian_tugas'           => 'Membina, mengawasi, dan menilai kinerja pejabat struktural serta dosen dan tenaga kependidikan.',
                    'satuan_hasil'           => 'Dokumen Penilaian SKP',
                    'norma_waktu_menit'      => 120,
                    'volume_1_tahun'         => 80,
                    'waktu_beban_menit'      => 9600,
                    'kebutuhan_pegawai'      => 9600 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjab->id,
                    'urutan'                 => 4,
                    'uraian_tugas'           => 'Menjalin dan memperluas kemitraan strategis tridharma dengan RS Pendidikan, Puskesmas, dan Universitas luar negeri.',
                    'satuan_hasil'           => 'Naskah Kerjasama / MoA',
                    'norma_waktu_menit'      => 300,
                    'volume_1_tahun'         => 50,
                    'waktu_beban_menit'      => 15000,
                    'kebutuhan_pegawai'      => 15000 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjab->id,
                    'urutan'                 => 5,
                    'uraian_tugas'           => 'Menyusun Laporan Akuntabilitas Kinerja Instansi Pemerintah (LAKIP) dan laporan tahunan Dekan.',
                    'satuan_hasil'           => 'Laporan Tahunan',
                    'norma_waktu_menit'      => 600,
                    'volume_1_tahun'         => 24,
                    'waktu_beban_menit'      => 14400,
                    'kebutuhan_pegawai'      => 14400 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
            ]);
        }

        // 2. KOORDINATOR PROGRAM STUDI (S1 & PROFESI NERS)
        $jabKoorS1 = Jabatan::where('nama_jabatan', 'like', '%Koordinator Prodi S1%')->first();
        if ($jabKoorS1 && !AnalisisJabatan::where('jabatan_id', $jabKoorS1->id)->exists()) {
            $anjabKoor = AnalisisJabatan::create([
                'jabatan_id'              => $jabKoorS1->id,
                'unit_kerja_id'           => $unitProdiS1?->id,
                'kode_anjab'              => 'ANJAB-KPS-001',
                'ikhtisar_jabatan'        => 'Mengkoordinasikan perencanaan, pelaksanaan, monitoring, evaluasi kurikulum, perkuliahan, dan akreditasi pada Program Studi Sarjana Keperawatan.',
                'kualifikasi_pendidikan'  => 'Magister (S-2) / Doktor (S-3) Keperawatan dengan Jabatan Fungsional minimal Lektor',
                'kualifikasi_pelatihan'   => 'Pekerti/AA, Pelatihan Kurikulum OBE (Outcome-Based Education), Manajemen Program Studi',
                'kualifikasi_pengalaman'  => 'Dosen tetap minimal 3 tahun',
                'bahan_kerja'             => "1. Dokumen Kurikulum Program Studi\n2. Jadwal Perkuliahan & Praktikum\n3. Berkas Akreditasi LAM-PTKes\n4. Nilai Mahasiswa & RPS Mata Kuliah",
                'perangkat_kerja'         => "1. SIAKAD, SIMPEG, SISTER\n2. Komputer & Printer\n3. Rubrik Penilaian Capaian Pembelajaran Lulusan (CPL)",
                'tanggung_jawab'          => "1. Ketercapaian CPL dan kelulusan tepat waktu mahasiswa S1\n2. Penyelenggaraan evaluasi pembelajaran berbasis OBE\n3. Pertahankan peringkat akreditasi Unggul LAM-PTKes",
                'wewenang'                => "1. Menetapkan plotting dosen pengampu mata kuliah\n2. Menetapkan dosen pembimbing dan penguji skripsi\n3. Mengusulkan pembaruan RPS dan bahan kajian",
                'korelasi_jabatan'        => "1. Dekan & WD I: Laporan dan koordinasi kurikulum\n2. Dosen Prodi: Pengelolaan pengajaran dan RPS\n3. Mahasiswa S1: Pelayanan akademik dan pembimbingan",
                'kondisi_lingkungan'      => "Ruangan kerja dosen/prodi ber-AC",
                'resiko_bahaya'           => "Kelelahan psikologis dalam penanganan beban perkuliahan dan akreditasi",
                'syarat_keterampilan'     => "Desain kurikulum kesehatan, analisis CPL, kepemimpinan tim dosen",
                'syarat_bakat'            => "G, V, Q",
                'syarat_temperamen'       => "D, M, T",
                'syarat_minat'            => "Investigatif, Sosial",
                'syarat_upaya_fisik'      => "Duduk, mengajar, berbicara",
                'kondisi_fisik'           => "Sehat jasmani dan rohani",
                'prestasi_diharapkan'     => "Akreditasi Unggul dan masa tunggu kerja alumni < 3 bulan",
                'kelas_jabatan'           => 10,
                'status'                  => 'disetujui',
            ]);

            AbkUraianTugas::insert([
                [
                    'analisis_jabatan_id'    => $anjabKoor->id,
                    'urutan'                 => 1,
                    'uraian_tugas'           => 'Menyusun kalender akademik prodi, plotting dosen pengampu mata kuliah, dan pembagian dosen pembimbing akademik.',
                    'satuan_hasil'           => 'Dokumen Plotting',
                    'norma_waktu_menit'      => 360,
                    'volume_1_tahun'         => 50,
                    'waktu_beban_menit'      => 18000,
                    'kebutuhan_pegawai'      => 18000 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjabKoor->id,
                    'urutan'                 => 2,
                    'uraian_tugas'           => 'Melakukan audit mutu internal prodi, monitoring kesesuaian RPS, dan evaluasi hasil CPL mahasiswa.',
                    'satuan_hasil'           => 'Laporan Monev',
                    'norma_waktu_menit'      => 240,
                    'volume_1_tahun'         => 90,
                    'waktu_beban_menit'      => 21600,
                    'kebutuhan_pegawai'      => 21600 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjabKoor->id,
                    'urutan'                 => 3,
                    'uraian_tugas'           => 'Menyelenggarakan ujian seminar proposal, seminar hasil, dan sidang sarjana keperawatan.',
                    'satuan_hasil'           => 'Sesi Ujian',
                    'norma_waktu_menit'      => 90,
                    'volume_1_tahun'         => 240,
                    'waktu_beban_menit'      => 21600,
                    'kebutuhan_pegawai'      => 21600 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjabKoor->id,
                    'urutan'                 => 4,
                    'uraian_tugas'           => 'Menyusun Laporan Evaluasi Diri (LED) dan Laporan Kinerja Program Studi (LKPS) untuk akreditasi LAM-PTKes.',
                    'satuan_hasil'           => 'Dokumen LED & LKPS',
                    'norma_waktu_menit'      => 600,
                    'volume_1_tahun'         => 25,
                    'waktu_beban_menit'      => 15000,
                    'kebutuhan_pegawai'      => 15000 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
            ]);
        }

        // 3. DOSEN FUNGSIONAL (LEKTOR / ASISTEN AHLI)
        $jabDosen = Jabatan::where('nama_jabatan', 'Lektor')->first() ?? Jabatan::where('nama_jabatan', 'like', '%Dosen%')->first();
        if ($jabDosen && !AnalisisJabatan::where('jabatan_id', $jabDosen->id)->exists()) {
            $anjabDosen = AnalisisJabatan::create([
                'jabatan_id'              => $jabDosen->id,
                'unit_kerja_id'           => $unitProdiS1?->id ?? $unitDekanat?->id,
                'kode_anjab'              => 'ANJAB-DSN-001',
                'ikhtisar_jabatan'        => 'Melaksanakan tridharma perguruan tinggi meliputi perkuliahan keperawatan, praktikum klinik, pembimbingan tugas akhir, penelitian jurnal terakreditasi, dan pengabdian masyarakat.',
                'kualifikasi_pendidikan'  => 'Magister (S-2) / Spesialis Keperawatan / Ners / Doktor (S-3)',
                'kualifikasi_pelatihan'   => 'Pekerti/AA, Pelatihan Metodologi Riset Kesehatan, Publikasi Internasional Bereputasi',
                'kualifikasi_pengalaman'  => 'Memiliki NIDN dan SK Fungsional Akademik',
                'bahan_kerja'             => "1. RPS & Bahan Ajar Perkuliahan\n2. Manikin & Alat Medis Laboratorium\n3. Proposal dan Data Riset Keperawatan\n4. Surat Tugas Tridharma & BKD",
                'perangkat_kerja'         => "1. LMS / SIAKAD / Google Scholar / Scopus\n2. Laptop, LCD Projector\n3. Instrumen Medis & Phantom Keperawatan",
                'tanggung_jawab'          => "1. Kelulusan pemahaman mahasiswa terhadap materi mata kuliah yang diampu\n2. Pemenuhan Beban Kerja Dosen (BKD) 12-16 SKS per semester\n3. Publikasi karya ilmiah dan etika akademik",
                'wewenang'                => "1. Memberikan penilaian nilai akhir mahasiswa (A/B/C/D/E)\n2. Menolak plagiarisme skripsi/tesis\n3. Mengajukan usulan dana hibah riset dan pengabdian",
                'korelasi_jabatan'        => "1. Koorprodi: Penugasan mata kuliah dan jadwal\n2. Mahasiswa: Pembimbingan dan perkuliahan\n3. LPPM UNRI: Pengelolaan hibah penelitian",
                'kondisi_lingkungan'      => "Ruang kelas kuliah, ruang laboratorium keperawatan, dan rumah sakit pendidikan",
                'resiko_bahaya'           => "Paparan kuman/cairan biologis pasien saat bimbingan klinik di RS",
                'syarat_keterampilan'     => "Keahlian klinis keperawatan, penulisan manuskrip ilmiah, pedagogik",
                'syarat_bakat'            => "G, V, Q",
                'syarat_temperamen'       => "I, P, T",
                'syarat_minat'            => "Investigatif, Sosial",
                'syarat_upaya_fisik'      => "Berdiri saat mengajar, melihat layar, berjalan di bangsal RS",
                'kondisi_fisik'           => "Sehat jasmani dan rohani",
                'prestasi_diharapkan'     => "Memenuhi BKD setiap semester dan mempublikasikan minimal 1 artikel ilmiah bereputasi per tahun",
                'kelas_jabatan'           => 10,
                'status'                  => 'disetujui',
            ]);

            AbkUraianTugas::insert([
                [
                    'analisis_jabatan_id'    => $anjabDosen->id,
                    'urutan'                 => 1,
                    'uraian_tugas'           => 'Menyiapkan materi ajar, RPS, dan melaksanakan perkuliahan teori tatap muka/daring serta evaluasi UTS/UAS.',
                    'satuan_hasil'           => 'Sesi Kuliah',
                    'norma_waktu_menit'      => 100,
                    'volume_1_tahun'         => 320,
                    'waktu_beban_menit'      => 32000,
                    'kebutuhan_pegawai'      => 32000 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjabDosen->id,
                    'urutan'                 => 2,
                    'uraian_tugas'           => 'Membimbing praktikum laboratorium klinik dan pembimbingan pre-post conference mahasiswa stase di RS.',
                    'satuan_hasil'           => 'Sesi Bimbingan',
                    'norma_waktu_menit'      => 120,
                    'volume_1_tahun'         => 180,
                    'waktu_beban_menit'      => 21600,
                    'kebutuhan_pegawai'      => 21600 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjabDosen->id,
                    'urutan'                 => 3,
                    'uraian_tugas'           => 'Melakukan penelitian di bidang keperawatan kesehatan dan menyusun manuskrip jurnal terakreditasi/internasional.',
                    'satuan_hasil'           => 'Artikel Publikasi',
                    'norma_waktu_menit'      => 480,
                    'volume_1_tahun'         => 25,
                    'waktu_beban_menit'      => 12000,
                    'kebutuhan_pegawai'      => 12000 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjabDosen->id,
                    'urutan'                 => 4,
                    'uraian_tugas'           => 'Melaksanakan kegiatan pengabdian kepada masyarakat (edukasi kesehatan warga, posyandu lansia, dsb).',
                    'satuan_hasil'           => 'Kegiatan PkM',
                    'norma_waktu_menit'      => 360,
                    'volume_1_tahun'         => 28,
                    'waktu_beban_menit'      => 10080,
                    'kebutuhan_pegawai'      => 10080 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
            ]);
        }

        // 4. STAFF POKJA AKADEMIK DAN KEMAHASISWAAN
        $jabStafAkad = Jabatan::where('nama_jabatan', 'Staff Pokja Akademik dan Kemahasiswaan')->first();
        if ($jabStafAkad && !AnalisisJabatan::where('jabatan_id', $jabStafAkad->id)->exists()) {
            $anjabStafAkad = AnalisisJabatan::create([
                'jabatan_id'              => $jabStafAkad->id,
                'unit_kerja_id'           => $unitPokjaAkad?->id,
                'kode_anjab'              => 'ANJAB-AKAD-001',
                'ikhtisar_jabatan'        => 'Melaksanakan pelayanan administrasi registrasi mahasiswa, penginputan kartu rencana studi (KRS), penerbitan transkrip nilai, administrasi yudisium, dan beasiswa kemahasiswaan.',
                'kualifikasi_pendidikan'  => 'D-III / D-IV / S-1 Administrasi Pendidikan / Komputer / Manajemen',
                'kualifikasi_pelatihan'   => 'Pengelolaan SIAKAD, Pelayanan Prima (Service Excellence), Kearsipan Digital',
                'kualifikasi_pengalaman'  => 'Minimal 1 tahun di bidang administrasi akademik',
                'bahan_kerja'             => "1. Berkas KRS & KHS Mahasiswa\n2. Formulir Pengajuan Cuti Kuliah\n3. Berkas Pendaftaran Yudisium & Ijazah\n4. Surat Permohonan Beasiswa",
                'perangkat_kerja'         => "1. Komputer & Printer Cetak KHS/Ijazah\n2. Aplikasi Portal Akademik (SIAKAD)\n3. ATK & Map Berkas Mahasiswa",
                'tanggung_jawab'          => "1. Keakuratan pencatatan nilai dan transkrip mahasiswa\n2. Ketertiban arsip berkas yudisium dan ijazah\n3. Kecepatan pelayanan surat keterangan aktif kuliah",
                'wewenang'                => "1. Meneliti keabsahan persyaratan yudisium mahasiswa\n2. Memverifikasi pengajuan cuti kuliah mahasiswa\n3. Mencetak draf transkrip akademik",
                'korelasi_jabatan'        => "1. Ka Pokja Akademik: Laporan tugas dan verifikasi\n2. Mahasiswa: Pelayanan administrasi akademik\n3. BAAK Rektorat: Koordinasi wisuda dan PIN (Penomoran Ijazah Nasional)",
                'kondisi_lingkungan'      => "Ruang loket pelayanan administrasi kantor ber-AC",
                'resiko_bahaya'           => "Kelelahan mata akibat monitor komputer",
                'syarat_keterampilan'     => "Aplikasi perkantoran, SIAKAD, komunikasi pelayanan",
                'syarat_bakat'            => "Q (Klerikal), V (Verbal), N (Numerik)",
                'syarat_temperamen'       => "R, T",
                'syarat_minat'            => "Konvensional, Sosial",
                'syarat_upaya_fisik'      => "Duduk, melihat, melayani mahasiswa di loket",
                'kondisi_fisik'           => "Sehat jasmani dan rohani",
                'prestasi_diharapkan'     => "Pelayanan berkas akademik mahasiswa selesai maksimal 1 hari kerja (zero delay)",
                'kelas_jabatan'           => 6,
                'status'                  => 'disetujui',
            ]);

            AbkUraianTugas::insert([
                [
                    'analisis_jabatan_id'    => $anjabStafAkad->id,
                    'urutan'                 => 1,
                    'uraian_tugas'           => 'Melayani verifikasi KRS online, perubahan kartu rencana studi, dan pengecekan kuota kelas mahasiswa per semester.',
                    'satuan_hasil'           => 'Berkas KRS Mahasiswa',
                    'norma_waktu_menit'      => 20,
                    'volume_1_tahun'         => 1200,
                    'waktu_beban_menit'      => 24000,
                    'kebutuhan_pegawai'      => 24000 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjabStafAkad->id,
                    'urutan'                 => 2,
                    'uraian_tugas'           => 'Memeriksa berkas persyaratan, menghitung IPK, dan menyiapkan kelengkapan berkas yudisium serta cetak transkrip nilai kelulusan.',
                    'satuan_hasil'           => 'Berkas Yudisium',
                    'norma_waktu_menit'      => 60,
                    'volume_1_tahun'         => 400,
                    'waktu_beban_menit'      => 24000,
                    'kebutuhan_pegawai'      => 24000 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjabStafAkad->id,
                    'urutan'                 => 3,
                    'uraian_tugas'           => 'Menerbitkan surat keterangan aktif kuliah, surat izin penelitian skripsi, dan rekomendasi beasiswa mahasiswa.',
                    'satuan_hasil'           => 'Surat Keterangan',
                    'norma_waktu_menit'      => 25,
                    'volume_1_tahun'         => 600,
                    'waktu_beban_menit'      => 15000,
                    'kebutuhan_pegawai'      => 15000 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
                [
                    'analisis_jabatan_id'    => $anjabStafAkad->id,
                    'urutan'                 => 4,
                    'uraian_tugas'           => 'Menata dan mendigitalisasi arsip berkas nilai, berita acara ujian skripsi/sidang, dan transkrip alumni.',
                    'satuan_hasil'           => 'Arsip Digital',
                    'norma_waktu_menit'      => 30,
                    'volume_1_tahun'         => 450,
                    'waktu_beban_menit'      => 13500,
                    'kebutuhan_pegawai'      => 13500 / 75000,
                    'created_at'             => now(), 'updated_at' => now(),
                ],
            ]);
        }

        // 5. DOKUMEN ANJAB & ABK TAMBAHAN UNTUK JABATAN PELAKSANA & PLP TERAMPIL AKTIF
        $additionalAnjabs = [
            [
                'jabatan_nama'           => 'Pengadministrasi Perkantoran',
                'unit_kerja_kode'        => 'UK-010',
                'kode_anjab'             => 'ANJAB-ADM-001',
                'kelas_jabatan'          => 5,
                'ikhtisar_jabatan'       => 'Melaksanakan kegiatan penerimaan, pencatatan, pengagendaan, pendistribusian, penataan arsip, dan pelayanan administrasi perkantoran serta layanan umum di lingkungan Fakultas Keperawatan.',
                'kualifikasi_pendidikan' => 'SLTA / SMA / SMK / D-III Administrasi Perkantoran',
                'kualifikasi_pelatihan'  => 'Tata Naskah Dinas, Kearsipan Dasar, Pelayanan Publik',
                'kualifikasi_pengalaman' => 'Minimal 1 tahun di bidang administrasi perkantoran',
                'bahan_kerja'            => "1. Surat Masuk & Surat Keluar\n2. Disposisi Pimpinan & Jadwal Rapat\n3. Formulir Layanan Umum & Barang Persediaan",
                'perangkat_kerja'        => "1. Komputer / Printer / Scanner\n2. Buku Agenda & Map Arsip\n3. Aplikasi Tata Naskah Dinas & SIMPEG",
                'hasil_kerja'            => "1. Agenda & Distribusi Surat Dinas\n2. Berkas Arsip Persuratan Tertata\n3. Layanan Perlengkapan Rapat & ATK",
                'tanggung_jawab'         => "1. Ketepatan pencatatan dan penyaluran surat masuk/keluar\n2. Kerapian tata arsip aktif perkantoran\n3. Kelancaran dukungan administrasi rapat unit",
                'wewenang'               => "1. Memberi nomor agenda surat sesuai tata naskah\n2. Memeriksa kelengkapan berkas administrasi yang masuk",
                'korelasi_jabatan'       => "1. Kepala Bagian Umum & Ketua Pokja: Instruksi kerja harian\n2. Seluruh Dosen, Tendik & Mahasiswa: Layanan administrasi surat",
                'kondisi_lingkungan'     => 'Ruang kerja administrasi kantor ber-AC',
                'resiko_bahaya'          => 'Kelelahan mata akibat input komputer dan ketegangan otot ringan',
                'syarat_keterampilan'    => 'Korespondensi surat dinas, Microsoft Office, pengarsipan dokumen',
                'syarat_bakat'           => 'G, V, Q',
                'syarat_temperamen'      => 'R, T',
                'syarat_minat'           => 'Konvensional, Realistik',
                'syarat_upaya_fisik'     => 'Duduk, mengetik, berjalan mengantar surat dinas',
                'kondisi_fisik'          => 'Sehat jasmani dan rohani',
                'prestasi_diharapkan'    => '100% surat masuk diagendakan dan diteruskan tepat waktu di hari kerja yang sama',
                'tugas'                  => [
                    ['urutan' => 1, 'uraian' => 'Menerima, mencatat, mengklasifikasi, dan memberi nomor agenda surat masuk serta surat keluar sesuai Tata Naskah Dinas.', 'satuan' => 'Dokumen Surat', 'menit' => 20, 'vol' => 1800],
                    ['urutan' => 2, 'uraian' => 'Mendistribusikan surat masuk sesuai lembar disposisi pimpinan ke masing-masing Pokja, Jurusan, atau Program Studi.', 'satuan' => 'Pengantaran Surat', 'menit' => 15, 'vol' => 1500],
                    ['urutan' => 3, 'uraian' => 'Menata, menyimpan, dan mendigitalisasi arsip persuratan serta berkas administrasi unit ke dalam sistem kearsipan.', 'satuan' => 'Berkas Arsip', 'menit' => 30, 'vol' => 900],
                    ['urutan' => 4, 'uraian' => 'Menyiapkan layanan administrasi rapat dinas (daftar hadir, konsumsi, penggandaan bahan rapat, dan dokumen layanan umum).', 'satuan' => 'Kegiatan Rapat', 'menit' => 60, 'vol' => 360],
                ],
            ],
            [
                'jabatan_nama'           => 'Pranata Laboratorium Pendidikan Terampil',
                'unit_kerja_kode'        => 'UK-014',
                'kode_anjab'             => 'ANJAB-PLP-002',
                'kelas_jabatan'          => 6,
                'ikhtisar_jabatan'       => 'Melaksanakan penyiapan alat, bahan habis pakai, manikin simulasi klinis, pemeliharaan rutin peralatan, serta pendampingan teknis praktikum mahasiswa di Laboratorium Keperawatan.',
                'kualifikasi_pendidikan' => 'D-III Keperawatan / Kesehatan / Teknik Laboratorium',
                'kualifikasi_pelatihan'  => 'Diklat Fungsional PLP Terampil, K3 Laboratorium & Pengelolaan Limbah Medis',
                'kualifikasi_pengalaman' => 'Memiliki sertifikat teknis laboratorium atau pengalaman pendampingan praktikum',
                'bahan_kerja'            => "1. Jadwal Praktikum & Daftar Hadir Laboratorium\n2. Kartu Inventaris Alat & Manikin\n3. SOP Praktikum Keperawatan & K3",
                'perangkat_kerja'        => "1. Phantom/Manikin & Alat Kesehatan Praktikum\n2. Sterilisator, BHP Medis & SIM-Lab\n3. APD & Kit Perawatan Alat",
                'hasil_kerja'            => "1. Kesiapan Ruang & Set Alat Praktikum\n2. Laporan Pemeliharaan & Kalibrasi Ringan\n3. Logbook Peminjaman Alat Mahasiswa",
                'tanggung_jawab'         => "1. Kesiapan alat dan bahan sebelum praktikum dimulai\n2. Kebersihan, sterilitas, dan keutuhan manikin keperawatan\n3. Kepatuhan prosedur K3 di ruang laboratorium",
                'wewenang'               => "1. Mengatur peminjaman dan pengembalian alat laboratorium\n2. Menunda pemakaian alat praktikum bila ditemukan kerusakan berbahaya",
                'korelasi_jabatan'       => "1. Kepala UPT Lab & PLP Ahli Muda: Koordinasi jadwal & maintenance\n2. Dosen Pengampu Praktikum & Mahasiswa: Dukungan teknis OSCE/Praktikum",
                'kondisi_lingkungan'     => 'Ruang laboratorium simulasi klinis keperawatan ber-AC',
                'resiko_bahaya'          => 'Paparan cairan simulasi, jarum praktikum/spuit, dan bahan habis pakai medis',
                'syarat_keterampilan'    => 'Pengoperasian dan sterilisasi alat medis dasar, pencatatan inventaris BHP',
                'syarat_bakat'           => 'Q, K, F',
                'syarat_temperamen'      => 'R, S, T',
                'syarat_minat'           => 'Realistik, Sosial, Konvensional',
                'syarat_upaya_fisik'     => 'Berdiri, mengangkat phantom ringan, menata instrumen laboratorium',
                'kondisi_fisik'          => 'Sehat jasmani dan rohani, tidak buta warna',
                'prestasi_diharapkan'    => '100% jadwal praktikum mahasiswa terlaksana dengan kesiapan alat tepat waktu tanpa insiden K3',
                'tugas'                  => [
                    ['urutan' => 1, 'uraian' => 'Menyiapkan ruangan, set instrumen keperawatan, manikin, dan bahan habis pakai sesuai jadwal praktikum laboratorium.', 'satuan' => 'Sesi Praktikum', 'menit' => 60, 'vol' => 420],
                    ['urutan' => 2, 'uraian' => 'Melayani peminjaman, verifikasi kelengkapan, dan pencatatan pengembalian alat laboratorium mahasiswa serta dosen.', 'satuan' => 'Transaksi Alat', 'menit' => 30, 'vol' => 600],
                    ['urutan' => 3, 'uraian' => 'Melakukan pembersihan, sterilisasi dasar, dan pengecekan fungsi harian manikin serta peralatan simulasi medis.', 'satuan' => 'Unit Alat / Manikin', 'menit' => 45, 'vol' => 500],
                    ['urutan' => 4, 'uraian' => 'Merekap stok bahan habis pakai medis, laporan kerusakan ringan alat, dan kepatuhan standar K3 laboratorium.', 'satuan' => 'Laporan Bulanan', 'menit' => 90, 'vol' => 120],
                ],
            ],
            [
                'jabatan_nama'           => 'Pengelola Layanan Operasional',
                'unit_kerja_kode'        => 'UK-010',
                'kode_anjab'             => 'ANJAB-PLO-001',
                'kelas_jabatan'          => 6,
                'ikhtisar_jabatan'       => 'Melaksanakan kegiatan pengelolaan layanan operasional, verifikasi berkas administrasi, pemantauan dukungan teknis unit kerja, serta pelaporan layanan operasional akademik, keuangan/kepegawaian, sarana, dan laboratorium.',
                'kualifikasi_pendidikan' => 'D-III / Sarjana Terapan Administrasi / Manajemen / Komputer / Kesehatan',
                'kualifikasi_pelatihan'  => 'Pengelolaan Layanan Operasional Pemerintah, Aplikasi BMN/SIAKAD/Keuangan, Service Excellence',
                'kualifikasi_pengalaman' => 'Minimal 2 tahun di bidang pengelolaan operasional perkantoran/layanan publik',
                'bahan_kerja'            => "1. Data Operasional Harian & Permohonan Layanan\n2. SOP Layanan Unit & Daftar Inventaris\n3. Laporan Harian Petugas Lapangan",
                'perangkat_kerja'        => "1. Komputer / Laptop & Sistem Informasi Fakultas\n2. Printer, Scanner & ATK Operasional",
                'hasil_kerja'            => "1. Rekap Pengelolaan Layanan Unit Kerja\n2. Berkas Verifikasi Operasional Terlayani\n3. Laporan Evaluasi Layanan Berkala",
                'tanggung_jawab'         => "1. Ketertiban dan kelancaran proses pengelolaan layanan operasional unit\n2. Keakuratan verifikasi kelengkapan dokumen layanan\n3. Pelaporan berkala pelaksanaan layanan",
                'wewenang'               => "1. Melakukan verifikasi teknis kelengkapan dokumen operasional\n2. Mengoordinasikan tindak lanjut kendala teknis operasional ke Ketua Pokja",
                'korelasi_jabatan'       => "1. Para Ketua Pokja & Kepala UPT Lab: Pelaporan dan arahan tugas\n2. Pelaksana & Sivitas Akademika: Layanan operasional harian",
                'kondisi_lingkungan'     => 'Ruang kantor layanan unit dan ruang pendukung perkuliahan/lab ber-AC',
                'resiko_bahaya'          => 'Kelelahan mata dan kejenuhan administratif',
                'syarat_keterampilan'    => 'Pengolahan data spreadsheet, komunikasi pelayanan publik, koordinasi teknis layanan',
                'syarat_bakat'           => 'G, V, Q',
                'syarat_temperamen'      => 'P, R, T',
                'syarat_minat'           => 'Konvensional, Sosial',
                'syarat_upaya_fisik'     => 'Duduk, mengetik, inspeksi lapangan ruangan layanan',
                'kondisi_fisik'          => 'Sehat jasmani dan rohani',
                'prestasi_diharapkan'    => 'Seluruh permintaan layanan operasional terverifikasi dan selesai sesuai SLA fakultas',
                'tugas'                  => [
                    ['urutan' => 1, 'uraian' => 'Mengelola dan memverifikasi kelengkapan berkas layanan operasional harian sesuai unit kerja penempatan (akademik, keuangan/kepegawaian, sarana, atau lab).', 'satuan' => 'Berkas Layanan', 'menit' => 45, 'vol' => 1200],
                    ['urutan' => 2, 'uraian' => 'Menyiapkan data dukung operasional kegiatan fakultas, jadwal penggunaan fasilitas, serta dokumen pertanggungjawaban kegiatan.', 'satuan' => 'Dokumen Operasional', 'menit' => 60, 'vol' => 480],
                    ['urutan' => 3, 'uraian' => 'Memantau tindak lanjut pemeliharaan sarana pendukung operasional dan melaporkan kendala teknis kepada Ketua Pokja / Pimpinan.', 'satuan' => 'Laporan Pemantauan', 'menit' => 60, 'vol' => 300],
                    ['urutan' => 4, 'uraian' => 'Menyusun rekapitulasi laporan bulanan dan semesteran capaian layanan operasional untuk bahan evaluasi kinerja unit.', 'satuan' => 'Laporan Berkala', 'menit' => 120, 'vol' => 120],
                ],
            ],
            [
                'jabatan_nama'           => 'Operator Layanan Operasional',
                'unit_kerja_kode'        => 'UK-010',
                'kode_anjab'             => 'ANJAB-OLO-001',
                'kelas_jabatan'          => 5,
                'ikhtisar_jabatan'       => 'Melaksanakan pengoperasian, pengecekan kesiapan ruang kuliah, perangkat audio-visual, kelistrikan/AC, kendaraan dinas, serta dukungan teknis sarana prasarana operasional harian di lingkungan Fakultas Keperawatan.',
                'kualifikasi_pendidikan' => 'SLTA / SMK / Sederajat',
                'kualifikasi_pelatihan'  => 'Keselamatan & Kesehatan Kerja (K3) Sarana Gedung, Pemeliharaan Perangkat Kantor & AV',
                'kualifikasi_pengalaman' => 'Minimal 1 tahun sebagai operator teknis sarana/operasional gedung',
                'bahan_kerja'            => "1. Jadwal Pemakaian Ruang Kuliah & Aula\n2. Checklist Kesiapan Fasilitas Gedung & Kendaraan Dinas\n3. Surat Tugas Operasional Lapangan",
                'perangkat_kerja'        => "1. Perangkat Audio-Visual / Proyektor / Sound System\n2. Peralatan Perbaikan Ringan & Toolset\n3. Kendaraan Dinas & Checklist Inspeksi",
                'hasil_kerja'            => "1. Ruang Kuliah & Rapat Siap Pakai\n2. Log Pemeliharaan Harian Sarana\n3. Dukungan Transportasi / Operasional Lapangan",
                'tanggung_jawab'         => "1. Kesiapan sarana audio-visual, pencahayaan, dan pendingin ruang perkuliahan\n2. Keamanan kunci gedung, kebersihan teknis, dan kelancaran operasional harian\n3. Keselamatan penggunaan peralatan operasional dan kendaraan dinas",
                'wewenang'               => "1. Mengoperasikan peralatan AV dan instalasi pendukung ruang kuliah\n2. Melaporkan kerusakan sarana berat untuk segera ditindaklanjuti perbaikan",
                'korelasi_jabatan'       => "1. Ketua Pokja Umum & Sarana Akademik: Arahan kerja harian\n2. Dosen & Mahasiswa: Layanan teknis ruang kuliah dan kegiatan kampus",
                'kondisi_lingkungan'     => 'Ruang kelas, aula gedung, halaman parkir, dan area utilitas kampus',
                'resiko_bahaya'          => 'Kecelakaan kerja ringan saat pemindahan perangkat atau pengecekan utilitas',
                'syarat_keterampilan'    => 'Pengoperasian perangkat sound system/LCD, perawatan gedung dasar, sigap di lapangan',
                'syarat_bakat'           => 'K, M, E',
                'syarat_temperamen'      => 'R, S',
                'syarat_minat'           => 'Realistik',
                'syarat_upaya_fisik'     => 'Berjalan, berdiri, memindahkan perlengkapan ringan, memeriksa ruang lintas lantai',
                'kondisi_fisik'          => 'Sehat jasmani dan rohani, stamina fisik prima',
                'prestasi_diharapkan'    => '100% ruang kuliah dan acara fakultas beroperasi lancar tanpa kendala teknis peralatan',
                'tugas'                  => [
                    ['urutan' => 1, 'uraian' => 'Memeriksa, menghidupkan, dan memastikan kesiapan ruang kuliah, LCD proyektor, sound system, AC, dan kelistrikan sebelum perkuliahan atau rapat.', 'satuan' => 'Pemeriksaan Ruang', 'menit' => 30, 'vol' => 1500],
                    ['urutan' => 2, 'uraian' => 'Mengoperasikan perangkat audio-visual, tata panggung, dan peralatan pendukung selama pelaksanaan rapat, seminar, ujian, maupun acara fakultas.', 'satuan' => 'Sesi Kegiatan', 'menit' => 90, 'vol' => 450],
                    ['urutan' => 3, 'uraian' => 'Melaksanakan perawatan ringan rutin sarana prasarana gedung, penataan perlengkapan, serta layanan operasional transportasi dinas.', 'satuan' => 'Tugas Operasional', 'menit' => 60, 'vol' => 480],
                    ['urutan' => 4, 'uraian' => 'Mencatat temuan kerusakan sarana prasarana gedung/utilitas dan melaporkannya kepada Ketua Pokja Umum & Sarana Akademik.', 'satuan' => 'Laporan Checklist', 'menit' => 30, 'vol' => 300],
                ],
            ],
        ];

        foreach ($additionalAnjabs as $spec) {
            $jab = Jabatan::where('nama_jabatan', $spec['jabatan_nama'])->first();
            if (!$jab) {
                continue;
            }
            $uk = UnitKerja::where('kode_unit', $spec['unit_kerja_kode'])->first();

            $anjab = AnalisisJabatan::firstOrCreate(
                ['kode_anjab' => $spec['kode_anjab']],
                [
                    'jabatan_id'             => $jab->id,
                    'unit_kerja_id'          => $uk?->id ?? $jab->unit_kerja_id,
                    'ikhtisar_jabatan'       => $spec['ikhtisar_jabatan'],
                    'kualifikasi_pendidikan' => $spec['kualifikasi_pendidikan'],
                    'kualifikasi_pelatihan'  => $spec['kualifikasi_pelatihan'],
                    'kualifikasi_pengalaman' => $spec['kualifikasi_pengalaman'],
                    'bahan_kerja'            => $spec['bahan_kerja'],
                    'perangkat_kerja'        => $spec['perangkat_kerja'],
                    'hasil_kerja'            => $spec['hasil_kerja'],
                    'tanggung_jawab'         => $spec['tanggung_jawab'],
                    'wewenang'               => $spec['wewenang'],
                    'korelasi_jabatan'       => $spec['korelasi_jabatan'],
                    'kondisi_lingkungan'     => $spec['kondisi_lingkungan'],
                    'resiko_bahaya'          => $spec['resiko_bahaya'],
                    'syarat_keterampilan'    => $spec['syarat_keterampilan'],
                    'syarat_bakat'           => $spec['syarat_bakat'],
                    'syarat_temperamen'      => $spec['syarat_temperamen'],
                    'syarat_minat'           => $spec['syarat_minat'],
                    'syarat_upaya_fisik'     => $spec['syarat_upaya_fisik'],
                    'kondisi_fisik'          => $spec['kondisi_fisik'],
                    'prestasi_diharapkan'    => $spec['prestasi_diharapkan'],
                    'kelas_jabatan'          => $spec['kelas_jabatan'],
                    'status'                 => 'disetujui',
                ]
            );

            if ($anjab->uraianTugas()->count() === 0) {
                foreach ($spec['tugas'] as $t) {
                    AbkUraianTugas::create([
                        'analisis_jabatan_id' => $anjab->id,
                        'urutan'              => $t['urutan'],
                        'uraian_tugas'        => $t['uraian'],
                        'satuan_hasil'        => $t['satuan'],
                        'norma_waktu_menit'   => $t['menit'],
                        'volume_1_tahun'      => $t['vol'],
                    ]);
                }
            }
        }
    }
}
