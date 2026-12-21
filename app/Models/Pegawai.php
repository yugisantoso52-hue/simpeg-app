<?php

namespace App\Models;

use App\Traits\RecordsSyncOutbox;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\RiwayatPenghargaan;
use App\Models\RiwayatOrganisasi;
use App\Models\RiwayatPublikasi;

class Pegawai extends Model
{
    use HasFactory, RecordsSyncOutbox;

    protected $table = 'pegawai';

    public const STATUS_AKTIF         = 'Aktif';
    public const STATUS_TUGAS_BELAJAR = 'Tugas Belajar';
    public const STATUS_NON_AKTIF     = 'Non Aktif';
    public const STATUS_PENSIUN       = 'Pensiun';
    public const STATUS_MUTASI        = 'Mutasi';
    public const STATUS_RESIGN        = 'Resign';

    protected $fillable = [
        // Identitas Utama & Kependudukan
        'sync_uuid', 'nip', 'nik', 'karpeg_karis_karsu', 'nidn_nuptk', 'nama', 'gelar_depan', 'gelar_belakang',
        // Pajak & Jaminan Sosial
        'npwp', 'bpjs_kesehatan', 'bpjs_ketenagakerjaan',
        // Data Pribadi
        'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama',
        // Kontak
        'email', 'no_hp', 'alamat',
        // Status Keluarga
        'status_pernikahan', 'nama_pasangan', 'jumlah_anak',
        // Kepegawaian & Hirarki Persetujuan (Approval Flow)
        'jenis_pegawai', 'status_asn', 'pendidikan_terakhir',
        'unit_kerja_id', 'jabatan_id', 'atasan_id', 'pejabat_penilai_id', 'atasan_cuti_id', 'golongan_id',
        // Masa Kerja Golongan (MKG)
        'mkg_tahun', 'mkg_bulan',
        // Tanggal Masuk & TMT
        'tanggal_masuk', 'tmt_sk_pertama', 'tmt_pangkat_terakhir', 'tmt_kgb_terakhir',
        // File SK
        'file_sk_pertama', 'file_sk_pangkat_terakhir', 'file_sk_kgb_terakhir',
        // Nomor & Tanggal SK
        'nomor_sk_pertama', 'tanggal_sk_pertama', 'nomor_sk_pangkat_terakhir', 'tanggal_sk_pangkat_terakhir',
        // Satyalancana & Status
        'satyalancana_terakhir', 'satyalancana_berikutnya', 'status_pegawai', 'foto',
        'kgb_berikutnya', 'kp_berikutnya',
        // Kontak Tambahan & Domisili
        'no_hp_darurat', 'nama_kontak_darurat', 'hubungan_kontak_darurat',
        'alamat_domisili', 'kode_pos', 'kota_domisili', 'provinsi',
        // Kepegawaian Teknis
        'jenis_jabatan', 'angka_kredit', 'batas_usia_pensiun', 'tanggal_pensiun',
        'no_sk_pensiun', 'tmt_pensiun', 'jenis_kontrak',
        'tanggal_kontrak_mulai', 'tanggal_kontrak_selesai',
        // Berkas KARPEG & PAK (Syarat KP)
        'file_karpeg', 'file_pak', 'nomor_pak', 'tanggal_pak',
        // Legalitas Tenaga Kesehatan / Dosen Keperawatan (STR & SIP)
        'nomor_str', 'tanggal_kadaluarsa_str', 'file_str',
        'nomor_sip', 'tanggal_kadaluarsa_sip', 'file_sip',
    ];

    protected $casts = [
        'tanggal_pak'             => 'date',
        'tanggal_lahir'           => 'date',
        'tanggal_masuk'           => 'date',
        'tmt_sk_pertama'          => 'date',
        'tmt_pangkat_terakhir'    => 'date',
        'tmt_kgb_terakhir'        => 'date',
        'tanggal_sk_pertama'      => 'date',
        'tanggal_sk_pangkat_terakhir' => 'date',
        'satyalancana_berikutnya' => 'date',
        'kgb_berikutnya'          => 'date',
        'kp_berikutnya'           => 'date',
        // Kepegawaian Teknis
        'tanggal_pensiun'         => 'date',
        'tmt_pensiun'             => 'date',
        'tanggal_kontrak_mulai'   => 'date',
        'tanggal_kontrak_selesai' => 'date',
        'tanggal_kadaluarsa_str'  => 'date',
        'tanggal_kadaluarsa_sip'  => 'date',
        'angka_kredit'            => 'decimal:2',
        'batas_usia_pensiun'      => 'integer',
        'mkg_tahun'               => 'integer',
        'mkg_bulan'               => 'integer',
        'jumlah_anak'             => 'integer',
    ];

    /**
     * Auto-calculate KGB (+2 Thn), KP (+4 Thn), & Satyalancana (10/20/30 Thn) saat simpan data
     */
    protected static function booted(): void
    {
        static::saving(function (Pegawai $pegawai) {
            $isAsn = $pegawai->isAsn();
            $isPns = $pegawai->isPns();

            // 1. Auto hitung KGB berikutnya (+2 Tahun) — berlaku untuk ASN (PNS & PPPK)
            if ($isAsn) {
                if (empty($pegawai->kgb_berikutnya) && !empty($pegawai->tmt_kgb_terakhir)) {
                    $pegawai->kgb_berikutnya = Carbon::parse($pegawai->tmt_kgb_terakhir)->addYears(2)->toDateString();
                }
            } else {
                $pegawai->kgb_berikutnya = null;
            }

            // 2. Auto hitung KP berikutnya (+4 Tahun) — khusus PNS
            if ($isPns) {
                if (empty($pegawai->kp_berikutnya) && !empty($pegawai->tmt_pangkat_terakhir)) {
                    $pegawai->kp_berikutnya = Carbon::parse($pegawai->tmt_pangkat_terakhir)->addYears(4)->toDateString();
                }
            } else {
                $pegawai->kp_berikutnya = null;
            }

            // 3. Auto hitung Satyalancana berikutnya (10, 20, 30 Tahun) — khusus PNS
            if ($isPns) {
                $tmtMasuk = $pegawai->tanggal_masuk ?? $pegawai->tmt_sk_pertama;
                if (empty($pegawai->satyalancana_berikutnya) && !empty($tmtMasuk)) {
                    $start = Carbon::parse($tmtMasuk);
                    $years = $start->diffInYears(now());

                    if ($years < 10) {
                        $pegawai->satyalancana_berikutnya = $start->copy()->addYears(10)->toDateString();
                    } elseif ($years < 20) {
                        $pegawai->satyalancana_berikutnya = $start->copy()->addYears(20)->toDateString();
                    } elseif ($years < 30) {
                        $pegawai->satyalancana_berikutnya = $start->copy()->addYears(30)->toDateString();
                    }
                }
            } else {
                $pegawai->satyalancana_berikutnya = null;
            }

            // 4. Auto hitung tanggal pensiun dari BUP + tanggal_lahir — khusus ASN
            if ($isAsn) {
                if (empty($pegawai->tanggal_pensiun) && !empty($pegawai->tanggal_lahir) && !empty($pegawai->batas_usia_pensiun)) {
                    $pegawai->tanggal_pensiun = Carbon::parse($pegawai->tanggal_lahir)
                        ->addYears((int) $pegawai->batas_usia_pensiun)
                        ->toDateString();
                }
            } else {
                $pegawai->tanggal_pensiun = null;
            }
        });

        static::saved(function (Pegawai $pegawai) {
            \App\Services\PegawaiCompletenessService::clearCache();
            \Illuminate\Support\Facades\Cache::forget('dashboard_abk_summary_v2');
            \Illuminate\Support\Facades\Cache::forget('dashboard_statistics');
            \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_golongan');
            \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_pendidikan');
            \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_unit');
            \Illuminate\Support\Facades\Cache::forget('dashboard_reminder');
            \Illuminate\Support\Facades\Cache::forget('dashboard_faculty_completeness');
            \Illuminate\Support\Facades\Cache::forget('pegawai_statistics');
        });

        static::created(function (Pegawai $pegawai) {
            try {
                app(\App\Services\TalentScoringService::class)->syncIfEligibleAsn($pegawai, (int) date('Y'));
            } catch (\Throwable $e) {
                // Abaikan jika tabel talent_mappings belum tersedia
            }
        });

        static::updated(function (Pegawai $pegawai) {
            $talentWatchedFields = [
                'nip',
                'pendidikan_terakhir',
                'golongan_id',
                'jabatan_id',
                'unit_kerja_id',
                'jenis_jabatan',
                'mkg_tahun',
                'tmt_sk_pertama',
                'status_pegawai',
                'status_asn',
                'jenis_pegawai',
                'jenis_kontrak',
            ];

            if ($pegawai->wasChanged($talentWatchedFields)) {
                try {
                    app(\App\Services\TalentScoringService::class)->syncIfEligibleAsn($pegawai, (int) date('Y'));
                } catch (\Throwable $e) {
                    // Abaikan jika tabel talent_mappings belum tersedia
                }
            }
        });

        static::deleted(function (Pegawai $pegawai) {
            \App\Services\PegawaiCompletenessService::clearCache();
            \Illuminate\Support\Facades\Cache::forget('dashboard_abk_summary_v2');
            \Illuminate\Support\Facades\Cache::forget('dashboard_statistics');
            \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_golongan');
            \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_pendidikan');
            \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_unit');
            \Illuminate\Support\Facades\Cache::forget('dashboard_reminder');
            \Illuminate\Support\Facades\Cache::forget('dashboard_faculty_completeness');
            \Illuminate\Support\Facades\Cache::forget('pegawai_statistics');
            \Illuminate\Support\Facades\Cache::forget('talent_summary_' . date('Y'));
            \Illuminate\Support\Facades\Cache::forget('total_succession_plans');
        });
    }

