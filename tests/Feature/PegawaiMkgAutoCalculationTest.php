<?php

namespace Tests\Feature;

use App\Models\Golongan;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PegawaiMkgAutoCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pegawaiRole;
    protected User $adminUser;
    protected UnitKerja $unitKerja;
    protected Jabatan $jabatan;
    protected Golongan $golPns;
    protected Golongan $golPppk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->pegawaiRole = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);
        $this->adminUser = User::factory()->create([
            'role_id'              => $this->adminRole->id,
            'must_change_password' => false,
        ]);

        $this->unitKerja = UnitKerja::create(['kode_unit' => 'MKG-UNIT', 'nama_unit' => 'Unit Uji MKG', 'urutan' => 1]);
        $this->jabatan = Jabatan::firstOrCreate(['kode_jabatan' => 'MKG-JAB'], ['nama_jabatan' => 'Pranata Komputer', 'unit_kerja_id' => $this->unitKerja->id]);
        $this->golPns = Golongan::firstOrCreate(['nama_golongan' => 'III/c', 'kategori' => 'PNS'], ['nama_pangkat' => 'Penata', 'urutan' => 11]);
        $this->golPppk = Golongan::where('kategori', 'PPPK')->where('nama_golongan', 'IX')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_create_pns_auto_calculates_mkg_from_tmt_sk_pertama_and_renders_clean_form(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 9, 0, 0));

        $createRes = $this->actingAs($this->adminUser)->get(route('pegawai.create'));
        $createRes->assertStatus(200);
        $createRes->assertSee('Hitung ulang dari TMT');
        $createRes->assertSee('TMT KGB Terakhir (PNS &amp; PPPK)', false);
        $createRes->assertDontSee('&amp;amp;', false);

        $res = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PNS',
            'nip'                     => '198801012010121001',
            'nama'                    => 'Putra Mulia Uji',
            'unit_kerja_id'           => $this->unitKerja->id,
            'jabatan_id'              => $this->jabatan->id,
            'golongan_id'             => $this->golPns->id,
            'tanggal_masuk'           => '2010-12-01',
            'tmt_sk_pertama'          => '2010-12-01',
            'tmt_pangkat_terakhir'    => '2024-12-01',
            'tmt_kgb_terakhir'        => '2024-12-01',
            'mkg_mode'                => 'auto',
            'mkg_tahun'               => '',
            'mkg_bulan'               => '',
            'status_pegawai'          => 'Aktif',
        ]);
        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $saved = Pegawai::where('nip', '198801012010121001')->firstOrFail();
        $this->assertSame(16, (int) $saved->mkg_tahun);
        $this->assertSame(0, (int) $saved->mkg_bulan);
    }

    public function test_create_pppk_falls_back_to_tmt_kgb_terakhir(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 9, 0, 0));

        $res = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PPPK',
            'nip'                     => '199205012023212002',
            'nama'                    => 'Sari PPPK MKG',
            'unit_kerja_id'           => $this->unitKerja->id,
            'jabatan_id'              => $this->jabatan->id,
            'golongan_id'             => $this->golPppk->id,
            'tmt_kgb_terakhir'        => '2023-05-01',
            'mkg_mode'                => 'auto',
            'status_pegawai'          => 'Aktif',
        ]);
        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $saved = Pegawai::where('nip', '199205012023212002')->firstOrFail();
        $this->assertSame(3, (int) $saved->mkg_tahun);
        $this->assertSame(7, (int) $saved->mkg_bulan);
    }

    public function test_edit_preserves_manual_override_and_auto_fills_zero_mkg_and_resets_to_auto(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 9, 0, 0));

        // 1. Pegawai dibuat dengan override manual (12 thn 5 bln, meski TMT SK 16 thn)
        $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PNS',
            'nip'                     => '198612012010121003',
            'nama'                    => 'Pegawai Override Manual',
            'unit_kerja_id'           => $this->unitKerja->id,
            'jabatan_id'              => $this->jabatan->id,
            'golongan_id'             => $this->golPns->id,
            'tmt_sk_pertama'          => '2010-12-01',
            'mkg_mode'                => 'manual',
            'mkg_tahun'               => 12,
            'mkg_bulan'               => 5,
            'status_pegawai'          => 'Aktif',
        ])->assertSessionHasNoErrors();

        $pegawaiManual = Pegawai::where('nip', '198612012010121003')->firstOrFail();
        $this->assertSame(12, (int) $pegawaiManual->mkg_tahun);
        $this->assertSame(5, (int) $pegawaiManual->mkg_bulan);

        // Mode Edit mendeteksi override manual pada payload init state
        $editManual = $this->actingAs($this->adminUser)->get(route('pegawai.edit', $pegawaiManual->id));
        $editManual->assertStatus(200);
        $editManual->assertSee('\u0022mkgMode\u0022:\u0022manual\u0022', false);
        $editManual->assertSee('\u0022mkgTahun\u0022:12', false);
        $editManual->assertSee('\u0022mkgBulan\u0022:5', false);

        // Simpan Edit tanpa reset ke otomatis (perubahan KGB) tidak boleh menimpa override manual
        $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawaiManual->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PNS',
            'nip'                     => '198612012010121003',
            'nama'                    => 'Pegawai Override Manual',
            'unit_kerja_id'           => $this->unitKerja->id,
            'jabatan_id'              => $this->jabatan->id,
            'golongan_id'             => $this->golPns->id,
            'tmt_sk_pertama'          => '2010-12-01',
            'tmt_kgb_terakhir'        => '2026-01-01',
            'mkg_mode'                => 'manual',
            'mkg_tahun'               => 12,
            'mkg_bulan'               => 5,
            'status_pegawai'          => 'Aktif',
        ])->assertSessionHasNoErrors();

        $pegawaiManual->refresh();
        $this->assertSame(12, (int) $pegawaiManual->mkg_tahun);
        $this->assertSame(5, (int) $pegawaiManual->mkg_bulan);

        // Reset via tombol "Hitung ulang dari TMT" (mkg_mode = 'auto')
        $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawaiManual->id), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PNS',
            'nip'                     => '198612012010121003',
            'nama'                    => 'Pegawai Override Manual',
            'unit_kerja_id'           => $this->unitKerja->id,
            'jabatan_id'              => $this->jabatan->id,
            'golongan_id'             => $this->golPns->id,
            'tmt_sk_pertama'          => '2010-12-01',
            'mkg_mode'                => 'auto',
            'mkg_tahun'               => 12,
            'mkg_bulan'               => 5,
            'status_pegawai'          => 'Aktif',
        ])->assertSessionHasNoErrors();

        $pegawaiManual->refresh();
        $this->assertSame(16, (int) $pegawaiManual->mkg_tahun);
        $this->assertSame(0, (int) $pegawaiManual->mkg_bulan);

        // 2. Pegawai eksisting dengan DB 0 thn 0 bln dan TMT terisi otomatis masuk mode 'auto' terhitung
        $pegawaiZero = Pegawai::create([
            'nip'            => '198903012015032004',
            'nama'           => 'Pegawai Eksisting Nol',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitKerja->id,
            'jabatan_id'     => $this->jabatan->id,
            'golongan_id'    => $this->golPns->id,
            'tmt_sk_pertama' => '2015-03-01',
            'mkg_tahun'      => 0,
            'mkg_bulan'      => 0,
            'status_pegawai' => 'Aktif',
        ]);

        $editZero = $this->actingAs($this->adminUser)->get(route('pegawai.edit', $pegawaiZero->id));
        $editZero->assertStatus(200);
        $editZero->assertSee('\u0022mkgMode\u0022:\u0022auto\u0022', false);
        $editZero->assertSee('\u0022mkgTahun\u0022:11', false);
        $editZero->assertSee('\u0022mkgBulan\u0022:9', false);
    }

    public function test_mkg_validation_bounds_non_asn_zero_and_self_service_protection(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 9, 0, 0));

        // 1. Validasi batas bulan (0..11) dan tahun (0..50)
        $invalidRes = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PNS',
            'nip'                     => '198501012008011005',
            'nama'                    => 'Validasi MKG Salah',
            'unit_kerja_id'           => $this->unitKerja->id,
            'jabatan_id'              => $this->jabatan->id,
            'golongan_id'             => $this->golPns->id,
            'mkg_mode'                => 'manual',
            'mkg_tahun'               => 51,
            'mkg_bulan'               => 12,
            'status_pegawai'          => 'Aktif',
        ]);
        $invalidRes->assertSessionHasErrors(['mkg_tahun', 'mkg_bulan']);

        $validSeniorRes = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => '196001011985031006',
            'nama'                    => 'Prof. Senior BUP 70',
            'unit_kerja_id'           => $this->unitKerja->id,
            'jabatan_id'              => $this->jabatan->id,
            'golongan_id'             => $this->golPns->id,
            'mkg_mode'                => 'manual',
            'mkg_tahun'               => 45,
            'mkg_bulan'               => 11,
            'batas_usia_pensiun'      => 70,
            'status_pegawai'          => 'Aktif',
        ]);
        $validSeniorRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', [
            'nip'       => '196001011985031006',
            'mkg_tahun' => 45,
            'mkg_bulan' => 11,
        ]);

        // 2. Non-ASN selalu bernilai 0 tahun 0 bulan meski mengirim tanggal masuk & mkg_mode=auto
        $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'profil_kategori'         => 'non_asn',
            'sub_status'              => 'PHL',
            'nip'                     => 'PHL-FKP-055',
            'nama'                    => 'Staf PHL Uji',
            'unit_kerja_id'           => $this->unitKerja->id,
            'jabatan_id'              => $this->jabatan->id,
            'tanggal_masuk'           => '2015-01-01',
            'mkg_mode'                => 'auto',
            'status_pegawai'          => 'Aktif',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pegawai', [
            'nip'       => 'PHL-FKP-055',
            'mkg_tahun' => 0,
            'mkg_bulan' => 0,
        ]);

        // 3. Self-service pegawai dapat menghitung ulang MKG otomatis dari TMT SK Pertama (2012-01-01 -> 2026-12-18 = 14 Thn 11 Bln)
        $pegawaiSelf = Pegawai::create([
            'nip'            => '199101012020011008',
            'nama'           => 'Pegawai Self Service',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'PNS',
            'unit_kerja_id'  => $this->unitKerja->id,
            'jabatan_id'     => $this->jabatan->id,
            'golongan_id'    => $this->golPns->id,
            'tmt_sk_pertama' => '2012-01-01',
            'mkg_tahun'      => 4,
            'mkg_bulan'      => 2,
            'status_pegawai' => 'Aktif',
        ]);

        $selfUser = User::factory()->create([
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $pegawaiSelf->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($selfUser)->put(route('pegawai.update', $pegawaiSelf->id), [
            '_profile_form_submitted' => '1',
            'nip'                     => '199101012020011008',
            'nama'                    => 'Pegawai Self Service',
            'no_hp'                   => '081122334455',
            'tmt_sk_pertama'          => '2012-01-01',
            'mkg_mode'                => 'auto',
            'mkg_tahun'               => 30,
            'mkg_bulan'               => 9,
        ])->assertSessionHasNoErrors();

        $pegawaiSelf->refresh();
        $this->assertSame('081122334455', $pegawaiSelf->no_hp);
        $this->assertSame(14, (int) $pegawaiSelf->mkg_tahun);
        $this->assertSame(11, (int) $pegawaiSelf->mkg_bulan);
    }
}
