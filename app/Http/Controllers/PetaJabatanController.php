<?php

namespace App\Http\Controllers;

use App\Models\AnalisisJabatan;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\StandarKompetensiJabatan;
use App\Models\UnitKerja;
use Illuminate\Http\Request;

class PetaJabatanController extends Controller
{
    /**
     * Tampilan Peta Jabatan Interaktif Berbasis Struktur Organisasi FKP UNRI
     */
    public function index(Request $request)
    {
        // Ambil struktur unit kerja dengan hierarki
        $unitKerjas = UnitKerja::with([
            'children.children',
            'jabatan.analisisJabatan.uraianTugas',
            'jabatan.pegawai' => function ($q) {
                $q->where('status_pegawai', 'Aktif')
                  ->with(\App\Support\DukOrdering::LIGHT_RELATIONS);
            }
        ])->whereNull('parent_id')
          ->orderBy('urutan')
          ->get();

        $sortUnitPegawai = function ($units) use (&$sortUnitPegawai) {
            foreach ($units as $unit) {
                if ($unit->relationLoaded('jabatan')) {
                    foreach ($unit->jabatan as $jab) {
                        if ($jab->relationLoaded('pegawai')) {
                            $jab->setRelation('pegawai', \App\Support\DukOrdering::sort($jab->pegawai, false));
                        }
                    }
                }
                if ($unit->relationLoaded('children')) {
                    $sortUnitPegawai($unit->children);
                }
            }
        };
        $sortUnitPegawai($unitKerjas);

        // Data ringkasan bezetting & kebutuhan tersinkronisasi penuh dengan tabel ABK & Data Kepegawaian
        $allAnjabs = AnalisisJabatan::with(['jabatan', 'unitKerja', 'uraianTugas'])->get();
        $totalKebutuhan = (int) $allAnjabs->sum('formasi_pembulatan');
        $totalBezettingAbk = (int) $allAnjabs->sum('bezetting');
        $totalDefisitAbk = (int) $allAnjabs->filter(fn ($a) => $a->is_abk_calculated && $a->selisih_formasi < 0)
            ->sum(fn ($a) => abs($a->selisih_formasi));
        $totalDokumenAnjab = $allAnjabs->count();
        $totalPegawaiAktif = Pegawai::where('status_pegawai', 'Aktif')->count();
        $totalJabatan = Jabatan::count();
        $totalSkj = StandarKompetensiJabatan::count();
        $totalUnitKerja = UnitKerja::count();

        // Map data anjab berdasarkan nama jabatan lowercase & kode_anjab uppercase untuk sinkronisasi kanvas
        $anjabMap = $allAnjabs->keyBy(function ($a) {
            return strtolower(trim($a->jabatan->nama_jabatan ?? ''));
        });
        $anjabByKode = $allAnjabs->keyBy(function ($a) {
            return strtoupper(trim((string) ($a->kode_anjab ?? '')));
        });

        // Data Penugasan & Keanggotaan Unit Riil (SPMF, Senat, KJFD, Unit Fungsional, Laboratorium)
        $kelompokPenugasan = \App\Models\KelompokPenugasan::with([
            'penugasan.pegawai' => function ($q) {
                $q->where('status_pegawai', 'Aktif')
                  ->with(\App\Support\DukOrdering::LIGHT_RELATIONS);
            }
        ])->orderBy('urutan')->get();

        foreach ($kelompokPenugasan as $kel) {
            if ($kel->relationLoaded('penugasan')) {
                $sortedPen = $kel->penugasan->sortBy(fn ($pen) => $pen->pegawai
                    ? \App\Support\DukOrdering::sortKey($pen->pegawai, false)
                    : [PHP_INT_MAX]
                )->values();
                $kel->setRelation('penugasan', $sortedPen);
            }
        }

        $kelompokMap = $kelompokPenugasan->keyBy(fn($k) => strtolower(trim($k->nama)));
        $kelompokByKategori = $kelompokPenugasan
            ->groupBy('kategori')
            ->map(fn ($items) => $items->keyBy(fn ($k) => strtolower(trim($k->nama))));

        // Data pengajuan jabatan struktural yang menunggu verifikasi SK
        $pengajuanMenunggu = \App\Models\PengajuanJabatan::menunggu()->with('pegawai')->get();
        $pendingByJabatanId = $pengajuanMenunggu->groupBy('jabatan_id');

        return view('anjab.peta_jabatan', compact(
            'unitKerjas',
            'totalKebutuhan',
            'totalBezettingAbk',
            'totalDefisitAbk',
            'totalDokumenAnjab',
            'totalPegawaiAktif',
            'totalJabatan',
            'totalSkj',
            'totalUnitKerja',
            'anjabMap',
            'anjabByKode',
            'kelompokPenugasan',
            'kelompokMap',
            'kelompokByKategori',
            'pengajuanMenunggu',
            'pendingByJabatanId'
        ));
    }

