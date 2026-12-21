<?php

namespace App\Http\Controllers;

use App\Models\MutasiPegawai;
use App\Models\Pegawai;
use App\Models\SuccessionPlan;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Http\Requests\StoreMutasiRequest;
use App\Http\Requests\UpdateMutasiRequest; // Menggunakan UpdateMutasiRequest baru
use App\Services\ActivityLoggerService;
use App\Services\PegawaiStorageService;
use App\Traits\AuthorizesRiwayatOwner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MutasiPegawaiController extends Controller
{
    use AuthorizesRiwayatOwner;
    public function index()
    {
        $data = MutasiPegawai::with([
            'pegawai',
            'unitLama',
            'unitBaru',
            'jabatanLama',
            'jabatanBaru'
        ])
        ->latest()
        ->paginate(10)->withQueryString();

        return view('mutasi-pegawai.index', compact('data'));
    }

    public function create(Request $request)
    {
        $pegawai = \App\Support\DukOrdering::sort(
            Pegawai::with(\App\Support\DukOrdering::LIGHT_RELATIONS)->get(),
            true
        );
        $unitKerja = UnitKerja::orderBy('urutan')->orderBy('nama_unit')->get();
        $jabatan = Jabatan::with('unitKerja')->orderByRaw("CASE 
            WHEN kelompok_jabatan = 'Pimpinan Fakultas' THEN 1
            WHEN kelompok_jabatan = 'Badan Pertimbangan (Senat)' THEN 2
            WHEN kelompok_jabatan = 'Penjaminan Mutu (SPMF)' THEN 3
            WHEN kelompok_jabatan = 'Pimpinan Jurusan' THEN 4
            WHEN kelompok_jabatan = 'Koordinator Program Studi' THEN 5
            WHEN kelompok_jabatan = 'Kelompok Jabatan Fungsional Dosen (KJFD)' THEN 6
            WHEN kelompok_jabatan = 'Unit-Unit Fungsional' THEN 7
            WHEN kelompok_jabatan = 'Laboratorium Keperawatan' THEN 8
            WHEN kelompok_jabatan = 'Tenaga Kependidikan & Tata Usaha' THEN 9
            WHEN kelompok_jabatan = 'Jabatan Fungsional Dosen' THEN 10
            WHEN kelompok_jabatan = 'Fungsional Tertentu & Pelaksana' THEN 11
            WHEN kelompok_jabatan = 'Pelaksana & Administrasi' THEN 12
            ELSE 13 END, kelas_jabatan DESC, nama_jabatan ASC")->get();

        $successionPlan = null;
        $prefill = [];

        if ($request->filled('succession_plan_id')) {
            $successionPlan = SuccessionPlan::with([
                'pegawai.unitKerja',
                'pegawai.jabatan',
                'jabatanTarget.unitKerja',
            ])->findOrFail($request->integer('succession_plan_id'));

            if ($blockReason = $successionPlan->getExecutionBlockReason()) {
                return redirect()
                    ->route('manajemen-talenta.suksesi.jabatan', [
                        'jabatan' => $successionPlan->jabatan_target_id,
                        'tahun'   => $successionPlan->tahun,
                    ])
                    ->with('error', $blockReason);
            }

            $kandidat = $successionPlan->pegawai;
            $prefill = [
                'succession_plan_id' => $successionPlan->id,
                'pegawai_id'         => $successionPlan->pegawai_id,
                'unit_lama_id'       => $kandidat?->unit_kerja_id,
                'unit_lama_nama'     => $kandidat?->unitKerja?->nama_unit ?? '-',
                'jabatan_lama_id'    => $kandidat?->jabatan_id,
                'jabatan_lama_nama'  => $kandidat?->jabatan?->nama_jabatan ?? '-',
                'unit_baru_id'       => $successionPlan->resolveTargetUnitKerjaId(),
                'jabatan_baru_id'    => $successionPlan->jabatan_target_id,
                'tmt'                => now()->toDateString(),
                'keterangan'         => Str::limit(
                    "Pelantikan/Mutasi Suksesi #{$successionPlan->id} ({$successionPlan->status_nominasi} {$successionPlan->tahun}) ke {$successionPlan->jabatanTarget?->nama_jabatan}",
                    245,
                    ''
                ),
            ];
        }

        return view('mutasi-pegawai.create', compact('pegawai', 'unitKerja', 'jabatan', 'successionPlan', 'prefill'));
    }

    public function store(StoreMutasiRequest $request)
    {
        try {
            $result = DB::transaction(function () use ($request) {
                $pegawai = Pegawai::with(['unitKerja', 'jabatan'])->findOrFail($request->pegawai_id);

                $successionPlan = null;
                if ($request->filled('succession_plan_id')) {
                    $successionPlan = SuccessionPlan::with(['pegawai', 'jabatanTarget'])
                        ->lockForUpdate()
                        ->findOrFail($request->integer('succession_plan_id'));

                    if ((int) $successionPlan->pegawai_id !== (int) $pegawai->id) {
                        throw new \RuntimeException('Pegawai pada formulir tidak sesuai dengan kandidat pada rencana suksesi.');
                    }

                    if ($blockReason = $successionPlan->getExecutionBlockReason()) {
                        throw new \RuntimeException($blockReason);
                    }
                }

                $unitLamaId = $request->unit_lama_id ?: $pegawai->unit_kerja_id;
                $jabatanLamaId = $request->jabatan_lama_id ?: $pegawai->jabatan_id;

                $keterangan = trim((string) $request->keterangan);
                if ($successionPlan) {
                    $tag = "Suksesi #{$successionPlan->id}";
                    if ($keterangan === '') {
                        $keterangan = "Pelantikan/Mutasi {$tag} ({$successionPlan->status_nominasi})";
                    } elseif (! str_contains($keterangan, $tag)) {
                        $keterangan = Str::limit("[{$tag}] {$keterangan}", 255, '');
                    }
                }

                $file = null;
                if ($request->hasFile('file_sk')) {
                    $file = PegawaiStorageService::store(
                        $request->file('file_sk'),
                        $request->pegawai_id,
                        'mutasi',
                        'sk_mutasi'
                    );
                }

                // 1. Simpan Log Riwayat Mutasi
                $mutasi = MutasiPegawai::create([
                    'pegawai_id'       => $request->pegawai_id,
                    'unit_lama_id'     => $unitLamaId,
                    'unit_baru_id'     => $request->unit_baru_id,
                    'jabatan_lama_id'  => $jabatanLamaId,
                    'jabatan_baru_id'  => $request->jabatan_baru_id,
                    'tmt'              => $request->tmt,
                    'nomor_sk'         => $request->nomor_sk,
                    'file_sk'          => $file,
                    'keterangan'       => $keterangan !== '' ? $keterangan : null,
                ]);

                // 2. Sinkronkan ke RiwayatJabatan & master tabel Pegawai
                \App\Models\RiwayatJabatan::where('pegawai_id', $pegawai->id)
                    ->whereIn('status', ['aktif', 'Aktif'])
                    ->update(['status' => 'nonaktif']);

                \App\Models\RiwayatJabatan::create([
                    'pegawai_id'    => $pegawai->id,
                    'jabatan_id'    => $request->jabatan_baru_id,
                    'unit_kerja_id' => $request->unit_baru_id,
                    'tmt_jabatan'   => $request->tmt ?? now()->toDateString(),
                    'nomor_sk'      => $request->nomor_sk,
                    'file_sk'       => $file,
                    'status'        => 'Aktif',
                    'keterangan'    => $keterangan !== '' ? $keterangan : 'Sinkronisasi otomatis dari Mutasi Pegawai',
                ]);

                $pegawai->update([
                    'unit_kerja_id' => $request->unit_baru_id,
                    'jabatan_id'    => $request->jabatan_baru_id,
                ]);

                if ($successionPlan) {
                    $jejakEksekusi = '[Dieksekusi Mutasi/Pelantikan #' . $mutasi->id . ' pd ' . now()->format('d/m/Y H:i')
                        . ($request->nomor_sk ? ', SK: ' . $request->nomor_sk : '') . ']';
                    $successionPlan->update([
                        'catatan_komite' => trim(($successionPlan->catatan_komite ? $successionPlan->catatan_komite . "\n" : '') . $jejakEksekusi),
                    ]);
                }

                app(\App\Services\PegawaiService::class)->syncPegawaiFromHistories($pegawai->fresh());

                Cache::forget('dashboard_abk_summary_v2');
                Cache::forget('dashboard_statistics');
                Cache::forget('dashboard_grafik_unit');
                Cache::forget('total_succession_plans');
                Cache::forget('talent_summary_' . date('Y'));

                if ($request->hasFile('file_sk')) {
                    app(\App\Services\GoogleDriveGasService::class)->uploadDokumen($pegawai, $request->file('file_sk'), 'SK_MUTASI', '02_RIWAYAT_SK', 'Riwayat Mutasi Pegawai');
                }

                return [
                    'mutasi'          => $mutasi->load(['jabatanBaru', 'unitBaru']),
                    'pegawai'         => $pegawai,
                    'succession_plan' => $successionPlan,
                    'unit_lama_id'    => $unitLamaId,
                    'jabatan_lama_id' => $jabatanLamaId,
                ];
            });

            $mutasi = $result['mutasi'];
            $pegawai = $result['pegawai'];
            $sumberLog = $result['succession_plan'] ? " dari Rencana Suksesi #{$result['succession_plan']->id}" : '';

            ActivityLoggerService::logCreate(
                'MutasiPegawai',
                $mutasi->id,
                "Proses mutasi/pelantikan pegawai {$pegawai->nama} ke {$mutasi->jabatanBaru?->nama_jabatan} ({$mutasi->unitBaru?->nama_unit}){$sumberLog}",
                [
                    'pegawai_id'         => $pegawai->id,
                    'jabatan_lama_id'    => $result['jabatan_lama_id'],
                    'jabatan_baru_id'    => $mutasi->jabatan_baru_id,
                    'unit_lama_id'       => $result['unit_lama_id'],
                    'unit_baru_id'       => $mutasi->unit_baru_id,
                    'tmt'                => $mutasi->tmt,
                    'nomor_sk'           => $mutasi->nomor_sk,
                    'succession_plan_id' => $result['succession_plan']?->id,
                ]
            );

            return redirect()
                ->route('mutasi-pegawai.index')
                ->with('success', 'Mutasi/pelantikan pegawai berhasil disimpan dan data kepegawaian disinkronkan.');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal memproses mutasi: ' . $e->getMessage());
        }
    }

    public function show(string $id)
    {
        return redirect()->route('mutasi-pegawai.index');
    }

    public function edit(string $id)
    {
        $mutasi = MutasiPegawai::findOrFail($id);
        $this->authorizeOwnerOrAdmin($mutasi);

        $pegawai = \App\Support\DukOrdering::sort(
            Pegawai::with(\App\Support\DukOrdering::LIGHT_RELATIONS)->get(),
            true
        );
        $unitKerja = UnitKerja::orderBy('urutan')->orderBy('nama_unit')->get();
        $jabatan = Jabatan::with('unitKerja')->orderByRaw("CASE 
            WHEN kelompok_jabatan = 'Pimpinan Fakultas' THEN 1
            WHEN kelompok_jabatan = 'Badan Pertimbangan (Senat)' THEN 2
            WHEN kelompok_jabatan = 'Penjaminan Mutu (SPMF)' THEN 3
            WHEN kelompok_jabatan = 'Pimpinan Jurusan' THEN 4
            WHEN kelompok_jabatan = 'Koordinator Program Studi' THEN 5
            WHEN kelompok_jabatan = 'Kelompok Jabatan Fungsional Dosen (KJFD)' THEN 6
            WHEN kelompok_jabatan = 'Unit-Unit Fungsional' THEN 7
            WHEN kelompok_jabatan = 'Laboratorium Keperawatan' THEN 8
            WHEN kelompok_jabatan = 'Tenaga Kependidikan & Tata Usaha' THEN 9
            WHEN kelompok_jabatan = 'Jabatan Fungsional Dosen' THEN 10
            WHEN kelompok_jabatan = 'Fungsional Tertentu & Pelaksana' THEN 11
            WHEN kelompok_jabatan = 'Pelaksana & Administrasi' THEN 12
            ELSE 13 END, kelas_jabatan DESC, nama_jabatan ASC")->get();

        return view('mutasi-pegawai.edit', compact('mutasi', 'pegawai', 'unitKerja', 'jabatan'));
    }

    public function update(UpdateMutasiRequest $request, string $id)
    {
        try {
            $logPayload = DB::transaction(function () use ($request, $id) {
                $mutasi = MutasiPegawai::findOrFail($id);
                $this->authorizeOwnerOrAdmin($mutasi);

                $oldData = [
                    'jabatan_baru_id' => $mutasi->jabatan_baru_id,
                    'unit_baru_id'    => $mutasi->unit_baru_id,
                    'tmt'             => $mutasi->tmt,
                    'nomor_sk'        => $mutasi->nomor_sk,
                ];

                $file = $mutasi->file_sk;

                if ($request->hasFile('file_sk')) {
                    if ($mutasi->file_sk) {
                        PegawaiStorageService::delete($mutasi->file_sk);
                    }
                    $file = PegawaiStorageService::store(
                        $request->file('file_sk'),
                        $request->pegawai_id,
                        'mutasi',
                        'sk_mutasi'
                    );
                }

                // Pertahankan data nullable existing jika input kosong
                $mutasi->update([
                    'pegawai_id'       => $request->pegawai_id,
                    'unit_lama_id'     => $request->unit_lama_id,
                    'unit_baru_id'     => $request->unit_baru_id,
                    'jabatan_lama_id'  => $request->jabatan_lama_id,
                    'jabatan_baru_id'  => $request->jabatan_baru_id,
                    'tmt'              => $request->tmt,
                    'nomor_sk'         => $request->filled('nomor_sk') ? $request->nomor_sk : $mutasi->nomor_sk,
                    'file_sk'          => $file,
                    'keterangan'       => $request->filled('keterangan') ? $request->keterangan : $mutasi->keterangan,
                ]);

                // Update kembali RiwayatJabatan & master tabel Pegawai dengan data terbaru
                $pegawai = Pegawai::findOrFail($request->pegawai_id);

                \App\Models\RiwayatJabatan::where('pegawai_id', $pegawai->id)
                    ->whereIn('status', ['aktif', 'Aktif'])
                    ->update(['status' => 'nonaktif']);

                \App\Models\RiwayatJabatan::updateOrCreate(
                    [
                        'pegawai_id'  => $pegawai->id,
                        'jabatan_id'  => $request->jabatan_baru_id,
                        'tmt_jabatan' => $request->tmt ?? $mutasi->tmt,
                    ],
                    [
                        'unit_kerja_id' => $request->unit_baru_id,
                        'nomor_sk'      => $request->filled('nomor_sk') ? $request->nomor_sk : $mutasi->nomor_sk,
                        'file_sk'       => $file,
                        'status'        => 'Aktif',
                        'keterangan'    => $request->filled('keterangan') ? $request->keterangan : ($mutasi->keterangan ?: 'Sinkronisasi otomatis dari Mutasi Pegawai'),
                    ]
                );

                $pegawai->update([
                    'unit_kerja_id' => $request->unit_baru_id,
                    'jabatan_id'    => $request->jabatan_baru_id,
                ]);

                app(\App\Services\PegawaiService::class)->syncPegawaiFromHistories($pegawai->fresh());

                Cache::forget('dashboard_abk_summary_v2');
                Cache::forget('dashboard_statistics');
                Cache::forget('dashboard_grafik_unit');
                Cache::forget('total_succession_plans');
                Cache::forget('talent_summary_' . date('Y'));

                if ($request->hasFile('file_sk')) {
                    app(\App\Services\GoogleDriveGasService::class)->uploadDokumen($pegawai, $request->file('file_sk'), 'SK_MUTASI', '02_RIWAYAT_SK', 'Update Riwayat Mutasi Pegawai');
                }

                return [
                    'mutasi_id' => $mutasi->id,
                    'pegawai'   => $pegawai,
                    'old'       => $oldData,
                    'new'       => [
                        'jabatan_baru_id' => $mutasi->jabatan_baru_id,
                        'unit_baru_id'    => $mutasi->unit_baru_id,
                        'tmt'             => $mutasi->tmt,
                        'nomor_sk'        => $mutasi->nomor_sk,
                    ],
                ];
            });

            ActivityLoggerService::logUpdate(
                'MutasiPegawai',
                $logPayload['mutasi_id'],
                "Memperbarui data mutasi/pelantikan pegawai {$logPayload['pegawai']->nama}",
                $logPayload['old'],
                $logPayload['new']
            );

            return redirect()
                ->route('mutasi-pegawai.index')
                ->with('success', 'Data mutasi dan posisi pegawai berhasil diupdate.');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Gagal mengubah data mutasi: ' . $e->getMessage());
        }
    }

    public function destroy(string $id)
    {
        try {
            $logPayload = DB::transaction(function () use ($id) {
                $mutasi = MutasiPegawai::findOrFail($id);
                $this->authorizeOwnerOrAdmin($mutasi);

                // Kembalikan posisi unit kerja dan jabatan pegawai ke "Unit Lama" & "Jabatan Lama" sebelum dihapus
                $pegawai = Pegawai::findOrFail($mutasi->pegawai_id);
                $mutasiId = $mutasi->id;
                $pegawaiNama = $pegawai->nama;

                // Hapus riwayat jabatan yang dibuat dari mutasi ini (jika ada) & aktifkan kembali jabatan sebelumnya
                \App\Models\RiwayatJabatan::where('pegawai_id', $pegawai->id)
                    ->where('jabatan_id', $mutasi->jabatan_baru_id)
                    ->where('unit_kerja_id', $mutasi->unit_baru_id)
                    ->when($mutasi->tmt, fn($q) => $q->whereDate('tmt_jabatan', $mutasi->tmt))
                    ->delete();

                $prevRiwayat = \App\Models\RiwayatJabatan::where('pegawai_id', $pegawai->id)
                    ->where('jabatan_id', $mutasi->jabatan_lama_id)
                    ->orderByDesc('tmt_jabatan')
                    ->first();

                if ($prevRiwayat) {
                    $prevRiwayat->update(['status' => 'Aktif']);
                }

                $pegawai->update([
                    'unit_kerja_id' => $mutasi->unit_lama_id,
                    'jabatan_id'    => $mutasi->jabatan_lama_id,
                ]);

                app(\App\Services\PegawaiService::class)->syncPegawaiFromHistories($pegawai->fresh());

                Cache::forget('dashboard_abk_summary_v2');
                Cache::forget('dashboard_statistics');
                Cache::forget('dashboard_grafik_unit');
                Cache::forget('total_succession_plans');
                Cache::forget('talent_summary_' . date('Y'));

                if ($mutasi->file_sk) {
                    PegawaiStorageService::delete($mutasi->file_sk);
                }

                $mutasi->delete();

                return ['mutasi_id' => $mutasiId, 'pegawai_nama' => $pegawaiNama];
            });

            ActivityLoggerService::logDelete(
                'MutasiPegawai',
                $logPayload['mutasi_id'],
                "Menghapus data mutasi/pelantikan #{$logPayload['mutasi_id']} ({$logPayload['pegawai_nama']}) dan mengembalikan posisi ke unit asal"
            );

            return redirect()
                ->route('mutasi-pegawai.index')
                ->with('success', 'Data mutasi dihapus, posisi pegawai dikembalikan ke unit asal.');

        } catch (\Exception $e) {
            return redirect()
                ->route('mutasi-pegawai.index')
                ->with('error', 'Gagal menghapus data mutasi: ' . $e->getMessage());
        }
    }

    public function getPegawai($id)
    {
        $pegawai = Pegawai::with([
            'unitKerja',
            'jabatan'
        ])->findOrFail($id);

        return response()->json([
            'unit_id'    => $pegawai->unit_kerja_id,
            'unit'       => $pegawai->unitKerja->nama_unit ?? '',
            'jabatan_id' => $pegawai->jabatan_id,
            'jabatan'    => $pegawai->jabatan->nama_jabatan ?? ''
        ]);
    }
}