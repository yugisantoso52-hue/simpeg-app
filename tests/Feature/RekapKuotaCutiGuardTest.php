<?php

namespace Tests\Feature;

use App\Models\KuotaCutiPegawai;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapKuotaCutiGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        return User::factory()->create([
            'role_id'              => $role->id,
            'must_change_password' => false,
        ]);
    }

    public function test_non_asn_excluded_from_rekap_kuota_and_bulk_init_and_not_labeled_pns(): void
    {
        $admin = $this->makeAdmin();

        $pns = Pegawai::create([
            'nip'            => '197605212014092001',
            'nama'           => 'Pegawai PNS Uji',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'ASN',
            'status_pegawai' => 'Aktif',
        ]);
        $phl = Pegawai::create([
            'nip'            => 'PHL-FKP-901',
            'nama'           => 'Pegawai PHL Uji',
            'jenis_pegawai'  => 'PHL',
            'status_asn'     => 'Non-ASN',
            'status_pegawai' => 'Aktif',
        ]);
        $ulp = Pegawai::create([
            'nip'            => 'ULP-FKP-902',
            'nama'           => 'Pegawai ULP Uji',
            'jenis_pegawai'  => 'ULP',
            'status_asn'     => 'Non-ASN',
            'status_pegawai' => 'Aktif',
        ]);

        $this->assertTrue($phl->isNonAsn());
        $this->assertFalse($phl->isPns());
        $this->assertEquals('Non-ASN', $phl->status_asn_cuti);
        $this->assertTrue($ulp->isNonAsn());
        $this->assertEquals('Non-ASN', $ulp->status_asn_cuti);
        $this->assertTrue($pns->isPns());
        $this->assertEquals('PNS', $pns->status_asn_cuti);

        // Rekap Kuota hanya menampilkan ASN aktif (bukan PHL/ULP)
        $this->actingAs($admin)
            ->get(route('pengajuan-cuti.rekap-kuota', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Pegawai PNS Uji')
            ->assertDontSee('Pegawai PHL Uji')
            ->assertDontSee('Pegawai ULP Uji')
            ->assertSee('(Sisa)')
            ->assertSee('(Terpakai)');

        // Bulk init hanya membuat kuota untuk ASN aktif
        $this->actingAs($admin)
            ->post(route('pengajuan-cuti.rekap-kuota.bulk-init'), [
                'tahun'      => 2026,
                'kuota_awal' => 12,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('kuota_cuti_pegawai', ['pegawai_id' => $pns->id, 'tahun' => 2026]);
        $this->assertDatabaseMissing('kuota_cuti_pegawai', ['pegawai_id' => $phl->id, 'tahun' => 2026]);
        $this->assertDatabaseMissing('kuota_cuti_pegawai', ['pegawai_id' => $ulp->id, 'tahun' => 2026]);
    }

    public function test_rekap_n_terpakai_syncs_with_kuota_cuti_pegawai_and_validates_lte_kuota_awal(): void
    {
        $admin = $this->makeAdmin();

        $pns = Pegawai::create([
            'nip'            => '197605212014092001',
            'nama'           => 'Dolli Vita Uji',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'ASN',
            'status_pegawai' => 'Aktif',
        ]);

        // Validasi: kuota_terpakai > kuota_awal wajib ditolak
        $this->actingAs($admin)
            ->post(route('pengajuan-cuti.rekap-kuota.simpan'), [
                'pegawai_id'     => $pns->id,
                'tahun'          => 2026,
                'kuota_awal'     => 12,
                'kuota_terpakai' => 15,
            ])
            ->assertSessionHasErrors('kuota_terpakai');

        // Simpan penyesuaian valid: awal=12, terpakai=12 -> sisa=0 (tanpa transaksi pengajuan_cuti)
        $this->actingAs($admin)
            ->post(route('pengajuan-cuti.rekap-kuota.simpan'), [
                'pegawai_id'          => $pns->id,
                'tahun'               => 2026,
                'kuota_awal'          => 12,
                'kuota_terpakai'      => 12,
                'catatan_penyesuaian' => 'Rekap penyesuaian 2026',
            ])
            ->assertSessionHas('success');

        $rekap = $pns->fresh()->getCutiRekapBkn(2026);
        $this->assertEquals(12, $rekap['n_terpakai']);
        $this->assertEquals(0, $rekap['sisa']);

        // Bulk init validasi gagal jika kuota_awal=0
        $this->actingAs($admin)
            ->post(route('pengajuan-cuti.rekap-kuota.bulk-init'), [
                'tahun'      => 2026,
                'kuota_awal' => 0,
            ])
            ->assertSessionHasErrors('kuota_awal');
    }
}
