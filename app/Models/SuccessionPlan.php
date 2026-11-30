<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuccessionPlan extends Model
{
    use HasFactory;

    protected $table = 'succession_plans';

    protected $fillable = [
        'jabatan_target_id',
        'pegawai_id',
        'tahun',
        'peringkat_prioritas',
        'match_score',
        'gap_analysis',
        'status_kesiapan',
        'status_nominasi',
        'catatan_komite',
        'created_by',
    ];

    protected $casts = [
        'tahun'               => 'integer',
        'peringkat_prioritas' => 'integer',
        'match_score'         => 'decimal:2',
        'gap_analysis'        => 'array',
    ];

    public function jabatanTarget(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_target_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeTahun($query, int $year)
    {
        return $query->where('tahun', $year);
    }

    public function scopeJabatan($query, int $jabatanId)
    {
        return $query->where('jabatan_target_id', $jabatanId);
    }

    public function scopeReadyNow($query)
    {
        return $query->where('status_kesiapan', 'Siap Sekarang');
    }

    /**
     * Badge warna status kesiapan suksesi
     */
    public function getKesiapanBadgeClassAttribute(): string
    {
        return match ($this->status_kesiapan) {
            'Siap Sekarang'           => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'Siap 1-2 Tahun'          => 'bg-blue-100 text-blue-800 border-blue-300',
            'Potensial Jangka Panjang'=> 'bg-amber-100 text-amber-800 border-amber-300',
            default                   => 'bg-gray-100 text-gray-700 border-gray-300',
        };
    }

    /**
     * Cek apakah kandidat telah ditetapkan oleh Pejabat Pembina Kepegawaian (PPK).
     */
    public function isDitetapkanPpk(): bool
    {
        return $this->status_nominasi === 'Ditetapkan PPK';
    }

    /**
     * Tentukan unit kerja target secara konsisten dari master jabatan target,
     * data Anjab jabatan target, atau unit kerja pegawai saat ini.
     */
    public function resolveTargetUnitKerjaId(): ?int
    {
        $jabatan = $this->relationLoaded('jabatanTarget')
            ? $this->jabatanTarget
            : $this->jabatanTarget()->first();

        if ($jabatan && $jabatan->unit_kerja_id) {
            return (int) $jabatan->unit_kerja_id;
        }

        $anjabUnitId = AnalisisJabatan::where('jabatan_id', $this->jabatan_target_id)
            ->whereNotNull('unit_kerja_id')
            ->orderByDesc('id')
            ->value('unit_kerja_id');

        if ($anjabUnitId) {
            return (int) $anjabUnitId;
        }

        $pegawai = $this->relationLoaded('pegawai') ? $this->pegawai : $this->pegawai()->first();

        return $pegawai?->unit_kerja_id ? (int) $pegawai->unit_kerja_id : null;
    }

    /**
     * Validasi kelayakan eksekusi mutasi/pelantikan untuk menghindari duplikasi proses
     * maupun ketidaksesuaian status kepegawaian BKN.
     */
    public function getExecutionBlockReason(): ?string
    {
        if (! $this->isDitetapkanPpk()) {
            return 'Pintasan mutasi/pelantikan hanya tersedia untuk kandidat berstatus Ditetapkan PPK.';
        }

        $pegawai = $this->relationLoaded('pegawai') ? $this->pegawai : $this->pegawai()->first();
        if (! $pegawai) {
            return 'Data pegawai kandidat tidak ditemukan.';
        }

        if ($pegawai->status_pegawai !== Pegawai::STATUS_AKTIF || ! $pegawai->isAsn()) {
            return 'Kandidat tidak memenuhi syarat (bukan ASN berstatus Aktif).';
        }

        $targetUnitId = $this->resolveTargetUnitKerjaId();
        if ((int) $pegawai->jabatan_id === (int) $this->jabatan_target_id
            && (! $targetUnitId || (int) $pegawai->unit_kerja_id === (int) $targetUnitId)) {
            return 'Kandidat sudah menduduki jabatan dan unit kerja target saat ini.';
        }

        $hasPendingPengajuan = PengajuanJabatan::where('pegawai_id', $this->pegawai_id)
            ->where('status', PengajuanJabatan::STATUS_MENUNGGU)
            ->exists();

        if ($hasPendingPengajuan) {
            return 'Terdapat usulan jabatan berstatus Menunggu Verifikasi yang sedang berjalan untuk kandidat ini.';
        }

        $hasFutureMutasi = MutasiPegawai::where('pegawai_id', $this->pegawai_id)
            ->whereDate('tmt', '>', now()->toDateString())
            ->exists();

        if ($hasFutureMutasi) {
            return 'Kandidat sudah memiliki jadwal mutasi/pelantikan mendatang yang masih berjalan.';
        }

        $hasExecutedTargetMutasi = MutasiPegawai::where('pegawai_id', $this->pegawai_id)
            ->where(function ($query) use ($targetUnitId) {
                $query->where('keterangan', 'like', "%Suksesi #{$this->id}%")
                    ->orWhere(function ($q) use ($targetUnitId) {
                        $q->where('jabatan_baru_id', $this->jabatan_target_id);
                        if ($targetUnitId) {
                            $q->where('unit_baru_id', $targetUnitId);
                        }
                        if ($this->created_at) {
                            $q->where('created_at', '>=', $this->created_at);
                        }
                    });
            })
            ->exists();

        if ($hasExecutedTargetMutasi) {
            return 'Proses mutasi/pelantikan untuk rencana suksesi ini sudah pernah dieksekusi.';
        }

        return null;
    }

    /**
     * Cek cepat apakah rencana suksesi dapat langsung diproses ke mutasi/pelantikan.
     */
    public function canExecuteMutasi(): bool
    {
        return $this->getExecutionBlockReason() === null;
    }
}
