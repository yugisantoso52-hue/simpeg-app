<?php

namespace Tests\Feature;

use App\Exports\DukExport;
use App\Models\Golongan;
use App\Models\Jabatan;
use App\Models\Logbook;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Repositories\Eloquent\DashboardRepository;
use App\Repositories\Eloquent\PegawaiRepository;
use App\Services\GajiService;
use App\Services\GoogleDriveGasService;
use App\Services\KelayakanKarirService;
use App\Services\KgbService;
use App\Services\KpService;
use App\Services\LogbookService;
use App\Services\PegawaiCompletenessService;
use App\Services\PegawaiService;
use App\Services\PegawaiStorageService;
use App\Services\SatyalancanaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PegawaiProfilKategoriFormAndSyncTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pimpinanRole;
    protected Role $pegawaiRole;
    protected User $adminUser;
    protected UnitKerja $unitDosen;
    protected UnitKerja $unitTendik;
    protected Jabatan $jabGuruBesar;
    protected Jabatan $jabAsistenAhli;
    protected Jabatan $jabPranata;
    protected Jabatan $jabKebersihan;
    protected Golongan $golPnsIIIc;
    protected Golongan $golPnsIVd;
    protected Golongan $golPppkIX;
    protected Golongan $golPppkX;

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

        $this->unitDosen = UnitKerja::create(['kode_unit' => 'PRODI-S1', 'nama_unit' => 'Program Studi Ilmu Keperawatan', 'urutan' => 1]);
        $this->unitTendik = UnitKerja::create(['kode_unit' => 'TATA-USAHA', 'nama_unit' => 'Bagian Tata Usaha', 'urutan' => 2]);

        $this->jabGuruBesar = Jabatan::firstOrCreate(['kode_jabatan' => 'DOC-GB'], ['nama_jabatan' => 'Guru Besar', 'unit_kerja_id' => $this->unitDosen->id]);
        $this->jabAsistenAhli = Jabatan::firstOrCreate(['kode_jabatan' => 'DOC-AA'], ['nama_jabatan' => 'Asisten Ahli', 'unit_kerja_id' => $this->unitDosen->id]);
        $this->jabPranata = Jabatan::firstOrCreate(['kode_jabatan' => 'TND-PK'], ['nama_jabatan' => 'Pranata Komputer Ahli Pertama', 'unit_kerja_id' => $this->unitTendik->id]);
        $this->jabKebersihan = Jabatan::firstOrCreate(['kode_jabatan' => 'NON-KB'], ['nama_jabatan' => 'Petugas Layanan', 'unit_kerja_id' => $this->unitTendik->id]);

        $this->golPnsIIIc = Golongan::firstOrCreate(['nama_golongan' => 'III/c', 'kategori' => 'PNS'], ['nama_pangkat' => 'Penata', 'urutan' => 11]);
        $this->golPnsIVd = Golongan::firstOrCreate(['nama_golongan' => 'IV/d', 'kategori' => 'PNS'], ['nama_pangkat' => 'Pembina Utama Madya', 'urutan' => 16]);
        $this->golPppkIX = Golongan::where('kategori', 'PPPK')->where('nama_golongan', 'IX')->firstOrFail();
        $this->golPppkX = Golongan::where('kategori', 'PPPK')->where('nama_golongan', 'X')->firstOrFail();
    }

    public function test_create_all_five_employee_profiles_with_pppk_golongan_and_bup_70(): void
    {
        // 1. Dosen PNS (termasuk opsi BUP 70 Guru Besar & jenis_jabatan standar)
        $resDosenPns = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => '197001011998031001',
            'nama'                    => 'Prof. Dr. Ahmad Dosen PNS',
            'email'                   => 'ahmad.dosen.pns@unri.ac.id',
            'nidn_nuptk'              => '0001017001',
            'karpeg_karis_karsu'      => 'A.100200',
            'unit_kerja_id'           => $this->unitDosen->id,
            'jabatan_id'              => $this->jabGuruBesar->id,
            'golongan_id'             => $this->golPnsIVd->id,
            'jenis_jabatan'           => 'Fungsional',
            'mkg_tahun'               => 24,
            'mkg_bulan'               => 3,
            'tanggal_lahir'           => '1970-01-01',
            'tanggal_masuk'           => '1998-03-01',
            'tmt_sk_pertama'          => '1998-03-01',
            'tmt_pangkat_terakhir'    => '2022-04-01',
            'tmt_kgb_terakhir'        => '2024-04-01',
            'batas_usia_pensiun'      => 70,
            'status_pegawai'          => 'Aktif',
        ]);
        $resDosenPns->assertRedirect();
        $resDosenPns->assertSessionHasNoErrors();

        $dosenPns = Pegawai::where('nip', '197001011998031001')->firstOrFail();
        $this->assertSame('Dosen', $dosenPns->jenis_pegawai);
        $this->assertSame('PNS', $dosenPns->status_asn);
        $this->assertSame(70, (int) $dosenPns->batas_usia_pensiun);
        $this->assertSame('Fungsional', $dosenPns->jenis_jabatan);
        $this->assertTrue($dosenPns->isDosen());
        $this->assertTrue($dosenPns->isPns());
        $this->assertTrue($dosenPns->isAsn());
        $this->assertFalse($dosenPns->isPppk());
        $this->assertNotNull($dosenPns->kp_berikutnya);
        $this->assertNotNull($dosenPns->kgb_berikutnya);
        $this->assertNotNull($dosenPns->satyalancana_berikutnya);

        // 2. Dosen PPPK (NIP digit 13..14 = '21', Golongan X Perpres 11/2024, dengan perjanjian kerja)
        $resDosenPppk = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PPPK',
            'nip'                     => '198909172023211029',
            'nama'                    => 'Ns. Yunisman Dosen PPPK',
            'email'                   => 'yunisman.pppk@unri.ac.id',
            'nidn_nuptk'              => '0017098902',
            'unit_kerja_id'           => $this->unitDosen->id,
            'jabatan_id'              => $this->jabAsistenAhli->id,
            'golongan_id'             => $this->golPppkX->id,
            'jenis_jabatan'           => 'Fungsional',
            'mkg_tahun'               => 2,
            'mkg_bulan'               => 0,
            'tanggal_lahir'           => '1989-09-17',
            'tmt_sk_pertama'          => '2023-05-01',
            'tmt_kgb_terakhir'        => '2023-05-01',
            'batas_usia_pensiun'      => 65,
            'jenis_kontrak'           => 'Perjanjian Kerja PPPK 5 Tahun',
            'tanggal_kontrak_mulai'   => now()->subYear()->toDateString(),
            'tanggal_kontrak_selesai' => now()->addDays(20)->toDateString(),
            'status_pegawai'          => 'Aktif',
        ]);
        $resDosenPppk->assertRedirect();
        $resDosenPppk->assertSessionHasNoErrors();

        $dosenPppk = Pegawai::where('nip', '198909172023211029')->firstOrFail();
        $this->assertSame('Dosen', $dosenPppk->jenis_pegawai);
        $this->assertSame('PPPK', $dosenPppk->status_asn);
        $this->assertSame($this->golPppkX->id, (int) $dosenPppk->golongan_id);
        $this->assertTrue($dosenPppk->isDosen());
        $this->assertTrue($dosenPppk->isPppk());
        $this->assertTrue($dosenPppk->isAsn());
        $this->assertFalse($dosenPppk->isPns());
        $this->assertFalse($dosenPppk->isNonAsn());
        $this->assertNull($dosenPppk->kp_berikutnya);
        $this->assertNull($dosenPppk->satyalancana_berikutnya);
        $this->assertNotNull($dosenPppk->kgb_berikutnya);
        // Pastikan Dosen PPPK dengan jenis_kontrak tidak tersingkir dari scope hanyaAsn()
        $this->assertTrue(Pegawai::hanyaAsn()->where('id', $dosenPppk->id)->exists());
        $this->assertTrue(Pegawai::dosenPppk()->where('id', $dosenPppk->id)->exists());

        // 3. Tendik PNS
        $resTendikPns = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PNS',
            'nip'                     => '199105052019031005',
            'nama'                    => 'Budi Tendik PNS',
            'email'                   => 'budi.tendik.pns@unri.ac.id',
            'karpeg_karis_karsu'      => 'B.556677',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabPranata->id,
            'golongan_id'             => $this->golPnsIIIc->id,
            'jenis_jabatan'           => 'Fungsional',
            'tmt_sk_pertama'          => '2019-03-01',
            'tmt_pangkat_terakhir'    => '2023-04-01',
            'tmt_kgb_terakhir'        => '2025-03-01',
            'batas_usia_pensiun'      => 58,
            'status_pegawai'          => 'Aktif',
        ]);
        $resTendikPns->assertRedirect();
        $resTendikPns->assertSessionHasNoErrors();

        $tendikPns = Pegawai::where('nip', '199105052019031005')->firstOrFail();
        $this->assertSame('PNS', $tendikPns->jenis_pegawai);
        $this->assertSame('PNS', $tendikPns->status_asn);
        $this->assertTrue($tendikPns->isTendik());
        $this->assertTrue($tendikPns->isPns());

        // 4. Tendik PPPK
        $resTendikPppk = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PPPK',
            'nip'                     => '199206062024212006',
            'nama'                    => 'Siti Tendik PPPK',
            'email'                   => 'siti.tendik.pppk@unri.ac.id',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabPranata->id,
            'golongan_id'             => $this->golPppkIX->id,
            'jenis_jabatan'           => 'Fungsional',
            'tmt_sk_pertama'          => '2024-03-01',
            'tmt_kgb_terakhir'        => '2024-03-01',
            'batas_usia_pensiun'      => 58,
            'jenis_kontrak'           => 'Perjanjian Kerja PPPK',
            'tanggal_kontrak_mulai'   => '2024-03-01',
            'tanggal_kontrak_selesai' => '2029-02-28',
            'status_pegawai'          => 'Aktif',
        ]);
        $resTendikPppk->assertRedirect();
        $resTendikPppk->assertSessionHasNoErrors();

        $tendikPppk = Pegawai::where('nip', '199206062024212006')->firstOrFail();
        $this->assertSame('PPPK', $tendikPppk->jenis_pegawai);
        $this->assertSame('PPPK', $tendikPppk->status_asn);
        $this->assertTrue($tendikPppk->isTendik());
        $this->assertTrue($tendikPppk->isPppk());

        // 5a. Non-ASN PHL (prefix kode tidak boleh hilang)
        $resPhl = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'non_asn',
            'sub_status'              => 'PHL',
            'nip'                     => 'PHL-FKP-001',
            'nama'                    => 'Andi PHL',
            'email'                   => 'andi.phl@unri.ac.id',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabKebersihan->id,
            'jenis_kontrak'           => 'Kontrak Kerja PHL',
            'tanggal_kontrak_mulai'   => now()->subMonths(11)->toDateString(),
            'tanggal_kontrak_selesai' => now()->addDays(15)->toDateString(),
            'status_pegawai'          => 'Aktif',
        ]);
        $resPhl->assertRedirect();
        $resPhl->assertSessionHasNoErrors();

        $phl = Pegawai::where('nip', 'PHL-FKP-001')->firstOrFail();
        $this->assertSame('PHL', $phl->jenis_pegawai);
        $this->assertSame('Non-ASN', $phl->status_asn);
        $this->assertTrue($phl->isNonAsn());
        $this->assertFalse($phl->isAsn());
        $this->assertFalse(Pegawai::hanyaAsn()->where('id', $phl->id)->exists());

        // 5b. Non-ASN ULP (prefix kode ULP tidak boleh hilang)
        $resUlp = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'non_asn',
            'sub_status'              => 'ULP',
            'nip'                     => 'ULP-FKP-001',
            'nama'                    => 'Doni ULP',
            'email'                   => 'doni.ulp@unri.ac.id',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabKebersihan->id,
            'jenis_kontrak'           => 'Kontrak Kerja ULP',
            'tanggal_kontrak_mulai'   => now()->subMonths(11)->toDateString(),
            'tanggal_kontrak_selesai' => now()->addDays(10)->toDateString(),
            'status_pegawai'          => 'Aktif',
        ]);
        $resUlp->assertRedirect();
        $resUlp->assertSessionHasNoErrors();

        $ulp = Pegawai::where('nip', 'ULP-FKP-001')->firstOrFail();
        $this->assertSame('ULP', $ulp->jenis_pegawai);
        $this->assertSame('Non-ASN', $ulp->status_asn);
        $this->assertTrue($ulp->isNonAsn());
        $this->assertTrue(Pegawai::phl()->where('id', $ulp->id)->exists());
    }

    public function test_edit_profile_switching_clears_incompatible_fields_without_hidden_validation_errors(): void
    {
        $pegawai = Pegawai::create([
            'nip'                     => '198804042015041004',
            'nama'                    => 'Dr. Rian Peralihan',
            'jenis_pegawai'           => 'Dosen',
            'status_asn'              => 'PNS',
            'nidn_nuptk'              => '0004048801',
            'karpeg_karis_karsu'      => 'KPG-9988',
            'angka_kredit'            => 150.5,
            'nomor_pak'               => 'PAK-001',
            'unit_kerja_id'           => $this->unitDosen->id,
            'jabatan_id'              => $this->jabAsistenAhli->id,
            'golongan_id'             => $this->golPnsIIIc->id,
            'mkg_tahun'               => 8,
            'mkg_bulan'               => 2,
            'tmt_sk_pertama'          => '2015-04-01',
            'tmt_pangkat_terakhir'    => '2022-04-01',
            'tmt_kgb_terakhir'        => '2024-04-01',
            'kp_berikutnya'           => '2026-04-01',
            'satyalancana_berikutnya' => '2025-04-01',
            'batas_usia_pensiun'      => 65,
            'status_pegawai'          => 'Aktif',
        ]);

        // Pindah dari Dosen PNS -> Tendik PPPK (termasuk stale data yang dikirim ulang)
        $resSwitchPppk = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PPPK',
            'nip'                     => '198804042024211004',
            'nama'                    => 'Rian Tendik PPPK',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabPranata->id,
            'golongan_id'             => $this->golPppkIX->id,
            'karpeg_karis_karsu'      => 'STALE-KARPEG',
            'nidn_nuptk'              => 'STALE-NIDN',
            'tmt_pangkat_terakhir'    => '2022-04-01',
            'tmt_kgb_terakhir'        => '2024-04-01',
            'batas_usia_pensiun'      => 58,
            'status_pegawai'          => 'Aktif',
        ]);
        $resSwitchPppk->assertRedirect();
        $resSwitchPppk->assertSessionHasNoErrors();

        $pegawai->refresh();
        $this->assertSame('PPPK', $pegawai->jenis_pegawai);
        $this->assertSame('PPPK', $pegawai->status_asn);
        $this->assertSame($this->golPppkIX->id, (int) $pegawai->golongan_id);
        $this->assertNull($pegawai->karpeg_karis_karsu);
        $this->assertNull($pegawai->nidn_nuptk);
        $this->assertNull($pegawai->tmt_pangkat_terakhir);
        $this->assertNull($pegawai->kp_berikutnya);
        $this->assertNull($pegawai->satyalancana_berikutnya);
        $this->assertEquals(0.0, (float) ($pegawai->angka_kredit ?? 0));
        $this->assertNull($pegawai->nomor_pak);

        // Pindah dari Tendik PPPK -> Non-ASN PHL
        $resSwitchPhl = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'non_asn',
            'sub_status'              => 'PHL',
            'nip'                     => 'PHL-FKP-099',
            'nama'                    => 'Rian Non-ASN PHL',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabKebersihan->id,
            'jenis_kontrak'           => 'Kontrak Kerja PHL',
            'status_pegawai'          => 'Aktif',
        ]);
        $resSwitchPhl->assertRedirect();
        $resSwitchPhl->assertSessionHasNoErrors();

        $pegawai->refresh();
        $this->assertSame('PHL', $pegawai->jenis_pegawai);
        $this->assertSame('Non-ASN', $pegawai->status_asn);
        $this->assertSame('PHL-FKP-099', $pegawai->nip);
        $this->assertNull($pegawai->golongan_id);
        $this->assertNull($pegawai->tmt_kgb_terakhir);
        $this->assertNull($pegawai->kgb_berikutnya);
        $this->assertSame(0, (int) $pegawai->mkg_tahun);
        $this->assertSame(0, (int) $pegawai->mkg_bulan);
        $this->assertNull($pegawai->batas_usia_pensiun);
        $this->assertNull($pegawai->tanggal_pensiun);
    }

    public function test_non_asn_optional_login_account_creation_and_collision_safe_emails(): void
    {
        // 1. Tambah PHL tanpa centang create_user_account -> tidak membuat user
        $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'non_asn',
            'sub_status'              => 'PHL',
            'nip'                     => 'PHL-FKP-001',
            'nama'                    => 'PHL Tanpa Akun',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabKebersihan->id,
            'status_pegawai'          => 'Aktif',
        ])->assertSessionHasNoErrors();

        $phlNoUser = Pegawai::where('nip', 'PHL-FKP-001')->firstOrFail();
        $this->assertDatabaseMissing('users', ['pegawai_id' => $phlNoUser->id]);
        $this->assertDatabaseMissing('users', ['email' => 'phlfkp001@staff.unri.ac.id']);

        // 2. Percobaan login dengan kode PHL tanpa akun tidak boleh auto-create user untuk Non-ASN
        auth()->logout();
        $this->flushSession();
        $this->post('/login', [
            'login'    => 'PHL-FKP-001',
            'password' => 'Password',
        ]);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['pegawai_id' => $phlNoUser->id]);

        // 3. Tambah ULP tanpa akun, lalu Edit + centang create_user_account -> email unik ulpfkp001@staff.unri.ac.id
        $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'non_asn',
            'sub_status'              => 'ULP',
            'nip'                     => 'ULP-FKP-001',
            'nama'                    => 'ULP Buat Saat Edit',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabKebersihan->id,
            'status_pegawai'          => 'Aktif',
        ])->assertSessionHasNoErrors();

        $ulp = Pegawai::where('nip', 'ULP-FKP-001')->firstOrFail();
        $this->assertDatabaseMissing('users', ['pegawai_id' => $ulp->id]);

        $this->actingAs($this->adminUser)->put(route('pegawai.update', $ulp->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'non_asn',
            'sub_status'              => 'ULP',
            'nip'                     => 'ULP-FKP-001',
            'nama'                    => 'ULP Buat Saat Edit',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabKebersihan->id,
            'create_user_account'     => '1',
            'status_pegawai'          => 'Aktif',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'pegawai_id' => $ulp->id,
            'email'      => 'ulpfkp001@staff.unri.ac.id',
        ]);

        // 4. Tambah PHL-FKP-002 dengan centang create_user_account -> email unik & bisa login pakai kode
        $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'non_asn',
            'sub_status'              => 'PHL',
            'nip'                     => 'PHL-FKP-002',
            'nama'                    => 'PHL Dengan Akun',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabKebersihan->id,
            'create_user_account'     => '1',
            'status_pegawai'          => 'Aktif',
        ])->assertSessionHasNoErrors();

        $phlWithUser = Pegawai::where('nip', 'PHL-FKP-002')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'pegawai_id' => $phlWithUser->id,
            'email'      => 'phlfkp002@staff.unri.ac.id',
        ]);

        // Login menggunakan kode PHL-FKP-002
        auth()->logout();
        $loginRes = $this->post('/login', [
            'login'    => 'PHL-FKP-002',
            'password' => 'Password',
        ]);
        $loginRes->assertRedirect();
        $this->assertAuthenticatedAs($phlWithUser->user()->first());
    }

    public function test_self_service_edit_prevents_privilege_escalation_while_executive_retained(): void
    {
        $pegawai = Pegawai::create([
            'nip'                => '199301012020011007',
            'nama'               => 'Staf Self Service',
            'jenis_pegawai'      => 'PNS',
            'status_asn'         => 'PNS',
            'unit_kerja_id'      => $this->unitTendik->id,
            'jabatan_id'         => $this->jabPranata->id,
            'golongan_id'        => $this->golPnsIIIc->id,
            'karpeg_karis_karsu' => 'ASLI-KPG',
            'mkg_tahun'          => 5,
            'mkg_bulan'          => 0,
            'tanggal_masuk'      => '2020-01-01',
            'status_pegawai'     => 'Aktif',
        ]);

        $pegawaiUser = User::factory()->create([
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $pegawai->id,
            'must_change_password' => false,
        ]);

        // Self-service memperbarui kolom yang diizinkan (no_hp, unit_kerja_id, karpeg, mkg, tanggal_masuk)
        // sembari mencoba memanipulasi kolom terproteksi (nip, jenis_pegawai, status_asn, status_pegawai,
        // nidn pada Tendik, create_user_account, riwayat_pangkat, tugas_belajar)
        $resSelf = $this->actingAs($pegawaiUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'nip'                     => '999999999999999999',
            'nama'                    => 'Staf Self Service',
            'no_hp'                   => '081234567890',
            'unit_kerja_id'           => $this->unitDosen->id,
            'nidn_nuptk'              => '9999999999',
            'karpeg_karis_karsu'      => 'UPD-KPG-01',
            'mkg_mode'                => 'manual',
            'mkg_tahun'               => 8,
            'mkg_bulan'               => 4,
            'tanggal_masuk'           => '2018-01-01',
            'status_pegawai'          => 'Pensiun',
            'jenis_pegawai'           => 'Dosen',
            'status_asn'              => 'PPPK',
            'create_user_account'     => '1',
            'riwayat_pangkat'         => [
                ['golongan_id' => $this->golPnsIVd->id, 'tmt' => '2025-01-01', 'nomor_sk' => 'SK-FAKE', 'status' => 'aktif'],
            ],
            'tugas_belajar'           => [
                ['jenis_pengembangan' => 'Tugas Belajar', 'jenjang_studi' => 'S3', 'perguruan_tinggi' => 'UI', 'program_studi' => 'Ilkom', 'status_studi' => 'Sedang Studi'],
            ],
        ]);
        $resSelf->assertRedirect();
        $resSelf->assertSessionHasNoErrors();

        $pegawai->refresh();
        // Kolom self-service tersimpan sesuai pembaruan pegawai
        $this->assertSame('081234567890', $pegawai->no_hp);
        $this->assertSame($this->unitDosen->id, (int) $pegawai->unit_kerja_id);
        $this->assertSame('UPD-KPG-01', $pegawai->karpeg_karis_karsu);
        $this->assertSame(8, (int) $pegawai->mkg_tahun);
        $this->assertSame(4, (int) $pegawai->mkg_bulan);
        $this->assertSame('2018-01-01', $pegawai->tanggal_masuk->toDateString());
        // Kolom terproteksi & anti-eskalasi tetap tidak dapat dimanipulasi pegawai biasa
        $this->assertSame('199301012020011007', $pegawai->nip);
        $this->assertNull($pegawai->nidn_nuptk); // Tendik tetap dinetralkan meski mengirim forged jenis_pegawai=Dosen
        $this->assertSame('Aktif', $pegawai->status_pegawai);
        $this->assertSame('PNS', $pegawai->jenis_pegawai);
        $this->assertSame('PNS', $pegawai->status_asn);
        $this->assertSame($this->golPnsIIIc->id, (int) $pegawai->golongan_id);
        $this->assertDatabaseMissing('riwayat_pangkat', ['pegawai_id' => $pegawai->id, 'nomor_sk' => 'SK-FAKE']);
        $this->assertDatabaseMissing('riwayat_pangkat', ['pegawai_id' => $pegawai->id, 'golongan_id' => $this->golPnsIVd->id]);
        $this->assertCount(0, $pegawai->tugasBelajar);

        // Pimpinan eksekutif yang mengelola profilnya sendiri tetap berhak memperbarui data kepegawaian
        $pimpinanPegawai = Pegawai::create([
            'nip'            => '198002022008011008',
            'nama'           => 'Pejabat Pimpinan Eksekutif',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitTendik->id,
            'jabatan_id'     => $this->jabPranata->id,
            'golongan_id'    => $this->golPnsIIIc->id,
            'mkg_tahun'      => 10,
            'mkg_bulan'      => 0,
            'status_pegawai' => 'Aktif',
        ]);

        $pimpinanUser = User::factory()->create([
            'role_id'              => $this->pimpinanRole->id,
            'pegawai_id'           => $pimpinanPegawai->id,
            'must_change_password' => false,
        ]);

        $resPimpinan = $this->actingAs($pimpinanUser)->put(route('pegawai.update', $pimpinanPegawai->id), [
            '_profile_form_submitted' => '1',
            'nip'                     => '198002022008011008',
            'nama'                    => 'Pejabat Pimpinan Eksekutif',
            'unit_kerja_id'           => $this->unitDosen->id,
            'mkg_tahun'               => 12,
            'mkg_bulan'               => 4,
            'jenis_pegawai'           => 'PNS',
            'status_asn'              => 'PNS',
            'status_pegawai'          => 'Aktif',
        ]);
        $resPimpinan->assertRedirect();
        $resPimpinan->assertSessionHasNoErrors();

        $pimpinanPegawai->refresh();
        $this->assertSame($this->unitDosen->id, (int) $pimpinanPegawai->unit_kerja_id);
        $this->assertSame(12, (int) $pimpinanPegawai->mkg_tahun);
    }

    public function test_cross_menu_consistency_across_all_five_profiles(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $dosenPns = Pegawai::create([
            'nip'                     => '197501012000011001',
            'nama'                    => 'Dr. Dosen PNS Cross',
            'jenis_pegawai'           => 'Dosen',
            'status_asn'              => 'PNS',
            'nidn_nuptk'              => '0001017501',
            'karpeg_karis_karsu'      => 'A.778899',
            'unit_kerja_id'           => $this->unitDosen->id,
            'jabatan_id'              => $this->jabGuruBesar->id,
            'golongan_id'             => $this->golPnsIVd->id,
            'mkg_tahun'               => 12,
            'tanggal_lahir'           => '1975-01-01',
            'tanggal_masuk'           => '2000-01-01',
            'tmt_sk_pertama'          => '2000-01-01',
            'tmt_pangkat_terakhir'    => now()->subYears(5)->toDateString(),
            'tmt_kgb_terakhir'        => now()->subYears(3)->toDateString(),
            'batas_usia_pensiun'      => 70,
            'status_pegawai'          => 'Aktif',
        ]);

        $dosenPppk = Pegawai::create([
            'nip'                     => '198909172023211029',
            'nama'                    => 'Ns. Dosen PPPK Cross',
            'jenis_pegawai'           => 'Dosen',
            'status_asn'              => 'PPPK',
            'nidn_nuptk'              => '0017098902',
            'unit_kerja_id'           => $this->unitDosen->id,
            'jabatan_id'              => $this->jabAsistenAhli->id,
            'golongan_id'             => $this->golPppkX->id,
            'mkg_tahun'               => 2,
            'tanggal_lahir'           => '1989-09-17',
            'tanggal_masuk'           => '2023-05-01',
            'tmt_sk_pertama'          => '2023-05-01',
            'tmt_kgb_terakhir'        => now()->subYears(3)->toDateString(),
            'jenis_kontrak'           => 'Perjanjian Kerja PPPK',
            'tanggal_kontrak_selesai' => now()->addDays(12)->toDateString(),
            'status_pegawai'          => 'Aktif',
        ]);

        $tendikPns = Pegawai::create([
            'nip'                  => '199105052010031005',
            'nama'                 => 'Tendik PNS Cross',
            'jenis_pegawai'        => 'PNS',
            'status_asn'           => 'PNS',
            'unit_kerja_id'        => $this->unitTendik->id,
            'jabatan_id'           => $this->jabPranata->id,
            'golongan_id'          => $this->golPnsIIIc->id,
            'mkg_tahun'            => 10,
            'tanggal_masuk'        => '2010-03-01',
            'tmt_sk_pertama'       => '2010-03-01',
            'tmt_pangkat_terakhir' => now()->subYears(5)->toDateString(),
            'tmt_kgb_terakhir'     => now()->subYears(3)->toDateString(),
            'status_pegawai'       => 'Aktif',
        ]);

        $tendikPppk = Pegawai::create([
            'nip'                  => '199206062024212006',
            'nama'                 => 'Tendik PPPK Cross',
            'jenis_pegawai'        => 'PPPK',
            'status_asn'           => 'PPPK',
            'unit_kerja_id'        => $this->unitTendik->id,
            'jabatan_id'           => $this->jabPranata->id,
            'golongan_id'          => $this->golPppkIX->id,
            'mkg_tahun'            => 2,
            'tanggal_masuk'        => '2024-03-01',
            'tmt_sk_pertama'       => '2024-03-01',
            'tmt_kgb_terakhir'     => now()->subYears(3)->toDateString(),
            'status_pegawai'       => 'Aktif',
        ]);

        $phl = Pegawai::create([
            'nip'                     => 'PHL-FKP-001',
            'nama'                    => 'Staf PHL Cross',
            'jenis_pegawai'           => 'PHL',
            'status_asn'              => 'Non-ASN',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabKebersihan->id,
            'tanggal_masuk'           => now()->subYears(12)->toDateString(),
            'tmt_sk_pertama'          => now()->subYears(12)->toDateString(),
            'jenis_kontrak'           => 'Kontrak Kerja PHL',
            'tanggal_kontrak_selesai' => now()->addDays(15)->toDateString(),
            'status_pegawai'          => 'Aktif',
        ]);

        $ulp = Pegawai::create([
            'nip'                     => 'ULP-FKP-001',
            'nama'                    => 'Staf ULP Cross',
            'jenis_pegawai'           => 'ULP',
            'status_asn'              => 'Non-ASN',
            'unit_kerja_id'           => $this->unitTendik->id,
            'jabatan_id'              => $this->jabKebersihan->id,
            'jenis_kontrak'           => 'Kontrak Kerja ULP',
            'tanggal_kontrak_selesai' => now()->addDays(20)->toDateString(),
            'status_pegawai'          => 'Aktif',
        ]);

        // 1. DashboardRepository & PegawaiRepository statistics
        $dashStats = app(DashboardRepository::class)->getStatistics();
        $this->assertSame(6, $dashStats['total']);
        $this->assertSame(4, $dashStats['asn']);
        $this->assertSame(2, $dashStats['non_asn']);
        $this->assertSame(1, $dashStats['dosen_pns']);
        $this->assertSame(1, $dashStats['dosen_pppk']);
        $this->assertSame(1, $dashStats['tendik_pns']);
        $this->assertSame(1, $dashStats['tendik_pppk']);
        $this->assertSame(2, $dashStats['phl']);

        $repo = app(PegawaiRepository::class);
        $repoStats = $repo->getStatistics();
        $this->assertSame(6, $repoStats['total']);
        $this->assertSame(1, $repoStats['dosen_pppk']);
        $this->assertSame(2, $repoStats['non_asn']);
        $this->assertSame(1, $repo->searchFiltered(null, 'dosen_pppk')->total());

        // 2. Controller kategori pages
        $this->actingAs($this->adminUser)->get(route('kepegawaian.dosen.index', ['filter' => 'pppk']))
            ->assertStatus(200)
            ->assertSee('Ns. Dosen PPPK Cross')
            ->assertDontSee('Dr. Dosen PNS Cross');
        $this->actingAs($this->adminUser)->get(route('kepegawaian.tendik.index', ['filter' => 'pppk']))
            ->assertStatus(200)
            ->assertSee('Tendik PPPK Cross');
        $this->actingAs($this->adminUser)->get(route('kepegawaian.phl.index'))
            ->assertStatus(200)
            ->assertSee('Staf PHL Cross')
            ->assertSee('Staf ULP Cross');

        // 3. DUK Grouping & Excel Export
        $dukData = app(PegawaiService::class)->getDukData(null, $this->adminUser, true);
        $this->assertTrue($dukData['dosenPppkList']->contains('id', $dosenPppk->id));
        $this->assertFalse($dukData['dosenPnsList']->contains('id', $dosenPppk->id));
        $this->assertTrue($dukData['phlList']->contains('id', $ulp->id));
        $this->assertTrue($dukData['phlList']->contains('id', $phl->id));

        $dukRows = (new DukExport())->collection();
        $this->assertTrue($dukRows->contains(fn ($r) => is_array($r)
            && str_contains((string) ($r['nip'] ?? ''), $dosenPppk->nip)
            && ($r['kategori'] ?? '') === 'Dosen PPPK'
        ));

        // 4. Career eligibility guards (KP & Satyalancana = PNS only; KGB = ASN only)
        $kelayakan = app(KelayakanKarirService::class);
        $kpService = app(KpService::class);
        $kgbService = app(KgbService::class);
        $slService = app(SatyalancanaService::class);

        $this->assertTrue($kpService->cekKelayakanKp($dosenPns));
        $this->assertFalse($kpService->cekKelayakanKp($dosenPppk));
        $this->assertFalse($kpService->cekKelayakanKp($phl));
        $this->assertFalse($kelayakan->evaluasiKp($dosenPppk)['is_pns']);

        $this->assertTrue($kgbService->cekKelayakanKgb($dosenPppk));
        $this->assertTrue($kelayakan->evaluasiKgb($dosenPppk)['is_eligible_role']);
        $this->assertFalse($kgbService->cekKelayakanKgb($phl));
        $this->assertFalse($kelayakan->evaluasiKgb($phl)['is_eligible_role']);

        $this->assertNotNull($slService->cekKelayakanSatyalancana($dosenPns));
        $this->assertNull($slService->cekKelayakanSatyalancana($dosenPppk));
        $this->assertNull($slService->cekKelayakanSatyalancana($phl));

        // 5. GajiService: Dosen PPPK memakai tabel PPPK Perpres 11/2024 & normalizeGolonganPns() valid
        $this->assertSame(GajiService::getGajiPppk('X', 2), GajiService::hitungGajiPegawai($dosenPppk, 2));
        $this->assertSame(GajiService::getGajiPns('III/c', 0), GajiService::getGajiPns('iii/c', 0));

        // 6. PegawaiCompletenessService adaptif
        $compPppk = PegawaiCompletenessService::calculate($dosenPppk->fresh());
        $compPhl = PegawaiCompletenessService::calculate($phl->fresh());
        $missingPppkLabels = collect($compPppk['missing_items'])->pluck('label')->all();
        $missingPhlLabels = collect($compPhl['missing_items'])->pluck('label')->all();
        $this->assertNotContains('Upload Fotocopy / Scan KARPEG', $missingPppkLabels);
        $this->assertNotContains('Upload PDF SK Pangkat Terakhir', $missingPppkLabels);
        $this->assertNotContains('Minimal 1 Riwayat Nilai SKP', $missingPhlLabels);
        $this->assertNotContains('Pangkat / Golongan', $missingPhlLabels);

        // 7. Storage & Google Drive folders preserve Non-ASN prefix and Dosen PPPK classification
        $driveService = new GoogleDriveGasService();
        $this->assertSame('2. DOSEN PPPK', $driveService->resolveKategoriFolder($dosenPppk));
        $this->assertSame('4. TENDIK PPPK', $driveService->resolveKategoriFolder($tendikPppk));
        $this->assertSame('5. PHL', $driveService->resolveKategoriFolder($ulp));

        $storedPath = PegawaiStorageService::store(
            UploadedFile::fake()->create('kontrak.pdf', 100, 'application/pdf'),
            $ulp,
            'sk_pertama'
        );
        $this->assertStringContainsString('TENDIK/NON_ASN/ULP-FKP-001', $storedPath);

        // 8. LogbookService filter kategori terpadu
        foreach ([$dosenPppk, $tendikPppk, $ulp] as $emp) {
            Logbook::create([
                'pegawai_id'         => $emp->id,
                'user_id'            => $this->adminUser->id,
                'tanggal'            => now()->toDateString(),
                'jam_mulai'          => '08:00',
                'jam_selesai'        => '09:00',
                'durasi_menit'       => 60,
                'kategori_kegiatan'  => 'Tugas Pokok',
                'aktivitas'          => 'Logbook ' . $emp->nama,
                'deskripsi_kegiatan' => 'Uji sinkronisasi',
                'status'             => Logbook::STATUS_DISETUJUI,
            ]);
        }
        $logbookService = app(LogbookService::class);
        $this->assertSame(1, $logbookService->getAdminQuery(kategoriPegawai: 'dosen_pppk')->count());
        $this->assertSame(1, $logbookService->getAdminQuery(kategoriPegawai: 'tendik_pppk')->count());
        $this->assertSame(1, $logbookService->getAdminQuery(kategoriPegawai: 'ulp')->count());

        // 9. Artisan simpeg:cek-kontrak mencakup PPPK, PHL, dan ULP
        $exitCode = Artisan::call('simpeg:cek-kontrak');
        $this->assertSame(0, $exitCode);
        $artisanOut = Artisan::output();
        $this->assertStringContainsString('198909172023211029', $artisanOut);
        $this->assertStringContainsString('PHL-FKP-001', $artisanOut);
        $this->assertStringContainsString('ULP-FKP-001', $artisanOut);

        // 10. Detail Profil & PDF Profil rendering across profiles
        $this->actingAs($this->adminUser)->get(route('pegawai.show', $dosenPppk->id))
            ->assertStatus(200)
            ->assertSee('NI PPPK')
            ->assertSee('Dosen PPPK')
            ->assertDontSee('KARPEG / KARIS / KARSU');

        $this->actingAs($this->adminUser)->get(route('pegawai.show', $ulp->id))
            ->assertStatus(200)
            ->assertSee('Kode ULP')
            ->assertSee('Non-ASN (ULP)')
            ->assertDontSee('6. Riwayat Pangkat / Golongan');

        $pdfHtmlPppk = view('exports.pdf.profil_pegawai', ['pegawai' => $dosenPppk])->render();
        $this->assertStringContainsString('NI PPPK', $pdfHtmlPppk);
        $this->assertStringContainsString('Dosen PPPK', $pdfHtmlPppk);
    }
}
