<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Golongan;
use App\Models\Logbook;
use App\Models\Pegawai;
use App\Models\RiwayatDiklat;
use App\Models\RiwayatPendidikan;
use App\Models\RiwayatSkp;
use App\Models\Role;
use App\Models\TalentMapping;
use App\Models\User;
use App\Services\TalentScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TalentScoringGuardrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_below_min_records_falls_back_to_100_percent_skp_and_activates_at_5_records(): void
    {
        $role = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);
        $pegawai = Pegawai::create([
            'nip'            => '199001012020011001',
            'nama'           => 'Pegawai Uji Guardrail',
            'jenis_pegawai'  => 'PNS',
            'status_pegawai' => 'Aktif',
        ]);
        $user = User::factory()->create([
            'role_id'              => $role->id,
            'pegawai_id'           => $pegawai->id,
            'must_change_password' => false,
        ]);

        $year = 2026;
        RiwayatSkp::create([
            'pegawai_id'       => $pegawai->id,
            'tahun'            => $year - 1,
            'predikat_kinerja' => 'Baik',
            'nilai_skp'        => 85.00,
        ]);

        // 1. Tambah 1 rekaman absen terlambat (< 5) -> HARUS diabaikan (null) & skor tetap 85.00
        Attendance::create([
            'user_id'            => $user->id,
            'attendance_date'    => '2026-01-05',
            'check_in_time'      => '09:00:00',
            'check_in_latitude'  => 0.4785,
            'check_in_longitude' => 101.3806,
            'check_in_photo_path' => 'attendances/dummy.jpg',
            'status'             => 'late',
        ]);

        $svc = app(TalentScoringService::class);
        $mappingLow = $svc->calculatePegawaiTalent($pegawai->fresh(), $year);
        $this->assertNull($mappingLow->skor_disiplin_kehadiran);
        $this->assertNull($mappingLow->skor_aktivitas_logbook);
        $this->assertEquals(85.00, (float) $mappingLow->sumbu_kinerja_nilai);

        // Pastikan halaman /talenta-saya menampilkan keterangan transparan logbook.unri.ac.id
        $this->actingAs($user)
            ->get(route('manajemen-talenta.my-talent', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('logbook.unri.ac.id')
            ->assertSee('Bobot dialihkan 100% ke SKP');

        // 2. Tambah hingga 5 rekaman presensi & 5 logbook -> HARUS otomatis aktif bobot 80/10/10
        for ($d = 6; $d <= 9; $d++) {
            Attendance::create([
                'user_id'            => $user->id,
                'attendance_date'    => sprintf('2026-01-%02d', $d),
                'check_in_time'      => '07:45:00',
                'check_in_latitude'  => 0.4785,
                'check_in_longitude' => 101.3806,
                'check_in_photo_path' => 'attendances/dummy.jpg',
                'status'             => 'present',
            ]);
        }
        for ($d = 5; $d <= 9; $d++) {
            Logbook::create([
                'pegawai_id'        => $pegawai->id,
                'user_id'           => $user->id,
                'tanggal'           => sprintf('2026-01-%02d', $d),
                'jam_mulai'         => '08:00:00',
                'jam_selesai'       => '10:00:00',
                'durasi_menit'      => 120,
                'kategori_kegiatan'  => 'Tugas Pokok',
                'aktivitas'          => 'Aktivitas ' . $d,
                'deskripsi_kegiatan' => 'Deskripsi aktivitas rutin hari ke-' . $d,
                'status'             => Logbook::STATUS_DISETUJUI,
            ]);
        }

        // 4 hadir tepat waktu dari 5 = 80.00%; 5 disetujui dari 5 = 100.00%
        // Skor = (85 * 0.80) + (80 * 0.10) + (100 * 0.10) = 68 + 8 + 10 = 86.00
        $mappingFull = $svc->calculatePegawaiTalent($pegawai->fresh(), $year);
        $this->assertEquals(80.00, (float) $mappingFull->skor_disiplin_kehadiran);
        $this->assertEquals(100.00, (float) $mappingFull->skor_aktivitas_logbook);
        $this->assertEquals(86.00, (float) $mappingFull->sumbu_kinerja_nilai);
    }

    public function test_golongan_nama_golongan_bonus_is_applied_correctly(): void
    {
        $svc = app(TalentScoringService::class);
        $year = 2026;

        $golonganBonusMap = [
            ['IV/a', 'Pembina', 85.00],
            ['III/d', 'Penata Tingkat I', 80.00],
            ['II/b', 'Pengatur Muda Tingkat I', 75.00],
        ];

        foreach ($golonganBonusMap as $idx => [$namaGol, $namaPangkat, $expectedRekamJejak]) {
            $gol = Golongan::create([
                'nama_golongan' => $namaGol,
                'nama_pangkat'  => $namaPangkat,
            ]);
            $pegawai = Pegawai::create([
                'nip'            => '19990101' . now()->year . '01100' . $idx,
                'nama'           => 'Pegawai Gol ' . $namaGol,
                'jenis_pegawai'  => 'PNS',
                'status_pegawai' => 'Aktif',
                'golongan_id'    => $gol->id,
                'mkg_tahun'      => 0,
            ]);

            $mapping = $svc->calculatePegawaiTalent($pegawai->fresh(), $year);
            $this->assertEquals($expectedRekamJejak, (float) $mapping->skor_rekam_jejak);
        }
    }

    public function test_masa_kerja_fallback_uses_tmt_sk_pertama_and_nip18(): void
    {
        $svc = app(TalentScoringService::class);
        $year = 2026;
        $tmt16TahunLalu = now()->subYears(16)->toDateString();
        $tahunAngkatNip = (now()->year - 16) . '03';

        $pegTmt = Pegawai::create([
            'nip'            => '19950101' . now()->year . '011011',
            'nama'           => 'Pegawai Fallback TMT',
            'jenis_pegawai'  => 'PNS',
            'status_pegawai' => 'Aktif',
            'mkg_tahun'      => 0,
            'tmt_sk_pertama' => $tmt16TahunLalu,
        ]);

        $pegNip = Pegawai::create([
            'nip'            => '19800101' . $tahunAngkatNip . '1002',
            'nama'           => 'Pegawai Fallback NIP18',
            'jenis_pegawai'  => 'PNS',
            'status_pegawai' => 'Aktif',
            'mkg_tahun'      => 0,
            'tmt_sk_pertama' => null,
        ]);

        $mapTmt = $svc->calculatePegawaiTalent($pegTmt->fresh(), $year);
        $mapNip = $svc->calculatePegawaiTalent($pegNip->fresh(), $year);

        // Base 70 + masa kerja >= 15 tahun (+10) = 80.00
        $this->assertEquals(80.00, (float) $mapTmt->skor_rekam_jejak);
        $this->assertEquals(80.00, (float) $mapNip->skor_rekam_jejak);
    }

    public function test_pendidikan_smu_phd_and_riwayat_pendidikan_are_scored_accurately(): void
    {
        $svc = app(TalentScoringService::class);
        $year = 2026;

        $pegSmu = Pegawai::create([
            'nip'                 => '199201012020011021',
            'nama'                => 'Pegawai Lulusan SMU',
            'jenis_pegawai'       => 'PNS',
            'status_pegawai'      => 'Aktif',
            'pendidikan_terakhir' => 'SMU',
        ]);

        $pegPhd = Pegawai::create([
            'nip'                 => '198201012010011022',
            'nama'                => 'Dosen Gelar Ph.D',
            'jenis_pegawai'       => 'PNS',
            'status_pegawai'      => 'Aktif',
            'pendidikan_terakhir' => 'Ph.D',
        ]);

        $pegRiwayat = Pegawai::create([
            'nip'                 => '198401012010011023',
            'nama'                => 'Dosen Riwayat S3',
            'jenis_pegawai'       => 'PNS',
            'status_pegawai'      => 'Aktif',
            'pendidikan_terakhir' => 'S2',
        ]);
        RiwayatPendidikan::create([
            'pegawai_id'  => $pegRiwayat->id,
            'jenjang'     => 'S3',
            'institusi'   => 'Universitas Indonesia',
            'tahun_lulus' => 2024,
        ]);

        $this->assertEquals(40.00, (float) $svc->calculatePegawaiTalent($pegSmu->fresh(), $year)->skor_kualifikasi_pendidikan);
        $this->assertEquals(100.00, (float) $svc->calculatePegawaiTalent($pegPhd->fresh(), $year)->skor_kualifikasi_pendidikan);
        $this->assertEquals(100.00, (float) $svc->calculatePegawaiTalent($pegRiwayat->fresh(), $year)->skor_kualifikasi_pendidikan);
    }

    public function test_opsi_a_strict_20_jp_diklat_scoring_and_promotion_to_box_6(): void
    {
        $svc = app(TalentScoringService::class);
        $year = 2026;

        $golIv = Golongan::create([
            'nama_golongan' => 'IV/a',
            'nama_pangkat'  => 'Pembina',
        ]);
        $tahunAngkat16Lalu = (now()->year - 16) . '01';
        $pegawai = Pegawai::create([
            'nip'                 => '19780101' . $tahunAngkat16Lalu . '1009',
            'nama'                => 'Dosen S3 Senior',
            'jenis_pegawai'       => 'PNS',
            'status_pegawai'      => 'Aktif',
            'golongan_id'         => $golIv->id,
            'pendidikan_terakhir' => 'S3',
        ]);

        // 0 JP Diklat -> skor diklat 35.00, rekam jejak 95.00 (70 + 15 Gol IV + 10 MK >= 15)
        // Y = 100*0.40 + 35*0.30 + 95*0.30 = 40 + 10.5 + 28.5 = 79.00 (Potensi Sedang -> Kotak 5)
        $beforeDiklat = $svc->calculatePegawaiTalent($pegawai->fresh(), $year);
        $this->assertEquals(35.00, (float) $beforeDiklat->skor_pengembangan_kompetensi);
        $this->assertEquals(95.00, (float) $beforeDiklat->skor_rekam_jejak);
        $this->assertEquals(79.00, (float) $beforeDiklat->sumbu_potensi_nilai);
        $this->assertEquals(5, (int) $beforeDiklat->kuadran_box);

        // Tambah Diklat 20 JP di tahun 2026 -> skor diklat 100.00
        // Y = 100*0.40 + 100*0.30 + 95*0.30 = 40 + 30 + 28.5 = 98.50 (Potensi Tinggi -> Kotak 6)
        RiwayatDiklat::create([
            'pegawai_id'      => $pegawai->id,
            'nama_diklat'     => 'Pelatihan Kepemimpinan Akademik',
            'jenis_diklat'    => 'Teknis',
            'penyelenggara'   => 'LAN RI',
            'tanggal_mulai'   => '2026-04-01',
            'tanggal_selesai' => '2026-04-03',
            'jumlah_jam'      => 20,
            'status'          => 'Aktif',
        ]);

        $afterDiklat = $svc->calculatePegawaiTalent($pegawai->fresh(), $year);
        $this->assertEquals(100.00, (float) $afterDiklat->skor_pengembangan_kompetensi);
        $this->assertEquals(98.50, (float) $afterDiklat->sumbu_potensi_nilai);
        $this->assertEquals(6, (int) $afterDiklat->kuadran_box);
    }

    public function test_nine_box_view_displays_completeness_banner_and_see_all_link_for_more_than_5_in_box(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $admin = User::factory()->create([
            'role_id'              => $adminRole->id,
            'must_change_password' => false,
        ]);

        $year = 2026;
        for ($i = 1; $i <= 7; $i++) {
            Pegawai::create([
                'nip'                 => sprintf('19950101202301100%d', $i),
                'nama'                => 'ASN Kotak Empat Ke-' . $i,
                'jenis_pegawai'       => 'PPPK',
                'status_pegawai'      => 'Aktif',
                'pendidikan_terakhir' => 'S1',
            ]);
        }

        app(TalentScoringService::class)->batchCalculate($year);

        $response = $this->actingAs($admin)->get(route('manajemen-talenta.index', ['tahun' => $year]));
        $response->assertOk()
            ->assertSee('Kelengkapan Sumber Data 9-Box (' . $year . ')')
            ->assertSee('Lihat seluruh 7 ASN di Kotak IV (+2 lainnya)')
            ->assertSee(route('manajemen-talenta.rekap', ['tahun' => $year, 'kuadran' => 4]));
    }

    public function test_point4_operational_workflow_via_http_auto_syncs_nine_box_and_idp(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $admin = User::factory()->create([
            'role_id'              => $adminRole->id,
            'must_change_password' => false,
        ]);

        $year = now()->year;
        $golIv = Golongan::create([
            'nama_golongan' => 'IV/a',
            'nama_pangkat'  => 'Pembina',
        ]);

        $dosen = Pegawai::create([
            'nip'                 => '19800505' . $year . '011001',
            'nama'                => 'Dosen Uji Poin Empat',
            'jenis_pegawai'       => 'Dosen',
            'status_asn'          => 'ASN',
            'status_pegawai'      => 'Aktif',
            'pendidikan_terakhir' => 'S2',
            'mkg_tahun'           => 0,
        ]);

        // Pastikan pegawai ULP juga tetap lolos update via PegawaiController
        $ulp = Pegawai::create([
            'nip'                 => 'ULP-2026-001',
            'nama'                => 'Petugas ULP Uji',
            'jenis_pegawai'       => 'ULP',
            'status_asn'          => 'Non ASN',
            'status_pegawai'      => 'Aktif',
            'pendidikan_terakhir' => 'SMU',
        ]);

        $this->actingAs($admin)
            ->put(route('pegawai.update', $ulp->id), [
                'nip'                 => $ulp->nip,
                'nama'                => 'Petugas ULP Uji Revisi',
                'jenis_pegawai'       => 'ULP',
                'pendidikan_terakhir' => 'SMU',
            ])
            ->assertRedirect(route('pegawai.index'));

        // 1. Admin memperbarui golongan_id, pendidikan_terakhir, dan tmt_sk_pertama -> otomatis ke Kotak V (Y = 79.00)
        $this->actingAs($admin)
            ->put(route('pegawai.update', $dosen->id), [
                'nip'                 => $dosen->nip,
                'nama'                => $dosen->nama,
                'jenis_pegawai'       => 'Dosen',
                'status_asn'          => 'ASN',
                'status_pegawai'      => 'Aktif',
                'golongan_id'         => $golIv->id,
                'pendidikan_terakhir' => 'S3',
                'tmt_sk_pertama'      => now()->subYears(16)->toDateString(),
            ])
            ->assertRedirect(route('pegawai.index'));

        $mapStep1 = TalentMapping::where('pegawai_id', $dosen->id)->where('tahun', $year)->first();
        $this->assertNotNull($mapStep1);
        $this->assertEquals(79.00, (float) $mapStep1->sumbu_potensi_nilai);
        $this->assertEquals(5, (int) $mapStep1->kuadran_box);

        // 2. Admin menginput Riwayat SKP Sangat Baik -> otomatis X = 100.00 (Kotak VIII)
        $this->actingAs($admin)
            ->post(route('riwayat-skp.store'), [
                'pegawai_id'       => $dosen->id,
                'tahun'            => $year,
                'predikat_kinerja' => 'Sangat Baik',
            ])
            ->assertRedirect(route('riwayat-skp.index'));

        $mapStep2 = TalentMapping::where('pegawai_id', $dosen->id)->where('tahun', $year)->first();
        $this->assertEquals(100.00, (float) $mapStep2->sumbu_kinerja_nilai);
        $this->assertEquals(8, (int) $mapStep2->kuadran_box);

        // 3. Form Riwayat Diklat menampilkan field jumlah_jam (JP) dan opsi Struktural
        $this->actingAs($admin)
            ->get(route('riwayat-diklat.create'))
            ->assertOk()
            ->assertSee('name="jumlah_jam"', false)
            ->assertSee('Struktural');

        // Admin menginput Diklat 20 JP jenis Struktural -> tersimpan utuh & otomatis naik ke Kotak IX (X = 100.00, Y = 98.50)
        $this->actingAs($admin)
            ->post(route('riwayat-diklat.store'), [
                'pegawai_id'      => $dosen->id,
                'nama_diklat'     => 'Diklat Pimpinan Struktural',
                'jenis_diklat'    => 'Struktural',
                'penyelenggara'   => 'LAN RI',
                'tanggal_mulai'   => now()->toDateString(),
                'tanggal_selesai' => now()->toDateString(),
                'jumlah_jam'      => 20,
                'status'          => 'Aktif',
            ])
            ->assertRedirect(route('riwayat-diklat.index'));

        $this->assertDatabaseHas('riwayat_diklat', [
            'pegawai_id'   => $dosen->id,
            'jenis_diklat' => 'Struktural',
            'jumlah_jam'   => 20,
        ]);

        $mapStep3 = TalentMapping::where('pegawai_id', $dosen->id)->where('tahun', $year)->first();
        $this->assertEquals(100.00, (float) $mapStep3->sumbu_kinerja_nilai);
        $this->assertEquals(98.50, (float) $mapStep3->sumbu_potensi_nilai);
        $this->assertEquals(9, (int) $mapStep3->kuadran_box);

        // 4. Halaman IDP menampilkan Gol. IV/a (bukan '-') dan 20 JP
        $this->actingAs($admin)
            ->get(route('manajemen-talenta.idp', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('IV/a')
            ->assertSee('20 JP');
    }
}
