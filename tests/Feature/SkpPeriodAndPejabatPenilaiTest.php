<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\RiwayatSkp;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\TalentScoringService;
use App\Support\SkpPeriodResolver;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkpPeriodAndPejabatPenilaiTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pegawaiRole;
    protected UnitKerja $unit;
    protected Jabatan $jabKabag;
    protected Jabatan $jabStaf;
    protected Pegawai $atasanBakhtiar;
    protected Pegawai $stafPegawai;
    protected User $adminUser;
    protected User $pegawaiUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->pegawaiRole = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);

        $this->unit = UnitKerja::create([
            'kode_unit' => 'BG-UM',
            'nama_unit' => 'Bagian Umum',
        ]);

        $this->jabKabag = Jabatan::create([
            'kode_jabatan'     => 'KBG',
            'nama_jabatan'     => 'Kepala Bagian Umum',
            'kelas_jabatan'    => 11,
            'kelompok_jabatan' => 'Tenaga Kependidikan & Tata Usaha',
            'unit_kerja_id'    => $this->unit->id,
        ]);

        $this->jabStaf = Jabatan::create([
            'kode_jabatan'     => 'PLO',
            'nama_jabatan'     => 'Penata Layanan Operasional',
            'kelas_jabatan'    => 7,
            'kelompok_jabatan' => 'Pelaksana & Administrasi',
            'unit_kerja_id'    => $this->unit->id,
        ]);

        $this->atasanBakhtiar = Pegawai::create([
            'nip'            => '197507122005011001',
            'nama'           => 'Bakhtiar',
            'gelar_belakang' => 'S.Sos., M.Si',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'PNS',
            'status_pegawai' => 'Aktif',
            'unit_kerja_id'  => $this->unit->id,
            'jabatan_id'     => $this->jabKabag->id,
        ]);

        $this->stafPegawai = Pegawai::create([
            'nip'                => '199104122024211005',
            'nama'               => 'Rahmad Hidayat',
            'jenis_pegawai'      => 'PPPK',
            'status_asn'         => 'PPPK',
            'status_pegawai'     => 'Aktif',
            'unit_kerja_id'      => $this->unit->id,
            'jabatan_id'         => $this->jabStaf->id,
            'pejabat_penilai_id' => $this->atasanBakhtiar->id,
            'atasan_id'          => $this->atasanBakhtiar->id,
        ]);

        $this->adminUser = User::factory()->create([
            'role_id'              => $this->adminRole->id,
            'must_change_password' => false,
        ]);

        $this->pegawaiUser = User::factory()->create([
            'role_id'              => $this->pegawaiRole->id,
            'pegawai_id'           => $this->stafPegawai->id,
            'must_change_password' => false,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_skp_window_uses_n_minus_1_and_n_minus_2_before_current_year_evaluation_and_keeps_running_year_draft_separate(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 15, 10, 0, 0, 'Asia/Jakarta'));

        RiwayatSkp::create([
            'pegawai_id'       => $this->stafPegawai->id,
            'tahun'            => 2025,
            'predikat_kinerja' => 'Baik',
            'pejabat_penilai'  => 'Bakhtiar, S.Sos., M.Si',
        ]);
        RiwayatSkp::create([
            'pegawai_id'       => $this->stafPegawai->id,
            'tahun'            => 2024,
            'predikat_kinerja' => 'Sangat Baik',
            'pejabat_penilai'  => 'Bakhtiar, S.Sos., M.Si',
        ]);
        // Draft Rencana SKP tahun berjalan (belum ada predikat / file evaluasi akhir tahun)
        RiwayatSkp::create([
            'pegawai_id'       => $this->stafPegawai->id,
            'tahun'            => 2026,
            'predikat_kinerja' => null,
            'file_rencana_skp' => 'skp/rencana_2026.pdf',
            'pejabat_penilai'  => 'Bakhtiar, S.Sos., M.Si',
        ]);

        $window = SkpPeriodResolver::resolveWindow($this->stafPegawai->fresh('riwayatSkp'));

        $this->assertSame(2026, $window['current_year']);
        $this->assertFalse($window['has_final_current_year']);
        $this->assertSame(2025, $window['periode_1_year']);
        $this->assertSame(2024, $window['periode_2_year']);
        $this->assertTrue($window['show_running_year_slot']);
        $this->assertNotNull($window['skp_running_year']);
        $this->assertSame(2026, (int) $window['skp_running_year']->tahun);
        $this->assertCount(0, $window['arsip_lainnya']);

        // TalentScoringService juga memakai 2 tahun evaluasi resmi: 2025 (Baik=85 * 60%) + 2024 (Sangat Baik=100 * 40%) = 91.00
        $kinerja = app(TalentScoringService::class)->calculateSumbuKinerja($this->stafPegawai->fresh('riwayatSkp'), 2026);
        $this->assertEquals(91.00, $kinerja['skor_kinerja_skp']);
    }

    public function test_skp_window_auto_shifts_when_current_year_evaluated_and_on_next_calendar_year_rollover(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 22, 14, 0, 0, 'Asia/Jakarta'));

        RiwayatSkp::create(['pegawai_id' => $this->stafPegawai->id, 'tahun' => 2024, 'predikat_kinerja' => 'Baik']);
        RiwayatSkp::create(['pegawai_id' => $this->stafPegawai->id, 'tahun' => 2025, 'predikat_kinerja' => 'Baik']);
        RiwayatSkp::create(['pegawai_id' => $this->stafPegawai->id, 'tahun' => 2026, 'predikat_kinerja' => 'Sangat Baik']);

        // Saat Evaluasi 2026 sudah final -> jendela otomatis bergeser ke 2026 & 2025, sementara 2024 pindah ke arsip_lainnya
        $window2026Final = SkpPeriodResolver::resolveWindow($this->stafPegawai->fresh('riwayatSkp'));
        $this->assertTrue($window2026Final['has_final_current_year']);
        $this->assertSame(2026, $window2026Final['periode_1_year']);
        $this->assertSame(2025, $window2026Final['periode_2_year']);
        $this->assertFalse($window2026Final['show_running_year_slot']);
        $this->assertSame([2024], $window2026Final['arsip_lainnya']->pluck('tahun')->all());

        // Saat kalender berganti otomatis ke 1 Januari 2027 -> jendela otomatis menjadi 2026 (N-1), 2025 (N-2), dan slot Tahun Berjalan 2027
        Carbon::setTestNow(Carbon::create(2027, 1, 5, 9, 0, 0, 'Asia/Jakarta'));
        $window2027 = SkpPeriodResolver::resolveWindow($this->stafPegawai->fresh('riwayatSkp'));
        $this->assertSame(2027, $window2027['current_year']);
        $this->assertFalse($window2027['has_final_current_year']);
        $this->assertSame(2026, $window2027['periode_1_year']);
        $this->assertSame(2025, $window2027['periode_2_year']);
        $this->assertTrue($window2027['show_running_year_slot']);
        $this->assertNull($window2027['skp_running_year']);
        $this->assertSame([2024], $window2027['arsip_lainnya']->pluck('tahun')->all());
    }

    public function test_pejabat_penilai_dropdown_matches_legacy_punctuation_and_supports_manual_fallback(): void
    {
        $options = SkpPeriodResolver::pejabatPenilaiOptions($this->stafPegawai->id);
        $this->assertGreaterThanOrEqual(1, $options->count());
        $this->assertTrue($options->first()['is_pimpinan']);
        $this->assertSame('Bakhtiar, S.Sos., M.Si', $options->first()['value']);

        // Nilai lama tanpa titik setelah S.Sos tetap cocok otomatis dengan opsi dropdown
        $matchedLegacy = SkpPeriodResolver::matchPejabatPenilaiOption('Bakhtiar, S.Sos, M.Si', $options);
        $this->assertSame('select', $matchedLegacy['mode']);
        $this->assertSame('Bakhtiar, S.Sos., M.Si', $matchedLegacy['selected']);

        // Nilai pejabat eksternal/pensiun otomatis fallback ke mode manual tanpa kehilangan teks
        $matchedManual = SkpPeriodResolver::matchPejabatPenilaiOption('Dr. Mantan Pejabat Eksternal', $options);
        $this->assertSame('manual', $matchedManual['mode']);
        $this->assertSame('__manual__', $matchedManual['selected']);
        $this->assertSame('Dr. Mantan Pejabat Eksternal', $matchedManual['manual']);

        // Default pejabat penilai profil mengarah ke pejabatPenilai pegawai
        $this->assertSame('Bakhtiar, S.Sos., M.Si', SkpPeriodResolver::resolveDefaultPejabatPenilai($this->stafPegawai));
    }

    public function test_edit_pegawai_show_and_standalone_skp_render_dropdown_and_save_manual_year_without_overwriting_old_records(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 22, 14, 0, 0, 'Asia/Jakarta'));

        $skp2025 = RiwayatSkp::create([
            'pegawai_id'       => $this->stafPegawai->id,
            'tahun'            => 2025,
            'predikat_kinerja' => 'Baik',
            'pejabat_penilai'  => 'Bakhtiar, S.Sos, M.Si',
        ]);

        // 1. Halaman Edit Pegawai (self-service) menampilkan dropdown Pejabat Penilai + slot Tahun Berjalan 2026
        $editRes = $this->actingAs($this->pegawaiUser)->get(route('pegawai.edit', $this->stafPegawai->id));
        $editRes->assertOk();
        $editRes->assertSee('Pimpinan / Pejabat Struktural FKp UNRI');
        $editRes->assertSee('Bakhtiar, S.Sos., M.Si');
        $editRes->assertSee('Input SKP Tahun Berjalan 2026');
        $editRes->assertSee('Pejabat Lainnya / Terdahulu (Ketik Manual)');

        // 2. Halaman Detail Profil menampilkan jendela 2025 & 2024 + kartu Tahun Berjalan 2026 + link aman untuk Pegawai
        $showPegawaiRes = $this->actingAs($this->pegawaiUser)->get(route('pegawai.show', $this->stafPegawai->id));
        $showPegawaiRes->assertOk();
        $showPegawaiRes->assertSee('Jendela Evaluasi 2 Tahun Aktif');
        $showPegawaiRes->assertSee('Tahun 2025');
        $showPegawaiRes->assertSee('Tahun 2024');
        $showPegawaiRes->assertSee('Tahun Berjalan (Rencana / Evaluasi)');
        $showPegawaiRes->assertSee(route('pegawai.edit', $this->stafPegawai->id) . '#section-penghargaan-skp');

        // 3. Halaman Standalone Riwayat SKP Create & Edit (Admin) menampilkan dropdown Pejabat Penilai
        $skpCreateRes = $this->actingAs($this->adminUser)->get(route('riwayat-skp.create', ['pegawai_id' => $this->stafPegawai->id]));
        $skpCreateRes->assertOk();
        $skpCreateRes->assertSee('id="pejabat_penilai_select"', false);
        $skpCreateRes->assertSee('Bakhtiar, S.Sos., M.Si');

        $skpEditRes = $this->actingAs($this->adminUser)->get(route('riwayat-skp.edit', $skp2025->id));
        $skpEditRes->assertOk();
        $skpEditRes->assertSee('id="pejabat_penilai_select"', false);
        $skpEditRes->assertSee('Bakhtiar, S.Sos., M.Si');

        // 4. Submit perubahan dari Edit Pegawai:
        //    - Slot 0 diubah tahunnya secara manual dari 2025 -> 2023 (TIDAK boleh menimpa/menghapus data 2025!)
        //    - Slot 2 mengisi SKP Tahun Berjalan 2026
        $updateRes = $this->actingAs($this->pegawaiUser)->put(route('pegawai.update', $this->stafPegawai->id), [
            '_profile_form_submitted' => '1',
            'nama'                    => $this->stafPegawai->nama,
            'riwayat_skp'             => [
                0 => [
                    'id'               => $skp2025->id,
                    'tahun'            => 2023,
                    'predikat_kinerja' => 'Baik',
                    'pejabat_penilai'  => 'Bakhtiar, S.Sos., M.Si',
                ],
                1 => [
                    'id'               => '',
                    'tahun'            => 2024,
                    'predikat_kinerja' => '',
                    'pejabat_penilai'  => 'Bakhtiar, S.Sos., M.Si', // tanpa predikat/file -> tidak boleh buat baris kosong!
                ],
                2 => [
                    'id'               => '',
                    'tahun'            => 2026,
                    'predikat_kinerja' => 'Sangat Baik',
                    'pejabat_penilai'  => 'Bakhtiar, S.Sos., M.Si',
                ],
            ],
        ]);
        $updateRes->assertRedirect();
        $updateRes->assertSessionHasNoErrors();

        // Data 2025 asli masih utuh, 2023 & 2026 tersimpan, dan 2024 kosong tidak dibuat
        $this->assertDatabaseHas('riwayat_skp', ['pegawai_id' => $this->stafPegawai->id, 'tahun' => 2025, 'predikat_kinerja' => 'Baik']);
        $this->assertDatabaseHas('riwayat_skp', ['pegawai_id' => $this->stafPegawai->id, 'tahun' => 2023, 'predikat_kinerja' => 'Baik', 'pejabat_penilai' => 'Bakhtiar, S.Sos., M.Si']);
        $this->assertDatabaseHas('riwayat_skp', ['pegawai_id' => $this->stafPegawai->id, 'tahun' => 2026, 'predikat_kinerja' => 'Sangat Baik', 'pejabat_penilai' => 'Bakhtiar, S.Sos., M.Si']);
        $this->assertDatabaseMissing('riwayat_skp', ['pegawai_id' => $this->stafPegawai->id, 'tahun' => 2024]);
    }
}
