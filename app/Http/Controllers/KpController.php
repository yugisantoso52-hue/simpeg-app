<?php

namespace App\Http\Controllers;

use App\Models\Golongan;
use App\Models\Pegawai;
use App\Services\KpService;
use Illuminate\Http\Request;

class KpController extends Controller
{
    protected KpService $kpService;

    public function __construct(KpService $kpService)
    {
        $this->kpService = $kpService;
    }

    public function index(Request $request)
    {
        if (auth()->user()->role?->name === 'pimpinan') {
            abort(403, 'Akses terbatas untuk Administrator dan Pegawai Pengaju.');
        }

        if (!auth()->user()->canAccessExecutiveKepegawaianMenus()) {
            return redirect()->route('pengajuan-karir.index', ['tab' => 'kp', 'jenis' => 'KP']);
        }

        $filter = $request->query('filter', 'all');

        $hariIni = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
        $hariTarget = \Carbon\Carbon::now('Asia/Jakarta')->addMonths(3)->endOfDay();

        $relations = array_merge(\App\Support\DukOrdering::RELATIONS, ['riwayatSkp', 'pengajuanKarir']);
        $allPns = Pegawai::pns()
            ->where('status_pegawai', 'Aktif')
            ->with($relations)
            ->get();

        $sortByKpAndDuk = fn ($collection) => $collection->sortBy(fn ($p) => [
            $this->kpService->resolveTanggalKpBerikutnya($p)?->format('Y-m-d') ?? '9999-12-31',
            ...\App\Support\DukOrdering::sortKey($p, true),
        ])->values();

        // 1. Pegawai Jatuh Tempo 3 Bulan ke Depan (Single Source of Truth = KpService)
        $reminderKp = $sortByKpAndDuk($allPns->filter(function ($p) use ($hariIni, $hariTarget) {
            $tgl = $this->kpService->resolveTanggalKpBerikutnya($p);
            return $tgl && $tgl->betweenIncluded($hariIni, $hariTarget);
        }));

        // 2. Pegawai Lewat Waktu (Overdue / Belum Diproses)
        $overdueKp = $sortByKpAndDuk($allPns->filter(function ($p) use ($hariIni) {
            $tgl = $this->kpService->resolveTanggalKpBerikutnya($p);
            return $tgl && $tgl->lt($hariIni);
        }));

        // 3. Semua Pegawai Layak Naik Pangkat (Radar 6 bulan / >= 4 tahun)
        $allLayakKp = $sortByKpAndDuk($allPns->filter(function ($p) {
            return $this->kpService->cekKelayakanKp($p);
        }));

        if ($filter === 'reminder') {
            $selectedKp = $reminderKp;
        } elseif ($filter === 'overdue') {
            $selectedKp = $overdueKp;
        } else {
            $selectedKp = $allLayakKp;
        }

        $page = max(1, (int) $request->input('page', 1));
        $layakKp = new \Illuminate\Pagination\LengthAwarePaginator(
            $selectedKp->forPage($page, 10)->values(),
            $selectedKp->count(),
            10,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $golongans = Golongan::pns()->ordered()->get();

        return view('kp.index', compact('layakKp', 'golongans', 'filter', 'reminderKp', 'overdueKp', 'allLayakKp'));
    }

    public function proses(Request $request, int $id)
    {
        $request->validate([
            'golongan_baru_id' => 'required|exists:golongan,id',
            'tmt_pangkat_baru' => 'required|date',
        ]);

        $pegawai = Pegawai::findOrFail($id);

        $this->kpService->prosesKp($pegawai, $request->only(['golongan_baru_id', 'tmt_pangkat_baru']));

        return back()->with('success', 'Kenaikan Pangkat untuk ' . ($pegawai->nama_lengkap ?? $pegawai->nama) . ' berhasil diproses.');
    }
}