<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\KuotaCutiPegawai;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ECutiDeepAuditAndSyncTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pimpinanRole;
    protected Role $pegawaiRole;
    protected UnitKerja $unitDosen;
    protected UnitKerja $unitTendik;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole    = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->pimpinanRole = Role::firstOrCreate(['name' => 'pimpinan'], ['display_name' => 'Pimpinan']);
        $this->pegawaiRole  = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);

        $this->unitDosen = UnitKerja::create([
            'kode_unit' => 'FKP-DOS',
            'nama_unit' => 'Fakultas Keperawatan Uji',
            'urutan'    => 1,
        ]);

        $this->unitTendik = UnitKerja::create([
            'kode_unit' => 'FKP-TND',
            'nama_unit' => 'Pokja Keuangan & Umum Uji',
            'urutan'    => 2,
        ]);

        $this->adminUser = User::factory()->create([
            'name'                 => 'admin_ecuti',
            'email'                => 'admin.ecuti@unri.ac.id',
            'role_id'              => $this->adminRole->id,
            'pegawai_id'           => null,
            'must_change_password' => false,
        ]);
    }

    public function test_admin_buku_kendali_cuti_defaults_to_all_employees_and_exports_collective_and_individual_pdf(): void
    {
        $tahun = (int) now()->year;

        $dosen = Pegawai::create([
            'nip'                 => '198201012010011001',
            'nidn_nuptk'          => '0001018201',
            'nama'                => 'Dr. Ahmad Dosen, M.Kep',
            'jenis_pegawai'       => 'Dosen',
            'status_asn'          => 'PNS',
            'unit_kerja_id'       => $this->unitDosen->id,
            'status_pegawai'      => 'Aktif',
            'pendidikan_terakhir' => 'S3',
        ]);

        $tendik = Pegawai::create([
            'nip'                 => '199105052025212005',
            'nama'                => 'Siti Tendik PPPK, S.Kom',
            'jenis_pegawai'       => 'Tendik',
            'status_asn'          => 'PPPK',
            'unit_kerja_id'       => $this->unitTendik->id,
            'status_pegawai'      => 'Aktif',
            'pendidikan_terakhir' => 'S1',
        ]);

        $cutiDosen = PengajuanCuti::create([
            'pegawai_id'      => $dosen->id,
            'jenis_cuti'      => 'Cuti Tahunan',
            'nomor_surat'     => '101/UN19.5.1.1.10/KP/' . $tahun,
            'tanggal_mulai'   => "{$tahun}-04-10",
            'tanggal_selesai' => "{$tahun}-04-12",
            'jumlah_hari'     => 3,
            'alasan'          => 'Acara keluarga Dosen',
            'status'          => 'Disetujui',
        ]);

        $cutiTendik = PengajuanCuti::create([
            'pegawai_id'      => $tendik->id,
            'jenis_cuti'      => 'Cuti Sakit',
            'nomor_surat'     => '102/UN19.5.1.1.10/KP/' . $tahun,
            'tanggal_mulai'   => "{$tahun}-05-05",
            'tanggal_selesai' => "{$tahun}-05-06",
            'jumlah_hari'     => 2,
            'alasan'          => 'Kontrol kesehatan Tendik',
            'status'          => 'Menunggu Persetujuan',
        ]);

        // Admin membuka /pengajuan-cuti/buku-cuti tanpa ?pegawai_id -> tampil SEMUA pegawai yang bertransaksi
        $resAll = $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun]));

        $resAll->assertOk()
            ->assertViewHas('viewMode', 'semua')
            ->assertSee('Mode Admin — Semua Pegawai')
            ->assertSee('Dr. Ahmad Dosen, M.Kep')
            ->assertSee('Siti Tendik PPPK, S.Kom')
            ->assertSee('Acara keluarga Dosen')
            ->assertSee('Kontrol kesehatan Tendik')
            ->assertSee(route('pengajuan-cuti.show', $cutiDosen->id))
            ->assertSee(route('pengajuan-cuti.show', $cutiTendik->id));

        // Filter search di mode semua pegawai
        $resFiltered = $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => 'all', 'search' => 'Ahmad Dosen']));

        $resFiltered->assertOk()
            ->assertSee('Acara keluarga Dosen')
            ->assertDontSee('Kontrol kesehatan Tendik');

        // PDF Kolektif (pegawai_id=all)
        $pdfAll = $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.buku-cuti.pdf', ['tahun' => $tahun, 'pegawai_id' => 'all']));
        $pdfAll->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfAll->headers->get('Content-Type'));

        // Switch ke perorangan (?pegawai_id=tendik)
        $resSingle = $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => $tendik->id]));

        $resSingle->assertOk()
            ->assertViewHas('viewMode', 'perorangan')
            ->assertSee('Mode Perorangan')
            ->assertSee('Siti Tendik PPPK, S.Kom')
            ->assertSee('Kontrol kesehatan Tendik')
            ->assertSee('Kembali ke Semua Pegawai');

        // PDF Perorangan
        $pdfSingle = $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.buku-cuti.pdf', ['tahun' => $tahun, 'pegawai_id' => $tendik->id]));
        $pdfSingle->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfSingle->headers->get('Content-Type'));
    }

    public function test_pimpinan_and_pegawai_buku_kendali_cuti_enforce_role_scope_and_rbac(): void
    {
        $tahun = (int) now()->year;

        $jabDekan = Jabatan::create(['kode_jabatan' => 'DEK-UJI', 'nama_jabatan' => 'Dekan', 'unit_kerja_id' => $this->unitDosen->id]);
        $jabKabag = Jabatan::create(['kode_jabatan' => 'KBG-UJI', 'nama_jabatan' => 'Kepala Bagian Umum', 'unit_kerja_id' => $this->unitTendik->id]);

        $dekanPeg = Pegawai::create([
            'nip'            => '197001011998031001',
            'nidn_nuptk'     => '0001017001',
            'nama'           => 'Prof. Dekan Uji',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'jabatan_id'     => $jabDekan->id,
            'unit_kerja_id'  => $this->unitDosen->id,
            'status_pegawai' => 'Aktif',
        ]);

        $kabagPeg = Pegawai::create([
            'nip'            => '197507122005011002',
            'nama'           => 'Bakhtiar Kabag Uji',
            'jenis_pegawai'  => 'Tendik',
            'status_asn'     => 'PNS',
            'jabatan_id'     => $jabKabag->id,
            'unit_kerja_id'  => $this->unitTendik->id,
            'status_pegawai' => 'Aktif',
        ]);

        $dosenBiasa = Pegawai::create([
            'nip'            => '198802022015042001',
            'nidn_nuptk'     => '0002028801',
            'nama'           => 'Dosen Luar Kabag',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitDosen->id,
            'status_pegawai' => 'Aktif',
        ]);

        $tendikBiasa = Pegawai::create([
            'nip'            => '199003032018011001',
            'nama'           => 'Tendik Dalam Kabag',
            'jenis_pegawai'  => 'Tendik',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitTendik->id,
            'status_pegawai' => 'Aktif',
        ]);

        PengajuanCuti::create([
            'pegawai_id'      => $dosenBiasa->id,
            'jenis_cuti'      => 'Cuti Tahunan',
            'tanggal_mulai'   => "{$tahun}-06-01",
            'tanggal_selesai' => "{$tahun}-06-02",
            'jumlah_hari'     => 2,
            'alasan'          => 'Cuti Dosen Luar Scope Kabag',
            'status'          => 'Disetujui',
        ]);

        PengajuanCuti::create([
            'pegawai_id'      => $tendikBiasa->id,
            'jenis_cuti'      => 'Cuti Tahunan',
            'tanggal_mulai'   => "{$tahun}-06-05",
            'tanggal_selesai' => "{$tahun}-06-06",
            'jumlah_hari'     => 2,
            'alasan'          => 'Cuti Tendik Dalam Scope Kabag',
            'status'          => 'Disetujui',
        ]);

        $dekanUser  = User::factory()->create(['role_id' => $this->pimpinanRole->id, 'pegawai_id' => $dekanPeg->id, 'must_change_password' => false]);
        $kabagUser  = User::factory()->create(['role_id' => $this->pimpinanRole->id, 'pegawai_id' => $kabagPeg->id, 'must_change_password' => false]);
        $tendikUser = User::factory()->create(['role_id' => $this->pegawaiRole->id, 'pegawai_id' => $tendikBiasa->id, 'must_change_password' => false]);

        // 1. Dekan melihat seluruh pegawai (Dosen + Tendik)
        $this->actingAs($dekanUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun]))
            ->assertOk()
            ->assertViewHas('viewMode', 'semua')
            ->assertSee('Dosen Luar Kabag')
            ->assertSee('Tendik Dalam Kabag')
            ->assertSee('Buku Cuti Saya');

        // 2. Kabag Umum hanya melihat Tendik dalam cakupannya, tidak melihat Dosen di default table
        $this->actingAs($kabagUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun]))
            ->assertOk()
            ->assertViewHas('viewMode', 'semua')
            ->assertSee('Tendik Dalam Kabag')
            ->assertDontSee('Cuti Dosen Luar Scope Kabag');

        // Kabag Umum boleh membuka Buku Cuti Tendik maupun miliknya sendiri
        $this->actingAs($kabagUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => $tendikBiasa->id]))
            ->assertOk()
            ->assertViewHas('viewMode', 'perorangan');

        // Kabag Umum DITOLAK (403) membuka Buku Cuti Dosen di luar wewenangnya (HTML & PDF)
        $this->actingAs($kabagUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => $dosenBiasa->id]))
            ->assertForbidden();

        $this->actingAs($kabagUser)
            ->get(route('pengajuan-cuti.buku-cuti.pdf', ['tahun' => $tahun, 'pegawai_id' => $dosenBiasa->id]))
            ->assertForbidden();

        // 3. Pegawai biasa hanya mode perorangan & DITOLAK membuka pegawai lain
        $this->actingAs($tendikUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun]))
            ->assertOk()
            ->assertViewHas('viewMode', 'perorangan')
            ->assertSee('Tendik Dalam Kabag')
            ->assertDontSee('Dosen Luar Kabag');

        $this->actingAs($tendikUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => $dosenBiasa->id]))
            ->assertForbidden();
    }

    public function test_monitoring_pimpinan_renders_clickable_kpis_modals_and_syncs_pending_statuses(): void
    {
        $tahun = (int) now()->year;
        $today = Carbon::today('Asia/Jakarta');

        $pegawai1 = Pegawai::create([
            'nip'            => '198501012012011001',
            'nama'           => 'Pegawai Pending Atasan Uji',
            'jenis_pegawai'  => 'Tendik',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitTendik->id,
            'status_pegawai' => 'Aktif',
        ]);

        $pegawai2 = Pegawai::create([
            'nip'            => '198902022019032002',
            'nidn_nuptk'     => '0002028902',
            'nama'           => 'Dosen Cuti Melahirkan Uji',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitDosen->id,
            'status_pegawai' => 'Aktif',
        ]);

        // Saldo N-2 rawan hangus untuk pegawai1
        KuotaCutiPegawai::create([
            'pegawai_id'     => $pegawai1->id,
            'tahun'          => $tahun - 2,
            'kuota_awal'     => 12,
            'kuota_terpakai' => 8,
            'sisa_kuota'     => 4,
        ]);

        // 1. Transaksi status STATUS_MENUNGGU_ATASAN (sebelumnya luput dari hitungan!)
        $pendingCuti = PengajuanCuti::create([
            'pegawai_id'      => $pegawai1->id,
            'jenis_cuti'      => 'Cuti Tahunan',
            'tanggal_mulai'   => "{$tahun}-08-10",
            'tanggal_selesai' => "{$tahun}-08-12",
            'jumlah_hari'     => 3,
            'alasan'          => 'Urusan keluarga',
            'status'          => PengajuanCuti::STATUS_MENUNGGU_ATASAN,
        ]);

        // 2. Transaksi Cuti Melahirkan disetujui aktif hari ini
        $todayCuti = PengajuanCuti::create([
            'pegawai_id'      => $pegawai2->id,
            'jenis_cuti'      => 'Cuti Melahirkan',
            'tanggal_mulai'   => $today->copy()->subDay()->toDateString(),
            'tanggal_selesai' => $today->copy()->addDays(2)->toDateString(),
            'jumlah_hari'     => 4,
            'alasan'          => 'Persalinan anak kedua',
            'status'          => 'Disetujui',
        ]);

        $res = $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.monitoring-pimpinan', ['tahun' => $tahun]));

        $res->assertOk()
            ->assertViewHas('totalPegawaiAktif', 2)
            ->assertViewHas('totalCutiTahunIni', 2)
            ->assertViewHas('cutiMenunggu', 1)
            ->assertViewHas('cutiDisetujui', 1)
            ->assertViewHas('cutiHariIni', 1)
            // Link pada 5 KPI Card
            ->assertSee(route('pengajuan-cuti.rekap-kuota', ['tahun' => $tahun]))
            ->assertSee(route('pengajuan-cuti.index', ['tahun' => $tahun, 'status' => 'Menunggu Persetujuan']))
            ->assertSee(route('pengajuan-cuti.index', ['tahun' => $tahun, 'status' => 'Disetujui']))
            ->assertSee(route('pengajuan-cuti.index', ['hari_ini' => 1]))
            // Link klikable pada Rawan Hangus N-2 -> Buku Kendali Cuti
            ->assertSee(route('pengajuan-cuti.buku-cuti', ['pegawai_id' => $pegawai1->id, 'tahun' => $tahun]))
            // Link klikable pada Cuti Khusus -> Show Cuti & Index cuti_khusus
            ->assertSee(route('pengajuan-cuti.show', $todayCuti->id))
            ->assertSee(route('pengajuan-cuti.index', ['tahun' => $tahun, 'cuti_khusus' => 1]))
            // Link klikable pada Unit Kerja & Jenis Cuti
            ->assertSee('openDetail(')
            ->assertSee($this->unitDosen->nama_unit)
            ->assertSee($this->unitTendik->nama_unit);

        // Uji semua endpoint drill-down hasil klik dari Monitoring Pimpinan berfungsi akurat
        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.index', ['tahun' => $tahun, 'unit_kerja_id' => $this->unitDosen->id]))
            ->assertOk()
            ->assertSee('Dosen Cuti Melahirkan Uji')
            ->assertDontSee('Pegawai Pending Atasan Uji');

        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.index', ['tahun' => $tahun, 'status' => 'Menunggu Persetujuan']))
            ->assertOk()
            ->assertSee('Pegawai Pending Atasan Uji')
            ->assertDontSee('Dosen Cuti Melahirkan Uji');

        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.index', ['hari_ini' => 1]))
            ->assertOk()
            ->assertSee('Dosen Cuti Melahirkan Uji')
            ->assertDontSee('Pegawai Pending Atasan Uji');

        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.index', ['tahun' => $tahun, 'cuti_khusus' => 1]))
            ->assertOk()
            ->assertSee('Dosen Cuti Melahirkan Uji')
            ->assertDontSee('Pegawai Pending Atasan Uji');

        // Verifikasi route detail pending cuti bisa dibuka
        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.show', $pendingCuti->id))
            ->assertOk()
            ->assertSee('Pegawai Pending Atasan Uji');

        // Akun Dekan yang melakukan drill-down dari Monitoring Pimpinan ke Index E-Cuti unit Tendik tetap sinkron (tidak kosong)
        $jabDekan = Jabatan::create(['kode_jabatan' => 'DEK-MON', 'nama_jabatan' => 'Dekan', 'unit_kerja_id' => $this->unitDosen->id]);
        $dekanPeg = Pegawai::create([
            'nip'            => '197001011999031001',
            'nidn_nuptk'     => '0001017009',
            'nama'           => 'Prof. Dekan Monitoring Uji',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'jabatan_id'     => $jabDekan->id,
            'unit_kerja_id'  => $this->unitDosen->id,
            'status_pegawai' => 'Aktif',
        ]);
        $dekanUser = User::factory()->create([
            'role_id'              => $this->pimpinanRole->id,
            'pegawai_id'           => $dekanPeg->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($dekanUser)
            ->get(route('pengajuan-cuti.monitoring-pimpinan', ['tahun' => $tahun]))
            ->assertOk()
            ->assertViewHas('cutiDisetujui', 1);

        $this->actingAs($dekanUser)
            ->get(route('pengajuan-cuti.index', ['tahun' => $tahun, 'unit_kerja_id' => $this->unitTendik->id]))
            ->assertOk()
            ->assertSee('Pegawai Pending Atasan Uji');
    }

    public function test_create_form_handles_zero_quota_rekap_kuota_links_and_cancel_atasan_status_and_cache(): void
    {
        $tahun = (int) now()->year;

        $peg = Pegawai::create([
            'nip'            => '199104102020031001',
            'nama'           => 'Pegawai Sisa Nol Uji',
            'jenis_pegawai'  => 'Tendik',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitTendik->id,
            'status_pegawai' => 'Aktif',
        ]);

        $pegUser = User::factory()->create([
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $peg->id,
            'must_change_password' => false,
        ]);

        // Set cache dummy lalu pastikan simpan kuota membersihkannya
        Cache::put('dashboard_workflow_stats', ['dummy' => 1], 300);
        $this->actingAs($this->adminUser)
            ->post(route('pengajuan-cuti.rekap-kuota.simpan'), [
                'pegawai_id'     => $peg->id,
                'tahun'          => $tahun,
                'kuota_awal'     => 12,
                'kuota_terpakai' => 12,
            ])
            ->assertSessionHas('success');

        $this->assertFalse(Cache::has('dashboard_workflow_stats'));
        $this->assertEquals(0, $peg->fresh()->sisa_cuti_tahunan);

        // Halaman Create harus menampilkan data-sisa-n="0" dan fix NaN (tidak memakai `|| 12`)
        $createRes = $this->actingAs($this->adminUser)->get(route('pengajuan-cuti.create'));
        $createRes->assertOk()
            ->assertSee('data-sisa-n="0"', false)
            ->assertSee('Number.isNaN(parsedSisa) ? 12 : parsedSisa', false);

        // Rekap Kuota memiliki tautan ke Buku Kendali Cuti pada nama pegawai
        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.rekap-kuota', ['tahun' => $tahun]))
            ->assertOk()
            ->assertSee(route('pengajuan-cuti.buku-cuti', ['pegawai_id' => $peg->id, 'tahun' => $tahun]));

        // Pembatalan cuti berstatus Menunggu Pertimbangan Atasan diizinkan bagi pemohon
        $cutiAtasan = PengajuanCuti::create([
            'pegawai_id'      => $peg->id,
            'jenis_cuti'      => 'Cuti Sakit',
            'tanggal_mulai'   => "{$tahun}-09-01",
            'tanggal_selesai' => "{$tahun}-09-01",
            'jumlah_hari'     => 1,
            'alasan'          => 'Sakit ringan',
            'status'          => PengajuanCuti::STATUS_MENUNGGU_ATASAN,
        ]);

        $this->actingAs($pegUser)
            ->post(route('pengajuan-cuti.cancel', $cutiAtasan->id))
            ->assertRedirect(route('pengajuan-cuti.index'));

        $this->assertDatabaseHas('pengajuan_cuti', [
            'id'     => $cutiAtasan->id,
            'status' => PengajuanCuti::STATUS_DIBATALKAN,
        ]);
    }

    public function test_multi_leave_tgl_pengajuan_vs_pelaksanaan_and_manual_status_display_across_menus(): void
    {
        $tahun = (int) now()->year;

        $peg = Pegawai::create([
            'nip'            => '198703152014032001',
            'nama'           => 'Pegawai Multi Cuti Uji',
            'jenis_pegawai'  => 'Tendik',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitTendik->id,
            'status_pegawai' => 'Aktif',
        ]);

        // 3 pengajuan cuti dalam 1 tahun (2 manual disetujui tanpa step 1-3 timestamp + 1 TTE)
        $c1 = PengajuanCuti::create([
            'pegawai_id'      => $peg->id,
            'jenis_cuti'      => 'Cuti Tahunan',
            'tanggal_mulai'   => "{$tahun}-02-10",
            'tanggal_selesai' => "{$tahun}-02-12",
            'jumlah_hari'     => 3,
            'alasan'          => 'Cuti pertama tahun berjalan',
            'status'          => 'Disetujui',
            'metode_ttd'      => 'manual',
            'status_arsip'    => 'belum_diarsipkan',
            'approved_at'     => Carbon::create($tahun, 2, 5, 10, 0, 0),
        ]);
        $c1->forceFill(['created_at' => Carbon::create($tahun, 2, 1, 9, 0, 0)])->saveQuietly();

        $c2 = PengajuanCuti::create([
            'pegawai_id'      => $peg->id,
            'jenis_cuti'      => 'Cuti Tahunan',
            'tanggal_mulai'   => "{$tahun}-06-15",
            'tanggal_selesai' => "{$tahun}-06-16",
            'jumlah_hari'     => 2,
            'alasan'          => 'Cuti kedua tahun berjalan',
            'status'          => 'Disetujui',
            'metode_ttd'      => 'manual',
            'status_arsip'    => 'belum_diarsipkan',
            'approved_at'     => Carbon::create($tahun, 6, 10, 10, 0, 0),
        ]);
        $c2->forceFill(['created_at' => Carbon::create($tahun, 6, 5, 9, 0, 0)])->saveQuietly();

        $c3 = PengajuanCuti::create([
            'pegawai_id'      => $peg->id,
            'jenis_cuti'      => 'Cuti Sakit',
            'tanggal_mulai'   => "{$tahun}-10-20",
            'tanggal_selesai' => "{$tahun}-10-20",
            'jumlah_hari'     => 1,
            'alasan'          => 'Kontrol dokter',
            'status'          => 'Disetujui',
            'metode_ttd'      => 'elektronik',
            'status_arsip'    => 'terarsip',
            'approved_at'     => Carbon::create($tahun, 10, 20, 11, 0, 0),
        ]);
        $c3->forceFill(['created_at' => Carbon::create($tahun, 10, 18, 8, 0, 0)])->saveQuietly();

        // 1. Cek helper getCutiRekapBkn memiliki daftar_transaksi terstruktur & tgl_pengajuan backward-compatible
        $rekap = $peg->fresh()->getCutiRekapBkn($tahun);
        $this->assertEquals(3, $rekap['jumlah_transaksi_tahun']);
        $this->assertCount(3, $rekap['daftar_transaksi']);
        $this->assertStringContainsString("10 Feb {$tahun}", $rekap['tgl_pengajuan']);
        $this->assertEquals("01/02/{$tahun}", $rekap['daftar_transaksi'][0]['tgl_pengajuan']);
        $this->assertEquals("10–12 Feb {$tahun}", $rekap['daftar_transaksi'][0]['tgl_pelaksanaan_label']);
        $this->assertEquals('manual', $rekap['daftar_transaksi'][0]['metode_ttd']);
        $this->assertEquals('elektronik', $rekap['daftar_transaksi'][2]['metode_ttd']);

        // 2. E-Cuti Index: tampil badge multi-cuti, Ajuan, Manual/Perlu Scan, TIDAK menampilkan 40% palsu
        $indexRes = $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.index', ['tahun' => $tahun]));
        $indexRes->assertOk()
            ->assertSee('Ke-1/3 di ' . $tahun)
            ->assertSee('Ke-3/3 di ' . $tahun)
            ->assertSee('Perlu Scan')
            ->assertSee('TTE Sah')
            ->assertDontSee('40%');

        // 3. Filter metode_ttd & status_arsip di Index
        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.index', ['tahun' => $tahun, 'metode_ttd' => 'elektronik']))
            ->assertOk()
            ->assertSee('Kontrol dokter')
            ->assertDontSee('Cuti pertama tahun berjalan');

        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.index', ['tahun' => $tahun, 'status_arsip' => 'belum_scan']))
            ->assertOk()
            ->assertSee('Cuti pertama tahun berjalan')
            ->assertDontSee('Kontrol dokter');

        // 4. Buku Kendali Cuti mode semua & perorangan
        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => 'all']))
            ->assertOk()
            ->assertSee("3x di {$tahun} • 6 hk")
            ->assertSee("01/02/{$tahun}")
            ->assertSee("10/02/{$tahun}")
            ->assertSee('Cuti ke-1 dari 3')
            ->assertDontSee('Cuti #1 dari 3');

        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => $peg->id]))
            ->assertOk()
            ->assertSee('Cuti ke-1 dari 3')
            ->assertDontSee('Cuti #1 dari 3')
            ->assertSee("05/06/{$tahun}")
            ->assertSee("18/10/{$tahun}");

        // 5. Rekap Kuota: header bersih tanpa Status ASN, tanpa tanda # / [CT], tampil label bersih + fallback penyesuaian kuota
        $pegAdj = Pegawai::create([
            'nip'            => '197605212014092088',
            'nama'           => 'Pegawai Penyesuaian Uji',
            'jenis_pegawai'  => 'Tendik',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitTendik->id,
            'status_pegawai' => 'Aktif',
        ]);
        KuotaCutiPegawai::create([
            'pegawai_id'          => $pegAdj->id,
            'tahun'               => $tahun,
            'kuota_awal'          => 12,
            'kuota_terpakai'      => 12,
            'sisa_kuota'          => 0,
            'catatan_penyesuaian' => 'Rekap penyesuaian kuota Cuti Tahunan uji (12 hari terpakai)',
        ]);

        $rekapRes = $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.rekap-kuota', ['tahun' => $tahun]));
        $rekapRes->assertOk()
            ->assertSee('Pegawai &amp; NIP', false)
            ->assertDontSee('Pegawai, NIP &amp; Status ASN', false)
            ->assertSee("3x Cuti di {$tahun}")
            ->assertSee('1. Cuti Tahunan')
            ->assertDontSee('#1 [CT]')
            ->assertDontSee('#2 [CT]')
            ->assertSee("1 Feb {$tahun}")
            ->assertSee("10–12 Feb {$tahun}")
            ->assertSee('+1 pengajuan lainnya')
            ->assertSee('Penyesuaian Kuota')
            ->assertSee('Rekap penyesuaian kuota Cuti Tahunan uji (12 hari terpakai)');

        // Pastikan tidak ada badge Manual / TTE di dalam sel Tgl Pengajuan & Pelaksanaan Rekap Kuota
        $rekapHtml = $rekapRes->getContent();
        $this->assertDoesNotMatchRegularExpression('/1\.\s*Cuti Tahunan.*?Manual<\/span>/s', $rekapHtml);
        $this->assertDoesNotMatchRegularExpression('/Cuti Sakit.*?TTE<\/span>/s', $rekapHtml);

        // 6. Monitoring Pimpinan menampilkan strip TTE vs Manual & widget pegawai multi-cuti
        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.monitoring-pimpinan', ['tahun' => $tahun]))
            ->assertOk()
            ->assertSee('Monitoring Jalur Pengesahan')
            ->assertSee('Pegawai dengan Pengajuan Cuti Berulang')
            ->assertSee('Pegawai Multi Cuti Uji')
            ->assertSee('3x');

        // 7. Show page menampilkan Jalur Manual 4-step tracker & bukan 40%
        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.show', $c1->id))
            ->assertOk()
            ->assertSee('Jalur Manual (Basah)')
            ->assertSee('Upload Scan Final');
    }

    public function test_create_manual_leave_and_finalize_manual_with_scan_syncs_all_menus_and_enforces_rbac(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::fake('public');

        $tahun = (int) now()->year;
        $peg = Pegawai::create([
            'nip'            => '199208102020121005',
            'nama'           => 'Pegawai Jalur Manual Uji',
            'jenis_pegawai'  => 'Tendik',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitTendik->id,
            'status_pegawai' => 'Aktif',
        ]);
        $pegUser = User::factory()->create([
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $peg->id,
            'must_change_password' => false,
        ]);

        // 1. Pegawai mengajukan cuti memilih jalur TTD Manual
        $this->actingAs($pegUser)
            ->post(route('pengajuan-cuti.store'), [
                'jenis_cuti'      => 'Cuti Tahunan',
                'tanggal_mulai'   => "{$tahun}-11-02",
                'tanggal_selesai' => "{$tahun}-11-04",
                'alasan'          => 'Keperluan keluarga jalur manual',
                'metode_ttd'      => 'manual',
            ])
            ->assertRedirect(route('pengajuan-cuti.index'));

        $cutiManual = PengajuanCuti::where('pegawai_id', $peg->id)->firstOrFail();
        $this->assertEquals('manual', $cutiManual->metode_ttd);
        $this->assertEquals('Menunggu Persetujuan', $cutiManual->status);

        // 2. Pegawai biasa DITOLAK mengakses endpoint selesaikan-manual
        $fakeScan = \Illuminate\Http\UploadedFile::fake()->create('scan_basah_ttd.pdf', 150, 'application/pdf');
        $this->actingAs($pegUser)
            ->post(route('pengajuan-cuti.selesaikan-manual', $cutiManual->id), [
                'file_arsip_final' => $fakeScan,
            ])
            ->assertForbidden();

        // 3. Admin melihat form selesaikan-manual pada show page
        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.show', $cutiManual->id))
            ->assertOk()
            ->assertSee('Selesaikan &amp; Arsipkan Pengajuan TTD Manual', false)
            ->assertSee(route('pengajuan-cuti.selesaikan-manual', $cutiManual->id), false);

        // 4. Jalur elektronik DITOLAK oleh selesaikan-manual
        $cutiTte = PengajuanCuti::create([
            'pegawai_id'      => $peg->id,
            'jenis_cuti'      => 'Cuti Tahunan',
            'tanggal_mulai'   => "{$tahun}-12-01",
            'tanggal_selesai' => "{$tahun}-12-01",
            'jumlah_hari'     => 1,
            'alasan'          => 'Pengajuan jalur TTE',
            'status'          => 'Menunggu Persetujuan',
            'metode_ttd'      => 'elektronik',
        ]);
        $this->actingAs($this->adminUser)
            ->post(route('pengajuan-cuti.selesaikan-manual', $cutiTte->id), [
                'file_arsip_final' => \Illuminate\Http\UploadedFile::fake()->create('tte_scan.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file_arsip_final');
        $this->assertEquals('Menunggu Persetujuan', $cutiTte->fresh()->status);

        // 5. Admin menyelesaikan pengajuan manual dengan upload scan TTD basah + nomor surat
        $this->actingAs($this->adminUser)
            ->post(route('pengajuan-cuti.selesaikan-manual', $cutiManual->id), [
                'nomor_surat_input' => '077',
                'catatan_manual'    => 'Ditandatangani basah oleh Wadek II',
                'file_arsip_final'  => \Illuminate\Http\UploadedFile::fake()->create('cuti_basah_077.pdf', 180, 'application/pdf'),
            ])
            ->assertRedirect(route('pengajuan-cuti.show', $cutiManual->id))
            ->assertSessionHas('success');

        $cutiManual->refresh();
        $this->assertEquals('Disetujui', $cutiManual->status);
        $this->assertEquals('manual', $cutiManual->metode_ttd);
        $this->assertEquals('terarsip', $cutiManual->status_arsip);
        $this->assertNotNull($cutiManual->file_arsip_final);
        $this->assertStringContainsString('077/UN19.5.1.1.10/KP/', (string) $cutiManual->nomor_surat);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($cutiManual->file_arsip_final);

        // 6. Tercatat di arsip_dokumen & sinkron di seluruh menu
        $this->assertDatabaseHas('arsip_dokumen', [
            'documentable_type' => PengajuanCuti::class,
            'documentable_id'   => $cutiManual->id,
        ]);

        // Sisa kuota cuti tahunan (disetujui + pending agar tidak double-booking) = 12 - 3 - 1 = 8
        $this->assertEquals(12 - $cutiManual->jumlah_hari - $cutiTte->jumlah_hari, $peg->fresh()->sisa_cuti_tahunan);
        // Rekap Kuota BKN hanya menghitung cuti yang sudah Disetujui = 3 hari terpakai, sisa = 9
        $rekapManual = $peg->fresh()->getCutiRekapBkn($tahun);
        $this->assertEquals($cutiManual->jumlah_hari, $rekapManual['n_terpakai']);
        $this->assertEquals(12 - $cutiManual->jumlah_hari, $rekapManual['sisa']);

        // Pusat Arsip Persuratan menampilkan dokumen
        $this->actingAs($this->adminUser)
            ->get(route('arsip-persuratan.index', ['tahun' => $tahun]))
            ->assertOk()
            ->assertSee('077/UN19.5.1.1.10/KP/');

        // Filter terarsip di E-Cuti Index menampilkan dokumen
        $this->actingAs($this->adminUser)
            ->get(route('pengajuan-cuti.index', ['tahun' => $tahun, 'status_arsip' => 'terarsip']))
            ->assertOk()
            ->assertSee('Scan Terarsip')
            ->assertSee('Pegawai Jalur Manual Uji');
    }
}
