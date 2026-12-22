<?php

namespace App\Services;

use App\Repositories\Contracts\DashboardRepositoryInterface;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    protected DashboardRepositoryInterface $dashboardRepository;

    /**
     * Dependency Injection DashboardRepository
     */
    public function __construct(DashboardRepositoryInterface $dashboardRepository) 
    {
        $this->dashboardRepository = $dashboardRepository;
    }

    /**
     * Statistik Dashboard (Cache 10 Menit)
     */
    public function statistics(): array
    {
        return Cache::remember('dashboard_statistics', now()->addMinutes(10), function () {
            return $this->dashboardRepository->getStatistics();
        });
    }

    /**
     * Grafik Golongan (Cache 10 Menit — simpan array primitif aman terhadap serializable_classes=false)
     */
    public function grafikGolongan()
    {
        $rows = $this->rememberPrimitiveArray('dashboard_grafik_golongan', now()->addMinutes(10), function () {
            return collect($this->dashboardRepository->getPegawaiPerGolongan())
                ->map(fn ($row) => is_array($row) ? [
                    'golongan' => (string) ($row['golongan'] ?? 'Tanpa Golongan'),
                    'total'    => (int) ($row['total'] ?? 0),
                ] : [
                    'golongan' => (string) ($row->golongan ?? 'Tanpa Golongan'),
                    'total'    => (int) ($row->total ?? 0),
                ])
                ->values()
                ->all();
        });

        return collect($rows);
    }

    /**
     * Grafik Pendidikan (Cache 10 Menit — simpan array primitif aman terhadap serializable_classes=false)
     */
    public function grafikPendidikan()
    {
        $rows = $this->rememberPrimitiveArray('dashboard_grafik_pendidikan', now()->addMinutes(10), function () {
            return collect($this->dashboardRepository->getPegawaiPerPendidikan())
                ->map(fn ($row) => [
                    'pendidikan_terakhir' => (string) (is_array($row) ? ($row['pendidikan_terakhir'] ?? '') : ($row->pendidikan_terakhir ?? '')),
                    'total'               => (int) (is_array($row) ? ($row['total'] ?? 0) : ($row->total ?? 0)),
                ])
                ->values()
                ->all();
        });

        return collect($rows)->map(fn ($row) => (object) $row)->values();
    }

    /**
     * Grafik Unit Kerja (Cache 10 Menit — simpan array primitif aman terhadap serializable_classes=false)
     */
    public function grafikUnit()
    {
        $rows = $this->rememberPrimitiveArray('dashboard_grafik_unit', now()->addMinutes(10), function () {
            return collect($this->dashboardRepository->getPegawaiPerUnit())
                ->map(fn ($row) => is_array($row) ? [
                    'unit'  => (string) ($row['unit'] ?? 'Tanpa Unit Kerja'),
                    'total' => (int) ($row['total'] ?? 0),
                ] : [
                    'unit'  => (string) ($row->unit ?? 'Tanpa Unit Kerja'),
                    'total' => (int) ($row->total ?? 0),
                ])
                ->values()
                ->all();
        });

        return collect($rows);
    }

    /**
     * Pegawai Baru (Real-time)
     */
    public function pegawaiBaru(int $limit = 5)
    {
        return $this->dashboardRepository->getPegawaiBaru($limit);
    }

    /**
     * Reminder KGB, KP, Satyalancana, dan Pensiun (Cache Ringan 3 Menit)
     *
     * Menyimpan payload sebagai array primitif murni (tanpa Collection / stdClass / Carbon)
     * agar kompatibel 100% dengan Laravel 12 cache `serializable_classes => false`
     * dan tidak pernah korup menjadi `__PHP_Incomplete_Class` saat cache hit.
     */
    public function reminder(): array
    {
        $keys = ['kgb', 'kp', 'pensiun', 'satyalancana', 'str_sip'];

        $computeFreshPrimitives = function () use ($keys): array {
            $raw = $this->dashboardRepository->getReminder();
            $normalized = [];

            foreach ($keys as $k) {
                $bucket = [];
                foreach (($raw[$k] ?? []) as $item) {
                    $arr = is_array($item) ? $item : (is_object($item) ? get_object_vars($item) : []);
                    $cleanRow = [];
                    foreach ($arr as $field => $value) {
                        if ($value instanceof \DateTimeInterface) {
                            $cleanRow[$field] = $value->format('Y-m-d');
                        } elseif (is_scalar($value) || $value === null) {
                            $cleanRow[$field] = $value;
                        }
                    }
                    $bucket[] = $cleanRow;
                }
                $normalized[$k] = $bucket;
            }

            return $normalized;
        };

        $cached = null;
        $needsRecompute = false;

        try {
            $cached = Cache::get('dashboard_reminder');
        } catch (\Throwable $e) {
            $needsRecompute = true;
        }

        if (!$needsRecompute && $this->isValidReminderPrimitivePayload($cached, $keys)) {
            $payload = $cached;
        } else {
            // Hapus cache lama yang kosong / korup (__PHP_Incomplete_Class) lalu hitung ulang secara utuh
            Cache::forget('dashboard_reminder');
            $payload = $computeFreshPrimitives();
            try {
                Cache::put('dashboard_reminder', $payload, now()->addMinutes(3));
            } catch (\Throwable $e) {
                // Tetap kembalikan data segar meskipun write cache gagal
            }
        }

        $hydrated = [];
        foreach ($keys as $k) {
            $hydrated[$k] = collect($payload[$k] ?? [])
                ->map(fn ($row) => (object) $row)
                ->values();
        }

        return $hydrated;
    }

    /**
     * Validasi bahwa payload cache reminder adalah array primitif murni tanpa objek korup.
     */
    protected function isValidReminderPrimitivePayload(mixed $payload, array $keys): bool
    {
        if (!is_array($payload)) {
            return false;
        }

        foreach ($keys as $k) {
            if (!array_key_exists($k, $payload) || !is_array($payload[$k])) {
                return false;
            }
            foreach ($payload[$k] as $row) {
                if (!is_array($row)) {
                    return false;
                }
                foreach ($row as $value) {
                    if ($value !== null && !is_scalar($value)) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Helper cache aman terhadap `serializable_classes => false`:
     * hanya menyimpan array 2D primitif; jika cache lama korup/bukan array primitif,
     * hapus lalu hitung ulang dan simpan ulang (tidak pernah mengembalikan kosong diam-diam).
     */
    protected function rememberPrimitiveArray(string $key, \DateTimeInterface $ttl, callable $resolver): array
    {
        $cached = null;
        try {
            $cached = Cache::get($key);
        } catch (\Throwable $e) {
            $cached = null;
        }

        if ($this->isPurePrimitiveRowList($cached)) {
            return $cached;
        }

        Cache::forget($key);
        $fresh = $resolver();
        try {
            Cache::put($key, $fresh, $ttl);
        } catch (\Throwable $e) {
            // Abaikan error tulis cache
        }

        return $fresh;
    }

    protected function isPurePrimitiveRowList(mixed $value): bool
    {
        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $row) {
            if (!is_array($row)) {
                return false;
            }
            foreach ($row as $cell) {
                if ($cell !== null && !is_scalar($cell)) {
                    return false;
                }
            }
        }

        return true;
    }
}