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

    public function test_monitoring_pimpinan_cap_filter_regulasi_and_pppk_tdk_berlaku_label(): void
    {
        $admin = $this->makeAdmin();

        $pns = Pegawai::create([
            'nip'            => '198706222010121003',
            'nama'           => 'Putra Mulia Uji',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'ASN',
            'status_pegawai' => 'Aktif',
        ]);
        $pppk = Pegawai::create([
            'nip'            => '199303242025212051',
            'nama'           => 'Cia Novita Uji',
            'jenis_pegawai'  => 'PPPK',
            'status_asn'     => 'PPPK',
            'status_pegawai' => 'Aktif',
        ]);
        Pegawai::create([
            'nip'            => 'PHL-FKP-905',
            'nama'           => 'Non ASN Uji',
            'jenis_pegawai'  => 'PHL',
            'status_asn'     => 'Non-ASN',
            'status_pegawai' => 'Aktif',
        ]);

        \App\Models\PengajuanCuti::create([
            'pegawai_id'      => $pns->id,
            'jenis_cuti'      => 'Cuti Karena Alasan Penting',
            'tanggal_mulai'   => '2026-12-15',
            'tanggal_selesai' => '2026-12-20',
            'jumlah_hari'     => 4,
            'alasan'          => 'Keperluan keluarga mendesak',
            'status'          => 'Disetujui',
        ]);

        // 1. Monitoring Pimpinan hanya menghitung ASN Aktif (2, bukan 3)
        $this->actingAs($admin)
            ->get(route('pengajuan-cuti.monitoring-pimpinan', ['tahun' => 2026]))
            ->assertOk()
            ->assertViewHas('totalPegawaiAktif', 2)
            ->assertSee('Total Pegawai ASN Aktif');

        // 2. Index E-Cuti: Filter 'Cuti Alasan Penting' tetap menangkap 'Cuti Karena Alasan Penting' + Regulasi UU 20/2023 + SOP 4 Tahap + Grouping DUK
        $this->actingAs($admin)
            ->get(route('pengajuan-cuti.index', ['jenis' => 'Cuti Alasan Penting']))
            ->assertOk()
            ->assertSee('III. PENGAJUAN CUTI TENDIK PNS')
            ->assertSee('Putra Mulia Uji')
            ->assertSee('UU Nomor 20 Tahun 2023', false)
            ->assertSee('Alur Verifikasi &amp; Persetujuan 4 Tahap', false);

        // 2b. Filter DUK di Index E-Cuti: filter=tendik_pppk menyembunyikan kelompok Tendik PNS
        $this->actingAs($admin)
            ->get(route('pengajuan-cuti.index', ['filter' => 'tendik_pppk']))
            ->assertOk()
            ->assertSee('IV. PENGAJUAN CUTI TENDIK PPPK')
            ->assertDontSee('III. PENGAJUAN CUTI TENDIK PNS')
            ->assertDontSee('Putra Mulia Uji');

        // 3. Rekap Kuota: PPPK menampilkan 'Tdk Berlaku' (bukan 'N/A') & dikelompokkan gaya DUK
        $this->actingAs($admin)
            ->get(route('pengajuan-cuti.rekap-kuota', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('I. REKAPITULASI KUOTA CUTI DOSEN PNS')
            ->assertSee('III. REKAPITULASI KUOTA CUTI TENDIK PNS')
            ->assertSee('IV. REKAPITULASI KUOTA CUTI TENDIK PPPK')
            ->assertSee('Cia Novita Uji')
            ->assertSee('Tdk Berlaku')
            ->assertDontSee('>N/A<', false);

        // 4. Filter kartu DUK: filter=tendik_pppk hanya menampilkan kelompok Tendik PPPK
        $this->actingAs($admin)
            ->get(route('pengajuan-cuti.rekap-kuota', ['tahun' => 2026, 'filter' => 'tendik_pppk']))
            ->assertOk()
            ->assertSee('IV. REKAPITULASI KUOTA CUTI TENDIK PPPK')
            ->assertSee('Cia Novita Uji')
            ->assertDontSee('I. REKAPITULASI KUOTA CUTI DOSEN PNS')
            ->assertDontSee('Putra Mulia Uji');

        // 5. Ekspor PDF Rekap Kuota dengan filter DUK -> HTTP 200 & valid PDF
        $pdfRes = $this->actingAs($admin)
            ->get(route('pengajuan-cuti.rekap-kuota.export-pdf', ['tahun' => 2026, 'filter' => 'tendik_pppk']));
        $pdfRes->assertOk();
    }

    public function test_pimpinan_can_view_and_export_rekap_kuota_readonly_while_write_is_admin_only(): void
    {
        $pimpinanRole = Role::firstOrCreate(['name' => 'pimpinan'], ['display_name' => 'Pimpinan']);
        $pegawaiRole  = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);

        $pimpinan = User::factory()->create(['role_id' => $pimpinanRole->id, 'must_change_password' => false]);
        $pegawai  = User::factory()->create(['role_id' => $pegawaiRole->id, 'must_change_password' => false]);

        $pns = Pegawai::create([
            'nip'            => '198706222010121099',
            'nama'           => 'Pegawai Uji Pimpinan',
            'jenis_pegawai'  => 'PNS',
            'status_asn'     => 'ASN',
            'status_pegawai' => 'Aktif',
        ]);

        // 1. Pimpinan melihat menu Rekap Kuota di Dashboard/Navbar & halaman Index E-Cuti
        $this->actingAs($pimpinan)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rekap Kuota Cuti Pegawai (N, N-1, N-2)');

        // 2. Pimpinan dapat membuka Rekap Kuota (read-only: tanpa tombol Inisialisasi Massal & tanpa ikon edit)
        $this->actingAs($pimpinan)
            ->get(route('pengajuan-cuti.rekap-kuota', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Pegawai Uji Pimpinan')
            ->assertSee('Ekspor Rekap PDF')
            ->assertDontSee('Inisialisasi Kuota Massal')
            ->assertDontSee('Koreksi Kuota N');

        // 3. Pimpinan dapat mengekspor PDF (gabungan & per tabel)
        $this->actingAs($pimpinan)
            ->get(route('pengajuan-cuti.rekap-kuota.export-pdf', ['tahun' => 2026, 'filter' => 'tendik_pns']))
            ->assertOk();

        // 4. Pimpinan DITOLAK (403) pada aksi tulis (simpan & bulk-init tetap khusus Admin)
        $this->actingAs($pimpinan)
            ->post(route('pengajuan-cuti.rekap-kuota.simpan'), [
                'pegawai_id'     => $pns->id,
                'tahun'          => 2026,
                'kuota_awal'     => 12,
                'kuota_terpakai' => 2,
            ])
            ->assertForbidden();

        $this->actingAs($pimpinan)
            ->post(route('pengajuan-cuti.rekap-kuota.bulk-init'), [
                'tahun'      => 2026,
                'kuota_awal' => 12,
            ])
            ->assertForbidden();

        // 5. Pegawai biasa tetap DITOLAK (403) membuka Rekap Kuota & Export PDF
        $this->actingAs($pegawai)->get(route('pengajuan-cuti.rekap-kuota'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('pengajuan-cuti.rekap-kuota.export-pdf'))->assertForbidden();
    }
}
