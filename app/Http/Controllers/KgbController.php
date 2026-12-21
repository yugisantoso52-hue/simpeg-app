<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Services\KgbService;
use Illuminate\Http\Request;

class KgbController extends Controller
{
    protected KgbService $kgbService;

    // Suntikkan KgbService
    public function __construct(KgbService $kgbService)
    {
        $this->kgbService = $kgbService;
    }

    /**
     * Menampilkan daftar pegawai yang layak mendapatkan Kenaikan Gaji Berkala
     */
    public function index(Request $request)
    {
        if (auth()->user()->role?->name === 'pimpinan') {
            abort(403, 'Akses terbatas untuk Administrator dan Pegawai Pengaju.');
        }

        if (!auth()->user()->canAccessExecutiveKepegawaianMenus()) {
            return redirect()->route('pengajuan-karir.index', ['tab' => 'kgb', 'jenis' => 'KGB']);
        }

        $allPegawai = Pegawai::hanyaAsn()
            ->with(['unitKerja', 'jabatan', 'golongan', 'pengajuanKarir'])
            ->where('status_pegawai', 'Aktif')
            ->get();

        $filter = $request->query('filter', 'all');

        $hariIni = \Carbon\Carbon::now()->startOfDay();
        $hariTarget = \Carbon\Carbon::now()->addMonths(3)->endOfDay();

        // 1. Pegawai Jatuh Tempo 3 Bulan ke Depan (Sesuai Dashboard Reminder, tie-breaker DUK)
        $reminderKgb = $allPegawai->filter(function ($p) use ($hariIni, $hariTarget) {
            if (!$p->kgb_berikutnya) return false;
            $tgl = \Carbon\Carbon::parse($p->kgb_berikutnya);
            return $tgl->between($hariIni, $hariTarget);
        })->sortBy(fn ($p) => [
            \Carbon\Carbon::parse($p->kgb_berikutnya)->format('Y-m-d'),
            ...\App\Support\DukOrdering::sortKey($p, true),
        ])->values();

        // 2. Pegawai Lewat Waktu (Overdue / Belum Diproses dari Periode Sebelumnya, tie-breaker DUK)
        $overdueKgb = $allPegawai->filter(function ($p) use ($hariIni) {
            if ($p->kgb_berikutnya && \Carbon\Carbon::parse($p->kgb_berikutnya)->lt($hariIni)) {
                return true;
            }
            if ($p->tmt_kgb_terakhir && \Carbon\Carbon::parse($p->tmt_kgb_terakhir)->diffInYears(\Carbon\Carbon::now()) >= 2) {
                if ($p->kgb_berikutnya && \Carbon\Carbon::parse($p->kgb_berikutnya)->gt($hariIni)) {
                    return false;
                }
                return true;
            }
            return false;
        })->sortBy(fn ($p) => [
            $p->kgb_berikutnya ? \Carbon\Carbon::parse($p->kgb_berikutnya)->format('Y-m-d') : '9999-12-31',
            ...\App\Support\DukOrdering::sortKey($p, true),
        ])->values();

        // 3. Semua Pegawai Layak KGB (urut jatuh tempo, lalu DUK)
        $allLayakKgb = $allPegawai->filter(function ($pegawai) {
            return $this->kgbService->cekKelayakanKgb($pegawai);
        })->sortBy(fn ($pegawai) => [
            $pegawai->kgb_berikutnya ? \Carbon\Carbon::parse($pegawai->kgb_berikutnya)->format('Y-m-d') : '9999-12-31',
            ...\App\Support\DukOrdering::sortKey($pegawai, true),
        ])->values();

        if ($filter === 'reminder') {
            $selectedKgb = $reminderKgb;
        } elseif ($filter === 'overdue') {
            $selectedKgb = $overdueKgb;
        } else {
            $selectedKgb = $allLayakKgb;
        }

        $page = max(1, (int) $request->input('page', 1));
        $layakKgb = new \Illuminate\Pagination\LengthAwarePaginator(
            $selectedKgb->forPage($page, 10)->values(),
            $selectedKgb->count(),
            10,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('kgb.index', compact('layakKgb', 'filter', 'reminderKgb', 'overdueKgb', 'allLayakKgb'));
    }

    /**
     * Memproses aksi Kenaikan Gaji Berkala pegawai
     */
    public function proses(Request $request, $id)
    {
        $pegawai = Pegawai::findOrFail($id);

        // Validasi input TMT KGB Baru dan Gaji Pokok Baru (jika ada)
        $request->validate([
            'tmt_kgb_baru' => 'required|date',
            'gaji_pokok_baru' => 'nullable|numeric|min:0'
        ]);

        // Eksekusi perubahan via KgbService
        $this->kgbService->prosesKgb($pegawai, [
            'tmt_kgb_baru' => $request->tmt_kgb_baru,
            'gaji_pokok_baru' => $request->gaji_pokok_baru
        ]);

        return redirect()->back()->with('success', 'Kenaikan Gaji Berkala (KGB) untuk ' . $pegawai->nama . ' berhasil diproses.');
    }
}