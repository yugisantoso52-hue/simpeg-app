<?php

namespace App\Actions\Pegawai;

use App\Models\Pegawai;
use App\Models\RiwayatStrSip;
use App\Repositories\Contracts\PegawaiRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class UpsertDataDiriPegawaiAction
{
    protected PegawaiRepositoryInterface $pegawaiRepository;

    public function __construct(PegawaiRepositoryInterface $pegawaiRepository)
    {
        $this->pegawaiRepository = $pegawaiRepository;
    }

    /**
     * Membuat atau memperbarui data induk profil pegawai
     */
    public function execute(array $data, ?Pegawai $pegawai = null): Pegawai
    {
        // 1. Sanitasi NIP (pertahankan prefix PHL-/ULP- untuk Non-ASN, digit saja untuk ASN)
        if (array_key_exists('nip', $data) && $data['nip'] !== null && $data['nip'] !== '') {
            $data['nip'] = Pegawai::sanitizeNip((string) $data['nip']);
        }

        // Probe status efektif untuk kalkulasi tanggal karir yang sesuai kategori
        $probe = new Pegawai(array_merge(
            $pegawai ? $pegawai->only(['nip', 'jenis_pegawai', 'status_asn']) : [],
            array_intersect_key($data, array_flip(['nip', 'jenis_pegawai', 'status_asn']))
        ));
        $isAsn = $probe->isAsn();
        $isPns = $probe->isPns();

        // 2. Kalkulasi KGB (ASN saja), KP (PNS saja), dan Satyalancana (PNS saja)
        $tmtKgb     = array_key_exists('tmt_kgb_terakhir', $data) ? $data['tmt_kgb_terakhir'] : $pegawai?->tmt_kgb_terakhir;
        $tmtPangkat = array_key_exists('tmt_pangkat_terakhir', $data) ? $data['tmt_pangkat_terakhir'] : $pegawai?->tmt_pangkat_terakhir;
        $tmtPertama = array_key_exists('tmt_sk_pertama', $data)
            ? $data['tmt_sk_pertama']
            : ($pegawai?->tmt_sk_pertama ?? ($data['tanggal_masuk'] ?? $pegawai?->tanggal_masuk));

        $data['kgb_berikutnya'] = $isAsn ? $this->generateKGB($tmtKgb) : null;
        $data['kp_berikutnya']  = $isPns ? $this->generateKP($tmtPangkat) : null;

        if ($isPns) {
            $satyalancana = $this->generateSatyalancana($tmtPertama);
            $data['satyalancana_terakhir']   = $satyalancana['terakhir'] ?? $pegawai?->satyalancana_terakhir;
            $data['satyalancana_berikutnya'] = $satyalancana['berikutnya'] ?? $pegawai?->satyalancana_berikutnya;
        } else {
            $data['satyalancana_terakhir']   = null;
            $data['satyalancana_berikutnya'] = null;
        }

        // Hitung ulang tanggal_pensiun untuk ASN bila tanggal_lahir & BUP tersedia
        if ($isAsn) {
            $tglLahir = array_key_exists('tanggal_lahir', $data) ? $data['tanggal_lahir'] : $pegawai?->tanggal_lahir;
            $bup      = array_key_exists('batas_usia_pensiun', $data) ? $data['batas_usia_pensiun'] : $pegawai?->batas_usia_pensiun;

            $oldTglPensiun = $pegawai?->tanggal_pensiun ? Carbon::parse($pegawai->tanggal_pensiun)->format('Y-m-d') : null;
            $submittedTglPensiun = array_key_exists('tanggal_pensiun', $data) && !empty($data['tanggal_pensiun'])
                ? Carbon::parse($data['tanggal_pensiun'])->format('Y-m-d')
                : null;

            $oldTglLahir = $pegawai?->tanggal_lahir ? Carbon::parse($pegawai->tanggal_lahir)->format('Y-m-d') : null;
            $newTglLahir = !empty($tglLahir) ? Carbon::parse($tglLahir)->format('Y-m-d') : null;
            $oldBup = $pegawai?->batas_usia_pensiun !== null ? (int) $pegawai->batas_usia_pensiun : null;
            $newBup = !empty($bup) ? (int) $bup : null;

            $bupOrDobChanged = $pegawai !== null && ($oldTglLahir !== $newTglLahir || $oldBup !== $newBup);
            $isManualOverride = $submittedTglPensiun !== null && $submittedTglPensiun !== $oldTglPensiun;

            if ((empty($submittedTglPensiun) || ($bupOrDobChanged && !$isManualOverride)) && !empty($newTglLahir) && !empty($newBup)) {
                $data['tanggal_pensiun'] = Carbon::parse($newTglLahir)->addYears($newBup)->format('Y-m-d');
            }
        } else {
            $data['tanggal_pensiun'] = null;
        }

        // 3. Default values & sinkronisasi MKG (otomatis dari TMT atau override manual)
        $data['jumlah_anak']    = $data['jumlah_anak'] ?? ($pegawai?->jumlah_anak ?? 0);
        $data['status_pegawai'] = $data['status_pegawai'] ?? ($pegawai?->status_pegawai ?? 'Aktif');

        $mkgMode = $data['mkg_mode'] ?? null;
        if (!$isAsn) {
            $data['mkg_tahun'] = 0;
            $data['mkg_bulan'] = 0;
        } else {
            $shouldAutoCalcMkg = ($mkgMode === 'auto')
                || ($pegawai === null
                    && $mkgMode !== 'manual'
                    && !array_key_exists('mkg_tahun', $data)
                    && !array_key_exists('mkg_bulan', $data));

            if ($shouldAutoCalcMkg) {
                $mkgDateBag = [
                    'tmt_sk_pertama' => array_key_exists('tmt_sk_pertama', $data)
                        ? $data['tmt_sk_pertama']
                        : $pegawai?->tmt_sk_pertama,
                    'tanggal_masuk' => array_key_exists('tanggal_masuk', $data)
                        ? $data['tanggal_masuk']
                        : $pegawai?->tanggal_masuk,
                    'tmt_kgb_terakhir' => array_key_exists('tmt_kgb_terakhir', $data)
                        ? $data['tmt_kgb_terakhir']
                        : $pegawai?->tmt_kgb_terakhir,
                    'tmt_pangkat_terakhir' => array_key_exists('tmt_pangkat_terakhir', $data)
                        ? $data['tmt_pangkat_terakhir']
                        : $pegawai?->tmt_pangkat_terakhir,
                ];

                $mkgCalc = \App\Support\MkgCalculator::calculate($mkgDateBag, true, $isPns);
                $data['mkg_tahun'] = $mkgCalc['tahun'];
                $data['mkg_bulan'] = $mkgCalc['bulan'];
            } else {
                $data['mkg_tahun'] = max(0, min(\App\Support\MkgCalculator::MAX_TAHUN, (int) ($data['mkg_tahun'] ?? ($pegawai?->mkg_tahun ?? 0))));
                $data['mkg_bulan'] = max(0, min(11, (int) ($data['mkg_bulan'] ?? ($pegawai?->mkg_bulan ?? 0))));
            }
        }
        unset($data['mkg_mode']);

        if (array_key_exists('angka_kredit', $data) && $data['angka_kredit'] === null) {
            $data['angka_kredit'] = 0;
        }

        $filteredData = $this->filterPegawaiColumns($data);

        // 4. Update atau Create
        if ($pegawai) {
            $pegawaiUpdated = $this->pegawaiRepository->update($pegawai->id, $filteredData);

            // Audit log perubahan data
            $changes = $pegawaiUpdated->getChanges();
            if (!empty($changes)) {
                $user = auth()->user();
                $modifier = $user ? "User ID {$user->id} ({$user->name})" : "System/Console";
                Log::info(sprintf(
                    "Audit Pegawai: Pegawai ID %s (%s) diubah oleh %s.",
                    $pegawaiUpdated->id,
                    $pegawaiUpdated->nama,
                    $modifier
                ), ['changes' => $changes]);
            }
        } else {
            $pegawaiUpdated = $this->pegawaiRepository->create($filteredData);
        }

        // 5. Sinkronisasi Data STR & SIP ke Riwayat Terkait jika diisi
        $this->syncStrSip($pegawaiUpdated);

        return $pegawaiUpdated;
    }

    /**
     * Sinkronisasikan nomor STR dan SIP ke tabel riwayat_str_sip
     */
    protected function syncStrSip(Pegawai $pegawai): void
    {
        if (!empty($pegawai->nomor_str)) {
            $existingStr = RiwayatStrSip::where('pegawai_id', $pegawai->id)->where('jenis_dokumen', 'STR')->first();
            $tglTerbitStr = $existingStr?->tanggal_terbit 
                ?: (!empty($pegawai->tanggal_kadaluarsa_str) ? Carbon::parse($pegawai->tanggal_kadaluarsa_str)->subYears(5)->format('Y-m-d') : now()->format('Y-m-d'));

            RiwayatStrSip::updateOrCreate(
                ['pegawai_id' => $pegawai->id, 'jenis_dokumen' => 'STR'],
                [
                    'nomor_registrasi'  => $pegawai->nomor_str,
                    'nama_dokumen'      => $existingStr?->nama_dokumen ?: 'Surat Tanda Registrasi (STR)',
                    'instansi_penerbit' => $existingStr?->instansi_penerbit ?: 'KTKI / Kemenkes RI',
                    'tanggal_terbit'    => $tglTerbitStr,
                    'tanggal_berakhir'  => $pegawai->tanggal_kadaluarsa_str,
                    'is_seumur_hidup'   => empty($pegawai->tanggal_kadaluarsa_str) ? (bool) ($existingStr?->is_seumur_hidup ?? false) : false,
                    'status'            => 'aktif',
                    'file_dokumen'      => $pegawai->file_str ?: $existingStr?->file_dokumen,
                    'keterangan'        => 'Tersinkronisasi otomatis dari profil pegawai',
                ]
            );
        }

        if (!empty($pegawai->nomor_sip)) {
            $existingSip = RiwayatStrSip::where('pegawai_id', $pegawai->id)->where('jenis_dokumen', 'SIP')->first();
            $tglTerbitSip = $existingSip?->tanggal_terbit 
                ?: (!empty($pegawai->tanggal_kadaluarsa_sip) ? Carbon::parse($pegawai->tanggal_kadaluarsa_sip)->subYears(5)->format('Y-m-d') : now()->format('Y-m-d'));

            RiwayatStrSip::updateOrCreate(
                ['pegawai_id' => $pegawai->id, 'jenis_dokumen' => 'SIP'],
                [
                    'nomor_registrasi'  => $pegawai->nomor_sip,
                    'nama_dokumen'      => $existingSip?->nama_dokumen ?: 'Surat Izin Praktik (SIP)',
                    'instansi_penerbit' => $existingSip?->instansi_penerbit ?: 'DPMPTSP / Dinas Kesehatan',
                    'tanggal_terbit'    => $tglTerbitSip,
                    'tanggal_berakhir'  => $pegawai->tanggal_kadaluarsa_sip,
                    'is_seumur_hidup'   => empty($pegawai->tanggal_kadaluarsa_sip) ? (bool) ($existingSip?->is_seumur_hidup ?? false) : false,
                    'status'            => 'aktif',
                    'file_dokumen'      => $pegawai->file_sip ?: $existingSip?->file_dokumen,
                    'keterangan'        => 'Tersinkronisasi otomatis dari profil pegawai',
                ]
            );
        }
    }

    /**
     * Generate Kenaikan Gaji Berkala (KGB) - Berkelanjutan 2 Tahun
     */
    public function generateKGB($tmt): ?string
    {
        return !blank($tmt) ? Carbon::parse($tmt)->addYears(2)->format('Y-m-d') : null;
    }

    /**
     * Generate Kenaikan Pangkat (KP) - Berkelanjutan 4 Tahun
     */
    public function generateKP($tmt): ?string
    {
        return !blank($tmt) ? Carbon::parse($tmt)->addYears(4)->format('Y-m-d') : null;
    }

    /**
     * Hitung Prediksi Satyalancana Berdasarkan TMT SK Pertama
     */
    public function generateSatyalancana($tmtPertama): array
    {
        if (blank($tmtPertama)) {
            return [
                'terakhir' => null,
                'berikutnya' => null
            ];
        }

        $start = Carbon::parse($tmtPertama);
        $masaKerja = $start->diffInYears(now());

        if ($masaKerja < 10) {
            return [
                'terakhir' => '-',
                'berikutnya' => $start->copy()->addYears(10)->format('Y-m-d')
            ];
        }

        if ($masaKerja < 20) {
            return [
                'terakhir' => 'Perunggu',
                'berikutnya' => $start->copy()->addYears(20)->format('Y-m-d')
            ];
        }

        if ($masaKerja < 30) {
            return [
                'terakhir' => 'Perak',
                'berikutnya' => $start->copy()->addYears(30)->format('Y-m-d')
            ];
        }

        return [
            'terakhir' => 'Emas',
            'berikutnya' => null
        ];
    }

    /**
     * Filter payload ke kolom yang benar-benar ada di tabel database
     */
    public function filterPegawaiColumns(array $data): array
    {
        $columns = $this->getPegawaiColumns();

        if (!empty($columns)) {
            return array_filter($data, function ($key) use ($columns) {
                return in_array($key, $columns, true);
            }, ARRAY_FILTER_USE_KEY);
        }

        return $data;
    }

    protected function getPegawaiColumns(): array
    {
        static $pegawaiColumns = null;
        if ($pegawaiColumns === null) {
            try {
                $pegawaiColumns = Schema::getColumnListing('pegawai');
            } catch (\Throwable $e) {
                $pegawaiColumns = [];
            }
        }
        return $pegawaiColumns;
    }
}