    /**
     * Endpoint JSON data detail jabatan dan pegawai aktif untuk Modal / Pop-up
     */
    public function getJabatanDetail(Jabatan $jabatan)
    {
        $jabatan->load([
            'unitKerja',
            'analisisJabatan.uraianTugas',
            'standarKompetensi',
            'successionPlans' => function ($q) {
                $q->where('tahun', (int) date('Y'))->orderBy('peringkat_prioritas');
            },
            'pegawai' => function ($q) {
                $q->where('status_pegawai', 'Aktif')
                  ->with('unitKerja')
                  ->select('id', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'jabatan_id', 'unit_kerja_id', 'no_hp', 'email', 'foto', 'tanggal_lahir', 'batas_usia_pensiun', 'tanggal_pensiun');
            }
        ]);

        $anjab = $jabatan->analisisJabatan;
        $skj = $jabatan->standarKompetensi;

        $pegawaiList = $anjab
            ? $anjab->pegawaiAktif()->loadMissing(array_merge(['unitKerja'], \App\Support\DukOrdering::LIGHT_RELATIONS))
            : $jabatan->pegawai->loadMissing(\App\Support\DukOrdering::LIGHT_RELATIONS);
        $pegawaiList = \App\Support\DukOrdering::sort($pegawaiList, false);

        // Hitung pegawai yang memasuki BUP <= 12 bulan
        $now = \Carbon\Carbon::now();
        $pensiun1Thn = 0;
        foreach ($pegawaiList as $peg) {
            $tglPensiun = $peg->tanggal_pensiun_calculated;
            if ($tglPensiun) {
                $sisaBulan = (int) $now->diffInMonths($tglPensiun, false);
                if ($sisaBulan <= 12 && $sisaBulan >= -6) {
                    $pensiun1Thn++;
                }
            }
        }

        // PRIVASI ASN: Sembunyikan kontak pribadi (no_hp, email) jika bukan Administrator/Pimpinan
        $isExecutive = auth()->user()?->canAccessExecutiveKepegawaianMenus();
        if (!$isExecutive) {
            $pegawaiList->makeHidden(['no_hp', 'email']);
        }

        return response()->json([
            'success'          => true,
            'jabatan'          => $jabatan,
            'bezetting'        => $pegawaiList->count(),
            'kebutuhan'        => $anjab ? $anjab->formasi_pembulatan : 0,
            'status_formasi'   => $anjab ? $anjab->status_formasi : 'Belum Ada Anjab',
            'status_color'     => $anjab ? $anjab->status_color : 'gray',
            'total_jam_beban'  => $anjab ? $anjab->total_jam_beban : 0,
            'pegawai_list'     => $pegawaiList,
            'ikhtisar'         => $anjab->ikhtisar_jabatan ?? $jabatan->ikhtisar_jabatan ?? '-',
            'kualifikasi'      => $anjab->kualifikasi_pendidikan ?? ($skj->min_pendidikan ?? '-'),
            'skj'              => $skj ? [
                'kategori_jabatan_asn' => $skj->kategori_jabatan_asn,
                'level_manajerial'     => $skj->rata_level_manajerial,
                'level_sosio_kultural' => $skj->lvl_perekat_bangsa,
                'level_teknis'         => $skj->lvl_teknis,
                'min_pangkat_pns'      => $skj->min_pangkat_pns,
                'min_golongan_pppk'    => $skj->min_golongan_pppk,
            ] : null,
            'suksesor_count'   => $jabatan->successionPlans->count(),
            'pensiun_1_thn'    => $pensiun1Thn,
        ]);
    }
}
