<?php

namespace Tests\Feature;

use App\Models\KelompokPenugasan;
use App\Models\Pegawai;
use App\Models\PegawaiPenugasan;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PegawaiPenugasanTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pegawaiRole;
    protected User $adminUser;
    protected UnitKerja $unitDosen;
    protected UnitKerja $unitTendik;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->pegawaiRole = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);

        $this->adminUser = User::factory()->create([
            'role_id'              => $this->adminRole->id,
            'must_change_password' => false,
        ]);

        $this->unitDosen = UnitKerja::create(['kode_unit' => 'PRODI-S1', 'nama_unit' => 'Program Studi S1 Keperawatan', 'urutan' => 1]);
        $this->unitTendik = UnitKerja::create(['kode_unit' => 'TATA-USAHA', 'nama_unit' => 'Bagian Tata Usaha', 'urutan' => 2]);
    }

    public function test_migration_seeds_spmf_and_senat_idempotently_and_preserves_ids(): void
    {
        $spmf = KelompokPenugasan::where('kategori', 'spmf')->orderBy('urutan')->get()->keyBy('kode');
        $senat = KelompokPenugasan::where('kategori', 'senat')->orderBy('urutan')->get()->keyBy('kode');

        $this->assertCount(5, $spmf);
        $this->assertTrue((bool) $spmf['SPMF-KETUA']->is_active);
        $this->assertTrue((bool) $spmf['SPMF-GPM-S1']->is_active);
        $this->assertTrue((bool) $spmf['SPMF-GPM-S2']->is_active);
        $this->assertTrue((bool) $spmf['SPMF-GPM-NERS']->is_active);
        $this->assertFalse((bool) $spmf['SPMF-GPM-S3']->is_active);

        $this->assertCount(3, $senat);
        $this->assertTrue((bool) $senat['SENAT-KETUA']->is_active);
        $this->assertTrue((bool) $senat['SENAT-SEK']->is_active);
        $this->assertTrue((bool) $senat['SENAT-KOMISI']->is_active);

        $initialIds = DB::table('kelompok_penugasan')->orderBy('kode')->pluck('id', 'kode')->all();

        $migration = require database_path('migrations/2026_12_18_000003_seed_spmf_senat_and_add_is_active_to_kelompok_penugasan.php');
        $migration->up();

        $afterIds = DB::table('kelompok_penugasan')->orderBy('kode')->pluck('id', 'kode')->all();
        $this->assertSame($initialIds, $afterIds);
        $this->assertSame(8, KelompokPenugasan::whereIn('kategori', ['spmf', 'senat'])->count());
    }

    public function test_admin_can_assign_edit_view_show_and_export_pdf_for_dosen_penugasan(): void
    {
        $ketuaSpmf = KelompokPenugasan::where('kode', 'SPMF-KETUA')->firstOrFail();
        $gpmS3 = KelompokPenugasan::where('kode', 'SPMF-GPM-S3')->firstOrFail();
        $ketuaSenat = KelompokPenugasan::where('kode', 'SENAT-KETUA')->firstOrFail();
        $kjfdMedBed = KelompokPenugasan::where('kategori', 'kjfd')->where('nama', 'Medikal Bedah')->firstOrFail();
        $unitP3m = KelompokPenugasan::where('kategori', 'unit_fungsional')->where('nama', 'Penelitian dan Pengabmas')->firstOrFail();
        $labBio = KelompokPenugasan::where('kategori', 'laboratorium')->where('nama', 'Biomedik')->firstOrFail();

        // Form create menampilkan Kepala / Ketua SPMF dan Ketua Senat, namun menyembunyikan GPM S3 nonaktif pada #section-penugasan
        $createRes = $this->actingAs($this->adminUser)->get(route('pegawai.create', ['kategori' => 'dosen']));
        $createRes->assertOk();
        $createHtml = $createRes->getContent();
        $secStart = strpos($createHtml, 'id="section-penugasan"');
        $secEnd = strpos($createHtml, 'id="section-pendidikan"');
        $this->assertNotFalse($secStart);
        $this->assertNotFalse($secEnd);
        $penugasanSection = substr($createHtml, $secStart, $secEnd - $secStart);

        $this->assertStringContainsString('Kepala / Ketua SPMF', $penugasanSection);
        $this->assertStringContainsString('Ketua Senat', $penugasanSection);
        $this->assertStringNotContainsString('GPM S3', $penugasanSection);
        $this->assertStringNotContainsString('penugasan[' . $gpmS3->id . '][kelompok_penugasan_id]', $penugasanSection);

        // Create Dosen dengan semua kategori aktif + coba sisipkan GPM S3 nonaktif
        $storeRes = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'penugasan_submitted'     => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => '198001012008011001',
            'nama'                    => 'Dr. Ns. Siti Dosen Penugasan',
            'email'                   => 'siti.dosen@unri.ac.id',
            'unit_kerja_id'           => $this->unitDosen->id,
            'status_pegawai'          => 'Aktif',
            'penugasan'               => [
                $ketuaSpmf->id => ['kelompok_penugasan_id' => $ketuaSpmf->id, 'peran' => 'Ketua'],
                $gpmS3->id     => ['kelompok_penugasan_id' => $gpmS3->id, 'peran' => 'Ketua'],
                $ketuaSenat->id => ['kelompok_penugasan_id' => $ketuaSenat->id, 'peran' => 'Ketua'],
                $kjfdMedBed->id => ['kelompok_penugasan_id' => $kjfdMedBed->id, 'peran' => 'Anggota'],
                $unitP3m->id   => ['kelompok_penugasan_id' => $unitP3m->id, 'peran' => 'Koordinator'],
                $labBio->id    => ['kelompok_penugasan_id' => $labBio->id, 'peran' => 'Anggota'],
            ],
        ]);
        $storeRes->assertRedirect();
        $storeRes->assertSessionHasNoErrors();

        $pegawai = Pegawai::where('nip', '198001012008011001')->firstOrFail();

        // GPM S3 nonaktif tersaring; 5 penugasan aktif tersimpan dengan peran tepat
        $saved = $pegawai->penugasan()->pluck('peran', 'kelompok_penugasan_id')->all();
        $this->assertCount(5, $saved);
        $this->assertArrayNotHasKey($gpmS3->id, $saved);
        $this->assertSame('Ketua', $saved[$ketuaSpmf->id]);
        $this->assertSame('Ketua', $saved[$ketuaSenat->id]);
        $this->assertSame('Anggota', $saved[$kjfdMedBed->id]);
        $this->assertSame('Koordinator', $saved[$unitP3m->id]);
        $this->assertSame('Anggota', $saved[$labBio->id]);

        // Cek halaman Show Detail Pegawai menampilkan blok 4B & tautan #section-penugasan
        $showRes = $this->actingAs($this->adminUser)->get(route('pegawai.show', $pegawai->id));
        $showRes->assertOk();
        $showRes->assertSee('4B. Penugasan');
        $showRes->assertSee('#section-penugasan');
        $showRes->assertSee('Kepala / Ketua SPMF');
        $showRes->assertSee('Ketua Senat');
        $showRes->assertSee('Penelitian dan Pengabmas');
        $showRes->assertSee('Koordinator');

        // Cek HTML PDF Profil Pegawai & route download PDF
        $pegawaiLoaded = $pegawai->fresh(['penugasan.kelompok', 'unitKerja', 'jabatan', 'golongan']);
        $pdfHtml = view('exports.pdf.profil_pegawai', ['pegawai' => $pegawaiLoaded])->render();
        $this->assertStringContainsString('4B. PENUGASAN', $pdfHtml);
        $this->assertStringContainsString('Kepala / Ketua SPMF', $pdfHtml);
        $this->assertStringContainsString('Penelitian dan Pengabmas', $pdfHtml);
        $this->assertStringContainsString('Koordinator', $pdfHtml);

        $pdfDownloadRes = $this->actingAs($this->adminUser)->get(route('pegawai.download-pdf', $pegawai->id));
        $pdfDownloadRes->assertOk();

        // Admin edit: ubah peran KJFD menjadi Koordinator dan lepas Laboratorium
        $updateRes = $this->actingAs($this->adminUser)->put(route('pegawai.update', $pegawai->id), [
            '_profile_form_submitted' => '1',
            'penugasan_submitted'     => '1',
            'profil_kategori'         => 'dosen',
            'sub_status'              => 'PNS',
            'nip'                     => '198001012008011001',
            'nama'                    => 'Dr. Ns. Siti Dosen Penugasan',
            'status_pegawai'          => 'Aktif',
            'penugasan'               => [
                $ketuaSpmf->id  => ['kelompok_penugasan_id' => $ketuaSpmf->id, 'peran' => 'Ketua'],
                $ketuaSenat->id => ['kelompok_penugasan_id' => $ketuaSenat->id, 'peran' => 'Ketua'],
                $kjfdMedBed->id => ['kelompok_penugasan_id' => $kjfdMedBed->id, 'peran' => 'Koordinator'],
                $unitP3m->id    => ['kelompok_penugasan_id' => $unitP3m->id, 'peran' => 'Koordinator'],
            ],
        ]);
        $updateRes->assertRedirect();
        $updateRes->assertSessionHasNoErrors();

        $updatedSaved = $pegawai->penugasan()->pluck('peran', 'kelompok_penugasan_id')->all();
        $this->assertCount(4, $updatedSaved);
        $this->assertSame('Koordinator', $updatedSaved[$kjfdMedBed->id]);
        $this->assertArrayNotHasKey($labBio->id, $updatedSaved);
    }

    public function test_hidden_dosen_categories_are_filtered_for_tendik_unless_retaining_legacy_assignment(): void
    {
        $gpmS1 = KelompokPenugasan::where('kode', 'SPMF-GPM-S1')->firstOrFail();
        $ketuaSenat = KelompokPenugasan::where('kode', 'SENAT-KETUA')->firstOrFail();
        $kjfdMedBed = KelompokPenugasan::where('kategori', 'kjfd')->where('nama', 'Medikal Bedah')->firstOrFail();
        $unitHumas = KelompokPenugasan::where('kategori', 'unit_fungsional')->where('nama', 'Humas')->firstOrFail();

        // Create Tendik sambil mencoba menyisipkan spmf, senat, dan kjfd
        $storeRes = $this->actingAs($this->adminUser)->post(route('pegawai.store'), [
            '_profile_form_submitted' => '1',
            'penugasan_submitted'     => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PNS',
            'nip'                     => '198805052015041002',
            'nama'                    => 'Andi Tendik PNS',
            'email'                   => 'andi.tendik@unri.ac.id',
            'unit_kerja_id'           => $this->unitTendik->id,
            'status_pegawai'          => 'Aktif',
            'penugasan'               => [
                $gpmS1->id      => ['kelompok_penugasan_id' => $gpmS1->id, 'peran' => 'Ketua'],
                $ketuaSenat->id => ['kelompok_penugasan_id' => $ketuaSenat->id, 'peran' => 'Ketua'],
                $kjfdMedBed->id => ['kelompok_penugasan_id' => $kjfdMedBed->id, 'peran' => 'Anggota'],
                $unitHumas->id  => ['kelompok_penugasan_id' => $unitHumas->id, 'peran' => 'Anggota'],
            ],
        ]);
        $storeRes->assertRedirect();
        $storeRes->assertSessionHasNoErrors();

        $tendik = Pegawai::where('nip', '198805052015041002')->firstOrFail();
        $savedIds = $tendik->penugasan()->pluck('kelompok_penugasan_id')->all();
        $this->assertSame([$unitHumas->id], $savedIds);

        // Simulasikan Tendik memiliki data penugasan lama di KJFD
        PegawaiPenugasan::create([
            'pegawai_id'            => $tendik->id,
            'kelompok_penugasan_id' => $kjfdMedBed->id,
            'peran'                 => 'Anggota',
        ]);

        // Pada halaman Edit, kartu KJFD tetap tampil agar data lama tidak menghilang diam-diam
        $editRes = $this->actingAs($this->adminUser)->get(route('pegawai.edit', $tendik->id));
        $editRes->assertOk();
        $editRes->assertSee('Kartu ini tetap ditampilkan karena masih terdapat penugasan lama pada pegawai ini');

        // Saat Admin mencabut centang KJFD, penugasan lama terhapus bersih
        $clearRes = $this->actingAs($this->adminUser)->put(route('pegawai.update', $tendik->id), [
            '_profile_form_submitted' => '1',
            'penugasan_submitted'     => '1',
            'profil_kategori'         => 'tendik',
            'sub_status'              => 'PNS',
            'nip'                     => '198805052015041002',
            'nama'                    => 'Andi Tendik PNS',
            'status_pegawai'          => 'Aktif',
            'penugasan'               => [
                $unitHumas->id => ['kelompok_penugasan_id' => $unitHumas->id, 'peran' => 'Anggota'],
            ],
        ]);
        $clearRes->assertRedirect();
        $this->assertSame([$unitHumas->id], $tendik->penugasan()->pluck('kelompok_penugasan_id')->all());
    }

    public function test_self_service_renders_spmf_senat_readonly_and_preserves_existing_while_blocking_forgery(): void
    {
        $gpmS1 = KelompokPenugasan::where('kode', 'SPMF-GPM-S1')->firstOrFail();
        $ketuaSpmf = KelompokPenugasan::where('kode', 'SPMF-KETUA')->firstOrFail();
        $ketuaSenat = KelompokPenugasan::where('kode', 'SENAT-KETUA')->firstOrFail();
        $sekSenat = KelompokPenugasan::where('kode', 'SENAT-SEK')->firstOrFail();
        $kjfdAnak = KelompokPenugasan::where('kategori', 'kjfd')->where('nama', 'Anak')->firstOrFail();
        $unitKerjasama = KelompokPenugasan::where('kategori', 'unit_fungsional')->where('nama', 'Kerjasama')->firstOrFail();

        $dosen = Pegawai::create([
            'nip'            => '198303032010122001',
            'nama'           => 'Ns. Maya Dosen Self Service',
            'nama_lengkap'   => 'Ns. Maya Dosen Self Service',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitDosen->id,
        ]);

        $selfUser = User::factory()->create([
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $dosen->id,
            'must_change_password' => false,
        ]);

        // Admin menetapkan SPMF & Senat untuk Dosen ini
        PegawaiPenugasan::create(['pegawai_id' => $dosen->id, 'kelompok_penugasan_id' => $gpmS1->id, 'peran' => 'Ketua']);
        PegawaiPenugasan::create(['pegawai_id' => $dosen->id, 'kelompok_penugasan_id' => $ketuaSenat->id, 'peran' => 'Ketua']);

        // Form edit self-service menampilkan badge Dikelola Admin dan tidak merender input name="penugasan[spmf/senat]"
        $editRes = $this->actingAs($selfUser)->get(route('pegawai.edit', $dosen->id));
        $editRes->assertOk();
        $editRes->assertSee('Dikelola Admin');
        $editRes->assertDontSee('name="penugasan[' . $gpmS1->id . '][kelompok_penugasan_id]"', false);
        $editRes->assertDontSee('name="penugasan[' . $ketuaSenat->id . '][kelompok_penugasan_id]"', false);
        $editRes->assertSee('name="penugasan[' . $kjfdAnak->id . '][kelompok_penugasan_id]"', false);

        // Pegawai melakukan update mandiri: pilih KJFD & Unit Fungsional + mencoba memalsukan SPMF & Senat baru
        $updateRes = $this->actingAs($selfUser)->put(route('pegawai.update', $dosen->id), [
            '_profile_form_submitted' => '1',
            'penugasan_submitted'     => '1',
            'nama'                    => 'Ns. Maya Dosen Self Service',
            'penugasan'               => [
                $ketuaSpmf->id     => ['kelompok_penugasan_id' => $ketuaSpmf->id, 'peran' => 'Ketua'],
                $sekSenat->id      => ['kelompok_penugasan_id' => $sekSenat->id, 'peran' => 'Sekretaris'],
                $kjfdAnak->id      => ['kelompok_penugasan_id' => $kjfdAnak->id, 'peran' => 'Anggota'],
                $unitKerjasama->id => ['kelompok_penugasan_id' => $unitKerjasama->id, 'peran' => 'Anggota'],
            ],
        ]);
        $updateRes->assertRedirect();
        $updateRes->assertSessionHasNoErrors();

        $savedIds = $dosen->penugasan()->pluck('kelompok_penugasan_id')->all();

        // SPMF & Senat lama TETAP UTUH (tidak terhapus), forgery DITOLAK, KJFD & Unit Fungsional tersimpan
        $this->assertContains($gpmS1->id, $savedIds);
        $this->assertContains($ketuaSenat->id, $savedIds);
        $this->assertContains($kjfdAnak->id, $savedIds);
        $this->assertContains($unitKerjasama->id, $savedIds);
        $this->assertNotContains($ketuaSpmf->id, $savedIds);
        $this->assertNotContains($sekSenat->id, $savedIds);
        $this->assertCount(4, $savedIds);
    }

    public function test_peta_jabatan_isolates_kjfd_from_laboratorium_and_uses_consistent_unit_fungsional_spelling(): void
    {
        $kjfdMedBed = KelompokPenugasan::where('kategori', 'kjfd')->where('nama', 'Medikal Bedah')->firstOrFail();
        $labMedBed = KelompokPenugasan::where('kategori', 'laboratorium')->where('nama', 'Medikal Bedah')->firstOrFail();
        $unitP3m = KelompokPenugasan::where('kategori', 'unit_fungsional')->where('nama', 'Penelitian dan Pengabmas')->firstOrFail();

        $dosen = Pegawai::create([
            'nip'            => '197909092005012001',
            'nama'           => 'Dr. Rina Dosen KJFD',
            'nama_lengkap'   => 'Dr. Rina Dosen KJFD',
            'jenis_pegawai'  => 'Dosen',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitDosen->id,
        ]);

        $tendik = Pegawai::create([
            'nip'            => '198606062012121001',
            'nama'           => 'Budi Tendik Laboratorium',
            'nama_lengkap'   => 'Budi Tendik Laboratorium',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unitTendik->id,
        ]);

        PegawaiPenugasan::create(['pegawai_id' => $dosen->id, 'kelompok_penugasan_id' => $kjfdMedBed->id, 'peran' => 'Anggota']);
        PegawaiPenugasan::create(['pegawai_id' => $dosen->id, 'kelompok_penugasan_id' => $unitP3m->id, 'peran' => 'Koordinator']);
        PegawaiPenugasan::create(['pegawai_id' => $tendik->id, 'kelompok_penugasan_id' => $labMedBed->id, 'peran' => 'Staf']);

        $res = $this->actingAs($this->adminUser)->get(route('anjab.peta-jabatan'));
        $res->assertOk();

        $kelompokByKat = $res->viewData('kelompokByKategori');
        $this->assertNotNull($kelompokByKat);
        $this->assertSame($kjfdMedBed->id, $kelompokByKat->get('kjfd')->get('medikal bedah')->id);
        $this->assertSame($labMedBed->id, $kelompokByKat->get('laboratorium')->get('medikal bedah')->id);

        $html = $res->getContent();

        // Ejaan diselaraskan ke Penelitian dan Pengabmas (tidak lagi PENGABMASY)
        $this->assertStringContainsString('5. PENELITIAN DAN PENGABMAS', $html);
        $this->assertStringNotContainsString('PENGABMASY', $html);

        // Isolasi blok KJFD 1. MEDIKAL BEDAH
        $kjfdStart = strpos($html, 'KJFD Keperawatan: 1. MEDIKAL BEDAH');
        $kjfdEnd = strpos($html, 'KJFD Keperawatan: 2. GAWAT DARURAT');
        $this->assertNotFalse($kjfdStart);
        $this->assertNotFalse($kjfdEnd);
        $kjfdSlice = substr($html, $kjfdStart, $kjfdEnd - $kjfdStart);
        $this->assertStringContainsString('Dr. Rina Dosen KJFD', $kjfdSlice);
        $this->assertStringNotContainsString('Budi Tendik Laboratorium', $kjfdSlice);

        // Isolasi blok Laboratorium 2. MEDIKAL BEDAH
        $labSectionPos = strpos($html, 'LABORATORIUM / RUANG KEPERAWATAN');
        $this->assertNotFalse($labSectionPos);
        $labMedStart = strpos($html, "'2. MEDIKAL BEDAH'", $labSectionPos);
        $labMedEnd = strpos($html, "'3. GAWAT DARURAT'", $labSectionPos);
        $this->assertNotFalse($labMedStart);
        $this->assertNotFalse($labMedEnd);
        $labMedSlice = substr($html, $labMedStart, $labMedEnd - $labMedStart);
        $this->assertStringContainsString('Budi Tendik Laboratorium', $labMedSlice);
        $this->assertStringNotContainsString('Dr. Rina Dosen KJFD', $labMedSlice);

        // Blok Unit Fungsional 5. PENELITIAN DAN PENGABMAS menampilkan Dosen
        $ufStart = strpos($html, "'5. PENELITIAN DAN PENGABMAS'");
        $ufEnd = strpos($html, "'6. NURSING EDUCATION DEVELOPMENT UNIT (NEDU)'");
        $this->assertNotFalse($ufStart);
        $this->assertNotFalse($ufEnd);
        $ufSlice = substr($html, $ufStart, $ufEnd - $ufStart);
        $this->assertStringContainsString('Dr. Rina Dosen KJFD', $ufSlice);
    }
}
