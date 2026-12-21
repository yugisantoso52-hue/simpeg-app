<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\Golongan;
use App\Helpers\TanggalHelper;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class KpService
{
    /**
     * Tentukan tanggal jatuh tempo Kenaikan Pangkat berikutnya secara tunggal (Single Source of Truth).
     * Mengabaikan kolom kp_berikutnya DB yang basi apabila tmt_pangkat_terakhir tersedia.
     */
    public function resolveTanggalKpBerikutnya(Pegawai $pegawai): ?Carbon
    {
        if (!$pegawai->isPns()) {
            return null;
        }

        if ($pegawai->tmt_pangkat_terakhir) {
            return Carbon::parse($pegawai->tmt_pangkat_terakhir, 'Asia/Jakarta')->addYears(4)->startOfDay();
        }

        if ($pegawai->kp_berikutnya) {
            return Carbon::parse($pegawai->kp_berikutnya, 'Asia/Jakarta')->startOfDay();
        }

        if ($pegawai->tanggal_masuk) {
            return Carbon::parse($pegawai->tanggal_masuk, 'Asia/Jakarta')->addYears(4)->startOfDay();
        }

        return null;
    }

    /**
     * Cek apakah pegawai sudah layak naik pangkat (>= 4 tahun atau jatuh tempo dalam radar 6 bulan ke depan)
     */
    public function cekKelayakanKp(Pegawai $pegawai, int $radarBulan = 6): bool
    {
        $tglKp = $this->resolveTanggalKpBerikutnya($pegawai);
        if (!$tglKp) {
            return false;
        }

        return $tglKp->lte(Carbon::now('Asia/Jakarta')->addMonths($radarBulan)->endOfDay());
    }

    /**
     * Eksekusi Kenaikan Pangkat dan otomatis perbarui golongan pegawai serta riwayat pangkatnya
     */
    public function prosesKp(Pegawai $pegawai, array $data): bool
    {
        return DB::transaction(function () use ($pegawai, $data) {
            // 1. Nonaktifkan riwayat pangkat lama jika ada
            if (method_exists($pegawai, 'riwayatPangkat')) {
                $pegawai->riwayatPangkat()->whereIn('status', ['aktif', 'Aktif'])->update(['status' => 'nonaktif']);

                // 2. Buat riwayat pangkat baru lengkap dengan atribut SK
                $pegawai->riwayatPangkat()->create([
                    'golongan_id' => $data['golongan_baru_id'],
                    'tmt'         => $data['tmt_pangkat_baru'],
                    'nomor_sk'    => $data['nomor_sk'] ?? null,
                    'tanggal_sk'  => $data['tanggal_sk'] ?? null,
                    'file_sk'     => $data['file_sk'] ?? null,
                    'keterangan'  => $data['keterangan'] ?? 'Disahkan melalui Kenaikan Pangkat SIKAP',
                    'status'      => 'aktif',
                ]);
            }

            // 3. Update data induk pegawai
            $updateData = [
                'golongan_id'          => $data['golongan_baru_id'],
                'tmt_pangkat_terakhir' => $data['tmt_pangkat_baru'],
                'kp_berikutnya'        => Carbon::parse($data['tmt_pangkat_baru'])->addYears(4)->toDateString(),
            ];
            if (!empty($data['nomor_sk'])) {
                $updateData['nomor_sk_pangkat_terakhir'] = $data['nomor_sk'];
            }
            if (!empty($data['tanggal_sk'])) {
                $updateData['tanggal_sk_pangkat_terakhir'] = $data['tanggal_sk'];
            }
            if (!empty($data['file_sk'])) {
                $updateData['file_sk_pangkat_terakhir'] = $data['file_sk'];
            }

            $pegawai->update($updateData);

            $freshPegawai = $pegawai->fresh();
            if ($freshPegawai) {
                app(PegawaiService::class)->syncPegawaiFromHistories($freshPegawai);
                try {
                    app(TalentScoringService::class)->syncIfEligibleAsn($freshPegawai->fresh());
                } catch (\Throwable $e) {
                    // Ignore talent scoring sync errors
                }
            }

            \Illuminate\Support\Facades\Cache::forget('dashboard_reminder');
            \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_golongan');
            \Illuminate\Support\Facades\Cache::forget('dashboard_workflow_stats');

            return true;
        });
    }

    /**
     * Proses otomatisasi Kenaikan Pangkat untuk Command Scheduler (simpeg:cek-kp)
     */
    public function prosesKenaikanPangkatOtomatis(Pegawai $pegawai): bool
    {
        if (!$pegawai->isPns()) {
            return false;
        }

        return DB::transaction(function () use ($pegawai) {
            $tmtBaru = $pegawai->kp_berikutnya 
                ? (is_string($pegawai->kp_berikutnya) ? $pegawai->kp_berikutnya : $pegawai->kp_berikutnya->format('Y-m-d'))
                : ($pegawai->tmt_pangkat_terakhir ? Carbon::parse($pegawai->tmt_pangkat_terakhir)->addYears(4)->format('Y-m-d') : date('Y-m-d'));

            $golonganSaatIni = $pegawai->golongan;
            if (!$golonganSaatIni) {
                return false;
            }

            // Hierarki resmi urutan kepangkatan ASN BKN
            $hierarkiGolongan = [
                'I/a', 'I/b', 'I/c', 'I/d',
                'II/a', 'II/b', 'II/c', 'II/d',
                'III/a', 'III/b', 'III/c', 'III/d',
                'IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e'
            ];

            $namaGolongan = $golonganSaatIni->nama_golongan;
            $index = array_search($namaGolongan, $hierarkiGolongan);

            $targetGolonganId = null;
            if ($index !== false && isset($hierarkiGolongan[$index + 1])) {
                $nextNamaGolongan = $hierarkiGolongan[$index + 1];
                $nextGolongan = Golongan::pns()->where('nama_golongan', $nextNamaGolongan)->first();
                $targetGolonganId = $nextGolongan?->id;
            }

            if ($targetGolonganId) {
                return $this->prosesKp($pegawai, [
                    'golongan_baru_id' => $targetGolonganId,
                    'tmt_pangkat_baru' => $tmtBaru,
                ]);
            }

            return false;
        });
    }
}