    /* --- RELATIONSHIPS --- */

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'atasan_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'atasan_id');
    }

    public function pejabatPenilai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pejabat_penilai_id');
    }

    public function atasanCuti(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'atasan_cuti_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function golongan(): BelongsTo
    {
        return $this->belongsTo(Golongan::class, 'golongan_id');
    }

    public function riwayatPendidikan(): HasMany
    {
        return $this->hasMany(RiwayatPendidikan::class, 'pegawai_id'); 
    }

    public function riwayatDiklat(): HasMany
    {
        return $this->hasMany(RiwayatDiklat::class, 'pegawai_id');
    }

    public function riwayatPangkat(): HasMany
    {
        return $this->hasMany(RiwayatPangkat::class, 'pegawai_id');
    }

    public function riwayatJabatan(): HasMany
    {
        return $this->hasMany(RiwayatJabatan::class, 'pegawai_id');
    }

    /**
     * Penugasan / keanggotaan non-struktural (KJFD, Unit Fungsional, Laboratorium).
     * Satu pegawai boleh memiliki lebih dari satu penugasan.
     */
    public function penugasan(): HasMany
    {
        return $this->hasMany(PegawaiPenugasan::class, 'pegawai_id');
    }

    /**
     * Pengajuan jabatan struktural yang menunggu / sudah diverifikasi.
     */
    public function pengajuanJabatan(): HasMany
    {
        return $this->hasMany(PengajuanJabatan::class, 'pegawai_id');
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiPegawai::class, 'pegawai_id');
    }

    public function riwayatStrSip(): HasMany
    {
        return $this->hasMany(RiwayatStrSip::class, 'pegawai_id');
    }

    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class, 'pegawai_id')->orderBy('tanggal', 'desc')->orderBy('jam_mulai', 'desc');
    }

    public function pengajuanCuti(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'pegawai_id');
    }

    public function kuotaCuti(): HasMany
    {
        return $this->hasMany(KuotaCutiPegawai::class, 'pegawai_id');
    }

    public function tugasBelajar(): HasMany
    {
        return $this->hasMany(TugasBelajar::class, 'pegawai_id');
    }

    public function riwayatSkp(): HasMany
    {
        return $this->hasMany(RiwayatSkp::class, 'pegawai_id')->orderBy('tahun', 'desc');
    }

    public function riwayatPenghargaan(): HasMany
    {
        return $this->hasMany(RiwayatPenghargaan::class, 'pegawai_id')->orderBy('tanggal_terima', 'desc');
    }

    public function pengajuanKarir(): HasMany
    {
        return $this->hasMany(PengajuanKarir::class, 'pegawai_id')->latest();
    }

    public function usulanSatyalancana(): HasMany
    {
        return $this->hasMany(UsulanSatyalancana::class, 'pegawai_id')->latest();
    }

    public function riwayatOrganisasi(): HasMany
    {
        return $this->hasMany(RiwayatOrganisasi::class, 'pegawai_id');
    }

    public function riwayatPublikasi(): HasMany
    {
        return $this->hasMany(RiwayatPublikasi::class, 'pegawai_id')->orderBy('tahun_terbit', 'desc');
    }

    public function talentAssessments(): HasMany
    {
        return $this->hasMany(TalentAssessment::class, 'pegawai_id')->orderBy('tanggal_asesmen', 'desc');
    }

    public function talentMappings(): HasMany
    {
        return $this->hasMany(TalentMapping::class, 'pegawai_id')->orderBy('tahun', 'desc');
    }

    public function latestTalentMapping(): HasOne
    {
        return $this->hasOne(TalentMapping::class, 'pegawai_id')->latestOfMany('tahun');
    }

    public function successionPlans(): HasMany
    {
        return $this->hasMany(SuccessionPlan::class, 'pegawai_id')->orderBy('tahun', 'desc');
    }

    public function getSkpTahun(int $year): ?RiwayatSkp
    {
        return $this->riwayatSkp->firstWhere('tahun', $year);
    }

    /**
     * Hitung sisa kuota cuti tahunan pada tahun berjalan (Standar: 12 hari kerja)
     * Mengurangi hari yang telah Disetujui maupun yang sedang aktif diajukan (Pending)
     */
    public function getSisaCutiTahunanAttribute(): int
    {
        return $this->getSisaCutiTahunanByYear((int) now()->year, false) ?? 12;
    }

    /**
     * Hitung sisa kuota cuti tahunan pada tahun tertentu (Standar: 12 hari kerja).
     * Memprioritaskan data definitif dari tabel kuota_cuti_pegawai jika sudah diset Admin,
     * kemudian mengkalkulasi dengan pemakaian cuti di sistem.
     * Jika $onlyIfRecorded = true (untuk tahun historis N-1 dan N-2), hanya mengembalikan angka
     * apabila terdapat riwayat Cuti Tahunan yang tercatat pada tahun tersebut atau ada kuota_cuti_pegawai; jika tidak ada, mengembalikan null ('-').
     */
    public function getSisaCutiTahunanByYear(int $year, bool $onlyIfRecorded = false): ?int
    {
        // 1. Cek apakah ada record manual di tabel kuota_cuti_pegawai
        $kuotaRecord = null;
        if ($this->relationLoaded('kuotaCuti')) {
            $kuotaRecord = $this->kuotaCuti->firstWhere('tahun', $year);
        } else {
            $kuotaRecord = $this->kuotaCuti()->where('tahun', $year)->first();
        }

        $validStatuses = array_merge(PengajuanCuti::APPROVED_STATUSES, PengajuanCuti::PENDING_STATUSES);

        $cutiTerpakai = 0;
        $hasCutiTransaksi = false;

        if ($this->relationLoaded('pengajuanCuti')) {
            $records = $this->pengajuanCuti
                ->where('jenis_cuti', 'Cuti Tahunan')
                ->filter(fn($c) => in_array($c->status, $validStatuses, true) && $c->tanggal_mulai && \Carbon\Carbon::parse($c->tanggal_mulai)->year === $year);

            $hasCutiTransaksi = $records->isNotEmpty();
            $cutiTerpakai = $records->sum('jumlah_hari');
        } else {
            $query = $this->pengajuanCuti()
                ->where('jenis_cuti', 'Cuti Tahunan')
                ->whereIn('status', $validStatuses)
                ->whereYear('tanggal_mulai', $year);

            $hasCutiTransaksi = (clone $query)->exists();
            $cutiTerpakai = $query->sum('jumlah_hari');
        }

        if ($onlyIfRecorded && !$kuotaRecord && !$hasCutiTransaksi) {
            return null;
        }

        if ($kuotaRecord) {
            // Jika ada record master kuota, gunakan kuota_awal dikurangi cuti terpakai (atau kuota_terpakai jika lebih besar)
            $totalTerpakai = max((int) $kuotaRecord->kuota_terpakai, (int) $cutiTerpakai);
            return max(0, (int) $kuotaRecord->kuota_awal - $totalTerpakai);
        }

        return max(0, 12 - (int) $cutiTerpakai);
    }

    /**
     * Dapatkan ringkasan V. Catatan Cuti Tahunan untuk 3 tahun:
     * N (Tahun Berjalan), N-1 (1 Tahun Sebelumnya), dan N-2 (2 Tahun Lalu)
     * PNS: Peraturan BKN No. 24 Tahun 2017 jo. Peraturan BKN No. 7 Tahun 2021
     * PPPK: Peraturan BKN No. 7 Tahun 2022 (Pasal 5 s.d. 11)
     */
    public function getCatatanCutiTahunan(?int $baseYear = null): array
    {
        $tahunN  = $baseYear ?: (int) now()->year;
        $tahunN1 = $tahunN - 1;
        $tahunN2 = $tahunN - 2;
        $isPppk  = $this->isPppk();

        $sisaN     = $this->getSisaCutiTahunanByYear($tahunN, false) ?? 12;
        $rawSisaN1 = $this->getSisaCutiTahunanByYear($tahunN1, true);
        $rawSisaN2 = $this->getSisaCutiTahunanByYear($tahunN2, true);

        // Cek apakah ada penangguhan resmi pada N-1 atau N-2 (catatan_penyesuaian memuat kata 'tangguh')
        $isDitangguhkan = function (int $yr): bool {
            $rec = $this->relationLoaded('kuotaCuti')
                ? $this->kuotaCuti->firstWhere('tahun', $yr)
                : $this->kuotaCuti()->where('tahun', $yr)->first();
            return $rec && str_contains(strtolower((string) ($rec->catatan_penyesuaian ?? '')), 'tangguh');
        };

        $tangguhN1 = $rawSisaN1 !== null && $isDitangguhkan($tahunN1);
        $tangguhN2 = $rawSisaN2 !== null && $isDitangguhkan($tahunN2);

        // Sesuai ketentuan BKN: sisa cuti N-1 & N-2 yang dapat dibawa maks. 6 hari kerja (kecuali ditangguhkan resmi)
        $sisaN1 = $rawSisaN1 !== null ? ($tangguhN1 ? min($rawSisaN1, 12) : min($rawSisaN1, 6)) : null;
        $sisaN2 = $rawSisaN2 !== null ? ($tangguhN2 ? min($rawSisaN2, 12) : min($rawSisaN2, 6)) : null;

        $ketN1 = $tangguhN1
            ? 'Sisa Cuti Ditangguhkan (N-1)'
            : ($isPppk ? 'Sisa N-1 (Maks. 6 Hari, PK > 2 Thn)' : 'Sisa Cuti N-1 (Maks. 6 Hari)');
        $ketN2 = $tangguhN2
            ? 'Sisa Cuti Ditangguhkan (N-2)'
            : ($isPppk ? 'Sisa N-2 (Maks. 6 Hari, PK > 3 Thn)' : 'Sisa Cuti N-2 (Maks. 6 Hari)');

        return [
            'N' => [
                'kode'           => 'N',
                'tahun'          => $tahunN,
                'label_tahun'    => "{$tahunN} (N)",
                'sisa'           => $sisaN,
                'sisa_formatted' => "{$sisaN} Hari",
                'keterangan'     => 'Hak Cuti Tahun Berjalan (N)',
            ],
            'N-1' => [
                'kode'           => 'N-1',
                'tahun'          => $tahunN1,
                'label_tahun'    => "{$tahunN1} (N-1)",
                'sisa'           => $sisaN1,
                'sisa_formatted' => $sisaN1 !== null ? "{$sisaN1} Hari" : '-',
                'keterangan'     => $ketN1,
            ],
            'N-2' => [
                'kode'           => 'N-2',
                'tahun'          => $tahunN2,
                'label_tahun'    => "{$tahunN2} (N-2)",
                'sisa'           => $sisaN2,
                'sisa_formatted' => $sisaN2 !== null ? "{$sisaN2} Hari" : '-',
                'keterangan'     => $ketN2,
            ],
        ];
    }

    /**
     * Dapatkan data rekapitulasi kuota dan realisasi seluruh jenis cuti
     * mengacu ke Peraturan BKN Nomor 7 Tahun 2022.
     * Mencakup: Cuti Tahunan (N-2, N-1, N, Sisa), Cuti Besar, Cuti Sakit, Cuti Melahirkan, CAP, CLTN, Tgl Pengajuan.
     */
    public function getCutiRekapBkn(?int $baseYear = null): array
    {
        $tahunN  = $baseYear ?: (int) now()->year;
        $tahunN1 = $tahunN - 1;
        $tahunN2 = $tahunN - 2;

        // Ambil kuota manual / tersimpan untuk N-1 dan N-2
        $sisaN2 = $this->getSisaCutiTahunanByYear($tahunN2, true);
        $sisaN1 = $this->getSisaCutiTahunanByYear($tahunN1, true);

        // Ambil transaksi cuti yang disetujui yang bersinggungan dengan tahun N (gunakan eager-loaded bila tersedia)
        if ($this->relationLoaded('pengajuanCuti')) {
            $pengajuansTahunN = $this->pengajuanCuti
                ->filter(function ($item) use ($tahunN) {
                    $st = strtolower(trim((string) $item->status));
                    if (!in_array($st, ['disetujui', 'selesai'], true)) {
                        return false;
                    }
                    $yStart = $item->tanggal_mulai ? \Carbon\Carbon::parse($item->tanggal_mulai)->year : 0;
                    $yEnd   = $item->tanggal_selesai ? \Carbon\Carbon::parse($item->tanggal_selesai)->year : 0;
                    return $yStart === $tahunN || $yEnd === $tahunN;
                })
                ->sortBy('tanggal_mulai')
                ->values();
        } else {
            $pengajuansTahunN = $this->pengajuanCuti()
                ->whereIn('status', ['Disetujui', 'Selesai', 'disetujui', 'selesai'])
                ->where(function ($q) use ($tahunN) {
                    $q->whereYear('tanggal_mulai', $tahunN)
                      ->orWhereYear('tanggal_selesai', $tahunN);
                })
                ->orderBy('tanggal_mulai', 'asc')
                ->get();
        }

        // 1. Cuti Tahunan terpakai tahun N (sinkron antara kuota_cuti_pegawai & transaksi pengajuan_cuti)
        $cutiTahunanItems = $pengajuansTahunN->filter(function ($item) {
            $j = strtolower($item->jenis_cuti ?? '');
            return str_contains($j, 'tahunan');
        });
        $nTerpakaiTransaksi = (int) $cutiTahunanItems->sum('jumlah_hari');

        // Sisa Cuti Tahunan N & Pemakaian N (prioritaskan koreksi definitif kuota_cuti_pegawai bila diisi)
        $kuotaRecN = $this->relationLoaded('kuotaCuti')
            ? $this->kuotaCuti->firstWhere('tahun', $tahunN)
            : $this->kuotaCuti()->where('tahun', $tahunN)->first();
        if ($kuotaRecN) {
            $kuotaTerpakaiRec = (int) ($kuotaRecN->kuota_terpakai ?? 0);
            $nTerpakai = ($kuotaTerpakaiRec > 0 || $nTerpakaiTransaksi === 0)
                ? $kuotaTerpakaiRec
                : $nTerpakaiTransaksi;

            if ($kuotaTerpakaiRec === 0 && $nTerpakaiTransaksi > 0) {
                $sisaN = max(0, (int) ($kuotaRecN->kuota_awal ?? 12) - $nTerpakaiTransaksi);
            } else {
                $sisaN = $kuotaRecN->sisa_kuota !== null
                    ? (int) $kuotaRecN->sisa_kuota
                    : max(0, (int) ($kuotaRecN->kuota_awal ?? 12) - $nTerpakai);
            }
        } else {
            $nTerpakai = $nTerpakaiTransaksi;
            $sisaN = max(0, 12 - $nTerpakai);
        }

        // 2. Cuti Besar
        $cutiBesar = (int) $pengajuansTahunN->filter(fn($i) => str_contains(strtolower($i->jenis_cuti ?? ''), 'besar'))->sum('jumlah_hari');

        // 3. Cuti Sakit
        $cutiSakit = (int) $pengajuansTahunN->filter(fn($i) => str_contains(strtolower($i->jenis_cuti ?? ''), 'sakit'))->sum('jumlah_hari');

        // 4. Cuti Melahirkan (Peraturan BKN No. 7/2022 Pasal 18: Hak 3 bulan)
        $melahirkanItems = $pengajuansTahunN->filter(fn($i) => str_contains(strtolower($i->jenis_cuti ?? ''), 'melahirkan'));
        $cutiMelahirkan = null;
        if ($melahirkanItems->isNotEmpty()) {
            $cutiMelahirkan = '3'; // 3 bulan sesuai format rekap BKN
        }

        // 5. CAP (Cuti Alasan Penting)
        $cutiCap = (int) $pengajuansTahunN->filter(fn($i) => str_contains(strtolower($i->jenis_cuti ?? ''), 'penting') || strtolower($i->jenis_cuti ?? '') === 'cap')->sum('jumlah_hari');

        // 6. CLTN (Cuti di Luar Tanggungan Negara)
        $cutiCltn = (int) $pengajuansTahunN->filter(fn($i) => str_contains(strtolower($i->jenis_cuti ?? ''), 'tanggungan') || strtolower($i->jenis_cuti ?? '') === 'cltn')->sum('jumlah_hari');

        // 7. Format Tanggal Pengajuan (kompatibilitas lama) & Daftar Transaksi Terstruktur (untuk Multi-Cuti)
        $tglPengajuanList = [];
        $daftarTransaksi = [];
        $bulanIndoSingkat = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agus', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];
        $formatIndoSingkat = function ($date) use ($bulanIndoSingkat) {
            if (!$date) {
                return '-';
            }
            $d = \Carbon\Carbon::parse($date);
            $b = $bulanIndoSingkat[(int) $d->format('n')] ?? $d->format('M');
            return $d->format('j') . ' ' . $b . ' ' . $d->format('Y');
        };
        $jenisSingkatMap = function (?string $jenis): string {
            $j = strtolower(trim((string) $jenis));
            return match (true) {
                str_contains($j, 'tahunan')    => 'CT',
                str_contains($j, 'sakit')      => 'CS',
                str_contains($j, 'melahirkan') => 'CM',
                str_contains($j, 'penting') || $j === 'cap' => 'CAP',
                str_contains($j, 'besar')      => 'CB',
                str_contains($j, 'tanggungan') || $j === 'cltn' => 'CLTN',
                str_contains($j, 'bersama')    => 'CBersama',
                default                        => 'Cuti',
            };
        };

        foreach ($pengajuansTahunN as $idx => $pCuti) {
            $startC = $pCuti->tanggal_mulai ? \Carbon\Carbon::parse($pCuti->tanggal_mulai) : null;
            $endC   = $pCuti->tanggal_selesai ? \Carbon\Carbon::parse($pCuti->tanggal_selesai) : null;
            if ($startC && $endC) {
                if ($startC->isSameDay($endC)) {
                    $pelaksLabel = $formatIndoSingkat($startC);
                } elseif ($startC->year === $endC->year && $startC->month === $endC->month) {
                    $bStart = $bulanIndoSingkat[(int) $startC->format('n')] ?? $startC->format('M');
                    $pelaksLabel = $startC->format('j') . '–' . $endC->format('j') . ' ' . $bStart . ' ' . $endC->format('Y');
                } elseif ($startC->year === $endC->year) {
                    $bStart = $bulanIndoSingkat[(int) $startC->format('n')] ?? $startC->format('M');
                    $bEnd   = $bulanIndoSingkat[(int) $endC->format('n')] ?? $endC->format('M');
                    $pelaksLabel = $startC->format('j') . ' ' . $bStart . ' – ' . $endC->format('j') . ' ' . $bEnd . ' ' . $endC->format('Y');
                } else {
                    $pelaksLabel = $formatIndoSingkat($startC) . ' – ' . $formatIndoSingkat($endC);
                }
            } elseif ($startC) {
                $pelaksLabel = $formatIndoSingkat($startC);
            } else {
                $pelaksLabel = '-';
            }

            $jenisCutiLabel = $pCuti->jenis_cuti === 'Cuti Karena Alasan Penting'
                ? 'Cuti Alasan Penting'
                : (string) $pCuti->jenis_cuti;

            $daftarTransaksi[] = [
                'id'                    => $pCuti->id,
                'urutan'                => $idx + 1,
                'jenis_cuti'            => $pCuti->jenis_cuti,
                'jenis_cuti_label'      => $jenisCutiLabel,
                'jenis_singkat'         => $jenisSingkatMap($pCuti->jenis_cuti),
                'tgl_pengajuan'         => $pCuti->created_at ? $pCuti->created_at->format('d/m/Y') : '-',
                'tgl_pengajuan_singkat' => $formatIndoSingkat($pCuti->created_at),
                'tanggal_mulai'         => $startC ? $startC->format('Y-m-d') : null,
                'tanggal_selesai'       => $endC ? $endC->format('Y-m-d') : null,
                'tgl_pelaksanaan_label' => $pelaksLabel,
                'jumlah_hari'           => (int) $pCuti->jumlah_hari,
                'nomor_surat'           => $pCuti->nomor_surat,
                'metode_ttd'            => $pCuti->is_manual_metode ? 'manual' : 'elektronik',
                'status_arsip'          => $pCuti->status_arsip ?? 'belum_diarsipkan',
                'has_scan_final'        => $pCuti->has_scan_final,
                'dokumen_status'        => $pCuti->dokumen_status_info,
            ];

            if ($pCuti->keterangan && str_starts_with($pCuti->keterangan, '[Rekap Resmi BKN]')) {
                $matches = [];
                if (preg_match('/\[Rekap Resmi BKN\] Tanggal Cuti: (.*)/', $pCuti->keterangan, $matches)) {
                    $tglPengajuanList[] = trim($matches[1]);
                    continue;
                }
            }
            if ($startC) {
                $tglPengajuanList[] = $formatIndoSingkat($startC);
            }
        }
        $tglPengajuanStr = !empty($tglPengajuanList) ? implode(', ', array_unique($tglPengajuanList)) : '-';

        $isNonAsn = $this->isNonAsn();
        $isPppk   = !$isNonAsn && $this->isPppk();
        $statusAsnLabel = $isNonAsn ? 'Non-ASN' : ($isPppk ? 'PPPK' : 'PNS');
        $regulasiAcuan = $isNonAsn
            ? 'Ketentuan Non-ASN / Kontrak Unit Kerja'
            : ($isPppk ? 'Peraturan BKN Nomor 7 Tahun 2022' : 'Peraturan BKN No. 24/2017 jo. No. 7/2021');

        return [
            'tahun_n'                => $tahunN,
            'tahun_n1'               => $tahunN1,
            'tahun_n2'               => $tahunN2,
            'n2'                     => $sisaN2 !== null && $sisaN2 > 0 ? $sisaN2 : null,
            'n1'                     => $sisaN1 !== null && $sisaN1 > 0 ? $sisaN1 : null,
            'n_terpakai'             => $nTerpakai > 0 ? $nTerpakai : null,
            'sisa'                   => $sisaN,
            'cuti_besar'             => $cutiBesar > 0 ? $cutiBesar : null,
            'cuti_sakit'             => $cutiSakit > 0 ? $cutiSakit : null,
            'cuti_melahirkan'        => $cutiMelahirkan,
            'cuti_cap'               => $cutiCap > 0 ? $cutiCap : null,
            'cuti_cltn'              => $cutiCltn > 0 ? $cutiCltn : null,
            'tgl_pengajuan'          => $tglPengajuanStr,
            'catatan_penyesuaian'    => $kuotaRecN?->catatan_penyesuaian,
            'daftar_transaksi'       => $daftarTransaksi,
            'jumlah_transaksi_tahun' => count($daftarTransaksi),
            'total_transaksi'        => $pengajuansTahunN->count(),
            'is_non_asn'             => $isNonAsn,
            'is_pppk'                => $isPppk,
            'status_asn_cuti'        => $statusAsnLabel,
            'regulasi_acuan'         => $regulasiAcuan,
            'hak_cuti_besar'         => !$isNonAsn && !$isPppk,
            'hak_cuti_cap'           => !$isNonAsn && !$isPppk,
            'hak_cuti_cltn'          => !$isNonAsn && !$isPppk,
        ];
    }

    /**
     * Sanitasi NIP ASN (hanya digit) atau Kode Pegawai Non-ASN seperti PHL-FKP-001 / ULP-FKP-001.
     */
    public static function sanitizeNip(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/[A-Za-z]/', $trimmed)) {
            return strtoupper((string) preg_replace('/[^A-Za-z0-9\-_]/', '', $trimmed));
        }

        return (string) preg_replace('/[^0-9]/', '', $trimmed);
    }

    /**
     * Normalisasi status_asn ke nilai standar (PNS, PPPK, Non-ASN) dengan kompatibilitas nilai lama.
     */
    public static function normalizeStatusAsn(?string $statusAsn, ?string $jenisPegawai = null, ?string $nip = null): ?string
    {
        $rawStatus = strtoupper(trim((string) $statusAsn));
        $rawJenis  = strtoupper(trim((string) $jenisPegawai));
        $cleanNip  = preg_replace('/[^0-9]/', '', (string) $nip);
        $upperNip  = strtoupper(trim((string) $nip));

        if (in_array($rawStatus, ['NON ASN', 'NON-ASN', 'NONASN', 'PHL', 'ULP', 'HONORER'], true)) {
            return 'Non-ASN';
        }

        if ($rawStatus === 'PPPK') {
            return 'PPPK';
        }

        if (in_array($rawStatus, ['PNS', 'ASN'], true)) {
            if (str_contains($rawJenis, 'PPPK') || (strlen($cleanNip) === 18 && substr($cleanNip, 12, 2) === '21')) {
                return 'PPPK';
            }
            if (in_array($rawJenis, ['PHL', 'ULP', 'HONORER', 'TENAGA KONTRAK', 'PEGAWAI HARIAN LEPAS'], true)
                || str_starts_with($upperNip, 'PHL') || str_starts_with($upperNip, 'ULP')) {
                return 'Non-ASN';
            }
            return 'PNS';
        }

        if ($rawStatus === '') {
            if (in_array($rawJenis, ['PHL', 'ULP', 'HONORER', 'TENAGA KONTRAK', 'PEGAWAI HARIAN LEPAS'], true)
                || str_starts_with($upperNip, 'PHL') || str_starts_with($upperNip, 'ULP')) {
                return 'Non-ASN';
            }
            if (str_contains($rawJenis, 'PPPK') || (strlen($cleanNip) === 18 && substr($cleanNip, 12, 2) === '21')) {
                return 'PPPK';
            }
            if ($rawJenis !== '') {
                return 'PNS';
            }
            return null;
        }

        // Kembalikan input asli apabila di luar nilai yang dikenal agar validator dapat menolaknya
        return trim((string) $statusAsn);
    }

    /**
     * Cek apakah pegawai berstatus PPPK (Pegawai Pemerintah dengan Perjanjian Kerja)
     */
    public function isPppk(): bool
    {
        if ($this->isNonAsn()) {
            return false;
        }

        $statusAsn = strtoupper(trim((string) $this->status_asn));
        $jenisPeg  = strtoupper(trim((string) $this->jenis_pegawai));
        $nipClean  = preg_replace('/[^0-9]/', '', (string) $this->nip);

        if ($statusAsn === 'PPPK' || str_contains($jenisPeg, 'PPPK')) {
            return true;
        }

        // Pada standar BKN, digit ke-13 dan 14 NIP PPPK (18 digit) bernilai '21' (misal: 199101272025212049)
        if (strlen($nipClean) === 18 && substr($nipClean, 12, 2) === '21') {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah pegawai berstatus Non-ASN (PHL, ULP, Honorer, Tenaga Kontrak)
     */
    public function isNonAsn(): bool
    {
        $statusAsn = strtoupper(trim((string) $this->status_asn));
        $jenisPeg  = strtoupper(trim((string) $this->jenis_pegawai));
        $nipUpper  = strtoupper(trim((string) $this->nip));

        if (in_array($statusAsn, ['NON-ASN', 'NON ASN', 'NONASN', 'PHL', 'ULP', 'HONORER'], true)) {
            return true;
        }

        if (in_array($jenisPeg, ['PHL', 'ULP', 'HONORER', 'TENAGA KONTRAK', 'PEGAWAI HARIAN LEPAS', 'NON-ASN', 'NON ASN'], true)) {
            return true;
        }

        if (str_starts_with($nipUpper, 'PHL') || str_starts_with($nipUpper, 'ULP')) {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah pegawai berstatus PNS (ASN non-PPPK)
     */
    public function isPns(): bool
    {
        return !$this->isNonAsn() && !$this->isPppk();
    }

    /**
     * Accessor label status ASN untuk regulasi cuti ('Non-ASN', 'PPPK', atau 'PNS')
     */
    public function getStatusAsnCutiAttribute(): string
    {
        if ($this->isNonAsn()) {
            return 'Non-ASN';
        }
        return $this->isPppk() ? 'PPPK' : 'PNS';
    }

    /**
     * Accessor status_asn terstandar ('PNS', 'PPPK', 'Non-ASN') kompatibel data historis ('ASN'/'Non ASN').
     */
    public function getStatusAsnStandarAttribute(): string
    {
        if ($this->isNonAsn()) {
            return 'Non-ASN';
        }
        return $this->isPppk() ? 'PPPK' : 'PNS';
    }

    /**
     * Kode profil kombinasi 2-sumbu (dosen_pns, dosen_pppk, tendik_pns, tendik_pppk, phl, ulp)
     */
    public function getProfilKategoriAttribute(): string
    {
        if ($this->isNonAsn()) {
            $jenisPeg = strtoupper(trim((string) $this->jenis_pegawai));
            $nipUpper = strtoupper(trim((string) $this->nip));
            return ($jenisPeg === 'ULP' || str_starts_with($nipUpper, 'ULP')) ? 'ulp' : 'phl';
        }

        if ($this->isDosen()) {
            return $this->isPppk() ? 'dosen_pppk' : 'dosen_pns';
        }

        return $this->isPppk() ? 'tendik_pppk' : 'tendik_pns';
    }

    /**
     * Label ramah pengguna untuk profil pegawai
     */
    public function getProfilLabelAttribute(): string
    {
        return match ($this->profil_kategori) {
            'dosen_pns'   => 'Dosen PNS',
            'dosen_pppk'  => 'Dosen PPPK',
            'tendik_pns'  => 'Tendik PNS',
            'tendik_pppk' => 'Tendik PPPK',
            'ulp'         => 'Non-ASN (ULP)',
            default       => 'Non-ASN (PHL)',
        };
    }

    /**
     * Daftar jenis cuti yang berhak diajukan pegawai berdasarkan status PNS vs PPPK
     * Mengacu pada Peraturan BKN Nomor 7 Tahun 2022 (Pasal 4).
     */
    public function getAllowedJenisCuti(): array
    {
        if ($this->isPppk()) {
            return [
                'Cuti Tahunan',
                'Cuti Sakit',
                'Cuti Melahirkan',
            ];
        }

        return [
            'Cuti Tahunan',
            'Cuti Besar',
            'Cuti Sakit',
            'Cuti Melahirkan',
            'Cuti Alasan Penting',
            'Cuti di Luar Tanggungan Negara',
        ];
    }

    /**
     * Cek apakah pegawai berhak atas jenis cuti tertentu sesuai Peraturan BKN Nomor 7 Tahun 2022
     */
    public function isEntitledToLeaveType(string $jenisCuti): bool
    {
        $normalized = strtolower(trim($jenisCuti));
        if ($this->isPppk()) {
            return str_contains($normalized, 'tahunan')
                || str_contains($normalized, 'sakit')
                || str_contains($normalized, 'melahirkan')
                || str_contains($normalized, 'bersama');
        }

        return true;
    }

    /* --- ACCESSORS --- */

    protected function nip(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => self::sanitizeNip($value !== null ? (string) $value : null),
            set: fn ($value) => self::sanitizeNip($value !== null ? (string) $value : null),
        );
    }

    protected function namaLengkap(): Attribute
    {
        return Attribute::make(
            get: function () {
                $gelarDepan = trim((string)($this->gelar_depan ?? ''));
                if ($gelarDepan !== '') {
                    // Pastikan gelar depan diakhiri tanda titik (.)
                    if (!str_ends_with($gelarDepan, '.')) {
                        $gelarDepan .= '.';
                    }
                    $gelarDepan .= ' ';
                }

                $namaUtama = trim((string)($this->nama ?? ''));

                // Jika nama utama sudah diawali dengan gelar depan, bersihkan agar tidak duplikat
                if ($gelarDepan !== '') {
                    $prefixWithoutDot = trim(rtrim($gelarDepan, '. '));
                    $prefixWithDot = trim($gelarDepan);
                    if (str_starts_with($namaUtama, $prefixWithDot)) {
                        $namaUtama = trim(substr($namaUtama, strlen($prefixWithDot)));
                    } elseif (str_starts_with($namaUtama, $prefixWithoutDot)) {
                        $namaUtama = trim(substr($namaUtama, strlen($prefixWithoutDot)));
                    }
                }

                $gelarBelakang = trim((string)($this->gelar_belakang ?? ''));
                if ($gelarBelakang !== '') {
                    if (stripos($namaUtama, $gelarBelakang) !== false) {
                        $namaUtama = str_ireplace([', ' . $gelarBelakang, ',' . $gelarBelakang, $gelarBelakang], '', $namaUtama);
                        $namaUtama = trim($namaUtama, " \t\n\r\0\x0B,");
                    }
                    $gelarBelakang = ', ' . $gelarBelakang;
                }

                $full = trim($gelarDepan . $namaUtama . $gelarBelakang);
                return str_replace(['M.kep', 'Sp.kep', 'Sp. Kep.M.B'], ['M.Kep', 'Sp.Kep', 'Sp.Kep.M.B'], $full);
            }
        );
    }

    protected function umur(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->tanggal_lahir ? $this->tanggal_lahir->age : null
        );
    }

    protected function masaKerja(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->tanggal_masuk ? $this->tanggal_masuk->diffInYears(now()) : null
        );
    }

    /**
     * Accessor: Menghitung Masa Kerja Otomatis Format (X Thn Y Bln)
     * Fallback: TMT SK Pertama -> Ekstraksi NIP BKN (khusus ASN) -> MKG tersimpan.
     */
    protected function masaKerjaFormatted(): Attribute
    {
        return Attribute::make(
            get: function () {
                $tmt = $this->tanggal_masuk ?? $this->tmt_sk_pertama;

                if (!$tmt && !$this->isNonAsn()) {
                    $tmt = \App\Support\DukOrdering::extractTmtFromNip($this->nip, $this->isPppk());
                }

                if (!$tmt) {
                    $mkgThn = max(0, (int) ($this->mkg_tahun ?? 0));
                    $mkgBln = max(0, (int) ($this->mkg_bulan ?? 0));
                    return ($mkgThn > 0 || $mkgBln > 0)
                        ? "{$mkgThn} Thn {$mkgBln} Bln"
                        : '0 Thn 0 Bln';
                }

                $start = Carbon::parse($tmt)->startOfDay();
                $today = Carbon::today();
                if ($start->gt($today)) {
                    return '0 Thn 0 Bln';
                }

                $diff = $start->diff($today);

                return "{$diff->y} Thn {$diff->m} Bln";
            }
        );
    }

    /**
     * Accessor: Pendidikan Tertinggi + Tahun Lulus sesuai standar DUK (PP No. 15/1979)
     */
    protected function pendidikanDukTampil(): Attribute
    {
        return Attribute::make(
            get: function () {
                $bestLabel = trim((string) ($this->pendidikan_terakhir ?? ''));
                if ($bestLabel === '-') {
                    $bestLabel = '';
                }
                $bestLevel = \App\Support\DukOrdering::pendidikanLevel($bestLabel);
                $bestTahun = null;

                if ($this->relationLoaded('riwayatPendidikan') && $this->riwayatPendidikan->isNotEmpty()) {
                    foreach ($this->riwayatPendidikan as $rp) {
                        $jenjang = trim((string) ($rp->jenjang ?? ''));
                        $lvl = \App\Support\DukOrdering::pendidikanLevel($jenjang);
                        $thn = (!empty($rp->tahun_lulus) && (int) $rp->tahun_lulus > 1900) ? (int) $rp->tahun_lulus : null;

                        if ($lvl > $bestLevel) {
                            $bestLevel = $lvl;
                            $bestLabel = $jenjang !== '' ? $jenjang : $bestLabel;
                            $bestTahun = $thn;
                        } elseif ($lvl === $bestLevel && $lvl > 0) {
                            if ($bestLabel === '' && $jenjang !== '') {
                                $bestLabel = $jenjang;
                            }
                            if ($thn !== null && ($bestTahun === null || $thn < $bestTahun)) {
                                $bestTahun = $thn;
                            }
                        }
                    }
                }

                if ($bestLabel === '') {
                    return '-';
                }

                return $bestTahun !== null ? "{$bestLabel} ({$bestTahun})" : $bestLabel;
            }
        );
    }

    /**
     * Accessor: TMT Jabatan Aktif dari relasi riwayatJabatan (zero lazy-loading)
     */
    protected function tmtJabatanTampil(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->relationLoaded('riwayatJabatan') || $this->riwayatJabatan->isEmpty()) {
                    return '-';
                }

                $active = $this->riwayatJabatan
                    ->filter(fn ($rj) => strtolower((string) ($rj->status ?? '')) === 'aktif' && !empty($rj->tmt_jabatan))
                    ->sortBy(fn ($rj) => $rj->tmt_jabatan instanceof \DateTimeInterface
                        ? $rj->tmt_jabatan->format('Y-m-d')
                        : (string) $rj->tmt_jabatan)
                    ->first();

                if (!$active || !$active->tmt_jabatan) {
                    return '-';
                }

                try {
                    return Carbon::parse($active->tmt_jabatan)->format('d/m/Y');
                } catch (\Throwable) {
                    return '-';
                }
            }
        );
    }

    /**
     * Accessor: Ringkasan Latihan Jabatan / Diklat untuk DUK (zero lazy-loading)
     */
    protected function diklatTampil(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->relationLoaded('riwayatDiklat') || $this->riwayatDiklat->isEmpty()) {
                    return '-';
                }

                $diklats = $this->riwayatDiklat;
                $count = $diklats->count();
                $totalJp = (int) $diklats->sum(fn ($d) => max(0, (int) ($d->jumlah_jam ?? 0)));

                $latest = $diklats
                    ->sortByDesc(fn ($d) => ($d->tanggal_mulai ?? $d->tanggal_selesai)?->format('Y-m-d') ?? '0000-00-00')
                    ->first();

                $nama = trim((string) ($latest->nama_diklat ?? 'Diklat'));
                if ($nama === '') {
                    $nama = 'Diklat';
                }

                if ($count === 1) {
                    return $totalJp > 0 ? "{$nama} ({$totalJp} JP)" : $nama;
                }

                $extra = $count - 1;
                return $totalJp > 0
                    ? "{$nama} (+{$extra} diklat, {$totalJp} JP)"
                    : "{$nama} (+{$extra} diklat)";
            }
        );
    }

    /**
     * Accessor: Tanggal Lahir & Usia untuk DUK dengan fallback 8 digit awal NIP BKN
     */
    protected function usiaDukTampil(): Attribute
    {
        return Attribute::make(
            get: function () {
                $dob = null;
                if ($this->tanggal_lahir) {
                    $dob = Carbon::parse($this->tanggal_lahir);
                } else {
                    $extracted = \App\Support\DukOrdering::extractDobFromNip($this->nip);
                    if ($extracted !== null) {
                        $dob = Carbon::parse($extracted);
                    }
                }

                if (!$dob || $dob->isFuture()) {
                    return '-';
                }

                return $dob->format('d/m/Y') . ' (' . $dob->age . ' Thn)';
            }
        );
    }

    /**
     * Accessor: Mengambil nama Pendidikan secara aman
     */
    protected function pendidikanTampil(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!empty($this->pendidikan_terakhir)) {
                    return $this->pendidikan_terakhir;
                }

                if ($this->relationLoaded('riwayatPendidikan')) {
                    $terakhir = $this->riwayatPendidikan->last();
                    return $terakhir->tingkat_pendidikan ?? $terakhir->jenjang ?? $terakhir->pendidikan ?? '-';
                }

                return '-';
            }
        );
    }

    /**
     * Accessor: Mengambil Nama Unit Kerja secara aman & tersinkronisasi
     */
    protected function unitKerjaTampil(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->unitKerja?->nama_unit) {
                    return $this->unitKerja->nama_unit;
                }
                if ($this->relationLoaded('riwayatJabatan') && $this->riwayatJabatan->isNotEmpty()) {
                    $rjUnit = $this->riwayatJabatan->first()->unitKerja?->nama_unit;
                    if ($rjUnit) return $rjUnit;
                }
                if ($this->isDosen() || $this->jenis_pegawai === 'Dosen') {
                    return 'Fakultas Keperawatan';
                }
                return '-';
            }
        );
    }

    /**
     * Accessor: Mengambil Nama Jabatan secara aman & tersinkronisasi
     */
    protected function jabatanTampil(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->jabatan?->nama_jabatan) {
                    return $this->jabatan->nama_jabatan;
                }
                if ($this->relationLoaded('riwayatJabatan') && $this->riwayatJabatan->isNotEmpty()) {
                    $rjJab = $this->riwayatJabatan->first()->jabatan?->nama_jabatan;
                    if ($rjJab) return $rjJab;
                }
                if ($this->isDosen() || $this->jenis_pegawai === 'Dosen') {
                    return 'Dosen';
                }
                return '-';
            }
        );
    }

    protected function fotoUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->foto && $this->id) {
                    return route('pegawai.foto', $this->id);
                }
                return 'https://ui-avatars.com/api/?name=' . urlencode($this->nama_lengkap ?? $this->nama ?? 'User') . '&color=7F9CF5&background=EBF4FF';
            }
        );
    }

    /* --- ACCESSORS URL SK --- */

    protected function fileSkPertamaUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => (!empty($this->file_sk_pertama) && $this->file_sk_pertama !== '-') ? route('document.preview', ['path' => $this->file_sk_pertama]) : null
        );
    }

    protected function fileSkPangkatTerakhirUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => (!empty($this->file_sk_pangkat_terakhir) && $this->file_sk_pangkat_terakhir !== '-') ? route('document.preview', ['path' => $this->file_sk_pangkat_terakhir]) : null
        );
    }

    protected function fileSkKgbTerakhirUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => (!empty($this->file_sk_kgb_terakhir) && $this->file_sk_kgb_terakhir !== '-') ? route('document.preview', ['path' => $this->file_sk_kgb_terakhir]) : null
        );
    }

    protected function fileKarpegUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => (!empty($this->file_karpeg) && $this->file_karpeg !== '-') ? route('document.preview', ['path' => $this->file_karpeg]) : null
        );
    }

    protected function filePakUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => (!empty($this->file_pak) && $this->file_pak !== '-') ? route('document.preview', ['path' => $this->file_pak]) : null
        );
    }

    protected function fileStrUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => (!empty($this->file_str) && $this->file_str !== '-') ? route('document.preview', ['path' => $this->file_str]) : null
        );
    }

    protected function fileSipUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => (!empty($this->file_sip) && $this->file_sip !== '-') ? route('document.preview', ['path' => $this->file_sip]) : null
        );
    }

    /**
     * Accessor: TMT Pangkat Kedepan (+4 Tahun dari tmt_pangkat_terakhir) — khusus PNS
     */
    protected function kpBerikutnyaKalkulasi(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->isPns()) {
                    return null;
                }
                if ($this->tmt_pangkat_terakhir) {
                    return $this->tmt_pangkat_terakhir->copy()->addYears(4);
                }
                return $this->kp_berikutnya;
            }
        );
    }

    /**
     * Accessor: TMT KGB Kedepan (+2 Tahun dari tmt_kgb_terakhir) — khusus ASN (PNS & PPPK)
     */
    protected function kgbBerikutnyaKalkulasi(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->isAsn()) {
                    return null;
                }
                if ($this->tmt_kgb_terakhir) {
                    return $this->tmt_kgb_terakhir->copy()->addYears(2);
                }
                if ($this->tmt_sk_pertama) {
                    return $this->tmt_sk_pertama->copy()->addYears(2);
                }
                return $this->kgb_berikutnya;
            }
        );
    }

    /**
     * Accessor: Satyalancana Karya Satya (standar label seragam & fallback NIP) — khusus PNS
     */
    protected function satyalancanaTampil(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->isPns()) {
                    return '-';
                }

                $raw = trim((string) ($this->satyalancana_terakhir ?? ''));
                if ($raw !== '' && $raw !== '-') {
                    $upper = strtoupper($raw);
                    if (str_contains($upper, 'EMAS') || preg_match('/^(SATYALANCANA\s+)?(XXX|30)(\s*(THN|TAHUN))?$/i', $raw)) {
                        return 'Satyalancana XXX Thn';
                    }
                    if (str_contains($upper, 'PERAK') || preg_match('/^(SATYALANCANA\s+)?(XX|20)(\s*(THN|TAHUN))?$/i', $raw)) {
                        return 'Satyalancana XX Thn';
                    }
                    if (str_contains($upper, 'PERUNGGU') || preg_match('/^(SATYALANCANA\s+)?(X|10)(\s*(THN|TAHUN))?$/i', $raw)) {
                        return 'Satyalancana X Thn';
                    }

                    return $raw;
                }

                $tmt = $this->tanggal_masuk ?? $this->tmt_sk_pertama;
                if (!$tmt) {
                    $tmt = \App\Support\DukOrdering::extractTmtFromNip($this->nip, false);
                }
                if (!$tmt) {
                    return '-';
                }

                $start = Carbon::parse($tmt)->startOfDay();
                $today = Carbon::today();
                if ($start->gt($today)) {
                    return '-';
                }

                $tahunMasaKerja = $start->diffInYears($today);

                if ($tahunMasaKerja >= 30) {
                    return 'Satyalancana XXX Thn';
                } elseif ($tahunMasaKerja >= 20) {
                    return 'Satyalancana XX Thn';
                } elseif ($tahunMasaKerja >= 10) {
                    return 'Satyalancana X Thn';
                }

                return '-';
            }
        );
    }

    /* --- QUERY SCOPES --- */

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_pegawai', self::STATUS_AKTIF);
    }

    public function scopeAsn(Builder $query): Builder
    {
        return $this->scopeHanyaAsn($query);
    }

    /**
     * Scope: Filter khusus Pegawai ASN (PNS & PPPK), mengecualikan tenaga PHL / ULP / Honorer / Non-ASN.
     * Catatan: Tidak mengecek kolom jenis_kontrak agar PPPK dapat menyimpan data perjanjian kerja.
     */
    public function scopeHanyaAsn(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('jenis_pegawai')
              ->orWhereNotIn('jenis_pegawai', ['PHL', 'ULP', 'Honorer', 'Tenaga Kontrak', 'Pegawai Harian Lepas', 'Non-ASN', 'Non ASN']);
        })->where(function ($q) {
            $q->whereNull('status_asn')
              ->orWhereNotIn('status_asn', ['Non ASN', 'Non-ASN', 'NonASN', 'PHL', 'ULP', 'Honorer']);
        })->where(function ($q) {
            $q->whereNull('jenis_jabatan')
              ->orWhere('jenis_jabatan', '!=', 'Tenaga Kontrak');
        })->where(function ($q) {
            $q->whereNull('nip')
              ->orWhere(function ($nq) {
                  $nq->whereRaw("UPPER(nip) NOT LIKE 'PHL%'")
                     ->whereRaw("UPPER(nip) NOT LIKE 'ULP%'");
              });
        });
    }

    /**
     * Cek apakah pegawai adalah ASN (PNS atau PPPK, bukan PHL/ULP/Honorer)
     */
    public function isAsn(): bool
    {
        return !$this->isNonAsn();
    }

    /**
     * Scope: Pegawai Non-ASN (PHL, ULP, Honorer, Tenaga Kontrak Non-ASN)
     */
    public function scopeNonAsn(Builder $query): Builder
    {
        return $this->scopePhl($query);
    }

    /**
     * Scope: Pegawai PPPK (ASN Non-PNS), mendeteksi status_asn='PPPK', jenis_pegawai='PPPK', atau NIP 18 digit dengan digit ke-13..14 = '21'.
     */
    public function scopePppk(Builder $query): Builder
    {
        return $query->hanyaAsn()->where(function ($q) {
            $q->where('status_asn', 'PPPK')
              ->orWhere('jenis_pegawai', 'like', '%PPPK%')
              ->orWhereRaw("LENGTH(COALESCE(nip, '')) = 18 AND SUBSTR(COALESCE(nip, ''), 13, 2) = '21'");
        });
    }

    /**
     * Scope: Pegawai PNS (ASN Non-PPPK)
     */
    public function scopePns(Builder $query): Builder
    {
        return $query->hanyaAsn()
            ->where(function ($q) {
                $q->whereNull('status_asn')
                  ->orWhere('status_asn', '!=', 'PPPK');
            })
            ->where(function ($q) {
                $q->whereNull('jenis_pegawai')
                  ->orWhere('jenis_pegawai', 'not like', '%PPPK%');
            })
            ->whereRaw("NOT (LENGTH(COALESCE(nip, '')) = 18 AND SUBSTR(COALESCE(nip, ''), 13, 2) = '21')");
    }

    /**
     * Scope: Filter data Dosen (Pendidik / Dosen Fungsional, tidak termasuk Non-ASN)
     */
    public function scopeDosen(Builder $query): Builder
    {
        return $query->hanyaAsn()->where(function ($q) {
            $q->where('jenis_pegawai', 'like', '%Dosen%')
              ->orWhere(function ($sq) {
                  $sq->whereNotNull('nidn_nuptk')
                     ->where('nidn_nuptk', '!=', '')
                     ->where('nidn_nuptk', '!=', '-');
              })
              ->orWhereHas('jabatan', function ($jq) {
                  $jq->where('nama_jabatan', 'like', '%Dosen%')
                    ->orWhere('nama_jabatan', 'like', '%Lektor%')
                    ->orWhere('nama_jabatan', 'like', '%Asisten Ahli%')
                    ->orWhere('nama_jabatan', 'like', '%Guru Besar%')
                    ->orWhere('nama_jabatan', 'like', '%Profesor%');
              });
        });
    }

    /**
     * Scope: Filter data Tenaga Kependidikan (Tendik / Staff Administrasi / Laboran / Teknisi — ASN Non-Dosen)
     */
    public function scopeTendik(Builder $query): Builder
    {
        return $query->hanyaAsn()
            ->where(function ($sq) {
                $sq->where('jenis_pegawai', 'not like', '%Dosen%')
                   ->orWhereNull('jenis_pegawai');
            })
            ->where(function ($sq) {
                $sq->whereNull('nidn_nuptk')
                   ->orWhere('nidn_nuptk', '')
                   ->orWhere('nidn_nuptk', '-');
            })
            ->whereDoesntHave('jabatan', function ($jq) {
                $jq->where('nama_jabatan', 'like', '%Dosen%')
                  ->orWhere('nama_jabatan', 'like', '%Lektor%')
                  ->orWhere('nama_jabatan', 'like', '%Asisten Ahli%')
                  ->orWhere('nama_jabatan', 'like', '%Guru Besar%')
                  ->orWhere('nama_jabatan', 'like', '%Profesor%');
            });
    }

    public function scopeDosenPns(Builder $query): Builder
    {
        return $query->dosen()->pns();
    }

    public function scopeDosenPppk(Builder $query): Builder
    {
        return $query->dosen()->pppk();
    }

    public function scopeTendikPns(Builder $query): Builder
    {
        return $query->tendik()->pns();
    }

    public function scopeTendikPppk(Builder $query): Builder
    {
        return $query->tendik()->pppk();
    }

    /**
     * Scope: Filter data Pegawai Harian Lepas (PHL / ULP / Honorer / Tenaga Kontrak Non-ASN)
     */
    public function scopePhl(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereIn('jenis_pegawai', ['PHL', 'ULP', 'Honorer', 'Tenaga Kontrak', 'Pegawai Harian Lepas', 'Non-ASN', 'Non ASN'])
              ->orWhereIn('status_asn', ['Non ASN', 'Non-ASN', 'NonASN', 'PHL', 'ULP', 'Honorer'])
              ->orWhere('jenis_jabatan', 'Tenaga Kontrak')
              ->orWhereRaw("UPPER(COALESCE(nip, '')) LIKE 'PHL%'")
              ->orWhereRaw("UPPER(COALESCE(nip, '')) LIKE 'ULP%'");
        });
    }

    /**
     * Accessor: Deteksi Kategori Kepegawaian (Dosen / Tendik / PHL)
     */
    protected function kategoriKepegawaian(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->isNonAsn()) {
                    return 'PHL';
                }

                if ($this->isDosen()) {
                    return 'Dosen';
                }

                return 'Tendik';
            }
        );
    }

    /**
     * Cek apakah pegawai adalah Dosen
     */
    public function isDosen(): bool
    {
        if ($this->isNonAsn()) {
            return false;
        }

        $jenis = strtoupper(trim((string) $this->jenis_pegawai));
        $nidn = trim((string) $this->nidn_nuptk);
        $jabatanNama = strtoupper(trim((string) ($this->jabatan->nama_jabatan ?? '')));

        return str_contains($jenis, 'DOSEN')
            || ($nidn !== '' && $nidn !== '-')
            || str_contains($jabatanNama, 'DOSEN')
            || str_contains($jabatanNama, 'LEKTOR')
            || str_contains($jabatanNama, 'ASISTEN AHLI')
            || str_contains($jabatanNama, 'GURU BESAR')
            || str_contains($jabatanNama, 'PROFESOR');
    }

    /**
     * Cek apakah pegawai adalah Tenaga Kependidikan (ASN Non-Dosen)
     */
    public function isTendik(): bool
    {
        return !$this->isNonAsn() && !$this->isDosen();
    }

    /**
     * Cek apakah pegawai memegang salah satu dari 15 Jabatan Pimpinan FKP UNRI
     */
    public function isPimpinan(): bool
    {
        $jabatanNama = strtoupper(trim((string)($this->jabatan->nama_jabatan ?? '')));

        if ($jabatanNama === '' || str_contains($jabatanNama, 'STAFF') || str_contains($jabatanNama, 'STAF')) {
            return false;
        }

        $pimpinanKeywords = [
            'DEKAN',
            'WAKIL DEKAN',
            'WADEK',
            'WD ',
            'KETUA JURUSAN',
            'KAJUR',
            'SEKRETARIS JURUSAN',
            'SEKJUR',
            'KOORDINATOR PRODI',
            'KOORPRODI',
            'KOORDINATOR PROGRAM STUDI',
            'KEPALA BAGIAN UMUM',
            'KABAG UMUM',
            'KABAG TU',
            'KA POKJA',
            'KEPALA POKJA',
            'KETUA POKJA',
            'KEPALA UPT',
            'KEPALA LABORATORIUM',
            'KEPALA LAB',
        ];

        foreach ($pimpinanKeywords as $kw) {
            if (str_contains($jabatanNama, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek apakah pegawai adalah Pranata Laboratorium Pendidikan (PLP) / Tenaga Laboran
     */
    public function isPlp(): bool
    {
        $jabatanNama = strtoupper(trim((string)($this->jabatan->nama_jabatan ?? '')));
        $unitNama = strtoupper(trim((string)($this->unitKerja->nama_unit ?? $this->unitKerja->nama_unit_kerja ?? $this->unitKerja->nama ?? '')));

        return str_contains($jabatanNama, 'PLP')
            || str_contains($jabatanNama, 'LABORAT')
            || str_contains($jabatanNama, 'LABORAN')
            || str_contains($jabatanNama, 'PRANATA LABORATORIUM')
            || str_contains($unitNama, 'LABORAT')
            || str_contains($unitNama, 'LABORATORIUM');
    }

    /**
     * Apakah pegawai wajib menyertakan PAK (Dosen atau PLP)
     */
    public function wajibPak(): bool
    {
        return $this->isDosen() || $this->isPlp();
    }

    /**
     * Evaluasi Kelengkapan 5 Persyaratan Usulan Kenaikan Pangkat (KP)
     */
    public function evaluasiSyaratKp(): array
    {
        // 1. SK Pangkat Terakhir
        $hasSkPangkat = (!empty($this->file_sk_pangkat_terakhir) && $this->file_sk_pangkat_terakhir !== '-') 
            || ($this->riwayatPangkat()->whereNotNull('file_sk')->where('file_sk', '!=', '')->where('file_sk', '!=', '-')->exists());
        $skPangkatUrl = $this->file_sk_pangkat_terakhir_url;
        if (!$skPangkatUrl) {
            $latestRp = $this->riwayatPangkat()->whereNotNull('file_sk')->where('file_sk', '!=', '')->where('file_sk', '!=', '-')->latest('tmt')->first();
            if ($latestRp && $latestRp->file_sk) {
                $skPangkatUrl = route('document.preview', ['path' => $latestRp->file_sk]);
            }
        }

        // 2. SKP 2 Tahun Terakhir (Evaluasi SKP tahun N dan N-1 atau minimal 2 arsip SKP dengan file)
        $skpRecords = $this->riwayatSkp()->orderBy('tahun', 'desc')->get();
        $skpValid = $skpRecords->filter(fn($s) => (!empty($s->file_evaluasi_skp) && $s->file_evaluasi_skp !== '-') || (!empty($s->file_rencana_skp) && $s->file_rencana_skp !== '-'));
        $hasSkp2Tahun = $skpValid->count() >= 2;

        // 3. Surat KGB Terakhir
        $hasSkKgb = !empty($this->file_sk_kgb_terakhir) && $this->file_sk_kgb_terakhir !== '-';
        $skKgbUrl = $this->file_sk_kgb_terakhir_url;

        // 4. Fotocopy KARPEG
        $hasKarpeg = !empty($this->file_karpeg) && $this->file_karpeg !== '-';
        $karpegUrl = $this->file_karpeg_url;

        // 5. PAK (Khusus Dosen & PLP)
        $isWajibPak = $this->wajibPak();
        $hasPak = (!empty($this->file_pak) && $this->file_pak !== '-') || (!empty($this->angka_kredit) && (float)$this->angka_kredit > 0);
        $pakUrl = $this->file_pak_url;

        $isLengkap = $hasSkPangkat && $hasSkp2Tahun && $hasSkKgb && $hasKarpeg && (!$isWajibPak || $hasPak);

        $syaratLengkapCount = ($hasSkPangkat ? 1 : 0) 
            + ($hasSkp2Tahun ? 1 : 0) 
            + ($hasSkKgb ? 1 : 0) 
            + ($hasKarpeg ? 1 : 0) 
            + ($isWajibPak ? ($hasPak ? 1 : 0) : 1);
        $totalSyarat = 5;

        return [
            'is_lengkap'         => $isLengkap,
            'skor'               => "$syaratLengkapCount / $totalSyarat",
            'is_wajib_pak'       => $isWajibPak,
            'sk_pangkat'         => [
                'status'   => $hasSkPangkat,
                'file_url' => $skPangkatUrl,
                'label'    => 'SK Pangkat Terakhir',
            ],
            'skp_2_tahun'        => [
                'status'   => $hasSkp2Tahun,
                'count'    => $skpValid->count(),
                'label'    => 'SKP 2 Tahun Terakhir',
                'records'  => $skpValid->take(2)->values(),
            ],
            'sk_kgb'             => [
                'status'   => $hasSkKgb,
                'file_url' => $skKgbUrl,
                'label'    => 'Surat KGB Terakhir',
            ],
            'karpeg'             => [
                'status'    => $hasKarpeg,
                'file_url'  => $karpegUrl,
                'no_karpeg' => $this->karpeg_karis_karsu,
                'label'     => 'Fotocopy KARPEG',
            ],
            'pak'                => [
                'wajib'        => $isWajibPak,
                'status'       => $hasPak,
                'file_url'     => $pakUrl,
                'angka_kredit' => $this->angka_kredit,
                'nomor_pak'    => $this->nomor_pak,
                'tanggal_pak'  => $this->tanggal_pak ? $this->tanggal_pak->format('d-m-Y') : null,
                'label'        => 'PAK (Penilaian Angka Kredit)',
            ],
        ];
    }

    /**
     * Local Scope: Pengurutan Daftar Urut Kepangkatan (DUK) Standar Regulasi
     * PP No. 15/1979 (PNS), UU No. 20/2023 (ASN), PP No. 49/2018 & Perpres No. 11/2024 (PPPK).
     * Kompatibel MySQL & SQLite (NULL selalu di akhir).
     */
    public function scopeOrderByDuk(Builder $query): Builder
    {
        return $query->leftJoin('golongan', 'pegawai.golongan_id', '=', 'golongan.id')
            ->leftJoin('jabatan', 'pegawai.jabatan_id', '=', 'jabatan.id')
            ->orderByRaw("CASE WHEN pegawai.status_pegawai IN ('Non Aktif', 'Pensiun') THEN 1 ELSE 0 END ASC")
            ->orderByRaw('COALESCE(golongan.urutan, 0) DESC')
            ->orderByRaw('CASE WHEN pegawai.tmt_pangkat_terakhir IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('pegawai.tmt_pangkat_terakhir', 'asc')
            ->orderByRaw('COALESCE(jabatan.kelas_jabatan, 0) DESC')
            ->orderByDesc('pegawai.mkg_tahun')
            ->orderByDesc('pegawai.mkg_bulan')
            ->orderByRaw('CASE WHEN pegawai.tmt_sk_pertama IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('pegawai.tmt_sk_pertama', 'asc')
            ->orderByRaw('CASE WHEN pegawai.tanggal_lahir IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('pegawai.tanggal_lahir', 'asc')
            ->orderBy('pegawai.nip', 'asc')
            ->orderBy('pegawai.nama', 'asc')
            ->select('pegawai.*');
    }

    /**
     * Helper sentral: Urutkan Collection Pegawai sesuai kriteria resmi DUK (\App\Support\DukOrdering)
     */
    public static function sortDukCollection(\Illuminate\Support\Collection $collection, bool $groupByCategory = false): \Illuminate\Support\Collection
    {
        return \App\Support\DukOrdering::sort($collection, $groupByCategory);
    }

    /**
     * Accessor: Hitung Batas Usia Pensiun (BUP) Pegawai sesuai Ketentuan BKN / UU ASN
     *
     * 70 Tahun: Guru Besar / Profesor, Peneliti/Perekayasa Ahli Utama
     * 65 Tahun: Dosen / Lektor Kepala / Asisten Ahli, Pejabat Fungsional Ahli Utama
     * 60 Tahun: Pejabat Pimpinan Tinggi (JPT), Fungsional Ahli Madya, Guru
     * 58 Tahun: Tenaga Kependidikan / Pelaksana / Ahli Pertama / Ahli Muda / Keterampilan
     */
    public function getBupAttribute(): int
    {
        if (!empty($this->batas_usia_pensiun)) {
            return (int) $this->batas_usia_pensiun;
        }

        $namaJabatan = is_object($this->jabatan) 
            ? ($this->jabatan->nama_jabatan ?? '') 
            : (string)($this->jabatan ?? '');
        $jabatan = strtolower($namaJabatan);
        $jenisJabatan = strtolower((string)($this->jenis_jabatan ?? ''));
        $jenisPegawai = strtolower((string)($this->jenis_pegawai ?? ''));

        // BUP 70 Tahun
        if (str_contains($jabatan, 'profesor') || str_contains($jabatan, 'guru besar') || 
            str_contains($jabatan, 'peneliti ahli utama') || str_contains($jabatan, 'perekayasa ahli utama')) {
            return 70;
        }

        // BUP 65 Tahun
        if (str_contains($jabatan, 'dosen') || str_contains($jabatan, 'lektor') || 
            str_contains($jabatan, 'asisten ahli') || str_contains($jabatan, 'ahli utama') || 
            $jenisPegawai === 'dosen') {
            return 65;
        }

        // BUP 60 Tahun
        if (str_contains($jabatan, 'guru') || str_contains($jabatan, 'ahli madya') || 
            str_contains($jabatan, 'kepala bagian') || str_contains($jabatan, 'kabag') ||
            str_contains($jabatan, 'fungsional madya') ||
            str_contains($jenisJabatan, 'pimpinan tinggi') || str_contains($jenisJabatan, 'jpt')) {
            return 60;
        }

        // Default: BUP 58 Tahun (Administrasi, Ahli Pertama, Ahli Muda, Keterampilan)
        return 58;
    }

    /**
     * Accessor: Dapatkan Tanggal Pensiun Resmi Faktual (hanya berlaku bagi ASN PNS/PPPK)
     */
    public function getTanggalPensiunCalculatedAttribute(): ?\Carbon\Carbon
    {
        if ($this->isNonAsn()) {
            return null;
        }

        if ($this->tanggal_pensiun) {
            return \Carbon\Carbon::parse($this->tanggal_pensiun);
        }

        if ($this->tanggal_lahir) {
            return \Carbon\Carbon::parse($this->tanggal_lahir)->addYears($this->bup);
        }

        return null;
    }
}