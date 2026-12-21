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

    public function test_duk_regulation_accessors_override_stale_db_and_fallback_to_nip(): void
    {
        // PNS dengan nilai kp_berikutnya / kgb_berikutnya DB basi & satyalancana lama ('Perak')
        $pns = Pegawai::create([
            'nip' => '197507122005011001', 'nama' => 'PNS Stale DB Test',
            'jenis_pegawai' => 'PNS', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVa->id, 'jabatan_id' => $this->jabKabag->id,
            'unit_kerja_id' => $this->unitTendik->id,
            'tanggal_lahir' => null,
            'tanggal_masuk' => null,
            'tmt_sk_pertama' => null,
            'tmt_pangkat_terakhir' => '2024-01-01',
            'kp_berikutnya' => '2031-01-01', // basi (+7 thn)
            'tmt_kgb_terakhir' => '2025-04-01',
            'kgb_berikutnya' => '2031-11-17', // basi
            'satyalancana_terakhir' => 'Perak',
            'pendidikan_terakhir' => 'S2',
        ]);
        RiwayatJabatan::create([
            'pegawai_id' => $pns->id,
            'jabatan_id' => $this->jabKabag->id,
            'unit_kerja_id' => $this->unitTendik->id,
            'tmt_jabatan' => '2022-03-15',
            'status' => 'aktif',
        ]);
        RiwayatDiklat::create([
            'pegawai_id' => $pns->id,
            'nama_diklat' => 'PKP Kepemimpinan',
            'jumlah_jam' => 80,
            'tanggal_mulai' => '2023-06-01',
        ]);
        RiwayatPendidikan::create([
            'pegawai_id' => $pns->id,
            'jenjang' => 'S2',
            'institusi' => 'UNRI',
            'tahun_lulus' => 2014,
        ]);

        // PPPK dengan kp_berikutnya basi (wajib null!) dan kgb_berikutnya basi (wajib +2 thn dari tmt_kgb_terakhir)
        $pppk = Pegawai::create([
            'nip' => '199001012025211002', 'nama' => 'PPPK Stale DB Test',
            'jenis_pegawai' => 'PPPK', 'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golPppkIX->id, 'jabatan_id' => $this->jabPranata->id,
            'unit_kerja_id' => $this->unitTendik->id,
            'tmt_sk_pertama' => '2025-10-01',
            'kp_berikutnya' => '2029-10-01',
            'tmt_kgb_terakhir' => '2025-10-01',
            'kgb_berikutnya' => '2031-10-01',
            'satyalancana_terakhir' => 'Emas',
            'tanggal_kontrak_mulai' => '2025-10-01',
            'tanggal_kontrak_selesai' => '2030-09-30',
        ]);

        // Masa depan & fallback MKG
        $pnsFuture = Pegawai::create([
            'nip' => 'NON-18-FUTURE', 'nama' => 'Future Start',
            'jenis_pegawai' => 'PNS', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'tanggal_masuk' => now()->addMonths(6)->toDateString(),
        ]);
        $pnsMkgOnly = Pegawai::create([
            'nip' => 'NON-18-MKG', 'nama' => 'MKG Fallback',
            'jenis_pegawai' => 'PNS', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'mkg_tahun' => 7, 'mkg_bulan' => 3,
        ]);

        // Muat dengan relasi DUK resmi
        $loaded = Pegawai::with(DukOrdering::RELATIONS)->whereIn('id', [$pns->id, $pppk->id, $pnsFuture->id, $pnsMkgOnly->id])->get()->keyBy('id');
        $lpns = $loaded[$pns->id];
        $lpppk = $loaded[$pppk->id];

        $this->assertSame('01/01/2028', $lpns->kp_berikutnya_kalkulasi?->format('d/m/Y'));
        $this->assertSame('01/04/2027', $lpns->kgb_berikutnya_kalkulasi?->format('d/m/Y'));
        $this->assertSame('Satyalancana XX Thn', $lpns->satyalancana_tampil);
        $this->assertNotSame('0 Thn 0 Bln', $lpns->masa_kerja_formatted);
        $this->assertSame('15/03/2022', $lpns->tmt_jabatan_tampil);
        $this->assertStringContainsString('PKP Kepemimpinan (80 JP)', $lpns->diklat_tampil);
        $this->assertSame('S2 (2014)', $lpns->pendidikan_duk_tampil);
        $this->assertStringContainsString('12/07/1975', $lpns->usia_duk_tampil);

        $this->assertNull($lpppk->kp_berikutnya_kalkulasi);
        $this->assertSame('01/10/2027', $lpppk->kgb_berikutnya_kalkulasi?->format('d/m/Y'));
        $this->assertSame('-', $lpppk->satyalancana_tampil);

        $this->assertSame('0 Thn 0 Bln', $loaded[$pnsFuture->id]->masa_kerja_formatted);
        $this->assertSame('7 Thn 3 Bln', $loaded[$pnsMkgOnly->id]->masa_kerja_formatted);
    }

    public function test_duk_excel_multi_sheet_column_widths_nip_format_and_all_scopes_http_200(): void
    {
        Pegawai::create([
            'nip' => '197501012000011001', 'nidn_nuptk' => '0001017501', 'nama' => 'Dr. Dosen PNS Export',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIVb->id, 'jabatan_id' => $this->jabLektor->id,
            'unit_kerja_id' => $this->unitDosen->id, 'tmt_pangkat_terakhir' => '2023-04-01',
            'tmt_kgb_terakhir' => '2024-04-01',
        ]);
        Pegawai::create([
            'nip' => '198801012024211002', 'nidn_nuptk' => '0001018802', 'nama' => 'Ns. Dosen PPPK Export',
            'jenis_pegawai' => 'Dosen', 'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golPppkX->id, 'jabatan_id' => $this->jabDosen->id,
            'unit_kerja_id' => $this->unitDosen->id, 'tmt_sk_pertama' => '2024-05-01',
            'tanggal_kontrak_mulai' => '2024-05-01', 'tanggal_kontrak_selesai' => '2029-04-30',
        ]);
        Pegawai::create([
            'nip' => '198005052010011003', 'nama' => 'Tendik PNS Export',
            'jenis_pegawai' => 'PNS', 'status_asn' => 'PNS', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golIIId->id, 'jabatan_id' => $this->jabAdmin->id,
            'unit_kerja_id' => $this->unitTendik->id, 'tmt_pangkat_terakhir' => '2022-10-01',
        ]);
        Pegawai::create([
            'nip' => '199205052025211004', 'nama' => 'Tendik PPPK Export',
            'jenis_pegawai' => 'PPPK', 'status_asn' => 'PPPK', 'status_pegawai' => 'Aktif',
            'golongan_id' => $this->golPppkIX->id, 'jabatan_id' => $this->jabPranata->id,
            'unit_kerja_id' => $this->unitTendik->id, 'tmt_sk_pertama' => '2025-10-01',
        ]);
        Pegawai::create([
            'nip' => 'PHLFKP001', 'nama' => 'Staf PHL Export',
            'jenis_pegawai' => 'PHL', 'status_asn' => 'Non-ASN', 'status_pegawai' => 'Aktif',
            'unit_kerja_id' => $this->unitTendik->id, 'tanggal_kontrak_mulai' => '2026-01-01',
            'tanggal_kontrak_selesai' => '2026-12-31',
        ]);
        Pegawai::create([
            'nip' => 'ULPFKP001', 'nama' => 'Staf ULP Export',
            'jenis_pegawai' => 'ULP', 'status_asn' => 'Non-ASN', 'status_pegawai' => 'Aktif',
            'unit_kerja_id' => $this->unitTendik->id, 'tanggal_kontrak_mulai' => '2026-01-01',
            'tanggal_kontrak_selesai' => '2026-12-31',
        ]);

        // 1. Inspeksi file .xlsx multi-sheet ('all') menggunakan PhpSpreadsheet
        $allBinary = \Maatwebsite\Excel\Facades\Excel::raw(new DukExport(null, null, 'all'), \Maatwebsite\Excel\Excel::XLSX);
        $tmpAll = tempnam(sys_get_temp_dir(), 'duk_all_') . '.xlsx';
        file_put_contents($tmpAll, $allBinary);
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpAll);

        $this->assertSame(['DUK Dosen', 'DUK Tendik', 'PHL & Kontrak', 'Rekapitulasi'], $spreadsheet->getSheetNames());

        $dosenSheet = $spreadsheet->getSheetByName('DUK Dosen');
        $this->assertLessThanOrEqual(10, $dosenSheet->getColumnDimension('A')->getWidth());
        $nipCell = $dosenSheet->getCell('C8');
        $this->assertSame(\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING, $nipCell->getDataType());
        $this->assertSame('197501012000011001', (string) $nipCell->getValue());
        $this->assertStringNotContainsString("'", (string) $nipCell->getValue());
        $this->assertSame('0001017501', (string) $dosenSheet->getCell('D8')->getValue());

        $phlSheet = $spreadsheet->getSheetByName('PHL & Kontrak');
        $this->assertLessThanOrEqual(10, $phlSheet->getColumnDimension('A')->getWidth());
        $kategoriValues = [];
        for ($r = 8; $r <= 9; $r++) {
            $kategoriValues[] = (string) $phlSheet->getCell("D{$r}")->getValue();
        }
        $this->assertContains('PHL', $kategoriValues);
        $this->assertContains('ULP', $kategoriValues);

        @unlink($tmpAll);

        // 2. Inspeksi single-sheet 'tendik_pppk' tidak boleh memuat KP / Satyalancana
        $pppkBinary = \Maatwebsite\Excel\Facades\Excel::raw(new DukExport(null, null, 'tendik_pppk'), \Maatwebsite\Excel\Excel::XLSX);
        $tmpPppk = tempnam(sys_get_temp_dir(), 'duk_pppk_') . '.xlsx';
        file_put_contents($tmpPppk, $pppkBinary);
        $pppkBook = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpPppk);
        $this->assertSame(['DUK Tendik PPPK'], $pppkBook->getSheetNames());
        $headers = implode(' ', array_map('strval', $pppkBook->getActiveSheet()->rangeToArray('A7:N7')[0]));
        $this->assertStringContainsString('GOLONGAN PPPK', $headers);
        $this->assertStringContainsString('MASA PERJANJIAN', $headers);
        $this->assertStringNotContainsString('SATYALANCANA', $headers);
        $this->assertStringNotContainsString('KP DEPAN', $headers);
        @unlink($tmpPppk);

        // 3. Semua 8 scope PDF & Excel harus HTTP 200 dengan nama file terpisah
        $expectedPrefixes = [
            'all' => 'DUK_Pegawai_Lengkap_',
            'dosen' => 'DUK_Dosen_',
            'dosen_pns' => 'DUK_Dosen_PNS_',
            'dosen_pppk' => 'DUK_Dosen_PPPK_',
            'tendik' => 'DUK_Tendik_',
            'tendik_pns' => 'DUK_Tendik_PNS_',
            'tendik_pppk' => 'DUK_Tendik_PPPK_',
            'phl' => 'Daftar_PHL_Kontrak_',
        ];

        foreach ($expectedPrefixes as $scope => $prefix) {
            $pdfRes = $this->actingAs($this->adminUser)->get(route('reports.duk.pdf', ['scope' => $scope]));
            $pdfRes->assertOk();
            $this->assertStringContainsString($prefix, (string) $pdfRes->headers->get('Content-Disposition'));

            $xlsRes = $this->actingAs($this->adminUser)->get(route('reports.duk.excel', ['scope' => $scope]));
            $xlsRes->assertOk();
            $this->assertStringContainsString($prefix, (string) $xlsRes->headers->get('Content-Disposition'));
        }
    }
}
