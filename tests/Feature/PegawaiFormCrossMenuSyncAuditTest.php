<?php

namespace Tests\Feature;

use App\Models\Golongan;
use App\Models\Jabatan;
use App\Models\KelompokPenugasan;
use App\Models\Pegawai;
use App\Models\RiwayatDiklat;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatOrganisasi;
use App\Models\RiwayatPangkat;
use App\Models\RiwayatPendidikan;
use App\Models\RiwayatPenghargaan;
use App\Models\RiwayatPublikasi;
use App\Models\RiwayatStrSip;
use App\Models\Role;
use App\Models\TugasBelajar;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\PegawaiCompletenessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PegawaiFormCrossMenuSyncAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pimpinanRole;
    protected Role $pegawaiRole;
    protected User $adminUser;
    protected UnitKerja $unitDosen;
    protected UnitKerja $unitTendik;
    protected Jabatan $jabLektor;
    protected Jabatan $jabPranata;
    protected Golongan $golIIId;
    protected Golongan $golIVa;
    protected Pegawai $atasan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->pimpinanRole = Role::firstOrCreate(['name' => 'pimpinan'], ['display_name' => 'Pimpinan']);
        $this->pegawaiRole = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);

        $this->adminUser = User::factory()->create([
            'role_id'              => $this->adminRole->id,
            'must_change_password' => false,
        ]);

        $this->unitDosen = UnitKerja::create(['kode_unit' => 'JUR-KEP', 'nama_unit' => 'Jurusan Keperawatan', 'urutan' => 1]);
        $this->unitTendik = UnitKerja::create(['kode_unit' => 'TU-FKP', 'nama_unit' => 'Subbag Tata Usaha', 'urutan' => 2]);

        $this->jabLektor = Jabatan::firstOrCreate(['kode_jabatan' => 'DOS-LEK'], ['nama_jabatan' => 'Lektor Kepala', 'unit_kerja_id' => $this->unitDosen->id, 'kelas_jabatan' => 12]);
        $this->jabPranata = Jabatan::firstOrCreate(['kode_jabatan' => 'PLP-MUDA'], ['nama_jabatan' => 'Pranata Laboratorium Pendidikan Ahli Muda', 'unit_kerja_id' => $this->unitTendik->id, 'kelas_jabatan' => 9]);

        $this->golIIId = Golongan::firstOrCreate(['nama_golongan' => 'III/d', 'kategori' => 'PNS'], ['nama_pangkat' => 'Penata Tingkat I', 'urutan' => 12]);
        $this->golIVa = Golongan::firstOrCreate(['nama_golongan' => 'IV/a', 'kategori' => 'PNS'], ['nama_pangkat' => 'Pembina', 'urutan' => 13]);

        $this->atasan = Pegawai::create([
            'nip'            => '196801011995031001',
            'nama'           => 'Prof. Dr. Atasan Dekan',
            'nama_lengkap'   => 'Prof. Dr. Atasan Dekan',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitDosen->id,
        ]);
    }

    public function test_full_create_form_syncs_across_all_menus_and_exports(): void
    {
        Http::fake();
        $spmfKetua = KelompokPenugasan::where('kode', 'SPMF-KETUA')->firstOrFail();
        $kjfdAnak = KelompokPenugasan::where('kategori', 'kjfd')->where('nama', 'Anak')->firstOrFail();

        $storeRes = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted'     => '1',
            'penugasan_submitted'         => '1',
            'riwayat_pangkat_submitted'   => '1',
            'riwayat_jabatan_submitted'   => '1',
            'riwayat_pendidikan_submitted'=> '1',
            'riwayat_diklat_submitted'    => '1',
            'riwayat_penghargaan_submitted'=> '1',
            'riwayat_organisasi_submitted'=> '1',
            'riwayat_publikasi_submitted' => '1',
            'tugas_belajar_submitted'     => '1',
            'profil_kategori'             => 'dosen',
            'sub_status'                  => 'PNS',
            'nip'                         => '197805152005011002',
            'nik'                         => '1471011505780002',
            'nidn_nuptk'                  => '0015057802',
            'nama'                        => 'Ns. Arif Audit Lengkap',
            'gelar_depan'                 => 'Dr.',
            'gelar_belakang'              => 'M.Kep.',
            'tempat_lahir'                => 'Pekanbaru',
            'tanggal_lahir'               => '1978-05-15',
            'jenis_kelamin'               => 'L',
            'agama'                       => 'Islam',
            'karpeg_karis_karsu'          => 'N.556677',
            'email'                       => 'arif.audit@unri.ac.id',
            'no_hp'                       => '081234560000',
            'status_pernikahan'           => 'Menikah',
            'nama_pasangan'               => 'Sari Audit',
            'jumlah_anak'                 => 2,
            'unit_kerja_id'               => $this->unitDosen->id,
            'jabatan_id'                  => $this->jabLektor->id,
            'golongan_id'                 => $this->golIVa->id,
            'atasan_id'                   => $this->atasan->id,
            'pejabat_penilai_id'          => $this->atasan->id,
            'atasan_cuti_id'              => $this->atasan->id,
            'jenis_jabatan'               => 'Fungsional',
            'angka_kredit'                => 420.5,
            'nomor_pak'                   => 'PAK/2025/001',
            'tanggal_pak'                 => '2025-01-10',
            'nomor_str'                   => 'STR-998877',
            'tanggal_kadaluarsa_str'      => '2030-05-15',
            'nomor_sip'                   => 'SIP-998877',
            'tanggal_kadaluarsa_sip'      => '2030-05-15',
            'tanggal_masuk'               => '2005-01-01',
            'tmt_sk_pertama'              => '2005-01-01',
            'nomor_sk_pertama'            => 'SK-CPNS-2005',
            'tmt_pangkat_terakhir'        => '2023-04-01',
            'nomor_sk_pangkat_terakhir'   => 'SK-KP-2023',
            'tmt_kgb_terakhir'            => '2025-01-01',
            'batas_usia_pensiun'          => 65,
            'status_pegawai'              => 'Aktif',
            'penugasan' => [
                $spmfKetua->id => ['kelompok_penugasan_id' => $spmfKetua->id, 'peran' => 'Ketua'],
                $kjfdAnak->id  => ['kelompok_penugasan_id' => $kjfdAnak->id, 'peran' => 'Anggota'],
            ],
            'riwayat_pendidikan' => [[
                'jenjang' => 'S3', 'institusi' => 'Universitas Indonesia', 'fakultas' => 'FIK', 'jurusan' => 'Ilmu Keperawatan', 'tahun_lulus' => 2020,
            ]],
            'riwayat_diklat' => [[
                'nama_diklat' => 'Diklat Pekerti Audit', 'penyelenggara' => 'UNRI', 'jenis_diklat' => 'Teknis', 'tanggal_mulai' => '2024-02-01', 'tanggal_selesai' => '2024-02-05', 'jumlah_jam' => 32, 'status' => 'Aktif',
            ]],
            'riwayat_skp' => [[
                'tahun' => (int) date('Y') - 1, 'predikat_kinerja' => 'Sangat Baik', 'pejabat_penilai' => 'Prof. Dr. Atasan Dekan',
            ]],
            'piagam_satyalancana' => [
                'nama_penghargaan' => 'Satyalancana Karya Satya 10 Tahun', 'nomor_sk' => 'KEPPRES-10/2016', 'tanggal_sk' => '2016-08-17', 'instansi_pemberi' => 'Presiden RI',
            ],
            'riwayat_penghargaan' => [[
                'nama_penghargaan' => 'Dosen Berprestasi Audit', 'jenis_penghargaan' => 'Akademik', 'instansi_pemberi' => 'UNRI', 'nomor_sk' => 'REK-2024', 'tanggal_terima' => '2024-08-17',
            ]],
            'riwayat_organisasi' => [[
                'nama_organisasi' => 'PPNI Audit', 'jabatan_organisasi' => 'Pengurus', 'tahun_mulai' => 2022, 'masih_aktif' => 1,
            ]],
            'riwayat_publikasi' => [[
                'judul_publikasi' => 'Riset Audit Keperawatan', 'jenis_publikasi' => 'Jurnal', 'indeksasi' => 'Scopus', 'nama_jurnal' => 'Ners Journal', 'tahun_terbit' => 2025,
            ]],
        ]);

        $storeRes->assertRedirect();
        $storeRes->assertSessionHasNoErrors();

        $pegawai = Pegawai::where('nip', '197805152005011002')->firstOrFail();

        // Verifikasi seluruh rute lintas-menu menampilkan/memuat data pegawai tanpa error
        $menuRoutes = [
            route('pegawai.show', $pegawai->id) => 'Ns. Arif Audit Lengkap',
            route('pegawai.edit', $pegawai->id) => 'Ns. Arif Audit Lengkap',
            route('kepegawaian.dosen.index')    => 'Ns. Arif Audit Lengkap',
            route('duk.index')                  => 'Ns. Arif Audit Lengkap',
            route('kp.index')                   => 'Ns. Arif Audit Lengkap',
            route('kgb.index')                  => 'Ns. Arif Audit Lengkap',
            route('satyalancana.index')         => 'Ns. Arif Audit Lengkap',
            route('riwayat-pangkat.index')      => 'SK-KP-2023',
            route('riwayat-jabatan.index')      => 'Ns. Arif Audit Lengkap',
            route('riwayat-pendidikan.index')   => 'Universitas Indonesia',
            route('riwayat-diklat.index')       => 'Diklat Pekerti Audit',
            route('riwayat-skp.index')          => 'Sangat Baik',
            route('riwayat-str-sip.index')      => 'STR-998877',
            route('riwayat-publikasi.index')    => 'Riset Audit Keperawatan',
            route('riwayat-penghargaan.index')  => 'Dosen Berprestasi Audit',
            route('riwayat-organisasi.index')   => 'PPNI Audit',
            route('anjab.peta-jabatan')         => 'Ns. Arif Audit Lengkap',
            route('dashboard')                  => 'Dashboard',
            route('manajemen-talenta.index')    => 'Talenta',
        ];

        foreach ($menuRoutes as $url => $expectedText) {
            $res = $this->actingAs($this->adminUser)->get($url);
            $res->assertOk();
            $res->assertSee($expectedText);
        }

        // PDF Profil & DRH BKN
        $this->actingAs($this->adminUser)->get(route('pegawai.download-pdf', $pegawai->id))->assertOk();
        $this->actingAs($this->adminUser)->get(route('pegawai.cetak-drh', $pegawai->id))->assertOk();
    }

    public function test_bug_1_deleting_last_row_in_multi_history_sections_actually_deletes_from_db(): void
    {
        $pegawai = Pegawai::create([
            'nip'            => '198404042012121004',
            'nama'           => 'Pegawai Test Hapus Baris',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitDosen->id,
        ]);

        RiwayatPendidikan::create(['pegawai_id' => $pegawai->id, 'jenjang' => 'S2', 'institusi' => 'UGM', 'tahun_lulus' => 2018]);
        RiwayatDiklat::create(['pegawai_id' => $pegawai->id, 'nama_diklat' => 'Diklat Hapus', 'tanggal_mulai' => '2023-01-01', 'tanggal_selesai' => '2023-01-02']);
        RiwayatPenghargaan::create(['pegawai_id' => $pegawai->id, 'nama_penghargaan' => 'Award Hapus', 'jenis_penghargaan' => 'Inovasi']);
        RiwayatOrganisasi::create(['pegawai_id' => $pegawai->id, 'nama_organisasi' => 'Org Hapus', 'masih_aktif' => true]);
        RiwayatPublikasi::create(['pegawai_id' => $pegawai->id, 'judul_publikasi' => 'Pub Hapus', 'jenis_publikasi' => 'Jurnal']);
        TugasBelajar::create([
            'pegawai_id' => $pegawai->id, 'jenis_pengembangan' => 'Izin Belajar', 'jenjang_studi' => 'S3',
            'perguruan_tinggi' => 'UNRI', 'program_studi' => 'Keperawatan', 'negara' => 'Indonesia',
            'sumber_pembiayaan' => 'Mandiri', 'nomor_sk' => 'SK-IB-1', 'tanggal_mulai' => '2024-01-01', 'tanggal_selesai' => '2026-01-01', 'status_studi' => 'Sedang Studi',
        ]);

        // 1. Update parsial TANPA *_submitted tidak boleh menghapus riwayat yang ada
        $partialRes = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            'nip'            => $pegawai->nip,
            'nama'           => 'Pegawai Test Hapus Baris',
            'profil_kategori'=> 'dosen',
            'sub_status'     => 'PNS',
        ]);
        $partialRes->assertRedirect();
        $this->assertSame(1, $pegawai->riwayatPendidikan()->count());
        $this->assertSame(1, $pegawai->riwayatDiklat()->count());
        $this->assertSame(1, $pegawai->riwayatPenghargaan()->count());
        $this->assertSame(1, $pegawai->riwayatOrganisasi()->count());
        $this->assertSame(1, $pegawai->riwayatPublikasi()->count());
        $this->assertSame(1, $pegawai->tugasBelajar()->count());

        // 2. Submit form Edit dengan *_submitted = 1 dan tanpa baris riwayat -> semua terhapus bersih
        $deleteRes = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted'       => '1',
            'riwayat_pendidikan_submitted'  => '1',
            'riwayat_diklat_submitted'      => '1',
            'riwayat_penghargaan_submitted' => '1',
            'riwayat_organisasi_submitted'  => '1',
            'riwayat_publikasi_submitted'   => '1',
            'tugas_belajar_submitted'       => '1',
            'profil_kategori'               => 'dosen',
            'sub_status'                    => 'PNS',
            'nip'                           => $pegawai->nip,
            'nama'                          => 'Pegawai Test Hapus Baris',
            'status_pegawai'                => 'Aktif',
        ]);
        $deleteRes->assertRedirect();
        $deleteRes->assertSessionHasNoErrors();

        $this->assertSame(0, $pegawai->riwayatPendidikan()->count());
        $this->assertSame(0, $pegawai->riwayatDiklat()->count());
        $this->assertSame(0, $pegawai->riwayatPenghargaan()->count());
        $this->assertSame(0, $pegawai->riwayatOrganisasi()->count());
        $this->assertSame(0, $pegawai->riwayatPublikasi()->count());
        $this->assertSame(0, $pegawai->tugasBelajar()->count());
    }

    public function test_bug_2_editing_pangkat_fields_in_section_5_is_not_overwritten_by_section_7_stale_row(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        Http::fake();

        $pegawai = Pegawai::create([
            'nip'                        => '198101012009011005',
            'nama'                       => 'Dosen Sync Pangkat',
            'jenis_pegawai'              => 'Dosen',
            'status_asn'                 => 'PNS',
            'status_pegawai'             => 'Aktif',
            'unit_kerja_id'              => $this->unitDosen->id,
            'golongan_id'                => $this->golIIId->id,
            'tmt_pangkat_terakhir'       => '2020-04-01',
            'nomor_sk_pangkat_terakhir'  => 'SK-KP-LAMA',
            'tanggal_sk_pangkat_terakhir'=> '2020-03-15',
        ]);

        $riwayat = RiwayatPangkat::create([
            'pegawai_id'  => $pegawai->id,
            'golongan_id' => $this->golIIId->id,
            'tmt'         => '2020-04-01',
            'nomor_sk'    => 'SK-KP-LAMA',
            'tanggal_sk'  => '2020-03-15',
            'status'      => 'aktif',
        ]);

        $newFile = UploadedFile::fake()->create('sk_pangkat_baru.pdf', 120, 'application/pdf');

        // Simulasikan Admin mengubah Bagian 4 & 5 sementara baris Bagian 7 masih mengirim nilai lama
        $res = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted'     => '1',
            'riwayat_pangkat_submitted'   => '1',
            'profil_kategori'             => 'dosen',
            'sub_status'                  => 'PNS',
            'nip'                         => $pegawai->nip,
            'nama'                        => $pegawai->nama,
            'status_pegawai'              => 'Aktif',
            'unit_kerja_id'               => $this->unitDosen->id,
            'golongan_id'                 => $this->golIVa->id,
            'tmt_pangkat_terakhir'        => '2024-04-01',
            'nomor_sk_pangkat_terakhir'   => 'SK-KP-BARU-2024',
            'tanggal_sk_pangkat_terakhir' => '2024-03-20',
            'file_sk_pangkat_terakhir'    => $newFile,
            'riwayat_pangkat'             => [[
                'id'          => $riwayat->id,
                'golongan_id' => $this->golIIId->id,
                'tmt'         => '2020-04-01',
                'nomor_sk'    => 'SK-KP-LAMA',
                'tanggal_sk'  => '2020-03-15',
                'status'      => 'aktif',
            ]],
        ]);
        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $pegawai->refresh();
        $riwayat->refresh();

        $this->assertSame($this->golIVa->id, (int) $pegawai->golongan_id);
        $this->assertSame('2024-04-01', $pegawai->tmt_pangkat_terakhir->format('Y-m-d'));
        $this->assertSame('SK-KP-BARU-2024', $pegawai->nomor_sk_pangkat_terakhir);
        $this->assertSame('2024-03-20', $pegawai->tanggal_sk_pangkat_terakhir->format('Y-m-d'));
        $this->assertSame('2028-04-01', $pegawai->kp_berikutnya->format('Y-m-d'));
        $this->assertNotEmpty($pegawai->file_sk_pangkat_terakhir);

        $this->assertSame($this->golIVa->id, (int) $riwayat->golongan_id);
        $this->assertSame('2024-04-01', $riwayat->tmt->format('Y-m-d'));
        $this->assertSame('SK-KP-BARU-2024', $riwayat->nomor_sk);
        $this->assertSame('2024-03-20', $riwayat->tanggal_sk->format('Y-m-d'));
        $this->assertSame($pegawai->file_sk_pangkat_terakhir, $riwayat->file_sk);
    }

    public function test_bug_3_executive_edit_without_riwayat_jabatan_does_not_overwrite_active_jabatan_sk_with_sk_cpns(): void
    {
        $jabDekan = Jabatan::firstOrCreate(['kode_jabatan' => 'EX-DEK'], ['nama_jabatan' => 'Dekan', 'unit_kerja_id' => $this->unitDosen->id, 'kelas_jabatan' => 15]);
        $execPegawai = Pegawai::create([
            'nip'              => '196505051990031001',
            'nama'             => 'Prof. Executive Pimpinan',
            'jenis_pegawai'    => 'Dosen',
            'status_asn'       => 'PNS',
            'status_pegawai'   => 'Aktif',
            'unit_kerja_id'    => $this->unitDosen->id,
            'jabatan_id'       => $jabDekan->id,
            'tmt_sk_pertama'   => '1990-03-01',
            'nomor_sk_pertama' => 'SK-CPNS-1990',
        ]);
        $execUser = User::factory()->create([
            'role_id'              => $this->pimpinanRole->id,
            'pegawai_id'           => $execPegawai->id,
            'must_change_password' => false,
        ]);

        $activeJabatan = RiwayatJabatan::create([
            'pegawai_id'    => $execPegawai->id,
            'jabatan_id'    => $jabDekan->id,
            'unit_kerja_id' => $this->unitDosen->id,
            'tmt_jabatan'   => '2024-01-01',
            'nomor_sk'      => 'SK-JAB-2024',
            'tanggal_sk'    => '2023-12-20',
            'status'        => 'aktif',
        ]);

        // Pimpinan Eksekutif mengedit profil dirinya sendiri (non-admin -> _jabatan_readonly, tanpa riwayat_jabatan)
        $res = $this->actingAs($execUser)->put(route('pegawai.update', $execPegawai->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => $execPegawai->nip,
            'nama'                    => $execPegawai->nama,
            'unit_kerja_id'           => $this->unitTendik->id,
            'tmt_sk_pertama'          => '1990-03-01',
            'nomor_sk_pertama'        => 'SK-CPNS-1990',
            'tanggal_sk_pertama'      => '1990-02-15',
            'status_pegawai'          => 'Aktif',
        ]);
        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $activeJabatan->refresh();
        $this->assertSame($this->unitTendik->id, (int) $activeJabatan->unit_kerja_id);
        $this->assertSame('2024-01-01', $activeJabatan->tmt_jabatan->format('Y-m-d'));
        $this->assertSame('SK-JAB-2024', $activeJabatan->nomor_sk);
        $this->assertSame('2023-12-20', $activeJabatan->tanggal_sk->format('Y-m-d'));
    }

    public function test_bug_4_standalone_riwayat_extra_columns_are_preserved_when_editing_via_pegawai_form(): void
    {
        $pegawai = Pegawai::create([
            'nip'            => '198609092014041007',
            'nama'           => 'Dosen Standalone Preservation',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitDosen->id,
        ]);

        $diklat = RiwayatDiklat::create([
            'pegawai_id' => $pegawai->id, 'nama_diklat' => 'Diklat Preserved', 'penyelenggara' => 'LAN',
            'jenis_diklat' => 'Kepemimpinan', 'nomor_sertifikat' => 'SERT-999', 'tanggal_mulai' => '2024-01-01',
            'tanggal_selesai' => '2024-01-10', 'jumlah_jam' => 40, 'status' => 'Aktif', 'keterangan' => 'Cat Diklat Standalone',
        ]);
        $penghargaan = RiwayatPenghargaan::create([
            'pegawai_id' => $pegawai->id, 'nama_penghargaan' => 'Award Preserved', 'jenis_penghargaan' => 'Nasional',
            'instansi_pemberi' => 'Kemdikbud', 'nomor_sk' => 'SK-1', 'tanggal_terima' => '2024-05-01', 'keterangan' => 'Cat Award Standalone',
        ]);
        $organisasi = RiwayatOrganisasi::create([
            'pegawai_id' => $pegawai->id, 'nama_organisasi' => 'Org Preserved', 'jabatan_organisasi' => 'Ketua',
            'tahun_mulai' => 2021, 'masih_aktif' => true, 'keterangan' => 'Cat Org Standalone',
        ]);
        $publikasi = RiwayatPublikasi::create([
            'pegawai_id' => $pegawai->id, 'judul_publikasi' => 'Pub Preserved', 'jenis_publikasi' => 'Jurnal',
            'indeksasi' => 'Scopus', 'nama_jurnal' => 'Jurnal Keperawatan', 'penerbit' => 'Penerbit Khusus Standalone',
            'tahun_terbit' => 2025, 'volume_nomor' => 'Vol. 12 No. 3', 'url_doi' => 'https://doi.org/10.1/x', 'keterangan' => 'Cat Pub Standalone',
        ]);
        $tubel = TugasBelajar::create([
            'pegawai_id' => $pegawai->id, 'jenis_pengembangan' => 'Izin Belajar', 'jenjang_studi' => 'S3',
            'perguruan_tinggi' => 'UI', 'program_studi' => 'Keperawatan', 'negara' => 'Indonesia',
            'sumber_pembiayaan' => 'BPI', 'nomor_sk' => 'SK-IB-2', 'tanggal_mulai' => '2024-01-01', 'tanggal_selesai' => '2027-01-01',
            'semester_berjalan' => 2, 'status_studi' => 'Sedang Studi', 'keterangan' => 'Cat Tubel Standalone',
        ]);

        // Submit seperti payload form pegawai.edit (tidak memiliki kolom nomor_sertifikat, volume_nomor, penerbit terpisah, dan keterangan)
        $res = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted'       => '1',
            'riwayat_diklat_submitted'      => '1',
            'riwayat_penghargaan_submitted' => '1',
            'riwayat_organisasi_submitted'  => '1',
            'riwayat_publikasi_submitted'   => '1',
            'tugas_belajar_submitted'       => '1',
            'profil_kategori'               => 'dosen',
            'sub_status'                    => 'PNS',
            'nip'                           => $pegawai->nip,
            'nama'                          => $pegawai->nama,
            'status_pegawai'                => 'Aktif',
            'riwayat_diklat' => [[
                'id' => $diklat->id, 'nama_diklat' => 'Diklat Preserved', 'penyelenggara' => 'LAN',
                'jenis_diklat' => 'Kepemimpinan', 'tanggal_mulai' => '2024-01-01', 'tanggal_selesai' => '2024-01-10',
                'jumlah_jam' => 40, 'status' => 'Aktif',
            ]],
            'riwayat_penghargaan' => [[
                'id' => $penghargaan->id, 'nama_penghargaan' => 'Award Preserved', 'jenis_penghargaan' => 'Nasional',
                'instansi_pemberi' => 'Kemdikbud', 'nomor_sk' => 'SK-1', 'tanggal_terima' => '2024-05-01',
            ]],
            'riwayat_organisasi' => [[
                'id' => $organisasi->id, 'nama_organisasi' => 'Org Preserved', 'jabatan_organisasi' => 'Ketua',
                'tahun_mulai' => 2021, 'masih_aktif' => 1,
            ]],
            'riwayat_publikasi' => [[
                'id' => $publikasi->id, 'judul_publikasi' => 'Pub Preserved', 'jenis_publikasi' => 'Jurnal',
                'indeksasi' => 'Scopus', 'nama_jurnal' => 'Jurnal Keperawatan', 'tahun_terbit' => 2025, 'url_doi' => 'https://doi.org/10.1/x',
            ]],
            'tugas_belajar' => [[
                'id' => $tubel->id, 'jenis_pengembangan' => 'Izin Belajar', 'jenjang_studi' => 'S3',
                'perguruan_tinggi' => 'UI', 'program_studi' => 'Keperawatan', 'negara' => 'Indonesia',
                'sumber_pembiayaan' => 'BPI', 'nomor_sk' => 'SK-IB-2', 'tanggal_mulai' => '2024-01-01', 'tanggal_selesai' => '2027-01-01',
                'semester_berjalan' => 2, 'status_studi' => 'Sedang Studi',
            ]],
        ]);
        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $this->assertSame('SERT-999', $diklat->fresh()->nomor_sertifikat);
        $this->assertSame('Cat Diklat Standalone', $diklat->fresh()->keterangan);
        $this->assertSame('Cat Award Standalone', $penghargaan->fresh()->keterangan);
        $this->assertSame('Cat Org Standalone', $organisasi->fresh()->keterangan);
        $this->assertSame('Penerbit Khusus Standalone', $publikasi->fresh()->penerbit);
        $this->assertSame('Vol. 12 No. 3', $publikasi->fresh()->volume_nomor);
        $this->assertSame('Cat Pub Standalone', $publikasi->fresh()->keterangan);
        $this->assertSame('Cat Tubel Standalone', $tubel->fresh()->keterangan);
    }

    public function test_bug_5_and_6_tubel_lulus_restores_aktif_status_and_str_seumur_hidup_can_accept_expiry_date(): void
    {
        $pegawai = Pegawai::create([
            'nip'            => '198711112015041008',
            'nama'           => 'Dosen Tubel Lulus & STR',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'status_pegawai' => Pegawai::STATUS_TUGAS_BELAJAR,
            'unit_kerja_id'  => $this->unitDosen->id,
            'nomor_str'      => 'STR-LAMA',
        ]);

        $tubel = TugasBelajar::create([
            'pegawai_id' => $pegawai->id, 'jenis_pengembangan' => 'Tugas Belajar', 'jenjang_studi' => 'S3',
            'perguruan_tinggi' => 'UNPAD', 'program_studi' => 'Keperawatan', 'negara' => 'Indonesia',
            'sumber_pembiayaan' => 'BPI', 'nomor_sk' => 'SK-TB-1', 'tanggal_mulai' => '2022-09-01', 'tanggal_selesai' => '2026-09-01',
            'semester_berjalan' => 8, 'status_studi' => 'Sedang Studi',
        ]);

        $str = RiwayatStrSip::create([
            'pegawai_id'        => $pegawai->id,
            'jenis_dokumen'     => 'STR',
            'nomor_registrasi'  => 'STR-LAMA',
            'nama_dokumen'      => 'Surat Tanda Registrasi (STR)',
            'instansi_pemberi'  => 'KTKI',
            'tanggal_terbit'    => '2020-01-01',
            'tanggal_berakhir'  => null,
            'is_seumur_hidup'   => true,
            'status'            => 'aktif',
        ]);

        $res = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'tugas_belajar_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => $pegawai->nip,
            'nama'                    => $pegawai->nama,
            'status_pegawai'          => Pegawai::STATUS_TUGAS_BELAJAR,
            'nomor_str'               => 'STR-BARU-2030',
            'tanggal_kadaluarsa_str'  => '2030-05-01',
            'tugas_belajar' => [[
                'id' => $tubel->id, 'jenis_pengembangan' => 'Tugas Belajar', 'jenjang_studi' => 'S3',
                'perguruan_tinggi' => 'UNPAD', 'program_studi' => 'Keperawatan', 'negara' => 'Indonesia',
                'sumber_pembiayaan' => 'BPI', 'nomor_sk' => 'SK-TB-1', 'tanggal_mulai' => '2022-09-01', 'tanggal_selesai' => '2026-09-01',
                'semester_berjalan' => 8, 'status_studi' => 'Lulus',
            ]],
        ]);
        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $pegawai->refresh();
        $str->refresh();

        $this->assertSame(Pegawai::STATUS_AKTIF, $pegawai->status_pegawai);
        $this->assertFalse((bool) $str->is_seumur_hidup);
        $this->assertSame('2030-05-01', $pegawai->tanggal_kadaluarsa_str->format('Y-m-d'));
    }

    public function test_bug_7_update_and_delete_invalidate_all_cross_menu_caches(): void
    {
        $pegawai = Pegawai::create([
            'nip'            => '198912122019031009',
            'nama'           => 'Pegawai Cache Invalidasi',
            'jenis_pegawai'  => 'Tendik',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitTendik->id,
            'atasan_id'      => $this->atasan->id,
        ]);

        $talentKey = 'talent_summary_' . date('Y');
        $bawahanKey = 'bawahan_ids_pegawai_' . $this->atasan->id;

        Cache::put(PegawaiCompletenessService::CACHE_KEY, ['stale' => true], 600);
        Cache::put($talentKey, ['stale' => true], 600);
        Cache::put('dashboard_statistics', ['stale' => true], 600);
        Cache::put($bawahanKey, [$pegawai->id], 600);

        $updateRes = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PNS',
            'nip'                     => $pegawai->nip,
            'nama'                    => 'Pegawai Cache Updated',
            'status_pegawai'          => 'Aktif',
            'atasan_id'               => null,
        ]);
        $updateRes->assertRedirect();

        $this->assertFalse(Cache::has(PegawaiCompletenessService::CACHE_KEY));
        $this->assertFalse(Cache::has($talentKey));
        $this->assertFalse(Cache::has('dashboard_statistics'));
        $this->assertFalse(Cache::has($bawahanKey));

        // Ulangi untuk DELETE pegawai
        Cache::put(PegawaiCompletenessService::CACHE_KEY, ['stale' => true], 600);
        Cache::put($talentKey, ['stale' => true], 600);
        Cache::put('dashboard_statistics', ['stale' => true], 600);

        $delRes = $this->actingAs($this->adminUser)->delete(route('pegawai.destroy', $pegawai->id));
        $delRes->assertRedirect();

        $this->assertFalse(Cache::has(PegawaiCompletenessService::CACHE_KEY));
        $this->assertFalse(Cache::has($talentKey));
        $this->assertFalse(Cache::has('dashboard_statistics'));
    }

    public function test_tendik_opt_in_riwayat_publikasi_is_saved_and_preserved_on_create_and_edit(): void
    {
        $golPppkIX = Golongan::where('kategori', 'PPPK')->where('nama_golongan', 'IX')->firstOrFail();

        // 1. Create Tendik PNS dengan riwayat_publikasi opt-in
        $resPns = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted'     => '1',
            'riwayat_publikasi_submitted' => '1',
            'profil_kategori'             => 'tendik',
            'sub_status'                  => 'PNS',
            'nip'                         => '199001012019031011',
            'nama'                        => 'Tendik PNS Publikasi',
            'unit_kerja_id'               => $this->unitTendik->id,
            'golongan_id'                 => $this->golIIId->id,
            'status_pegawai'              => 'Aktif',
            'riwayat_publikasi'           => [[
                'judul_publikasi' => 'Panduan Lab Keperawatan',
                'jenis_publikasi' => 'Buku',
                'indeksasi'       => 'Nasional Terakreditasi',
                'nama_jurnal'     => 'UNRI Press',
                'tahun_terbit'    => 2025,
            ]],
        ]);
        $resPns->assertRedirect();
        $resPns->assertSessionHasNoErrors();

        $tendikPns = Pegawai::where('nip', '199001012019031011')->firstOrFail();
        $this->assertSame(1, $tendikPns->riwayatPublikasi()->count());
        $pubId = $tendikPns->riwayatPublikasi()->firstOrFail()->id;

        // 2. Edit Tendik PNS harus tetap mempertahankan publikasi
        $resPnsEdit = $this->actingAs($this->adminUser)->put(route('pegawai.update', $tendikPns->id), [
            '_profile_form_submitted'     => '1',
            'riwayat_publikasi_submitted' => '1',
            'profil_kategori'             => 'tendik',
            'sub_status'                  => 'PNS',
            'nip'                         => $tendikPns->nip,
            'nama'                        => 'Tendik PNS Publikasi Updated',
            'unit_kerja_id'               => $this->unitTendik->id,
            'golongan_id'                 => $this->golIIId->id,
            'status_pegawai'              => 'Aktif',
            'riwayat_publikasi'           => [[
                'id'              => $pubId,
                'judul_publikasi' => 'Panduan Lab Keperawatan Edisi 2',
                'jenis_publikasi' => 'Buku',
                'indeksasi'       => 'Nasional Terakreditasi',
                'nama_jurnal'     => 'UNRI Press',
                'tahun_terbit'    => 2026,
            ]],
        ]);
        $resPnsEdit->assertRedirect();
        $resPnsEdit->assertSessionHasNoErrors();
        $this->assertSame('Panduan Lab Keperawatan Edisi 2', $tendikPns->riwayatPublikasi()->firstOrFail()->judul_publikasi);

        // 3. Create Tendik PPPK dengan riwayat_publikasi opt-in
        $resPppk = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted'     => '1',
            'riwayat_publikasi_submitted' => '1',
            'profil_kategori'             => 'tendik',
            'sub_status'                  => 'PPPK',
            'nip'                         => '199102022024211012',
            'nama'                        => 'Tendik PPPK Publikasi',
            'unit_kerja_id'               => $this->unitTendik->id,
            'golongan_id'                 => $golPppkIX->id,
            'status_pegawai'              => 'Aktif',
            'riwayat_publikasi'           => [[
                'judul_publikasi' => 'Inovasi Arsip Digital',
                'jenis_publikasi' => 'HKI',
                'tahun_terbit'    => 2025,
            ]],
        ]);
        $resPppk->assertRedirect();
        $resPppk->assertSessionHasNoErrors();

        $tendikPppk = Pegawai::where('nip', '199102022024211012')->firstOrFail();
        $this->assertSame(1, $tendikPppk->riwayatPublikasi()->count());
        $this->assertSame('Inovasi Arsip Digital', $tendikPppk->riwayatPublikasi()->firstOrFail()->judul_publikasi);

        // 4. Non-ASN dengan riwayat_publikasi_submitted=1 tidak boleh menghapus riwayat publikasi yang sudah ada
        RiwayatPublikasi::create([
            'pegawai_id'      => $tendikPns->id,
            'judul_publikasi' => 'Arsip Tetap Aman',
            'jenis_publikasi' => 'Jurnal',
            'tahun_terbit'    => 2024,
        ]);
        $resPhl = $this->actingAs($this->adminUser)->put(route('pegawai.update', $tendikPns->id), [
            '_profile_form_submitted'     => '1',
            'riwayat_publikasi_submitted' => '1',
            'profil_kategori'             => 'non_asn',
            'sub_status'                  => 'PHL',
            'nip'                         => 'PHL-FKP-777',
            'nama'                        => 'Eks Tendik Ke PHL',
            'status_pegawai'              => 'Aktif',
        ]);
        $resPhl->assertRedirect();
        $resPhl->assertSessionHasNoErrors();
        $this->assertSame(2, $tendikPns->riwayatPublikasi()->count());
    }

    public function test_manual_status_tugas_belajar_is_preserved_without_tubel_table_rows(): void
    {
        // 1. Create ASN dengan status_pegawai = Tugas Belajar tanpa baris tabel tubel
        $resCreate = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'tugas_belajar_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => '198505052010011055',
            'nama'                    => 'Dosen Manual Tubel',
            'unit_kerja_id'           => $this->unitDosen->id,
            'status_pegawai'          => Pegawai::STATUS_TUGAS_BELAJAR,
        ]);
        $resCreate->assertRedirect();
        $resCreate->assertSessionHasNoErrors();

        $pegawai = Pegawai::where('nip', '198505052010011055')->firstOrFail();
        $this->assertSame(Pegawai::STATUS_TUGAS_BELAJAR, $pegawai->status_pegawai);

        // 2. Edit ulang tanpa mengisi baris tabel tubel -> status tetap Tugas Belajar
        $resEdit = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'tugas_belajar_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => $pegawai->nip,
            'nama'                    => 'Dosen Manual Tubel Updated',
            'unit_kerja_id'           => $this->unitDosen->id,
            'status_pegawai'          => Pegawai::STATUS_TUGAS_BELAJAR,
        ]);
        $resEdit->assertRedirect();
        $resEdit->assertSessionHasNoErrors();

        $this->assertSame(Pegawai::STATUS_TUGAS_BELAJAR, $pegawai->fresh()->status_pegawai);
    }

    public function test_non_asn_promoted_to_asn_automatically_creates_login_account(): void
    {
        $golPppkIX = Golongan::where('kategori', 'PPPK')->where('nama_golongan', 'IX')->firstOrFail();

        // 1. Buat PHL tanpa akun user
        $resCreate = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'non_asn',
            'sub_status'              => 'PHL',
            'nip'                     => 'PHL-FKP-888',
            'nama'                    => 'Pegawai Promosi PPPK',
            'unit_kerja_id'           => $this->unitTendik->id,
            'status_pegawai'          => 'Aktif',
        ]);
        $resCreate->assertRedirect();
        $resCreate->assertSessionHasNoErrors();

        $pegawai = Pegawai::where('nip', 'PHL-FKP-888')->firstOrFail();
        $this->assertDatabaseMissing('users', ['pegawai_id' => $pegawai->id]);

        // 2. Edit & promosikan menjadi Tendik PPPK tanpa mencentang create_user_account -> akun login otomatis terbuat
        $resPromote = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PPPK',
            'nip'                     => '199303032025211088',
            'nama'                    => 'Pegawai Promosi PPPK',
            'unit_kerja_id'           => $this->unitTendik->id,
            'golongan_id'             => $golPppkIX->id,
            'status_pegawai'          => 'Aktif',
        ]);
        $resPromote->assertRedirect();
        $resPromote->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'pegawai_id' => $pegawai->id,
            'email'      => '199303032025211088@staff.unri.ac.id',
        ]);
    }

    public function test_editing_bup_or_tanggal_lahir_recalculates_tanggal_pensiun_while_respecting_manual_override(): void
    {
        $pegawai = Pegawai::create([
            'nip'                => '196508101995031001',
            'nama'               => 'Dosen Uji BUP',
            'jenis_pegawai'      => 'Dosen',
            'status_asn'         => 'PNS',
            'status_pegawai'     => 'Aktif',
            'unit_kerja_id'      => $this->unitDosen->id,
            'tanggal_lahir'      => '1965-08-10',
            'batas_usia_pensiun' => 60,
            'tanggal_pensiun'    => '2025-08-10',
        ]);

        // 1. Ubah BUP 60 -> 65 sementara form tetap mengirim tanggal_pensiun lama -> otomatis hitung ulang ke 2030-08-10
        $resBup = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => $pegawai->nip,
            'nama'                    => $pegawai->nama,
            'tanggal_lahir'           => '1965-08-10',
            'batas_usia_pensiun'      => 65,
            'tanggal_pensiun'         => '2025-08-10',
            'status_pegawai'          => 'Aktif',
        ]);
        $resBup->assertRedirect();
        $resBup->assertSessionHasNoErrors();
        $this->assertSame('2030-08-10', $pegawai->fresh()->tanggal_pensiun->format('Y-m-d'));

        // 2. Ubah BUP 65 -> 70 disertai manual override tanggal_pensiun baru -> override manual dihormati
        $resManual = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => $pegawai->nip,
            'nama'                    => $pegawai->nama,
            'tanggal_lahir'           => '1965-08-10',
            'batas_usia_pensiun'      => 70,
            'tanggal_pensiun'         => '2035-09-01',
            'status_pegawai'          => 'Aktif',
        ]);
        $resManual->assertRedirect();
        $resManual->assertSessionHasNoErrors();
        $this->assertSame('2035-09-01', $pegawai->fresh()->tanggal_pensiun->format('Y-m-d'));
    }

    public function test_clearing_piagam_satyalancana_deletes_record_and_clears_column(): void
    {
        $pegawai = Pegawai::create([
            'nip'                   => '197901012005011079',
            'nama'                  => 'Dosen Clear Satya',
            'jenis_pegawai'         => 'Dosen',
            'status_asn'            => 'PNS',
            'status_pegawai'        => 'Aktif',
            'unit_kerja_id'         => $this->unitDosen->id,
            'satyalancana_terakhir' => 'Satyalancana Karya Satya 10 Tahun',
        ]);

        $piagam = RiwayatPenghargaan::create([
            'pegawai_id'        => $pegawai->id,
            'nama_penghargaan'  => 'Satyalancana Karya Satya 10 Tahun',
            'jenis_penghargaan' => 'Satyalancana',
            'instansi_pemberi'  => 'Presiden Republik Indonesia',
            'nomor_sk'          => 'KEPPRES-10/2016',
        ]);

        $res = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => $pegawai->nip,
            'nama'                    => $pegawai->nama,
            'status_pegawai'          => 'Aktif',
            'piagam_satyalancana'     => [
                'id'               => $piagam->id,
                'nama_penghargaan' => '',
                'nomor_sk'         => '',
                'instansi_pemberi' => 'Presiden Republik Indonesia',
            ],
        ]);
        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('riwayat_penghargaan', ['id' => $piagam->id]);
        $this->assertNull($pegawai->fresh()->satyalancana_terakhir);
    }

    public function test_create_pegawai_invalidates_cross_menu_caches_and_excludes_non_asn_from_retirement_radar(): void
    {
        Http::fake();

        $talentKey = 'talent_summary_' . date('Y');
        $bawahanKey = 'bawahan_ids_pegawai_' . $this->atasan->id;

        Cache::put(PegawaiCompletenessService::CACHE_KEY, ['stale' => true], 600);
        Cache::put('dashboard_akademik_stats', ['stale' => true], 600);
        Cache::put('dashboard_nominasi_satya_count', 999, 600);
        Cache::put('dashboard_penugasan_summary', 999, 600);
        Cache::put($talentKey, ['stale' => true], 600);
        Cache::put($bawahanKey, [999], 600);

        $resCreate = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => '198202022008011022',
            'nama'                    => 'Dosen Cache Create',
            'unit_kerja_id'           => $this->unitDosen->id,
            'atasan_id'               => $this->atasan->id,
            'status_pegawai'          => 'Aktif',
        ]);
        $resCreate->assertRedirect();
        $resCreate->assertSessionHasNoErrors();

        $this->assertFalse(Cache::has(PegawaiCompletenessService::CACHE_KEY));
        $this->assertFalse(Cache::has('dashboard_akademik_stats'));
        $this->assertFalse(Cache::has('dashboard_nominasi_satya_count'));
        $this->assertFalse(Cache::has('dashboard_penugasan_summary'));
        $this->assertFalse(Cache::has($talentKey));
        $this->assertFalse(Cache::has($bawahanKey));

        // Pastikan pegawai Non-ASN berusia >= 58 tahun tidak masuk proyeksi pensiun BUP
        $phlSenior = Pegawai::create([
            'nip'            => 'PHL-FKP-SEN',
            'nama'           => 'PHL Senior Uji BUP',
            'jenis_pegawai'  => 'PHL',
            'status_asn'     => 'Non-ASN',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitTendik->id,
            'tanggal_lahir'  => now()->subYears(57)->toDateString(),
        ]);

        $radar = app(\App\Services\ExecutiveAnalyticsService::class)->getRetirementProjections();
        $allRadarIds = collect($radar['details'])->flatten(1)->pluck('id')->all();
        $this->assertNotContains($phlSenior->id, $allRadarIds);
    }
}
