<?php

namespace Tests\Feature;

use App\Models\AbkUraianTugas;
use App\Models\AnalisisJabatan;
use App\Models\Attendance;
use App\Models\Golongan;
use App\Models\Jabatan;
use App\Models\KelompokPenugasan;
use App\Models\LayananSurat;
use App\Models\Pegawai;
use App\Models\PegawaiPenugasan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanJabatan;
use App\Models\PengajuanKarir;
use App\Models\RiwayatDiklat;
use App\Models\RiwayatPendidikan;
use App\Models\RiwayatPenghargaan;
use App\Models\RiwayatSkp;
use App\Models\RiwayatStrSip;
use App\Models\Role;
use App\Models\TugasBelajar;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\ExecutiveAnalyticsService;
use App\Services\PegawaiCompletenessService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardAuditAndSyncTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pimpinanRole;
    protected Role $pegawaiRole;
    protected UnitKerja $unitFakultas;
    protected UnitKerja $unitTu;
    protected Golongan $golIIIc;
    protected Golongan $golX;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole    = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->pimpinanRole = Role::firstOrCreate(['name' => 'pimpinan'], ['display_name' => 'Pimpinan']);
        $this->pegawaiRole  = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);

        $this->unitFakultas = UnitKerja::create([
            'kode_unit' => 'FKP-JUR',
            'nama_unit' => 'Jurusan Ilmu Keperawatan',
            'urutan'    => 1,
        ]);

        $this->unitTu = UnitKerja::create([
            'kode_unit' => 'FKP-TU',
            'nama_unit' => 'Bagian Umum FKP',
            'urutan'    => 2,
        ]);

        $this->golIIIc = Golongan::firstOrCreate(
            ['nama_golongan' => 'III/c', 'kategori' => 'PNS'],
            ['nama_pangkat' => 'Penata', 'urutan' => 11]
        );

        $this->golX = Golongan::firstOrCreate(
            ['nama_golongan' => 'Golongan X', 'kategori' => 'PPPK'],
            ['nama_pangkat' => 'PPPK Ahli Pertama', 'urutan' => 30]
        );

        $this->adminUser = User::factory()->create([
            'name'                 => 'admin_audit',
            'email'                => 'admin.audit@unri.ac.id',
            'role_id'              => $this->adminRole->id,
            'must_change_password' => false,
        ]);
    }

    public function test_managerial_dashboard_kpis_sync_with_db_and_executive_analytics(): void
    {
        $jabDosen = Jabatan::create(['kode_jabatan' => 'DOS-L', 'nama_jabatan' => 'Lektor', 'unit_kerja_id' => $this->unitFakultas->id, 'kelas_jabatan' => 11]);
        $jabTendik = Jabatan::create(['kode_jabatan' => 'TND-1', 'nama_jabatan' => 'Pranata Komputer', 'unit_kerja_id' => $this->unitTu->id, 'kelas_jabatan' => 8]);

        Pegawai::create([
            'nip' => '198001012005011001', 'nama' => 'Dosen PNS 1', 'jenis_pegawai' => 'Dosen',
            'status_asn' => 'PNS', 'status_pegawai' => 'Aktif', 'nidn_nuptk' => '0001018001',
            'unit_kerja_id' => $this->unitFakultas->id, 'jabatan_id' => $jabDosen->id, 'golongan_id' => $this->golIIIc->id,
        ]);
        Pegawai::create([
            'nip' => '198202022023211002', 'nama' => 'Dosen PPPK 1', 'jenis_pegawai' => 'Dosen',
            'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif', 'nidn_nuptk' => null,
            'unit_kerja_id' => $this->unitFakultas->id, 'jabatan_id' => $jabDosen->id, 'golongan_id' => $this->golX->id,
        ]);
        Pegawai::create([
            'nip' => '198503032010011003', 'nama' => 'Tendik PNS 1', 'jenis_pegawai' => 'Tendik',
            'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'unit_kerja_id' => $this->unitTu->id, 'jabatan_id' => $jabTendik->id, 'golongan_id' => $this->golIIIc->id,
        ]);
        Pegawai::create([
            'nip' => '198804042024212004', 'nama' => 'Tendik PPPK 1', 'jenis_pegawai' => 'Tendik',
            'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif',
            'unit_kerja_id' => $this->unitTu->id, 'jabatan_id' => $jabTendik->id, 'golongan_id' => $this->golX->id,
        ]);
        Pegawai::create([
            'nip' => 'PHLFKP001', 'nama' => 'PHL 1', 'jenis_pegawai' => 'PHL',
            'status_asn' => 'Non-ASN', 'status_pegawai' => 'Aktif',
            'unit_kerja_id' => $this->unitTu->id,
        ]);
        Pegawai::create([
            'nip' => '196001011985031001', 'nama' => 'Dosen Pensiun', 'jenis_pegawai' => 'Dosen',
            'status_asn' => 'PNS', 'status_pegawai' => 'Pensiun', 'nidn_nuptk' => '0001016001',
            'unit_kerja_id' => $this->unitFakultas->id, 'jabatan_id' => $jabDosen->id,
        ]);

        Cache::flush();

        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertViewHas('statistik');
        $response->assertViewHas('akademikStats');
        $response->assertViewHas('facultyCompleteness');
        $response->assertViewHas('abkSummary');
        $response->assertViewHas('talentSummary');

        $statistik = $response->viewData('statistik');
        $akademik  = $response->viewData('akademikStats');
        $now       = Carbon::now('Asia/Jakarta');
        $kpis      = app(ExecutiveAnalyticsService::class)->getExecutiveKpis($now->month, $now->year);

        $this->assertEquals(6, $statistik['total']);
        $this->assertEquals(5, $statistik['aktif']);
        $this->assertEquals(5, $statistik['asn']);
        $this->assertEquals(1, $statistik['phl']);
        $this->assertEquals(1, $statistik['pensiun']);
        $this->assertEquals($kpis['total_aktif'], $statistik['aktif']);

        // akademikStats hanya menghitung Dosen Aktif (bukan yang sudah Pensiun)
        $this->assertEquals(2, $akademik['totalDosen']);
        $this->assertEquals(1, $akademik['withNidn']);
        $this->assertEquals(1, $akademik['withoutNidn']);

        // Tautan yang sudah diperbaiki
        $response->assertSee(route('pegawai.index', ['filter' => 'asn']), false);
        $response->assertSee(route('kepegawaian.dosen.index'), false);
        $response->assertSee(route('pimpinan.analytics'), false);
        $response->assertSee('Lihat Radar Pensiun', false);
        $response->assertSee('Monitoring Kelengkapan Data Pegawai Fakultas', false);
        $response->assertDontSee('jenis_pegawai=Dosen', false);
        $response->assertDontSee('Lihat Data Pensiun', false);
    }

    public function test_pimpinan_dashboard_has_no_admin_only_403_links_and_all_ctas_are_accessible(): void
    {
        $jabDekan = Jabatan::create(['kode_jabatan' => 'DEK', 'nama_jabatan' => 'Dekan', 'unit_kerja_id' => $this->unitFakultas->id]);
        $jabWadek1 = Jabatan::create(['kode_jabatan' => 'WD1', 'nama_jabatan' => 'Wakil Dekan I (Bid. Akademik)', 'unit_kerja_id' => $this->unitFakultas->id]);
        $jabKabag  = Jabatan::create(['kode_jabatan' => 'KBG', 'nama_jabatan' => 'Kepala Bagian Umum', 'unit_kerja_id' => $this->unitTu->id]);

        $rolesToTest = [
            ['Dekan Test', $jabDekan, $this->unitFakultas],
            ['Wadek I Test', $jabWadek1, $this->unitFakultas],
            ['Kabag Test', $jabKabag, $this->unitTu],
        ];

        foreach ($rolesToTest as $idx => [$nama, $jab, $unit]) {
            $peg = Pegawai::create([
                'nip'            => '19750101200001100' . ($idx + 1),
                'nama'           => $nama,
                'jenis_pegawai'  => str_contains($nama, 'Kabag') ? 'Tendik' : 'Dosen',
                'status_asn'     => 'PNS',
                'status_pegawai' => 'Aktif',
                'unit_kerja_id'  => $unit->id,
                'jabatan_id'     => $jab->id,
                'golongan_id'    => $this->golIIIc->id,
            ]);

            $user = User::factory()->create([
                'name'                 => $peg->nip,
                'email'                => "pimpinan{$idx}@unri.ac.id",
                'role_id'              => $this->pimpinanRole->id,
                'pegawai_id'           => $peg->id,
                'must_change_password' => false,
            ]);

            $res = $this->actingAs($user)->get(route('dashboard'));
            $res->assertStatus(200);
            $html = $res->getContent();

            // Pastikan Dashboard Pimpinan TIDAK memuat link khusus admin ke /kgb atau /kenaikan-pangkat
            $this->assertStringNotContainsString('href="' . route('kgb.index'), $html);
            $this->assertStringNotContainsString('href="' . route('kp.index'), $html);
            $this->assertStringContainsString(route('pengajuan-karir.index', ['tab' => 'kp']), $html);
            $this->assertStringContainsString(route('pengajuan-karir.index', ['tab' => 'kgb']), $html);

            // Verifikasi seluruh rute tujuan pintasan manajerial untuk Pimpinan mengembalikan HTTP 200
            $this->actingAs($user)->get(route('pimpinan.analytics'))->assertOk();
            $this->actingAs($user)->get(route('pengajuan-karir.index', ['tab' => 'kp']))->assertOk();
            $this->actingAs($user)->get(route('pengajuan-karir.index', ['tab' => 'kgb']))->assertOk();
            $this->actingAs($user)->get(route('kepegawaian.dosen.index'))->assertOk();
            $this->actingAs($user)->get(route('pengajuan-jabatan.index'))->assertOk();
        }
    }

    public function test_self_service_dashboard_adapts_by_profile_and_renders_uppercase_kp_stepper(): void
    {
        $jabDosen = Jabatan::create(['kode_jabatan' => 'DOS-AA', 'nama_jabatan' => 'Asisten Ahli', 'unit_kerja_id' => $this->unitFakultas->id]);

        // 1. Dosen PNS dengan KP uppercase dan KGB/KP jatuh tempo
        $pegPns = Pegawai::create([
            'nip'                   => '198601012015041001',
            'nama'                  => 'Dosen PNS Mandiri',
            'jenis_pegawai'         => 'Dosen',
            'status_asn'            => 'PNS',
            'status_pegawai'        => 'Aktif',
            'unit_kerja_id'         => $this->unitFakultas->id,
            'jabatan_id'            => $jabDosen->id,
            'golongan_id'           => $this->golIIIc->id,
            'tmt_kgb_terakhir'      => Carbon::now('Asia/Jakarta')->subYears(3)->toDateString(),
            'kgb_berikutnya'        => Carbon::now('Asia/Jakarta')->subDays(5)->toDateString(),
            'tmt_pangkat_terakhir'  => Carbon::now('Asia/Jakarta')->subYears(5)->toDateString(),
            'kp_berikutnya'         => Carbon::now('Asia/Jakarta')->subDays(5)->toDateString(),
        ]);

        PengajuanKarir::create([
            'pegawai_id'         => $pegPns->id,
            'jenis_pengajuan'    => 'KP',
            'golongan_lama_id'   => $this->golIIIc->id,
            'golongan_tujuan_id' => $this->golIIIc->id,
            'periode_kp'         => 'April',
            'tahun_periode'      => (int) date('Y'),
            'status'             => 'diajukan',
        ]);

        $userPns = User::factory()->create([
            'name'                 => $pegPns->nip,
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $pegPns->id,
            'must_change_password' => false,
        ]);

        $resPns = $this->actingAs($userPns)->get(route('dashboard'));
        $resPns->assertStatus(200);
        $resPns->assertSee('🎖️ Kenaikan Pangkat', false);
        $resPns->assertSee('Tujuan Golongan:', false);
        $resPns->assertDontSee('Gaji Pokok Baru:', false);
        $resPns->assertSee(route('pengajuan-karir.index', ['tab' => 'kp', 'jenis' => 'KP']));
        $resPns->assertSee(route('pengajuan-karir.index', ['tab' => 'kgb', 'jenis' => 'KGB']));

        // 2. Tendik PPPK: hanya melihat KGB & Perjanjian Kerja PPPK (tidak melihat kartu KP/Satyalancana)
        $pegPppk = Pegawai::create([
            'nip'                     => '199102022024212002',
            'nama'                    => 'Tendik PPPK Mandiri',
            'jenis_pegawai'           => 'Tendik',
            'status_asn'              => 'PPPK',
            'status_pegawai'          => 'Aktif',
            'unit_kerja_id'           => $this->unitTu->id,
            'golongan_id'             => $this->golX->id,
            'tanggal_kontrak_mulai'   => '2024-03-01',
            'tanggal_kontrak_selesai' => '2029-02-28',
        ]);
        $userPppk = User::factory()->create([
            'name'                 => $pegPppk->nip,
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $pegPppk->id,
            'must_change_password' => false,
        ]);

        $resPppk = $this->actingAs($userPppk)->get(route('dashboard'));
        $resPppk->assertStatus(200);
        $resPppk->assertSee('Gaji Berkala (KGB)', false);
        $resPppk->assertSee('Perjanjian Kerja PPPK', false);
        $resPppk->assertDontSee('Usulan Periode', false);
        $resPppk->assertDontSee('Penghargaan 10/20/30', false);
        $resPppk->assertDontSee('🎖️ Kenaikan Pangkat (KP)', false);

        // 3. PHL Non-ASN: hanya Surat Aktif, Cuti, dan Kontrak Kerja PHL (tanpa KGB/KP/Satyalancana)
        $pegPhl = Pegawai::create([
            'nip'                     => 'PHLFKP099',
            'nama'                    => 'Tenaga Kontrak PHL',
            'jenis_pegawai'           => 'PHL',
            'status_asn'              => 'Non-ASN',
            'status_pegawai'          => 'Aktif',
            'unit_kerja_id'           => $this->unitTu->id,
            'tanggal_kontrak_mulai'   => '2026-01-01',
            'tanggal_kontrak_selesai' => '2026-12-31',
        ]);
        $userPhl = User::factory()->create([
            'name'                 => $pegPhl->nip,
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $pegPhl->id,
            'must_change_password' => false,
        ]);

        $resPhl = $this->actingAs($userPhl)->get(route('dashboard'));
        $resPhl->assertStatus(200);
        $resPhl->assertSee('Kontrak Kerja PHL', false);
        $resPhl->assertDontSee('💵 Gaji Berkala (KGB)', false);
        $resPhl->assertDontSee('Usulan Periode', false);
        $resPhl->assertDontSee('Penghargaan 10/20/30', false);
    }

    public function test_workflow_stage4_cuti_excludes_dibatalkan_and_tracks_pending_jabatan(): void
    {
        $peg = Pegawai::create([
            'nip'            => '198901012015011009',
            'nama'           => 'Pegawai Workflow Audit',
            'jenis_pegawai'  => 'Tendik',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitTu->id,
        ]);
        $jab = Jabatan::create(['kode_jabatan' => 'JAB-WF', 'nama_jabatan' => 'Kepala Subbagian', 'unit_kerja_id' => $this->unitTu->id]);

        // 1. Cuti Tahap 1
        PengajuanCuti::create([
            'pegawai_id'          => $peg->id,
            'jenis_cuti'          => 'Cuti Tahunan',
            'tanggal_mulai'       => now()->addDays(5)->toDateString(),
            'tanggal_selesai'     => now()->addDays(6)->toDateString(),
            'jumlah_hari'         => 2,
            'alasan'              => 'Keperluan keluarga tahap 1',
            'status'              => PengajuanCuti::STATUS_MENUNGGU_ATASAN,
            'verifikasi_admin_at' => null,
        ]);

        // 2. Cuti Tahap 4 (Sudah pertimbangan atasan, menunggu PYBMC)
        PengajuanCuti::create([
            'pegawai_id'             => $peg->id,
            'jenis_cuti'             => 'Cuti Tahunan',
            'tanggal_mulai'          => now()->addDays(10)->toDateString(),
            'tanggal_selesai'        => now()->addDays(11)->toDateString(),
            'jumlah_hari'            => 2,
            'alasan'                 => 'Keperluan keluarga tahap 4',
            'status'                 => PengajuanCuti::STATUS_DISETUJUI_ATASAN,
            'verifikasi_admin_at'    => now()->subDays(2),
            'paraf_kapokja_at'       => now()->subDay(),
            'paraf_kabag_at'         => now()->subHours(5),
            'pertimbangan_atasan'    => 'Disetujui',
            'pertimbangan_atasan_at' => now()->subHours(5),
            'approved_at'            => null,
        ]);

        // 3. LayananSurat & PengajuanKarir berstatus 'dibatalkan' harus diabaikan workflowStats
        LayananSurat::create([
            'pegawai_id'          => $peg->id,
            'jenis_surat'         => 'surat_aktif',
            'nomor_surat'         => 'B/0099/UN19.5.1.1/KP/2026',
            'keperluan'           => 'Batal',
            'tanggal_surat'       => now()->toDateString(),
            'status'              => 'dibatalkan',
            'verifikasi_admin_at' => now()->subDay(),
        ]);

        PengajuanKarir::create([
            'pegawai_id'          => $peg->id,
            'jenis_pengajuan'     => 'KGB',
            'status'              => 'dibatalkan',
            'verifikasi_admin_at' => now()->subDay(),
        ]);

        // 4. PengajuanJabatan menunggu verifikasi
        PengajuanJabatan::create([
            'pegawai_id'    => $peg->id,
            'jabatan_id'    => $jab->id,
            'unit_kerja_id' => $this->unitTu->id,
            'nomor_sk'      => 'SK-JAB-01',
            'tanggal_sk'    => now()->toDateString(),
            'tmt_jabatan'   => now()->toDateString(),
            'status'        => PengajuanJabatan::STATUS_MENUNGGU,
            'diajukan_oleh' => $this->adminUser->id,
        ]);

        Cache::flush();

        $res = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $res->assertStatus(200);

        $wf = $res->viewData('workflowStats');
        $this->assertEquals(1, $wf['admin_screening_cuti']);
        $this->assertEquals(1, $wf['cuti_stage4_pending']);
        $this->assertEquals(0, $wf['pokja_pending_surat']);
        $this->assertEquals(0, $wf['pokja_pending_karir']);
        $this->assertEquals(1, $wf['pending_jabatan']);

        $res->assertSee('SK Jabatan Menunggu:', false);
        $res->assertSee(route('pengajuan-jabatan.index'), false);
    }

    public function test_notification_bell_badge_matches_unread_count_and_updates_on_read(): void
    {
        $n1 = Str::uuid()->toString();
        $n2 = Str::uuid()->toString();
        $n3 = Str::uuid()->toString();

        DB::table('notifications')->insert([
            [
                'id' => $n1, 'type' => 'App\\Notifications\\SystemAlert',
                'notifiable_type' => User::class, 'notifiable_id' => $this->adminUser->id,
                'data' => json_encode(['title' => 'Notif 1', 'message' => 'Pesan 1', 'type' => 'cuti', 'url' => route('pengajuan-cuti.index')]),
                'read_at' => null, 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => $n2, 'type' => 'App\\Notifications\\SystemAlert',
                'notifiable_type' => User::class, 'notifiable_id' => $this->adminUser->id,
                'data' => json_encode(['title' => 'Notif 2', 'message' => 'Pesan 2', 'type' => 'kgb', 'url' => route('kgb.index')]),
                'read_at' => null, 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => $n3, 'type' => 'App\\Notifications\\SystemAlert',
                'notifiable_type' => User::class, 'notifiable_id' => $this->adminUser->id,
                'data' => json_encode(['title' => 'Notif 3', 'message' => 'Pesan 3', 'type' => 'kp', 'url' => route('kp.index')]),
                'read_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        $res1 = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $res1->assertStatus(200);
        $res1->assertSee('2 Baru', false);

        // Baca 1 notifikasi via readAndRedirect
        $this->actingAs($this->adminUser)->get(route('notifications.readAndRedirect', $n1))
            ->assertRedirect(route('pengajuan-cuti.index'));

        $res2 = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $res2->assertStatus(200);
        $res2->assertSee('1 Baru', false);

        // Tandai semua dibaca
        $this->actingAs($this->adminUser)->post(route('notifications.markAllRead'))->assertRedirect();

        $res3 = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $res3->assertStatus(200);
        $res3->assertSee('Up-to-Date', false);
    }

    public function test_cross_menu_cache_invalidation_clears_all_related_dashboard_caches(): void
    {
        $peg = Pegawai::create([
            'nip'            => '198701012015011008',
            'nama'           => 'Pegawai Cache Audit',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitFakultas->id,
        ]);

        $jab = Jabatan::create(['kode_jabatan' => 'JAB-CH', 'nama_jabatan' => 'Koorprodi', 'unit_kerja_id' => $this->unitFakultas->id]);
        $kelompok = KelompokPenugasan::create(['kategori' => 'spmf', 'kode' => 'SPMF-TEST', 'nama' => 'GPM Test', 'is_active' => true]);

        // 1. RiwayatStrSip -> dashboard_reminder, dashboard_akademik_stats, faculty_completeness_v4
        Cache::put('dashboard_reminder', ['stale'], 600);
        Cache::put('dashboard_akademik_stats', ['stale'], 600);
        Cache::put(PegawaiCompletenessService::CACHE_KEY, ['stale'], 600);
        RiwayatStrSip::create([
            'pegawai_id'       => $peg->id,
            'jenis_dokumen'    => 'STR',
            'nomor_registrasi' => 'STR-001',
            'tanggal_terbit'   => now()->subYear()->toDateString(),
            'tanggal_berakhir' => now()->addMonths(2)->toDateString(),
            'is_seumur_hidup'  => false,
        ]);
        $this->assertFalse(Cache::has('dashboard_reminder'));
        $this->assertFalse(Cache::has('dashboard_akademik_stats'));
        $this->assertFalse(Cache::has(PegawaiCompletenessService::CACHE_KEY));

        // 2. TugasBelajar -> dashboard_akademik_stats, dashboard_statistics
        Cache::put('dashboard_akademik_stats', ['stale'], 600);
        Cache::put('dashboard_statistics', ['stale'], 600);
        TugasBelajar::create([
            'pegawai_id'         => $peg->id,
            'jenis_pengembangan' => 'Tugas Belajar',
            'jenjang_studi'      => 'S3',
            'program_studi'      => 'Ilmu Keperawatan',
            'perguruan_tinggi'   => 'Universitas Indonesia',
            'sumber_pembiayaan'  => 'Beasiswa LPDP',
            'nomor_sk'           => 'SK-TB-01',
            'tanggal_mulai'      => now()->toDateString(),
            'tanggal_selesai'    => now()->addYears(3)->toDateString(),
            'status_studi'       => 'Sedang Studi',
        ]);
        $this->assertFalse(Cache::has('dashboard_akademik_stats'));
        $this->assertFalse(Cache::has('dashboard_statistics'));

        // 3. RiwayatPendidikan / Diklat / Skp -> faculty_completeness_v4
        Cache::put(PegawaiCompletenessService::CACHE_KEY, ['stale'], 600);
        RiwayatPendidikan::create(['pegawai_id' => $peg->id, 'jenjang' => 'S2', 'institusi' => 'UNRI', 'tahun_lulus' => 2015]);
        $this->assertFalse(Cache::has(PegawaiCompletenessService::CACHE_KEY));

        Cache::put(PegawaiCompletenessService::CACHE_KEY, ['stale'], 600);
        RiwayatDiklat::create([
            'pegawai_id'      => $peg->id,
            'nama_diklat'     => 'Pekerti',
            'penyelenggara'   => 'LLDIKTI',
            'tanggal_mulai'   => now()->subDays(5)->toDateString(),
            'tanggal_selesai' => now()->subDays(1)->toDateString(),
        ]);
        $this->assertFalse(Cache::has(PegawaiCompletenessService::CACHE_KEY));

        Cache::put(PegawaiCompletenessService::CACHE_KEY, ['stale'], 600);
        RiwayatSkp::create(['pegawai_id' => $peg->id, 'tahun' => 2025, 'predikat_kinerja' => 'Sangat Baik']);
        $this->assertFalse(Cache::has(PegawaiCompletenessService::CACHE_KEY));

        // 4. RiwayatPenghargaan -> dashboard_nominasi_satya_count, dashboard_reminder
        Cache::put('dashboard_nominasi_satya_count', 99, 600);
        Cache::put('dashboard_reminder', ['stale'], 600);
        RiwayatPenghargaan::create(['pegawai_id' => $peg->id, 'nama_penghargaan' => 'SLKS 10 Tahun']);
        $this->assertFalse(Cache::has('dashboard_nominasi_satya_count'));
        $this->assertFalse(Cache::has('dashboard_reminder'));

        // 5. PegawaiPenugasan -> dashboard_penugasan_summary
        Cache::put('dashboard_penugasan_summary', 99, 600);
        PegawaiPenugasan::create(['pegawai_id' => $peg->id, 'kelompok_penugasan_id' => $kelompok->id, 'peran' => 'Ketua']);
        $this->assertFalse(Cache::has('dashboard_penugasan_summary'));

        // 6. PengajuanJabatan -> dashboard_workflow_stats, dashboard_workflow_stage_lists
        Cache::put('dashboard_workflow_stats', ['stale'], 600);
        Cache::put('dashboard_workflow_stage_lists', ['stale'], 600);
        PengajuanJabatan::create([
            'pegawai_id'    => $peg->id,
            'jabatan_id'    => $jab->id,
            'unit_kerja_id' => $this->unitFakultas->id,
            'nomor_sk'      => 'SK-01',
            'tanggal_sk'    => now()->toDateString(),
            'tmt_jabatan'   => now()->toDateString(),
            'status'        => PengajuanJabatan::STATUS_MENUNGGU,
            'diajukan_oleh' => $this->adminUser->id,
        ]);
        $this->assertFalse(Cache::has('dashboard_workflow_stats'));
        $this->assertFalse(Cache::has('dashboard_workflow_stage_lists'));
    }

    public function test_managerial_dashboard_cold_load_avoids_n_plus_1_query_explosion(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $jab = Jabatan::create([
                'kode_jabatan'  => 'J-' . $i,
                'nama_jabatan'  => 'Jabatan Audit ' . $i,
                'unit_kerja_id' => $this->unitFakultas->id,
                'kelas_jabatan' => 8,
            ]);

            $anjab = AnalisisJabatan::create([
                'jabatan_id'    => $jab->id,
                'unit_kerja_id' => $this->unitFakultas->id,
                'kode_anjab'    => 'ANJ-' . $i,
                'kelas_jabatan' => 8,
                'status'        => 'disetujui',
            ]);

            AbkUraianTugas::create([
                'analisis_jabatan_id' => $anjab->id,
                'uraian_tugas'        => 'Tugas ' . $i,
                'satuan_hasil'        => 'Dokumen',
                'norma_waktu_menit'   => 600,
                'volume_1_tahun'      => 100,
                'waktu_beban_menit'   => 60000,
                'urutan'              => 1,
            ]);

            Pegawai::create([
                'nip'            => '1990010120200110' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'nama'           => 'Pegawai ABK ' . $i,
                'jenis_pegawai'  => 'Tendik',
                'status_asn'     => 'PNS',
                'status_pegawai' => 'Aktif',
                'unit_kerja_id'  => $this->unitFakultas->id,
                'jabatan_id'     => $jab->id,
            ]);
        }

        Cache::flush();
        DB::flushQueryLog();
        DB::enableQueryLog();

        $res = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $res->assertStatus(200);
        $this->assertLessThan(120, count($queries), 'Cold load Dashboard Manajerial tidak boleh memicu N+1 query (aktual: ' . count($queries) . ')');
    }
}
