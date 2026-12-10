<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanCutiAlasanDropdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_renders_all_seven_leave_types_and_alasan_dropdown(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $role->id, 'must_change_password' => false]);

        $resp = $this->actingAs($admin)->get(route('pengajuan-cuti.create'));

        $resp->assertOk()
            ->assertSee('id="alasan_select"', false)
            ->assertSee('Cuti Tahunan')
            ->assertSee('Cuti Besar')
            ->assertSee('Cuti Sakit')
            ->assertSee('Cuti Melahirkan')
            ->assertSee('Cuti Alasan Penting')
            ->assertSee('Cuti di Luar Tanggungan Negara')
            ->assertSee('Cuti Bersama')
            ->assertSee('Keperluan Pribadi dan Keluarga')
            ->assertSee('Menunaikan Ibadah Haji (Pertama Kali)')
            ->assertSee('Cuti Bersama Hari Raya Idul Fitri Sesuai Keputusan Presiden')
            ->assertSee('Lainnya (Tulis Alasan Sendiri...)');
    }

    public function test_can_submit_cuti_tahunan_and_cuti_bersama_with_dropdown_alasan(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $role->id, 'must_change_password' => false]);

        $pegawaiPns = Pegawai::create([
            'nip'            => '199202022020011001',
            'nama'           => 'Pegawai PNS Uji Cuti',
            'jenis_pegawai'  => 'PNS',
            'status_pegawai' => 'Aktif',
        ]);

        // 1. Submit Cuti Tahunan dengan alasan dropdown
        $this->actingAs($admin)
            ->post(route('pengajuan-cuti.store'), [
                'pegawai_id'         => $pegawaiPns->id,
                'jenis_cuti'         => 'Cuti Tahunan',
                'tanggal_mulai'      => '2026-12-15',
                'tanggal_selesai'    => '2026-12-16',
                'alasan'             => 'Keperluan Pribadi dan Keluarga',
                'alamat_selama_cuti' => 'Pekanbaru',
                'nomor_telepon'      => '081234567890',
            ])
            ->assertRedirect(route('pengajuan-cuti.index'));

        $this->assertDatabaseHas('pengajuan_cuti', [
            'pegawai_id' => $pegawaiPns->id,
            'jenis_cuti' => 'Cuti Tahunan',
            'alasan'     => 'Keperluan Pribadi dan Keluarga',
        ]);

        // 2. Submit Cuti Bersama (jenis ke-7) dengan alasan dropdown
        $this->actingAs($admin)
            ->post(route('pengajuan-cuti.store'), [
                'pegawai_id'         => $pegawaiPns->id,
                'jenis_cuti'         => 'Cuti Bersama',
                'tanggal_mulai'      => '2026-12-24',
                'tanggal_selesai'    => '2026-12-24',
                'alasan'             => 'Cuti Bersama Hari Raya Natal / Tahun Baru Sesuai Keputusan Presiden',
                'alamat_selama_cuti' => 'Pekanbaru',
                'nomor_telepon'      => '081234567890',
            ])
            ->assertRedirect(route('pengajuan-cuti.index'));

        $this->assertDatabaseHas('pengajuan_cuti', [
            'pegawai_id' => $pegawaiPns->id,
            'jenis_cuti' => 'Cuti Bersama',
            'alasan'     => 'Cuti Bersama Hari Raya Natal / Tahun Baru Sesuai Keputusan Presiden',
        ]);
    }
}
