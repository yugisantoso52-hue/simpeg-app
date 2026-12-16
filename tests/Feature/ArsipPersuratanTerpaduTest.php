<?php

namespace Tests\Feature;

use App\Models\ArsipDokumen;
use App\Models\LayananSurat;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\User;
use App\Services\ArsipPersuratanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArsipPersuratanTerpaduTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(['name' => $roleName], ['display_name' => ucfirst($roleName)]);
        return User::factory()->create([
            'role_id'              => $role->id,
            'must_change_password' => false,
        ]);
    }

    public function test_admin_can_access_arsip_persuratan_and_pegawai_is_forbidden(): void
    {
        $admin   = $this->makeUserWithRole('admin');
        $pegawai = $this->makeUserWithRole('pegawai');

        $this->actingAs($admin)
            ->get(route('arsip-persuratan.index'))
            ->assertOk()
            ->assertSee('Pusat Arsip & Rekapitulasi Persuratan Terpadu', false);

        $this->actingAs($pegawai)
            ->get(route('arsip-persuratan.index'))
            ->assertForbidden();

        // Pastikan navbar tidak memicu error 500 pada /dashboard untuk non-admin (pimpinan & pegawai)
        $pimpinan = $this->makeUserWithRole('pimpinan');
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($pimpinan)->get(route('dashboard'))->assertOk();
        $this->actingAs($pegawai)->get(route('dashboard'))->assertOk();
    }

    public function test_dual_track_elektronik_and_manual_scan_upload_sync_to_arsip_dokumen(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = $this->makeUserWithRole('admin');
        $pegawai = Pegawai::create([
            'nip'            => '199101012020011001',
            'nama'           => 'Pegawai Uji Arsip',
            'jenis_pegawai'  => 'PNS',
            'status_pegawai' => 'Aktif',
        ]);

        // 1. Jalur TTE & Paraf Elektronik
        $suratElek = LayananSurat::create([
            'pegawai_id'    => $pegawai->id,
            'jenis_surat'   => 'surat_aktif',
            'nomor_surat'   => '001/UN19.5.1.1.10/KP/2026',
            'tanggal_surat' => now()->toDateString(),
            'status'        => 'selesai',
            'metode_ttd'    => 'elektronik',
            'created_by'    => $admin->id,
        ]);

        app(ArsipPersuratanService::class)->syncAfterApproval($suratElek, 'surat', $admin->id);
        $suratElek->refresh();
        $this->assertEquals('terarsip', $suratElek->status_arsip);
        $this->assertDatabaseHas('arsip_dokumen', [
            'documentable_type' => LayananSurat::class,
            'documentable_id'   => $suratElek->id,
            'kategori'          => 'SURAT_KELUAR_FINAL',
            'nomor_dokumen'     => '001/UN19.5.1.1.10/KP/2026',
        ]);

        // 2. Jalur TTD & Paraf Manual -> Menunggu Scan -> Upload Scan Basah -> Terarsip
        $suratManual = LayananSurat::create([
            'pegawai_id'    => $pegawai->id,
            'jenis_surat'   => 'surat_aktif',
            'nomor_surat'   => '002/UN19.5.1.1.10/KP/2026',
            'tanggal_surat' => now()->toDateString(),
            'status'        => 'selesai',
            'metode_ttd'    => 'manual',
            'created_by'    => $admin->id,
        ]);

        app(ArsipPersuratanService::class)->syncAfterApproval($suratManual, 'surat', $admin->id);
        $suratManual->refresh();
        $this->assertEquals('menunggu_scan_manual', $suratManual->status_arsip);

        $fakePdf = UploadedFile::fake()->create('scan_basah_surat.pdf', 120, 'application/pdf');
        $this->actingAs($admin)
            ->post(route('arsip-persuratan.upload-scan', ['modul' => 'surat', 'id' => $suratManual->id]), [
                'file_arsip_final' => $fakePdf,
            ])
            ->assertRedirect();

        $suratManual->refresh();
        $this->assertEquals('terarsip', $suratManual->status_arsip);
        $this->assertNotNull($suratManual->file_arsip_final);
        Storage::disk('local')->assertExists($suratManual->file_arsip_final);

        $this->assertDatabaseHas('arsip_dokumen', [
            'documentable_type' => LayananSurat::class,
            'documentable_id'   => $suratManual->id,
            'kategori'          => 'SURAT_KELUAR_FINAL',
            'storage_driver'    => 'local',
        ]);

        // 3. Rekapitulasi Terpadu & Export CSV
        $this->actingAs($admin)
            ->get(route('arsip-persuratan.index', ['tahun' => date('Y')]))
            ->assertOk()
            ->assertSee('001/UN19.5.1.1.10/KP/2026')
            ->assertSee('002/UN19.5.1.1.10/KP/2026');

        $this->actingAs($admin)
            ->get(route('arsip-persuratan.export.excel', ['tahun' => date('Y')]))
            ->assertOk();
    }

    public function test_ecuti_manual_upload_guard_private_storage_rbac_and_pybmc_inline_upload(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = $this->makeUserWithRole('admin');
        $pimpinan = $this->makeUserWithRole('pimpinan');

        $pegawaiPemohon = Pegawai::create([
            'nip'            => '199202022021011001',
            'nama'           => 'Pegawai Pemohon Cuti',
            'jenis_pegawai'  => 'PNS',
            'status_pegawai' => 'Aktif',
        ]);
        $userPemohon = $this->makeUserWithRole('pegawai');
        $userPemohon->update(['pegawai_id' => $pegawaiPemohon->id]);

        $pegawaiLain = Pegawai::create([
            'nip'            => '199303032021011002',
            'nama'           => 'Pegawai Lain',
            'jenis_pegawai'  => 'PNS',
            'status_pegawai' => 'Aktif',
        ]);
        $userLain = $this->makeUserWithRole('pegawai');
        $userLain->update(['pegawai_id' => $pegawaiLain->id]);

        $cuti = \App\Models\PengajuanCuti::create([
            'pegawai_id'          => $pegawaiPemohon->id,
            'jenis_cuti'          => 'Cuti Tahunan',
            'tanggal_mulai'       => now()->addDays(5)->toDateString(),
            'tanggal_selesai'     => now()->addDays(6)->toDateString(),
            'jumlah_hari'         => 2,
            'alasan'              => 'Keperluan Pribadi dan Keluarga',
            'status'              => 'Menunggu Persetujuan',
            'metode_ttd'          => 'manual',
            'verifikasi_admin_at' => now(),
            'paraf_kapokja_at'    => now(),
            'pertimbangan_atasan' => 'Disetujui',
        ]);

        // 1. Guard status final: upload scan manual harus DITOLAK saat status belum Disetujui
        $earlyPdf = UploadedFile::fake()->create('scan_awal.pdf', 100, 'application/pdf');
        $this->actingAs($admin)
            ->post(route('arsip-persuratan.upload-scan', ['modul' => 'cuti', 'id' => $cuti->id]), [
                'file_arsip_final' => $earlyPdf,
            ])
            ->assertSessionHasErrors('file_arsip_final');
        $this->assertNotEquals('terarsip', $cuti->fresh()->status_arsip);

        // 2. PYBMC menetapkan Keputusan Final (Disetujui) + langsung upload scan basah opsional
        $finalPdf = UploadedFile::fake()->create('scan_basah_pybmc.pdf', 150, 'application/pdf');
        $this->actingAs($pimpinan)
            ->post(route('pengajuan-cuti.approve', $cuti->id), [
                'status'           => 'Disetujui',
                'metode_ttd'       => 'manual',
                'catatan_pimpinan' => 'Disetujui manual beserta scan basah',
                'file_arsip_final' => $finalPdf,
            ])
            ->assertRedirect(route('pengajuan-cuti.show', $cuti->id));

        $cuti->refresh();
        $this->assertEquals('Disetujui', $cuti->status);
        $this->assertEquals('manual', $cuti->metode_ttd);
        $this->assertEquals('terarsip', $cuti->status_arsip);
        $this->assertNotNull($cuti->file_arsip_final);
        Storage::disk('local')->assertExists($cuti->file_arsip_final);

        // 3. Halaman detail E-Cuti menampilkan panel Pengesahan Manual & tombol Lihat Scan Final
        $this->actingAs($userPemohon)
            ->get(route('pengajuan-cuti.show', $cuti->id))
            ->assertOk()
            ->assertSee('Lihat / Unduh Scan Final (Basah)', false);

        // 4. RBAC Preview Scan Final: Pemohon & Admin boleh akses (200), pegawai lain ditolak (403)
        $this->actingAs($userPemohon)->get(route('pengajuan-cuti.arsip-final', $cuti->id))->assertOk();
        $this->actingAs($admin)->get(route('pengajuan-cuti.arsip-final', $cuti->id))->assertOk();
        $this->actingAs($userLain)->get(route('pengajuan-cuti.arsip-final', $cuti->id))->assertForbidden();
    }
}
