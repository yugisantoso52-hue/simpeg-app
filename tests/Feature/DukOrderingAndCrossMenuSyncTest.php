<?php

namespace Tests\Feature;

use App\Exports\DukExport;
use App\Models\Golongan;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\RiwayatDiklat;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPendidikan;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\PegawaiService;
use App\Support\DukOrdering;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DukOrderingAndCrossMenuSyncTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $pegawaiRole;
    protected User $adminUser;
    protected UnitKerja $unitDosen;
    protected UnitKerja $unitTendik;
    protected Jabatan $jabDekan;
    protected Jabatan $jabWadek1;
    protected Jabatan $jabLektor;
    protected Jabatan $jabDosen;
    protected Jabatan $jabKabag;
    protected Jabatan $jabPranata;
    protected Jabatan $jabAdmin;
    protected Golongan $golIVb;
    protected Golongan $golIVa;
    protected Golongan $golIIId;
    protected Golongan $golPppkX;
    protected Golongan $golPppkIX;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->pegawaiRole = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);
        $this->adminUser = User::factory()->create([
            'role_id'              => $this->adminRole->id,
            'must_change_password' => false,
        ]);

        $this->unitDosen = UnitKerja::create(['kode_unit' => 'JUR-KEP', 'nama_unit' => 'Jurusan Keperawatan', 'urutan' => 1]);
        $this->unitTendik = UnitKerja::create(['kode_unit' => 'TU-FKP', 'nama_unit' => 'Bagian Umum', 'urutan' => 2]);

        $this->jabDekan = Jabatan::firstOrCreate(['kode_jabatan' => 'DUK-DEK'], ['nama_jabatan' => 'Dekan', 'unit_kerja_id' => $this->unitDosen->id, 'kelas_jabatan' => 15]);
        $this->jabWadek1 = Jabatan::firstOrCreate(['kode_jabatan' => 'DUK-WD1'], ['nama_jabatan' => 'Wakil Dekan I (Bid. Akademik)', 'unit_kerja_id' => $this->unitDosen->id, 'kelas_jabatan' => 13]);
        $this->jabLektor = Jabatan::firstOrCreate(['kode_jabatan' => 'DUK-LEK'], ['nama_jabatan' => 'Lektor', 'unit_kerja_id' => $this->unitDosen->id, 'kelas_jabatan' => 10]);
        $this->jabDosen = Jabatan::firstOrCreate(['kode_jabatan' => 'DUK-DOS'], ['nama_jabatan' => 'Dosen', 'unit_kerja_id' => $this->unitDosen->id, 'kelas_jabatan' => 10]);
        $this->jabKabag = Jabatan::firstOrCreate(['kode_jabatan' => 'DUK-KBG'], ['nama_jabatan' => 'Kepala Bagian Umum', 'unit_kerja_id' => $this->unitTendik->id, 'kelas_jabatan' => 11]);
        $this->jabPranata = Jabatan::firstOrCreate(['kode_jabatan' => 'DUK-PRN'], ['nama_jabatan' => 'Pranata Laboratorium Pendidikan Ahli Muda', 'unit_kerja_id' => $this->unitTendik->id, 'kelas_jabatan' => 12]);
        $this->jabAdmin = Jabatan::firstOrCreate(['kode_jabatan' => 'DUK-ADM'], ['nama_jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja_id' => $this->unitTendik->id, 'kelas_jabatan' => 5]);

        $this->golIVb = Golongan::firstOrCreate(['nama_golongan' => 'IV/b', 'kategori' => 'PNS'], ['nama_pangkat' => 'Pembina Tingkat I', 'urutan' => 14]);
        $this->golIVa = Golongan::firstOrCreate(['nama_golongan' => 'IV/a', 'kategori' => 'PNS'], ['nama_pangkat' => 'Pembina', 'urutan' => 13]);
        $this->golIIId = Golongan::firstOrCreate(['nama_golongan' => 'III/d', 'kategori' => 'PNS'], ['nama_pangkat' => 'Penata Tingkat I', 'urutan' => 12]);
        $this->golPppkX = Golongan::where('kategori', 'PPPK')->where('nama_golongan', 'X')->firstOrFail();
        $this->golPppkIX = Golongan::where('kategori', 'PPPK')->where('nama_golongan', 'IX')->firstOrFail();
    }

    public function test_pp_15_1979_full_six_tier_hierarchy_and_null_safety(): void
    {
        // 1. Pangkat tertinggi (IV/b) selalu di atas
        $pTop = Pegawai::create([
            'nip' => '198001012010011001', 'nama' => '01 Pangkat IVb',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVb->id, 'tmt_pangkat_terakhir' => '2024-04-01',
            'jabatan_id' => $this->jabDosen->id, 'tanggal_lahir' => '1980-01-01',
        ]);

        // 2. Gol IV/a, TMT lebih lama (2020)
        $pOlderTmt = Pegawai::create([
            'nip' => '198501012012011002', 'nama' => '02 Gol IVa TMT 2020',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'tmt_pangkat_terakhir' => '2020-04-01',
            'jabatan_id' => $this->jabDosen->id, 'tanggal_lahir' => '1985-01-01',
        ]);

        // 3. Gol IV/a, TMT 2022, Jabatan lebih tinggi (Dekan)
        $pDekan = Pegawai::create([
            'nip' => '198201012012011003', 'nama' => '03 Gol IVa Dekan',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'tmt_pangkat_terakhir' => '2022-04-01',
            'jabatan_id' => $this->jabDekan->id, 'tanggal_lahir' => '1982-01-01',
        ]);

        // 4. Gol IV/a, TMT 2022, Jabatan Wadek I, TMT jabatan lebih awal
        $pWadekOld = Pegawai::create([
            'nip' => '198301012012011004', 'nama' => '04 Gol IVa Wadek TMT Lama',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'tmt_pangkat_terakhir' => '2022-04-01',
            'jabatan_id' => $this->jabWadek1->id, 'tanggal_lahir' => '1983-01-01',
        ]);
        RiwayatJabatan::create(['pegawai_id' => $pWadekOld->id, 'jabatan_id' => $this->jabWadek1->id, 'unit_kerja_id' => $this->unitDosen->id, 'tmt_jabatan' => '2021-01-01', 'status' => 'aktif']);

        // 5. Gol IV/a, TMT 2022, Jabatan Dosen, MKG lebih tinggi (15 thn)
        $pMkg = Pegawai::create([
            'nip' => '198401012010011005', 'nama' => '05 Gol IVa MKG 15',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'tmt_pangkat_terakhir' => '2022-04-01',
            'jabatan_id' => $this->jabDosen->id, 'mkg_tahun' => 15, 'mkg_bulan' => 0, 'tanggal_lahir' => '1984-01-01',
        ]);

        // 6. Gol IV/a, TMT 2022, Jabatan Dosen, MKG 10, Diklat 60 JP
        $pDiklat = Pegawai::create([
            'nip' => '198601012015011006', 'nama' => '06 Gol IVa Diklat 60JP',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'tmt_pangkat_terakhir' => '2022-04-01',
            'jabatan_id' => $this->jabDosen->id, 'mkg_tahun' => 10, 'mkg_bulan' => 0, 'tanggal_lahir' => '1986-01-01',
        ]);
        RiwayatDiklat::create(['pegawai_id' => $pDiklat->id, 'nama_diklat' => 'PKA', 'jumlah_jam' => 60, 'tanggal_mulai' => '2023-02-01']);

        // 7. Gol IV/a, TMT 2022, Jabatan Dosen, MKG 10, tanpa diklat, S3 lulus 2018
        $pS3Old = Pegawai::create([
            'nip' => '198701012015011007', 'nama' => '07 Gol IVa S3 2018',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'tmt_pangkat_terakhir' => '2022-04-01',
            'jabatan_id' => $this->jabDosen->id, 'mkg_tahun' => 10, 'mkg_bulan' => 0,
            'pendidikan_terakhir' => 'S3', 'tanggal_lahir' => '1987-01-01',
        ]);
        RiwayatPendidikan::create(['pegawai_id' => $pS3Old->id, 'jenjang' => 'S3', 'institusi' => 'UI', 'tahun_lulus' => 2018]);

        // 8. Sama seperti #7 namun S3 lulus 2020
        $pS3New = Pegawai::create([
            'nip' => '198701012015011008', 'nama' => '08 Gol IVa S3 2020',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'tmt_pangkat_terakhir' => '2022-04-01',
            'jabatan_id' => $this->jabDosen->id, 'mkg_tahun' => 10, 'mkg_bulan' => 0,
            'pendidikan_terakhir' => 'S3', 'tanggal_lahir' => '1987-01-01',
        ]);
        RiwayatPendidikan::create(['pegawai_id' => $pS3New->id, 'jenjang' => 'S3', 'institusi' => 'UI', 'tahun_lulus' => 2020]);

        // 9 & 10. Pre-1970 vs 1975 vs NULL date (NULL wajib di paling bawah, lahir 1965 di atas 1975 via fallback NIP)
        $pPre1970 = Pegawai::create([
            'nip' => '196505102015011009', 'nama' => '09 Lahir 1965 via NIP',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'tmt_pangkat_terakhir' => '2022-04-01',
            'jabatan_id' => $this->jabDosen->id, 'mkg_tahun' => 10, 'mkg_bulan' => 0,
            'pendidikan_terakhir' => 'S2', 'tanggal_lahir' => null,
        ]);
        $p1975 = Pegawai::create([
            'nip' => '197505102015011010', 'nama' => '10 Lahir 1975',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'tmt_pangkat_terakhir' => '2022-04-01',
            'jabatan_id' => $this->jabDosen->id, 'mkg_tahun' => 10, 'mkg_bulan' => 0,
            'pendidikan_terakhir' => 'S2', 'tanggal_lahir' => '1975-05-10',
        ]);
        $pNullAll = Pegawai::create([
            'nip' => 'NON-18-DIGIT', 'nama' => '11 Tanggal Kosong Total',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => null, 'tmt_pangkat_terakhir' => null,
            'jabatan_id' => $this->jabDosen->id, 'tanggal_lahir' => null,
        ]);

        $loaded = Pegawai::with(DukOrdering::RELATIONS)
            ->whereIn('id', [
                $pNullAll->id, $p1975->id, $pPre1970->id, $pS3New->id, $pS3Old->id,
                $pDiklat->id, $pMkg->id, $pWadekOld->id, $pDekan->id, $pOlderTmt->id, $pTop->id,
            ])
            ->get();

        $sortedNames = DukOrdering::sort($loaded, false)->pluck('nama')->all();

        $this->assertSame([
            '01 Pangkat IVb',
            '02 Gol IVa TMT 2020',
            '03 Gol IVa Dekan',
            '04 Gol IVa Wadek TMT Lama',
            '05 Gol IVa MKG 15',
            '06 Gol IVa Diklat 60JP',
            '07 Gol IVa S3 2018',
            '08 Gol IVa S3 2020',
            '09 Lahir 1965 via NIP',
            '10 Lahir 1975',
            '11 Tanggal Kosong Total',
        ], $sortedNames);
    }

    public function test_pppk_ordering_uses_perpres_11_2024_golongan_and_tmt_sk_pertama(): void
    {
        $pppkGolX = Pegawai::create([
            'nip' => '199001012024211001', 'nama' => 'PPPK Gol X',
            'jenis_pegawai' => 'PPPK', 'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golPppkX->id, 'tmt_sk_pertama' => '2024-05-01',
            'jabatan_id' => $this->jabPranata->id,
        ]);
        $pppkGolIXOld = Pegawai::create([
            'nip' => '199201012023211002', 'nama' => 'PPPK Gol IX 2023',
            'jenis_pegawai' => 'PPPK', 'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golPppkIX->id, 'tmt_sk_pertama' => '2023-05-01',
            'jabatan_id' => $this->jabPranata->id,
        ]);
        $pppkGolIXNew = Pegawai::create([
            'nip' => '198801012024211003', 'nama' => 'PPPK Gol IX 2024',
            'jenis_pegawai' => 'PPPK', 'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golPppkIX->id, 'tmt_sk_pertama' => '2024-05-01',
            'jabatan_id' => $this->jabPranata->id,
        ]);
        $pppkNoGolMkg = Pegawai::create([
            'nip' => '198501012025211004', 'nama' => 'PPPK Tanpa Gol MKG 5',
            'jenis_pegawai' => 'PPPK', 'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif',
            'tmt_sk_pertama' => '2025-10-01', 'mkg_tahun' => 5, 'mkg_bulan' => 6,
            'jabatan_id' => $this->jabAdmin->id,
        ]);
        $pppkNoGolZero = Pegawai::create([
            'nip' => '197501012025211005', 'nama' => 'PPPK Tanpa Gol MKG 0',
            'jenis_pegawai' => 'PPPK', 'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif',
            'tmt_sk_pertama' => '2025-10-01', 'mkg_tahun' => 0, 'mkg_bulan' => 0,
            'jabatan_id' => $this->jabAdmin->id,
        ]);

        $sorted = Pegawai::sortDukCollection(
            Pegawai::with(DukOrdering::RELATIONS)
                ->whereIn('id', [$pppkNoGolZero->id, $pppkNoGolMkg->id, $pppkGolIXNew->id, $pppkGolIXOld->id, $pppkGolX->id])
                ->get()
        );

        $this->assertSame([
            'PPPK Gol X',
            'PPPK Gol IX 2023',
            'PPPK Gol IX 2024',
            'PPPK Tanpa Gol MKG 5',
            'PPPK Tanpa Gol MKG 0',
        ], $sorted->pluck('nama')->all());
    }

    public function test_duk_rank_preserved_on_search_and_order_identical_across_all_menus(): void
    {
        $dJunior = Pegawai::create([
            'nip' => '199001012019031002', 'nama' => 'Zeta Dosen Muda',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'unit_kerja_id' => $this->unitDosen->id, 'jabatan_id' => $this->jabDosen->id,
            'golongan_id' => $this->golIIId->id, 'tmt_pangkat_terakhir' => '2023-04-01',
            'tmt_sk_pertama' => '2019-03-01', 'tanggal_lahir' => '1990-01-01',
        ]);
        $dSenior = Pegawai::create([
            'nip' => '197001011998031001', 'nama' => 'Alpha Dekan Senior',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'unit_kerja_id' => $this->unitDosen->id, 'jabatan_id' => $this->jabDekan->id,
            'golongan_id' => $this->golIVb->id, 'tmt_pangkat_terakhir' => '2020-04-01',
            'tmt_sk_pertama' => '1998-03-01', 'tanggal_lahir' => '1970-01-01',
        ]);
        $tJunior = Pegawai::create([
            'nip' => '199501012022031002', 'nama' => 'Beta Tendik Muda',
            'jenis_pegawai' => 'PNS', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'unit_kerja_id' => $this->unitTendik->id, 'jabatan_id' => $this->jabAdmin->id,
            'golongan_id' => $this->golIIId->id, 'tmt_pangkat_terakhir' => '2024-04-01',
            'tmt_sk_pertama' => '2022-03-01', 'tanggal_lahir' => '1995-01-01',
        ]);
        $tSenior = Pegawai::create([
            'nip' => '197507122005011001', 'nama' => 'Omega Kabag Senior',
            'jenis_pegawai' => 'PNS', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'unit_kerja_id' => $this->unitTendik->id, 'jabatan_id' => $this->jabKabag->id,
            'golongan_id' => $this->golIVb->id, 'tmt_pangkat_terakhir' => '2021-04-01',
            'tmt_sk_pertama' => '2005-01-01', 'tanggal_lahir' => '1975-07-12',
        ]);

        // 1. Search pada DUK harus mempertahankan official_duk_rank = 2 untuk Zeta Dosen Muda
        $searchDuk = app(PegawaiService::class)->getDukData('Zeta', $this->adminUser, true);
        $this->assertCount(1, $searchDuk['dosenPnsList']);
        $this->assertSame(2, $searchDuk['dosenPnsList']->first()->official_duk_rank);

        // 2. DukExport collection harus memiliki urutan dan kolom NO identik
        $exportRows = (new DukExport())->collection();
        $exportedNames = $exportRows->pluck('nama')->filter(fn ($v) => in_array($v, [
            $dSenior->nama, $dJunior->nama, $tSenior->nama, $tJunior->nama,
        ], true))->values()->all();
        $this->assertSame([$dSenior->nama, $dJunior->nama, $tSenior->nama, $tJunior->nama], $exportedNames);

        // 3. DUK Web, Data Pegawai, Data Dosen, Data Tendik, Rekap Kuota Cuti, Presensi, Talenta IDP
        $this->actingAs($this->adminUser)->get(route('duk.index'))
            ->assertOk()
            ->assertSeeInOrder([$dSenior->nama, $dJunior->nama, $tSenior->nama, $tJunior->nama]);

        $this->actingAs($this->adminUser)->get(route('pegawai.index'))
            ->assertOk()
            ->assertSeeInOrder([$dSenior->nama, $dJunior->nama, $tSenior->nama, $tJunior->nama]);

        $this->actingAs($this->adminUser)->get(route('kepegawaian.dosen.index'))
            ->assertOk()
            ->assertSeeInOrder([$dSenior->nama, $dJunior->nama]);

        $this->actingAs($this->adminUser)->get(route('kepegawaian.tendik.index'))
            ->assertOk()
            ->assertSeeInOrder([$tSenior->nama, $tJunior->nama]);

        $this->actingAs($this->adminUser)->get(route('pengajuan-cuti.rekap-kuota'))
            ->assertOk()
            ->assertSeeInOrder([$dSenior->nama, $dJunior->nama, $tSenior->nama, $tJunior->nama]);

        $this->actingAs($this->adminUser)->get(route('pengajuan-cuti.rekap-kuota.export-pdf'))
            ->assertOk();

        $this->actingAs($this->adminUser)->get(route('reports.duk.pdf'))
            ->assertOk();

        $this->actingAs($this->adminUser)->get(route('admin.presensi.index'))
            ->assertOk()
            ->assertSeeInOrder([$dSenior->nama, $dJunior->nama, $tSenior->nama, $tJunior->nama]);

        $this->actingAs($this->adminUser)->get(route('manajemen-talenta.idp'))
            ->assertOk()
            ->assertSeeInOrder([$dSenior->nama, $dJunior->nama, $tSenior->nama, $tJunior->nama]);

        // 4. Peta Jabatan JSON Detail (2 pegawai pada jabatan sama -> urutan DUK)
        $dJunior->update(['jabatan_id' => $this->jabDekan->id]);
        $jsonRes = $this->actingAs($this->adminUser)->getJson(route('anjab.peta-jabatan.detail', $this->jabDekan->id));
        $jsonRes->assertOk();
        $jsonNames = collect($jsonRes->json('pegawai_list'))->pluck('nama')->all();
        $this->assertSame([$dSenior->nama, $dJunior->nama], $jsonNames);
    }
}
