<?php

namespace Tests\Feature;

use App\Actions\Pegawai\HandleDokumenPegawaiAction;
use App\Models\ArsipDokumen;
use App\Models\Attendance;
use App\Models\Golongan;
use App\Models\Jabatan;
use App\Models\LayananSurat;
use App\Models\Logbook;
use App\Models\MutasiPegawai;
use App\Models\Pegawai;
use App\Models\PengajuanKarir;
use App\Models\RiwayatOrganisasi;
use App\Models\RiwayatPenghargaan;
use App\Models\RiwayatPublikasi;
use App\Models\RiwayatSkp;
use App\Models\RiwayatStrSip;
use App\Models\Role;
use App\Models\TugasBelajar;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UsulanSatyalancana;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use App\Services\KgbService;
use App\Services\KpService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FullMenuSubMenuAndDetailAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pimpinanRole;
    protected Role $pegawaiRole;
    protected User $adminUser;
    protected User $pimpinanUser;
    protected User $pegawaiUser;
    protected UnitKerja $unitA;
    protected UnitKerja $unitB;
    protected Jabatan $jabA;
    protected Jabatan $jabB;
    protected Golongan $golIIIb;
    protected Golongan $golIIIc;
    protected Pegawai $pegawaiPns;
    protected Pegawai $pegawaiPhl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $this->pimpinanRole = Role::firstOrCreate(['name' => 'pimpinan'], ['display_name' => 'Pimpinan']);
        $this->pegawaiRole = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);

        $this->unitA = UnitKerja::firstOrCreate(['kode_unit' => 'AUD-A'], ['nama_unit' => 'Unit Audit A', 'urutan' => 1]);
        $this->unitB = UnitKerja::firstOrCreate(['kode_unit' => 'AUD-B'], ['nama_unit' => 'Unit Audit B', 'urutan' => 2]);
        $this->jabA = Jabatan::firstOrCreate(['kode_jabatan' => 'AUD-JA'], ['nama_jabatan' => 'Dekan', 'unit_kerja_id' => $this->unitA->id, 'kelas_jabatan' => 15]);
        $this->jabB = Jabatan::firstOrCreate(['kode_jabatan' => 'AUD-JB'], ['nama_jabatan' => 'Pengolah Data', 'unit_kerja_id' => $this->unitB->id, 'kelas_jabatan' => 7]);
        $this->golIIIb = Golongan::firstOrCreate(['nama_golongan' => 'III/b', 'kategori' => 'PNS'], ['nama_pangkat' => 'Penata Muda Tk. I', 'urutan' => 10]);
        $this->golIIIc = Golongan::firstOrCreate(['nama_golongan' => 'III/c', 'kategori' => 'PNS'], ['nama_pangkat' => 'Penata', 'urutan' => 11]);

        $this->pegawaiPns = Pegawai::create([
            'nip'                  => '198001012005011001',
            'nama'                 => 'Pegawai Audit PNS',
            'jenis_pegawai'        => 'PNS',
            'status_asn'           => 'PNS',
            'status_pegawai'       => 'Aktif',
            'unit_kerja_id'        => $this->unitB->id,
            'jabatan_id'           => $this->jabB->id,
            'golongan_id'          => $this->golIIIb->id,
            'tanggal_masuk'        => '2005-01-01',
            'tmt_sk_pertama'       => '2005-01-01',
            'tmt_pangkat_terakhir' => Carbon::now('Asia/Jakarta')->subYears(4)->addDays(20)->toDateString(),
            'kp_berikutnya'        => Carbon::now('Asia/Jakarta')->addYears(2)->toDateString(), // sengaja basi
            'tmt_kgb_terakhir'     => Carbon::now('Asia/Jakarta')->subYears(2)->addDays(15)->toDateString(),
            'kgb_berikutnya'       => Carbon::now('Asia/Jakarta')->addYears(4)->toDateString(), // sengaja basi
        ]);

        $pimpinanPegawai = Pegawai::create([
            'nip'            => '197501012000011001',
            'nama'           => 'Dekan Audit',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitA->id,
            'jabatan_id'     => $this->jabA->id,
            'golongan_id'    => $this->golIIIc->id,
        ]);

        $this->pegawaiPhl = Pegawai::create([
            'nip'            => 'PHLAUD001',
            'nama'           => 'Staf PHL Audit',
            'jenis_pegawai'  => 'PHL',
            'status_asn'     => 'Non-ASN',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitB->id,
        ]);

        $this->adminUser = User::factory()->create([
            'role_id' => $this->adminRole->id,
            'must_change_password' => false,
        ]);
        $this->pimpinanUser = User::factory()->create([
            'role_id' => $this->pimpinanRole->id,
            'pegawai_id' => $pimpinanPegawai->id,
            'must_change_password' => false,
        ]);
        $this->pegawaiUser = User::factory()->create([
            'role_id' => $this->pegawaiRole->id,
            'pegawai_id' => $this->pegawaiPns->id,
            'must_change_password' => false,
        ]);
    }

    public function test_route_shadowing_and_master_resource_show_fixes(): void
    {
        // 1. satyalancana.cetak-surat-pengantar tidak lagi tertelan oleh satyalancana/{id}
        $this->actingAs($this->adminUser)
            ->get(route('satyalancana.cetak-surat-pengantar'))
            ->assertOk();

        $this->actingAs($this->pimpinanUser)
            ->get(route('satyalancana.cetak-surat-pengantar'))
            ->assertOk();

        $this->actingAs($this->pegawaiUser)
            ->get(route('satyalancana.cetak-surat-pengantar'))
            ->assertForbidden();

        // 2. reports.kp.pdf memakai pegawai_id tidak lagi error stdClass::$updated_at
        $kpPdfRes = $this->actingAs($this->adminUser)
            ->get(route('reports.kp.pdf', $this->pegawaiPns->id));
        $kpPdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $kpPdfRes->headers->get('Content-Type'));

        // 3. IDP untuk pegawai PHL redirect ke manajemen-talenta.idp (bukan 500 RouteNotFoundException)
        $this->actingAs($this->adminUser)
            ->get(route('manajemen-talenta.pegawai.idp', $this->pegawaiPhl->id))
            ->assertRedirect(route('manajemen-talenta.idp', ['tahun' => (int) date('Y')]));

        // 4. 4 Master resource route tidak memicu 500 show() (karena except(['show']))
        foreach (['/unit-kerja/' . $this->unitA->id, '/jabatan/' . $this->jabA->id, '/golongan/' . $this->golIIIb->id, '/jenis-jabatan/1'] as $uri) {
            $status = $this->actingAs($this->adminUser)->get($uri)->getStatusCode();
            $this->assertNotSame(500, $status, "Master URI {$uri} tidak boleh 500.");
            $this->assertContains($status, [404, 405], "Master URI {$uri} seharusnya 404/405 tanpa method show.");
        }
    }

    public function test_google_drive_sync_calls_upload_dokumen_without_error(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('sk_pangkat.pdf', 100, 'application/pdf');

        $action = app(HandleDokumenPegawaiAction::class);
        $action->syncFileToDrive($this->pegawaiPns, $file, 'SK PANGKAT', '02_SK_PANGKAT');

        $this->assertDatabaseHas('arsip_dokumen', [
            'pegawai_id'    => $this->pegawaiPns->id,
            'jenis_dokumen' => 'SK PANGKAT',
            'kategori'      => '02_SK_PANGKAT',
        ]);
        $this->assertSame(1, ArsipDokumen::where('pegawai_id', $this->pegawaiPns->id)->count());
    }

    public function test_dashboard_kgb_and_kp_radar_sync_with_services_and_monitoring_even_with_stale_db(): void
    {
        Cache::forget('dashboard_reminder');

        $kgbService = app(KgbService::class);
        $kpService = app(KpService::class);

        $expectedKgb = Carbon::parse($this->pegawaiPns->tmt_kgb_terakhir, 'Asia/Jakarta')->addYears(2)->startOfDay();
        $expectedKp = Carbon::parse($this->pegawaiPns->tmt_pangkat_terakhir, 'Asia/Jakarta')->addYears(4)->startOfDay();

        $this->assertSame($expectedKgb->format('Y-m-d'), $kgbService->resolveTanggalKgbBerikutnya($this->pegawaiPns)?->format('Y-m-d'));
        $this->assertSame($expectedKp->format('Y-m-d'), $kpService->resolveTanggalKpBerikutnya($this->pegawaiPns)?->format('Y-m-d'));
        $this->assertTrue($kgbService->cekKelayakanKgb($this->pegawaiPns));
        $this->assertTrue($kpService->cekKelayakanKp($this->pegawaiPns));

        $reminder = app(DashboardRepositoryInterface::class)->getReminder();
        $this->assertTrue($reminder['kgb']->contains('id', $this->pegawaiPns->id), 'Pegawai harus masuk Radar KGB Dashboard meski kgb_berikutnya DB basi.');
        $this->assertTrue($reminder['kp']->contains('id', $this->pegawaiPns->id), 'Pegawai harus masuk Radar KP Dashboard meski kp_berikutnya DB basi.');

        // Monitoring KGB & KP tab reminder harus ikut memuat pegawai yang sama
        $this->actingAs($this->adminUser)
            ->get(route('kgb.index', ['filter' => 'reminder']))
            ->assertOk()
            ->assertSee($this->pegawaiPns->nama);

        $this->actingAs($this->adminUser)
            ->get(route('kp.index', ['filter' => 'reminder']))
            ->assertOk()
            ->assertSee($this->pegawaiPns->nama);
    }

    public function test_all_empty_table_module_detail_edit_and_export_routes_return_200(): void
    {
        $str = RiwayatStrSip::create([
            'pegawai_id' => $this->pegawaiPns->id, 'jenis_dokumen' => 'STR',
            'nomor_registrasi' => 'STR-001', 'status' => 'aktif',
            'tanggal_terbit' => '2024-01-01', 'tanggal_berakhir' => '2029-01-01',
        ]);
        $tubel = TugasBelajar::create([
            'pegawai_id' => $this->pegawaiPns->id, 'jenis_pengembangan' => 'Tugas Belajar',
            'jenjang_studi' => 'S3', 'program_studi' => 'Ilmu Keperawatan',
            'perguruan_tinggi' => 'UI', 'negara' => 'Indonesia', 'sumber_pembiayaan' => 'Beasiswa',
            'nomor_sk' => 'SK-TB/001/2025', 'status_studi' => 'Aktif',
            'tanggal_mulai' => '2025-09-01', 'tanggal_selesai' => '2028-09-01',
        ]);
        $skp = RiwayatSkp::create([
            'pegawai_id' => $this->pegawaiPns->id, 'tahun' => 2025,
            'predikat_kinerja' => 'Sangat Baik', 'pejabat_penilai' => 'Dekan Audit',
        ]);
        $award = RiwayatPenghargaan::create([
            'pegawai_id' => $this->pegawaiPns->id, 'nama_penghargaan' => 'Dosen Berprestasi',
            'tanggal_terima' => '2025-08-17',
        ]);
        $org = RiwayatOrganisasi::create([
            'pegawai_id' => $this->pegawaiPns->id, 'nama_organisasi' => 'PPNI',
            'jabatan_organisasi' => 'Anggota', 'tahun_mulai' => 2020, 'masih_aktif' => true,
        ]);
        $pub = RiwayatPublikasi::create([
            'pegawai_id' => $this->pegawaiPns->id, 'judul_publikasi' => 'Studi Keperawatan',
            'jenis_publikasi' => 'Jurnal', 'tahun_terbit' => 2025,
        ]);
        $mutasi = MutasiPegawai::create([
            'pegawai_id' => $this->pegawaiPns->id, 'unit_lama_id' => $this->unitA->id,
            'unit_baru_id' => $this->unitB->id, 'jabatan_lama_id' => $this->jabA->id,
            'jabatan_baru_id' => $this->jabB->id, 'tmt' => '2025-01-01',
        ]);
        $karir = PengajuanKarir::create([
            'pegawai_id' => $this->pegawaiPns->id, 'jenis_pengajuan' => 'KGB',
            'tahun_periode' => 2026, 'golongan_lama_id' => $this->golIIIb->id,
            'golongan_tujuan_id' => $this->golIIIc->id, 'status' => 'draft',
            'metode_ttd' => 'elektronik',
        ]);
        $satya = UsulanSatyalancana::create([
            'pegawai_id' => $this->pegawaiPns->id, 'kategori' => '10 Tahun',
            'tahun_usulan' => (int) date('Y'), 'periode_usulan' => 'Periode Mei ' . ((int) date('Y') + 1),
            'status' => 'diajukan', 'diajukan_oleh' => $this->adminUser->id,
            'metode_ttd' => 'elektronik',
        ]);
        $surat = LayananSurat::create([
            'pegawai_id' => $this->pegawaiPns->id, 'jenis_surat' => 'Surat Keterangan Aktif',
            'nomor_surat' => '001/UN19.5.1.1.10/KP/2026',
            'keperluan' => 'Audit Administrasi', 'tanggal_surat' => now()->toDateString(),
            'status' => 'menunggu_verifikasi', 'metode_ttd' => 'elektronik',
            'created_by' => $this->adminUser->id,
        ]);
        $logbook = Logbook::create([
            'pegawai_id' => $this->pegawaiPns->id, 'user_id' => $this->pegawaiUser->id,
            'tanggal' => now()->toDateString(), 'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
            'durasi_menit' => 120, 'kategori_kegiatan' => 'Administrasi',
            'aktivitas' => 'Rapat Audit', 'deskripsi_kegiatan' => 'Rapat audit internal SIKAP',
            'output_kegiatan' => 'Notulen', 'status' => 'draft',
        ]);
        Attendance::create([
            'user_id' => $this->pegawaiUser->id, 'attendance_type' => 'wfo',
            'attendance_date' => now()->toDateString(),
            'check_in_time' => now()->format('Y-m-d') . ' 07:55:00',
            'check_in_latitude' => 0.48012345, 'check_in_longitude' => 101.37543210,
            'check_in_photo_path' => 'presensi/dummy.jpg',
            'status' => 'present',
        ]);

        $pegawaiRoutes = [
            route('logbook.export.pdf'),
            route('logbook.export.excel'),
        ];

        $adminRoutes = [
            route('riwayat-str-sip.edit', $str->id),
            route('tugas-belajar.edit', $tubel->id),
            route('riwayat-skp.edit', $skp->id),
            route('riwayat-penghargaan.edit', $award->id),
            route('riwayat-organisasi.edit', $org->id),
            route('riwayat-publikasi.edit', $pub->id),
            route('mutasi-pegawai.edit', $mutasi->id),
            route('pengajuan-karir.show', $karir->id),
            route('reports.kgb.pdf', $karir->id),
            route('reports.kp.pdf', $karir->id),
            route('satyalancana.show', $satya->id),
            route('satyalancana.cetak-pdf', $satya->id),
            route('satyalancana.cetak-surat-pengantar'),
            route('layanan-surat.index'),
            route('layanan-surat.surat-aktif.cetak', $surat->id),
            route('logbook.show', $logbook->id),
            route('logbook.edit', $logbook->id),
            route('admin.logbook.export.pdf'),
            route('admin.logbook.export.excel'),
            route('admin.presensi.export.pdf'),
            route('admin.presensi.export.excel'),
            route('arsip-persuratan.index'),
            route('arsip-persuratan.export.pdf'),
            route('arsip-persuratan.export.excel'),
            route('pimpinan.executive-brief'),
            route('pimpinan.analytics.pdf'),
            route('regulasi-tata-naskah.pdf'),
        ];

        foreach ($adminRoutes as $url) {
            $res = $this->actingAs($this->adminUser)->get($url);
            $this->assertSame(200, $res->getStatusCode(), "Admin route gagal ({$res->getStatusCode()}): {$url}");
        }

        foreach ($pegawaiRoutes as $url) {
            $res = $this->actingAs($this->pegawaiUser)->get($url);
            $this->assertSame(200, $res->getStatusCode(), "Pegawai route gagal ({$res->getStatusCode()}): {$url}");
        }
    }
}
