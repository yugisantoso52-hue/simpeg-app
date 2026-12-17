<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Golongan extends Model
{
    use HasFactory;

    protected $table = 'golongan';

    protected $fillable = [
        'nama_golongan',
        'nama_pangkat',
        'keterangan',
        'kategori',
        'urutan',
    ];

    public const PNS_ORDER_MAP = [
        'I/A' => 1, 'I/B' => 2, 'I/C' => 3, 'I/D' => 4,
        'II/A' => 5, 'II/B' => 6, 'II/C' => 7, 'II/D' => 8,
        'III/A' => 9, 'III/B' => 10, 'III/C' => 11, 'III/D' => 12,
        'IV/A' => 13, 'IV/B' => 14, 'IV/C' => 15, 'IV/D' => 16, 'IV/E' => 17,
    ];

    public const PPPK_ORDER_MAP = [
        'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5,
        'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10,
        'XI' => 11, 'XII' => 12, 'XIII' => 13, 'XIV' => 14, 'XV' => 15,
        'XVI' => 16, 'XVII' => 17,
    ];

    /**
     * Accessor: Nomor urutan kepangkatan PNS (I/a–IV/e) atau PPPK (I–XVII)
     */
    public function getUrutanAttribute(): int
    {
        if (isset($this->attributes['urutan']) && is_numeric($this->attributes['urutan'])) {
            return (int) $this->attributes['urutan'];
        }

        $nama = strtoupper(trim((string) ($this->nama_golongan ?? '')));

        if (isset(self::PNS_ORDER_MAP[$nama])) {
            return self::PNS_ORDER_MAP[$nama];
        }

        if (isset(self::PPPK_ORDER_MAP[$nama])) {
            return self::PPPK_ORDER_MAP[$nama];
        }

        return (int) ($this->id ?? 0);
    }

    public function isPppk(): bool
    {
        if (isset($this->attributes['kategori']) && $this->attributes['kategori'] !== null && $this->attributes['kategori'] !== '') {
            return strtoupper(trim((string) $this->attributes['kategori'])) === 'PPPK';
        }

        $nama = strtoupper(trim((string) ($this->nama_golongan ?? '')));
        return isset(self::PPPK_ORDER_MAP[$nama]);
    }

    public function scopePns($query)
    {
        return $query->where(function ($q) {
            $q->where('kategori', 'PNS')
              ->orWhereNull('kategori');
        });
    }

    public function scopePppk($query)
    {
        return $query->where('kategori', 'PPPK');
    }

    public function scopeOrdered($query)
    {
        return $query->orderByRaw('COALESCE(urutan, 999) ASC')->orderBy('id', 'asc');
    }

    protected static function booted()
    {
        static::saving(function (Golongan $model) {
            $nama = strtoupper(trim((string) ($model->nama_golongan ?? '')));

            if (empty($model->kategori)) {
                $model->kategori = isset(self::PPPK_ORDER_MAP[$nama]) ? 'PPPK' : 'PNS';
            } else {
                $model->kategori = strtoupper(trim((string) $model->kategori)) === 'PPPK' ? 'PPPK' : 'PNS';
            }

            if (empty($model->urutan)) {
                if (isset(self::PNS_ORDER_MAP[$nama])) {
                    $model->urutan = self::PNS_ORDER_MAP[$nama];
                } elseif (isset(self::PPPK_ORDER_MAP[$nama])) {
                    $model->urutan = self::PPPK_ORDER_MAP[$nama];
                }
            }
        });

        static::deleting(function ($model) {
            if ($model->pegawai()->where('status_pegawai', 'Aktif')->exists()) {
                throw new \Exception('Golongan ini sedang digunakan oleh pegawai aktif.');
            }
        });
    }

    /**
     * Relasi ke model Pegawai (One-to-Many)
     */
    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class);
    }
}
