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
        Storage::disk('public')->assertExists($suratManual->file_arsip_final);

        $this->assertDatabaseHas('arsip_dokumen', [
            'documentable_type' => LayananSurat::class,
            'documentable_id'   => $suratManual->id,
            'kategori'          => 'SURAT_KELUAR_FINAL',
            'storage_driver'    => 'public',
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
}
