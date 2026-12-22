<?php

namespace App\Http\Requests\Pegawai\Concerns;

use App\Models\Golongan;
use App\Models\KelompokPenugasan;
use App\Models\Pegawai;
use App\Models\User;

trait NormalizesPegawaiProfilInput
{
    /**
     * Normalisasi input profil 2-sumbu, sanitasi NIP, kompatibilitas nilai status_asn lama,
     * serta pembersihan field tersembunyi agar tidak memicu validation error tersembunyi.
     */
    protected function normalizePegawaiProfilInput(?Pegawai $existingPegawai = null, bool $canManageKepegawaian = true): void
    {
        $merge = [];

        // 1. Sinkronkan nama & nama_lengkap
        if ($this->filled('nama_lengkap') && !$this->filled('nama')) {
            $merge['nama'] = $this->input('nama_lengkap');
        } elseif ($this->filled('nama') && !$this->filled('nama_lengkap')) {
            $merge['nama_lengkap'] = $this->input('nama');
        }

        // 2. Normalisasi jenis_kelamin
        if ($this->filled('jenis_kelamin')) {
            $jk = strtoupper(trim((string) $this->input('jenis_kelamin')));
            if (in_array($jk, ['L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA'], true)) {
                $merge['jenis_kelamin'] = 'L';
            } elseif (in_array($jk, ['P', 'PEREMPUAN', 'WANITA'], true)) {
                $merge['jenis_kelamin'] = 'P';
            }
        }

        // 3. Sanitasi NIP (pertahankan prefix PHL-/ULP- untuk Non-ASN, digit saja untuk ASN)
        if ($this->filled('nip')) {
            $merge['nip'] = Pegawai::sanitizeNip((string) $this->input('nip'));
        }

        // 4. Normalisasi flag kategori lama -> kategori_kepegawaian
        if ($this->filled('kategori') && !$this->filled('kategori_kepegawaian')) {
            $katMap = [
                'dosen'   => 'Dosen',
                'tendik'  => 'Tendik',
                'phl'     => 'PHL',
                'non_asn' => 'PHL',
                'ulp'     => 'PHL',
            ];
            $katVal = strtolower(trim((string) $this->input('kategori')));
            $merge['kategori_kepegawaian'] = $katMap[$katVal] ?? ucfirst($katVal);
        }

        // Deteksi nilai status_asn / jenis_pegawai tidak dikenal (untuk pengujian security/enum invalid)
        $rawStatusUpper = strtoupper(trim((string) $this->input('status_asn', '')));
        $knownStatusAliases = ['', 'ASN', 'PNS', 'PPPK', 'NON ASN', 'NON-ASN', 'NONASN'];
        $hasUnknownInvalidStatus = $this->filled('status_asn') && !in_array($rawStatusUpper, $knownStatusAliases, true);

        $rawJenisUpper = strtoupper(trim((string) $this->input('jenis_pegawai', '')));
        $knownJenisAliases = ['', 'DOSEN', 'PNS', 'PPPK', 'PHL', 'ULP', 'TENDIK'];
        $hasUnknownInvalidJenis = $this->filled('jenis_pegawai') && !in_array($rawJenisUpper, $knownJenisAliases, true);

        // 5. Sinkronisasi selector 2-sumbu (profil_kategori + sub_status) bila dikirim dari form UI
        if ($this->filled('profil_kategori') && !$hasUnknownInvalidStatus && !$hasUnknownInvalidJenis) {
            $profilKat = strtolower(trim((string) $this->input('profil_kategori')));
            $subStatus = strtoupper(trim((string) $this->input('sub_status', '')));

            if ($profilKat === 'dosen') {
                $merge['jenis_pegawai'] = 'Dosen';
                $merge['status_asn']    = $subStatus === 'PPPK' ? 'PPPK' : 'PNS';
            } elseif ($profilKat === 'tendik') {
                $resolvedSub            = $subStatus === 'PPPK' ? 'PPPK' : 'PNS';
                $merge['jenis_pegawai'] = $resolvedSub;
                $merge['status_asn']    = $resolvedSub;
            } elseif (in_array($profilKat, ['non_asn', 'phl'], true)) {
                $merge['jenis_pegawai'] = $subStatus === 'ULP' ? 'ULP' : 'PHL';
                $merge['status_asn']    = 'Non-ASN';
            }
        }

        // 6. Normalisasi backward-compatible status_asn ('ASN' -> PNS/PPPK, 'Non ASN' -> 'Non-ASN')
        $effectiveJenis = $merge['jenis_pegawai'] ?? ($this->exists('jenis_pegawai') ? $this->input('jenis_pegawai') : $existingPegawai?->jenis_pegawai);
        $effectiveNip   = $merge['nip'] ?? ($this->exists('nip') ? $this->input('nip') : $existingPegawai?->nip);

        if (!$hasUnknownInvalidStatus && !$hasUnknownInvalidJenis) {
            if (!isset($merge['status_asn']) && ($this->filled('status_asn') || $this->filled('jenis_pegawai'))) {
                $normalized = Pegawai::normalizeStatusAsn(
                    $this->exists('status_asn') ? $this->input('status_asn') : null,
                    $effectiveJenis,
                    $effectiveNip
                );
                if ($normalized !== null) {
                    $merge['status_asn'] = $normalized;
                }
            }

            // Jika NIP digit ke-13..14 = '21' dan jenis_pegawai bukan PHL/ULP -> pastikan status_asn = 'PPPK'
            $nipClean = preg_replace('/[^0-9]/', '', (string) $effectiveNip);
            $effectiveStatus = $merge['status_asn'] ?? ($this->exists('status_asn') ? $this->input('status_asn') : $existingPegawai?->status_asn);
            if ($effectiveStatus === 'PNS' && strlen($nipClean) === 18 && substr($nipClean, 12, 2) === '21' && !in_array(strtoupper((string) $effectiveJenis), ['PHL', 'ULP'], true)) {
                $merge['status_asn'] = 'PPPK';
            }
        }

        if (!empty($merge)) {
            $this->merge($merge);
            $merge = [];
        }

        if ($hasUnknownInvalidStatus || $hasUnknownInvalidJenis) {
            return;
        }

        // 7. Evaluasi profil target untuk netralisasi field tersembunyi / tidak relevan
        // Untuk mode Self-Service (!$canManageKepegawaian), profil kategori & status ASN selalu
        // terkunci mengikuti data $existingPegawai agar input ilegal (mis. forged status_asn/jenis_pegawai)
        // tidak dapat merusak atau menghapus field sah milik pegawai tersebut.
        $isSelfServiceExisting = !$canManageKepegawaian && $existingPegawai !== null;

        $explicitJenisUpper = $isSelfServiceExisting ? '' : strtoupper(trim((string) $this->input('jenis_pegawai', '')));
        $explicitProfilKat  = $isSelfServiceExisting ? '' : strtolower(trim((string) $this->input('profil_kategori', '')));
        $isExplicitNonDosenJenis = !$isSelfServiceExisting && (
            $explicitProfilKat === 'tendik'
            || in_array($explicitProfilKat, ['non_asn', 'phl'], true)
            || in_array($explicitJenisUpper, ['PNS', 'PPPK', 'TENDIK', 'PHL', 'ULP'], true)
        );

        $probe = $isSelfServiceExisting
            ? $existingPegawai
            : new Pegawai([
                'nip'           => $this->input('nip') ?? $existingPegawai?->nip,
                'jenis_pegawai' => $this->input('jenis_pegawai') ?? $existingPegawai?->jenis_pegawai,
                'status_asn'    => $this->input('status_asn') ?? $existingPegawai?->status_asn,
                'jabatan_id'    => $this->input('jabatan_id') ?? $existingPegawai?->jabatan_id,
                'nidn_nuptk'    => $isExplicitNonDosenJenis
                    ? $this->input('nidn_nuptk')
                    : ($this->exists('nidn_nuptk') ? $this->input('nidn_nuptk') : $existingPegawai?->nidn_nuptk),
            ]);

        $targetIsNonAsn = $probe->isNonAsn();
        $targetIsPppk   = $probe->isPppk();
        $targetIsDosen  = match (true) {
            $isSelfServiceExisting          => $existingPegawai->isDosen(),
            $explicitProfilKat === 'dosen'  => true,
            $isExplicitNonDosenJenis        => false,
            $explicitJenisUpper === 'DOSEN' => true,
            default                         => $probe->isDosen(),
        };

        $statusChanged = !$isSelfServiceExisting && $existingPegawai !== null && (
            $targetIsNonAsn !== $existingPegawai->isNonAsn()
            || $targetIsPppk !== $existingPegawai->isPppk()
            || $targetIsDosen !== $existingPegawai->isDosen()
        );

        $isFullFormOrCreate = ($existingPegawai === null)
            || $this->boolean('_profile_form_submitted')
            || $statusChanged;

        $shouldClean = function (string $field) use ($isFullFormOrCreate, $canManageKepegawaian): bool {
            if ($canManageKepegawaian && $isFullFormOrCreate) {
                return true;
            }
            return $this->exists($field);
        };

        $clearScalar = function (array $fields) use (&$merge, $shouldClean): void {
            foreach ($fields as $field) {
                if ($shouldClean($field)) {
                    $merge[$field] = null;
                }
            }
        };

        $clearZero = function (array $fields) use (&$merge, $shouldClean): void {
            foreach ($fields as $field) {
                if ($shouldClean($field)) {
                    $merge[$field] = 0;
                }
            }
        };

        $clearArrayIfPresent = function (string $field) use (&$merge): void {
            if ($this->exists($field)) {
                $merge[$field] = null;
            }
        };

        if ($targetIsNonAsn) {
            // Non-ASN (PHL / ULP)
            $clearScalar([
                'golongan_id',
                'karpeg_karis_karsu',
                'tmt_pangkat_terakhir',
                'nomor_sk_pangkat_terakhir',
                'tanggal_sk_pangkat_terakhir',
                'kp_berikutnya',
                'tmt_kgb_terakhir',
                'kgb_berikutnya',
                'batas_usia_pensiun',
                'tanggal_pensiun',
                'no_sk_pensiun',
                'tmt_pensiun',
                'satyalancana_terakhir',
                'satyalancana_berikutnya',
                'nidn_nuptk',
                'nomor_pak',
                'tanggal_pak',
                'jenis_jabatan',
            ]);
            $clearZero(['mkg_tahun', 'mkg_bulan', 'angka_kredit']);
            $clearArrayIfPresent('riwayat_pangkat');
            $clearArrayIfPresent('piagam_satyalancana');
            $clearArrayIfPresent('riwayat_skp');
            $clearArrayIfPresent('riwayat_publikasi');
            if ($this->exists('riwayat_publikasi_submitted')) {
                $merge['riwayat_publikasi_submitted'] = 0;
            }
            $clearArrayIfPresent('tugas_belajar');
        } elseif ($targetIsPppk) {
            // PPPK (Dosen PPPK & Tendik PPPK)
            $clearScalar([
                'karpeg_karis_karsu',
                'tmt_pangkat_terakhir',
                'nomor_sk_pangkat_terakhir',
                'tanggal_sk_pangkat_terakhir',
                'kp_berikutnya',
                'satyalancana_terakhir',
                'satyalancana_berikutnya',
            ]);
            $clearArrayIfPresent('riwayat_pangkat');
            $clearArrayIfPresent('piagam_satyalancana');

            if (!$targetIsDosen) {
                $clearScalar(['nidn_nuptk']);
                if ($statusChanged && !$this->filled('nomor_pak') && (float) $this->input('angka_kredit', 0) <= 0) {
                    $merge['angka_kredit'] = 0;
                    $merge['nomor_pak'] = null;
                    $merge['tanggal_pak'] = null;
                }
            }

            if ($canManageKepegawaian && $this->filled('golongan_id') && $statusChanged) {
                $selectedGol = Golongan::find($this->input('golongan_id'));
                if ($selectedGol && !$selectedGol->isPppk() && $existingPegawai && (int) $this->input('golongan_id') === (int) $existingPegawai->golongan_id) {
                    $merge['golongan_id'] = null;
                }
            }
        } else {
            // PNS (Dosen PNS & Tendik PNS)
            $clearScalar([
                'jenis_kontrak',
                'tanggal_kontrak_mulai',
                'tanggal_kontrak_selesai',
            ]);

            if (!$targetIsDosen) {
                $clearScalar(['nidn_nuptk']);
                if ($statusChanged && !$this->filled('nomor_pak') && (float) $this->input('angka_kredit', 0) <= 0) {
                    $merge['angka_kredit'] = 0;
                    $merge['nomor_pak'] = null;
                    $merge['tanggal_pak'] = null;
                }
            }

            if ($canManageKepegawaian && $this->filled('golongan_id') && $statusChanged) {
                $selectedGol = Golongan::find($this->input('golongan_id'));
                if ($selectedGol && $selectedGol->isPppk() && $existingPegawai && (int) $this->input('golongan_id') === (int) $existingPegawai->golongan_id) {
                    $merge['golongan_id'] = null;
                }
            }
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    /**
     * Aturan validasi email unik terhadap tabel users agar tidak memicu SQL duplicate entry saat sync akun.
     */
    protected function emailUserUniqueClosure(?Pegawai $existingPegawai = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($existingPegawai) {
            if (empty($value)) {
                return;
            }

            $existingUserId = $existingPegawai?->user?->id;
            $conflict = User::where('email', $value)
                ->when($existingUserId, fn ($q) => $q->where('id', '!=', $existingUserId))
                ->exists();

            if ($conflict) {
                $fail('Alamat email ini sudah digunakan oleh akun pengguna lain.');
            }
        };
    }

    /**
     * Tentukan apakah profil target setelah normalisasi merupakan Dosen.
     */
    protected function resolveTargetIsDosen(?Pegawai $existingPegawai = null): bool
    {
        $explicitProfilKat = strtolower(trim((string) $this->input('profil_kategori', '')));
        if ($explicitProfilKat === 'dosen') {
            return true;
        }
        if (in_array($explicitProfilKat, ['tendik', 'non_asn', 'phl'], true)) {
            return false;
        }

        $explicitJenisUpper = strtoupper(trim((string) $this->input('jenis_pegawai', '')));
        if ($explicitJenisUpper === 'DOSEN') {
            return true;
        }
        if (in_array($explicitJenisUpper, ['PNS', 'PPPK', 'TENDIK', 'PHL', 'ULP'], true)) {
            return false;
        }

        return $existingPegawai ? $existingPegawai->isDosen() : false;
    }

    /**
     * Saring payload penugasan agar item tersembunyi, nonaktif, atau khusus Admin/Dosen tidak disalahgunakan.
     */
    protected function filterValidatedPenugasan(
        array $penugasan,
        bool $targetIsDosen,
        bool $canManageKepegawaian,
        ?Pegawai $existingPegawai = null
    ): array {
        $ids = collect($penugasan)
            ->pluck('kelompok_penugasan_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return [];
        }

        $masterMap = KelompokPenugasan::whereIn('id', $ids)->get()->keyBy('id');
        $existingAssignedIds = $existingPegawai
            ? $existingPegawai->penugasan()->pluck('kelompok_penugasan_id')->map(fn ($id) => (int) $id)->all()
            : [];

        $filtered = [];
        foreach ($penugasan as $key => $row) {
            if (!is_array($row) || empty($row['kelompok_penugasan_id'])) {
                continue;
            }

            $kelId = (int) $row['kelompok_penugasan_id'];
            $kel = $masterMap->get($kelId);
            if (!$kel) {
                continue;
            }

            $alreadyAssigned = in_array($kelId, $existingAssignedIds, true);

            // Mode Self-Service dilarang menambah/mengubah/menghapus kategori SPMF dan Senat
            if (!$canManageKepegawaian && in_array($kel->kategori, KelompokPenugasan::ADMIN_ONLY_KATEGORI, true)) {
                continue;
            }

            // Item nonaktif (misalnya GPM S3 sebelum prodi aktif) hanya boleh dipertahankan jika sudah ada
            if (!$kel->is_active && !$alreadyAssigned) {
                continue;
            }

            // Kategori khusus Dosen tidak boleh ditambahkan baru untuk profil non-Dosen
            if (!$targetIsDosen && in_array($kel->kategori, KelompokPenugasan::DOSEN_ONLY_KATEGORI, true) && !$alreadyAssigned) {
                continue;
            }

            $filtered[$key] = $row;
        }

        return $filtered;
    }
}
