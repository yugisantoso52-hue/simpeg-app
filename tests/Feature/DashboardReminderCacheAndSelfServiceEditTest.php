<?php

namespace Tests\Feature;

use App\Models\Golongan;
use App\Models\Jabatan;
use App\Models\KelompokPenugasan;
use App\Models\Pegawai;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPangkat;
use App\Models\RiwayatStrSip;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardReminderCacheAndSelfServiceEditTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pegawaiRole;
    protected UnitKerja $unitKeuKepeg;
    protected UnitKerja $unitAkademik;
    protected Jabatan $jabPenata;
    protected Jabatan $jabPengelola;
    protected Jabatan $jabLektor;
    protected Jabatan $jabDekan;
    protected Jabatan $jabKabag;
    protected Golongan $golPnsIIIc;
    protected Golongan $golPnsIIId;
    protected Golongan $golPppkIX;
    protected Golongan $golPppkX;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->pegawaiRole = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);

        $this->unitKeuKepeg = UnitKerja::create([
            'kode_unit' => 'PKK',
            'nama_unit' => 'Pokja Keuangan dan Kepegawaian',
        ]);
        $this->unitAkademik = UnitKerja::create([
            'kode_unit' => 'PAK',
            'nama_unit' => 'Pokja Akademik dan Kemahasiswaan',
        ]);

        $this->jabPenata = Jabatan::create([
            'kode_jabatan'     => 'PLO',
            'nama_jabatan'     => 'Penata Layanan Operasional',
            'kelas_jabatan'    => 7,
            'kelompok_jabatan' => 'Pelaksana & Administrasi',
            'unit_kerja_id'    => $this->unitKeuKepeg->id,
        ]);
        $this->jabPengelola = Jabatan::create([
            'kode_jabatan'     => 'PGLO',
            'nama_jabatan'     => 'Pengelola Layanan Operasional',
            'kelas_jabatan'    => 6,
            'kelompok_jabatan' => 'Pelaksana & Administrasi',
            'unit_kerja_id'    => $this->unitAkademik->id,
        ]);
        $this->jabLektor = Jabatan::create([
            'kode_jabatan'     => 'LEK',
            'nama_jabatan'     => 'Lektor',
            'kelas_jabatan'    => 9,
            'kelompok_jabatan' => 'Jabatan Fungsional Dosen',
            'unit_kerja_id'    => $this->unitAkademik->id,
        ]);
        $this->jabDekan = Jabatan::create([
            'kode_jabatan'     => 'DEK',
            'nama_jabatan'     => 'Dekan',
            'kelas_jabatan'    => 14,
            'kelompok_jabatan' => 'Pimpinan Fakultas',
            'unit_kerja_id'    => $this->unitKeuKepeg->id,
        ]);
        $this->jabKabag = Jabatan::create([
            'kode_jabatan'     => 'KBG',
            'nama_jabatan'     => 'Kepala Bagian Umum',
            'kelas_jabatan'    => 11,
            'kelompok_jabatan' => 'Tenaga Kependidikan & Tata Usaha',
            'unit_kerja_id'    => $this->unitKeuKepeg->id,
        ]);

        $this->golPnsIIIc = Golongan::create([
            'nama_golongan' => 'III/c',
            'nama_pangkat'  => 'Penata',
            'kategori'      => 'PNS',
            'urutan'        => 11,
        ]);
        $this->golPnsIIId = Golongan::create([
            'nama_golongan' => 'III/d',
            'nama_pangkat'  => 'Penata Tingkat I',
            'kategori'      => 'PNS',
            'urutan'        => 12,
        ]);
        $this->golPppkIX = Golongan::create([
            'nama_golongan' => 'IX',
            'nama_pangkat'  => 'Golongan IX',
            'kategori'      => 'PPPK',
            'urutan'        => 109,
        ]);
        $this->golPppkX = Golongan::create([
            'nama_golongan' => 'X',
            'nama_pangkat'  => 'Golongan X',
            'kategori'      => 'PPPK',
            'urutan'        => 110,
        ]);
    }

    public function test_dashboard_reminder_and_charts_stay_consistent_across_repeated_file_cache_hits(): void
    {
        $prevStore = config('cache.default');
        $prevSerializable = config('cache.serializable_classes');

        config([
            'cache.default'              => 'file',
            'cache.serializable_classes' => false,
        ]);
        Cache::setDefaultDriver('file');
        Cache::flush();

        try {
            $now = Carbon::now('Asia/Jakarta')->startOfDay();

            $pnsDueAll = Pegawai::create([
                'nip'                     => '196902011995011001',
                'nama'                    => 'Pegawai Reminder Lengkap',
                'jenis_pegawai'           => 'PNS',
                'status_asn'              => 'PNS',
                'status_pegawai'          => 'Aktif',
                'unit_kerja_id'           => $this->unitKeuKepeg->id,
                'jabatan_id'              => $this->jabPenata->id,
                'golongan_id'             => $this->golPnsIIIc->id,
                'pendidikan_terakhir'     => 'S1',
                'tanggal_lahir'           => $now->copy()->subYears(58)->addMonths(2)->toDateString(),
                'batas_usia_pensiun'      => 58,
                'tmt_kgb_terakhir'        => $now->copy()->subYears(2)->addDays(20)->toDateString(),
                'tmt_pangkat_terakhir'    => $now->copy()->subYears(4)->addDays(25)->toDateString(),
                'satyalancana_berikutnya' => $now->copy()->addDays(30)->toDateString(),
            ]);

            RiwayatStrSip::create([
                'pegawai_id'       => $pnsDueAll->id,
                'jenis_dokumen'    => 'STR',
                'nomor_registrasi' => 'STR-001',
                'tanggal_terbit'   => $now->copy()->subYears(4)->toDateString(),
                'tanggal_berakhir' => $now->copy()->addDays(45)->toDateString(),
                'is_seumur_hidup'  => false,
            ]);

            $service = app(DashboardService::class);

            // Jalankan 3 kali berturut-turut: Run 1 (cache miss) -> Run 2 (cache hit) -> Run 3 (cache hit)
            for ($run = 1; $run <= 3; $run++) {
                $rem = $service->reminder();
                $this->assertCount(1, $rem['kgb'], "Run {$run}: KGB reminder should stay 1 (no flip-flop)");
                $this->assertCount(1, $rem['kp'], "Run {$run}: KP reminder should stay 1 (no flip-flop)");
                $this->assertCount(1, $rem['pensiun'], "Run {$run}: Pensiun reminder should stay 1 (no flip-flop)");
                $this->assertCount(1, $rem['satyalancana'], "Run {$run}: Satyalancana reminder should stay 1 (no flip-flop)");
                $this->assertCount(1, $rem['str_sip'], "Run {$run}: STR/SIP reminder should stay 1 (no flip-flop)");
                $this->assertSame('Pegawai Reminder Lengkap', $rem['kgb']->first()->nama);

                $gol = $service->grafikGolongan();
                $pend = $service->grafikPendidikan();
                $unit = $service->grafikUnit();

                $this->assertGreaterThanOrEqual(1, $gol->count(), "Run {$run}: grafikGolongan should not corrupt");
                $this->assertGreaterThanOrEqual(1, $pend->count(), "Run {$run}: grafikPendidikan should not corrupt");
                $this->assertSame('S1', $pend->first()->pendidikan_terakhir);
                $this->assertGreaterThanOrEqual(1, $unit->count(), "Run {$run}: grafikUnit should not corrupt");
            }
        } finally {
            Cache::flush();
            config([
                'cache.default'              => $prevStore,
                'cache.serializable_classes' => $prevSerializable,
            ]);
            Cache::setDefaultDriver($prevStore);
        }
    }

    public function test_dashboard_reminder_self_heals_from_corrupted_incomplete_class_cache(): void
    {
        $prevStore = config('cache.default');
        $prevSerializable = config('cache.serializable_classes');

        config([
            'cache.default'              => 'file',
            'cache.serializable_classes' => false,
        ]);
        Cache::setDefaultDriver('file');
        Cache::flush();

        try {
            $now = Carbon::now('Asia/Jakarta')->startOfDay();

            Pegawai::create([
                'nip'              => '198001012010011009',
                'nama'             => 'Pegawai Self Heal Cache',
                'jenis_pegawai'    => 'PNS',
                'status_asn'       => 'PNS',
                'status_pegawai'   => 'Aktif',
                'unit_kerja_id'    => $this->unitKeuKepeg->id,
                'jabatan_id'       => $this->jabPenata->id,
                'golongan_id'      => $this->golPnsIIIc->id,
                'tmt_kgb_terakhir' => $now->copy()->subYears(2)->addDays(15)->toDateString(),
            ]);

            // Simulasikan cache lama yang masih menyimpan Collection -> akan menjadi __PHP_Incomplete_Class saat dibaca
            Cache::put('dashboard_reminder', [
                'kgb'          => collect([(object) ['id' => 999, 'nama' => 'Legacy']]),
                'kp'           => collect(),
                'pensiun'      => collect(),
                'satyalancana' => collect(),
                'str_sip'      => collect(),
            ], now()->addMinutes(3));

            $service = app(DashboardService::class);
            $remRun1 = $service->reminder();
            $remRun2 = $service->reminder();

            $this->assertCount(1, $remRun1['kgb']);
            $this->assertSame('Pegawai Self Heal Cache', $remRun1['kgb']->first()->nama);
            $this->assertCount(1, $remRun2['kgb']);
            $this->assertSame('Pegawai Self Heal Cache', $remRun2['kgb']->first()->nama);
        } finally {
            Cache::flush();
            config([
                'cache.default'              => $prevStore,
                'cache.serializable_classes' => $prevSerializable,
            ]);
            Cache::setDefaultDriver($prevStore);
        }
    }

    public function test_dashboard_http_page_keeps_reminder_consistent_across_three_file_cache_requests(): void
    {
        $prevStore = config('cache.default');
        $prevSerializable = config('cache.serializable_classes');

        config([
            'cache.default'              => 'file',
            'cache.serializable_classes' => false,
        ]);
        Cache::setDefaultDriver('file');
        Cache::flush();

        try {
            $now = Carbon::now('Asia/Jakarta')->startOfDay();
            Pegawai::create([
                'nip'              => '198505052010011005',
                'nama'             => 'Pegawai KGB Dashboard Stabil',
                'jenis_pegawai'    => 'PNS',
                'status_asn'       => 'PNS',
                'status_pegawai'   => 'Aktif',
                'unit_kerja_id'    => $this->unitKeuKepeg->id,
                'jabatan_id'       => $this->jabPenata->id,
                'golongan_id'      => $this->golPnsIIIc->id,
                'tmt_kgb_terakhir' => $now->copy()->subYears(2)->addDays(10)->toDateString(),
            ]);

            $admin = User::factory()->create([
                'role_id'              => $this->adminRole->id,
                'must_change_password' => false,
            ]);

            for ($i = 1; $i <= 3; $i++) {
                $response = $this->actingAs($admin)->get(route('dashboard'));
                $response->assertOk();
                $response->assertSee('Pusat Reminder Transaksi Kepegawaian');
                $response->assertSee('Pegawai KGB Dashboard Stabil');
            }
        } finally {
            Cache::flush();
            config([
                'cache.default'              => $prevStore,
                'cache.serializable_classes' => $prevSerializable,
            ]);
            Cache::setDefaultDriver($prevStore);
        }
    }

    public function test_tendik_pppk_self_service_can_edit_kepegawaian_and_administrasi_fields(): void
    {
        $atasan = Pegawai::create([
            'nip'            => '197507122005011001',
            'nama'           => 'Kepala Bagian Umum',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitKeuKepeg->id,
            'jabatan_id'     => $this->jabKabag->id,
        ]);

        $pppk = Pegawai::create([
            'nip'            => '199104122024211005',
            'nama'           => 'Staf Tendik PPPK',
            'jenis_pegawai'  => 'PPPK',
            'status_asn'     => 'PPPK',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitKeuKepeg->id,
            'jabatan_id'     => $this->jabPenata->id,
            'golongan_id'    => null,
            'mkg_tahun'      => 0,
            'mkg_bulan'      => 0,
        ]);

        // Ada riwayat jabatan aktif sebelumnya agar memastikan syncPegawaiFromHistories tidak menimpa balik
        RiwayatJabatan::create([
            'pegawai_id'    => $pppk->id,
            'jabatan_id'    => $this->jabPenata->id,
            'unit_kerja_id' => $this->unitKeuKepeg->id,
            'tmt_jabatan'   => '2024-03-01',
            'status'        => 'aktif',
        ]);

        $user = User::factory()->create([
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $pppk->id,
            'must_change_password' => false,
        ]);

        // 1. Verifikasi halaman Edit: field Data Kepegawaian & Administrasi terbuka, NIP & Status Pegawai tetap terkunci
        $editResponse = $this->actingAs($user)->get(route('pegawai.edit', $pppk->id));
        $editResponse->assertOk();
        $html = $editResponse->getContent();
        $this->assertMatchesRegularExpression('/<select[^>]*id="field_unit_kerja_id"(?![^>]*disabled)/', $html);
        $this->assertMatchesRegularExpression('/<select[^>]*id="field_jabatan_id"(?![^>]*disabled)/', $html);
        $this->assertStringContainsString('[Khusus Verifikasi SK]', $html);
        $this->assertStringContainsString('Hitung ulang dari TMT', $html);

        // 2. Submit perubahan Data Kepegawaian & Administrasi oleh Tendik PPPK sendiri
        $updateResponse = $this->actingAs($user)->put(route('pegawai.update', $pppk->id), [
            '_profile_form_submitted' => '1',
            'nama'                    => 'Staf Tendik PPPK',
            'unit_kerja_id'           => $this->unitAkademik->id,
            'jabatan_id'              => $this->jabPengelola->id,
            'golongan_id'             => $this->golPppkIX->id,
            'atasan_id'               => $atasan->id,
            'pejabat_penilai_id'      => $atasan->id,
            'atasan_cuti_id'          => $atasan->id,
            'jenis_jabatan'           => 'Pelaksana',
            'mkg_mode'                => 'manual',
            'mkg_tahun'               => 2,
            'mkg_bulan'               => 6,
            'tanggal_masuk'           => '2024-03-01',
            'tmt_sk_pertama'          => '2024-03-01',
            'nomor_sk_pertama'        => 'SK-PPPK-2024/01',
            'tmt_kgb_terakhir'        => '2026-03-01',
            'jenis_kontrak'           => 'PPPK Penuh Waktu',
            'tanggal_kontrak_mulai'   => '2024-03-01',
            'tanggal_kontrak_selesai' => '2029-02-28',
            'batas_usia_pensiun'      => 58,
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHasNoErrors();

        $pppk->refresh();
        $this->assertSame($this->unitAkademik->id, (int) $pppk->unit_kerja_id);
        $this->assertSame($this->jabPengelola->id, (int) $pppk->jabatan_id);
        $this->assertSame($this->golPppkIX->id, (int) $pppk->golongan_id);
        $this->assertSame($atasan->id, (int) $pppk->atasan_id);
        $this->assertSame($atasan->id, (int) $pppk->pejabat_penilai_id);
        $this->assertSame($atasan->id, (int) $pppk->atasan_cuti_id);
        $this->assertSame('Pelaksana', $pppk->jenis_jabatan);
        $this->assertSame(2, (int) $pppk->mkg_tahun);
        $this->assertSame(6, (int) $pppk->mkg_bulan);
        $this->assertSame('2026-03-01', $pppk->tmt_kgb_terakhir?->toDateString());
        $this->assertSame('PPPK Penuh Waktu', $pppk->jenis_kontrak);
        $this->assertSame('2029-02-28', $pppk->tanggal_kontrak_selesai?->toDateString());

        // Riwayat jabatan aktif juga tersinkron tanpa menimpa kembali ke jabatan lama
        $activeRiwayat = $pppk->riwayatJabatan()->where('status', 'aktif')->first();
        $this->assertNotNull($activeRiwayat);
        $this->assertSame($this->jabPengelola->id, (int) $activeRiwayat->jabatan_id);
        $this->assertSame($this->unitAkademik->id, (int) $activeRiwayat->unit_kerja_id);
    }

    public function test_pegawai_self_service_blocks_structural_jabatan_self_supervisor_and_admin_locked_fields(): void
    {
        $spmf = KelompokPenugasan::firstOrCreate(
            ['kode' => 'spmf_ketua_test'],
            [
                'kategori'  => 'spmf',
                'nama'      => 'Kepala SPMF Test',
                'is_active' => true,
            ]
        );

        $pegawai = Pegawai::create([
            'nip'            => '199202022024211002',
            'nama'           => 'Pegawai Uji Keamanan',
            'jenis_pegawai'  => 'PPPK',
            'status_asn'     => 'PPPK',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitKeuKepeg->id,
            'jabatan_id'     => $this->jabPenata->id,
            'golongan_id'    => $this->golPppkIX->id,
        ]);

        $user = User::factory()->create([
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $pegawai->id,
            'must_change_password' => false,
        ]);

        // 1. Mencoba menunjuk diri sendiri sebagai atasan harus ditolak validasi
        $selfSupRes = $this->actingAs($user)->put(route('pegawai.update', $pegawai->id), [
            'nama'      => 'Pegawai Uji Keamanan',
            'atasan_id' => $pegawai->id,
        ]);
        $selfSupRes->assertSessionHasErrors('atasan_id');

        // 2. Mencoba eskalasi ke jabatan struktural Dekan + ubah NIP, status_pegawai, status_asn, tanggal_pensiun, dan SPMF
        $escalationRes = $this->actingAs($user)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'nip'                     => '199999999999999999',
            'nama'                    => 'Pegawai Uji Keamanan',
            'jabatan_id'              => $this->jabDekan->id,
            'status_pegawai'          => 'Pensiun',
            'status_asn'              => 'PNS',
            'jenis_pegawai'           => 'Dosen',
            'tanggal_pensiun'         => '2035-01-01',
            'penugasan_submitted'     => '1',
            'penugasan'               => [
                ['kelompok_penugasan_id' => $spmf->id, 'peran' => 'Ketua'],
            ],
        ]);
        $escalationRes->assertRedirect();
        $escalationRes->assertSessionHasNoErrors();

        $pegawai->refresh();
        $this->assertSame('199202022024211002', $pegawai->nip);
        $this->assertSame($this->jabPenata->id, (int) $pegawai->jabatan_id);
        $this->assertSame('Aktif', $pegawai->status_pegawai);
        $this->assertSame('PPPK', $pegawai->status_asn);
        $this->assertSame('PPPK', $pegawai->jenis_pegawai);
        $this->assertNull($pegawai->tanggal_pensiun);
        $this->assertDatabaseMissing('pegawai_penugasan', [
            'pegawai_id'            => $pegawai->id,
            'kelompok_penugasan_id' => $spmf->id,
        ]);
    }

    public function test_pns_self_service_can_update_golongan_and_pangkat_tmt_even_with_existing_riwayat_pangkat(): void
    {
        $dosen = Pegawai::create([
            'nip'                  => '198403152010011004',
            'nama'                 => 'Dosen PNS Self Service',
            'jenis_pegawai'        => 'Dosen',
            'status_asn'           => 'PNS',
            'status_pegawai'       => 'Aktif',
            'unit_kerja_id'        => $this->unitAkademik->id,
            'jabatan_id'           => $this->jabLektor->id,
            'golongan_id'          => $this->golPnsIIIc->id,
            'tmt_pangkat_terakhir' => '2020-04-01',
        ]);

        RiwayatPangkat::create([
            'pegawai_id'  => $dosen->id,
            'golongan_id' => $this->golPnsIIIc->id,
            'tmt'         => '2020-04-01',
            'status'      => 'aktif',
        ]);

        $user = User::factory()->create([
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $dosen->id,
            'must_change_password' => false,
        ]);

        $res = $this->actingAs($user)->put(route('pegawai.update', $dosen->id), [
            '_profile_form_submitted'   => '1',
            'nama'                      => 'Dosen PNS Self Service',
            'nidn_nuptk'                => '0015038401',
            'karpeg_karis_karsu'        => 'KPG-2026-01',
            'golongan_id'               => $this->golPnsIIId->id,
            'tmt_pangkat_terakhir'      => '2024-04-01',
            'nomor_sk_pangkat_terakhir' => 'SK-KP-2024',
            'angka_kredit'              => 325.5,
        ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $dosen->refresh();
        $this->assertSame('0015038401', $dosen->nidn_nuptk);
        $this->assertSame('KPG-2026-01', $dosen->karpeg_karis_karsu);
        $this->assertSame($this->golPnsIIId->id, (int) $dosen->golongan_id);
        $this->assertSame('2024-04-01', $dosen->tmt_pangkat_terakhir?->toDateString());
        $this->assertSame('2028-04-01', $dosen->kp_berikutnya?->toDateString());
        $this->assertEquals(325.5, (float) $dosen->angka_kredit);

        $activePangkat = $dosen->riwayatPangkat()->where('status', 'aktif')->first();
        $this->assertSame($this->golPnsIIId->id, (int) $activePangkat->golongan_id);
        $this->assertSame('2024-04-01', Carbon::parse($activePangkat->tmt)->toDateString());
    }
}
