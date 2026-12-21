<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\EmployeeAttendanceLocation;
use App\Models\Pegawai;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const MAX_ALLOWED_RADIUS_METERS = 75.0;
    public const MAX_ALLOWED_ACCURACY_METERS = 5000.0; // Toleransi akurasi sensor GPS indoor/Wi-Fi selama jarak berada di dalam radius 75m
    public const ATTENDANCE_TOKEN_TTL_SECONDS = 60; // Token kedaluwarsa dalam 60 detik
    
    // Ketentuan Jam Kerja ASN Universitas Riau (37,5 Jam/Minggu, 7,5 Jam/Hari Efektif)
    public const WORK_START_TIME = '07:30:00';
    public const WORK_END_MON_THU = '16:00:00';
    public const WORK_END_FRI = '16:30:00';
    public const BREAK_START_MON_THU = '12:00:00';
    public const BREAK_END_MON_THU = '13:00:00';
    public const BREAK_START_FRI = '11:45:00';
    public const BREAK_END_FRI = '13:15:00';
    public const STANDARD_WORK_MINUTES = 450; // 7,5 jam = 450 menit kerja efektif
    public const DEFAULT_LATE_TIME = '07:30:00';

    /**
     * Haversine Formula untuk menghitung jarak antara 2 titik koordinat (meter).
     * Menggunakan jari-jari bumi R = 6.371.000 meter.
     */
    public function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // Radius bumi dalam meter

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
            cos($latFrom) * cos($latTo) *
            sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }

    /**
     * Ambil atau buat record titik lokasi acuan untuk karyawan/user.
     */
    public function getOrCreateLocation(User $user): EmployeeAttendanceLocation
    {
        return EmployeeAttendanceLocation::firstOrCreate(
            ['user_id' => $user->id],
            [
                'wfo_latitude' => null,
                'wfo_longitude' => null,
                'wfo_locked_at' => null,
                'wfh_latitude' => null,
                'wfh_longitude' => null,
                'wfh_locked_at' => null,
            ]
        );
    }

    /**
     * Generate single-use anti-replay attendance token with 60s TTL.
     */
    public function generateAttendanceToken(User $user): string
    {
        $token = Str::random(40);
        Cache::put("att_token_{$user->id}_{$token}", true, self::ATTENDANCE_TOKEN_TTL_SECONDS);
        return $token;
    }

    /**
     * Validate and immediately burn the anti-replay token.
     */
    public function validateAndBurnToken(User $user, ?string $token): bool
    {
        if (empty($token)) {
            return false;
        }
        $key = "att_token_{$user->id}_{$token}";
        if (Cache::has($key)) {
            Cache::forget($key);
            return true;
        }
        return false;
    }

    /**
     * Generate kunci tanda tangan harian khusus user untuk membuktikan integritas presensi Offline PWA.
     */
    public function generateOfflineSigningKey(User $user, ?string $date = null): string
    {
        $dateStr = $date ?? Carbon::now('Asia/Jakarta')->toDateString();
        $secret  = (string) config('app.key', 'sikap-fkp-unri-offline-secret');
        return hash_hmac('sha256', "sikap_offline_att:{$user->id}:{$dateStr}", $secret);
    }

    /**
     * Hitung SHA-256 Proof Hash atas parameter kritikal presensi offline.
     */
    public function computeOfflineProofHash(
        string $signingKey,
        string $type,
        string $action,
        float $latitude,
        float $longitude,
        int $capturedAtSec,
        string $deviceFingerprint
    ): string {
        $latStr = number_format($latitude, 6, '.', '');
        $lngStr = number_format($longitude, 6, '.', '');
        $canonical = "{$signingKey}|" . strtolower($type) . "|{$action}|{$latStr}|{$lngStr}|{$capturedAtSec}|{$deviceFingerprint}";
        return hash('sha256', $canonical);
    }

    /**
     * Validasi bukti kriptografi presensi offline & bakar hash agar tidak bisa di-replay.
     */
    public function validateAndBurnOfflineProof(User $user, array $payload, string $type, string $action, int $capturedAtSec, Carbon $capturedTime): bool
    {
        $proofHash = (string) ($payload['offline_proof_hash'] ?? '');
        if (strlen($proofHash) !== 64) {
            return false;
        }

        $signingKey = $this->generateOfflineSigningKey($user, $capturedTime->toDateString());
        $expectedHash = $this->computeOfflineProofHash(
            $signingKey,
            $type,
            $action,
            (float) $payload['latitude'],
            (float) $payload['longitude'],
            $capturedAtSec,
            (string) ($payload['device_fingerprint'] ?? '')
        );

        if (!hash_equals($expectedHash, strtolower($proofHash))) {
            return false;
        }

        $replayCacheKey = "att_offline_burned_{$user->id}_{$expectedHash}";
        if (Cache::has($replayCacheKey)) {
            return false;
        }

        // Bakar bukti offline selama 24 jam agar tidak bisa dikirim berulang (Anti-Replay)
        Cache::put($replayCacheKey, true, 86400);
        return true;
    }

    /**
     * Proses Presensi (Check-in atau Check-out), mendukung Mode Real-Time Online & PWA Offline-First Sync
     */
    public function processAttendance(User $user, array $payload): Attendance
    {
        $now = Carbon::now('Asia/Jakarta');
        $isOfflineSync = !empty($payload['is_offline_sync']);

        $type = strtolower($payload['attendance_type'] ?? 'wfo');
        if (!in_array($type, ['wfo', 'wfh'])) {
            throw ValidationException::withMessages([
                'attendance_type' => 'Tipe presensi tidak valid. Pilih WFO atau WFH.',
            ]);
        }

        // 2. Pilar 1: Sensor Geolocation & Mock Check
        $accuracy = isset($payload['accuracy']) ? (float) $payload['accuracy'] : null;
        if ($accuracy === null || $accuracy <= 0) {
            throw ValidationException::withMessages([
                'accuracy' => 'Presensi ditolak: Sinyal sensor GPS tidak valid atau terdeteksi penggunaan Mock/Fake GPS emulator (akurasi <= 0 meter).',
            ]);
        }
        if ($accuracy > self::MAX_ALLOWED_ACCURACY_METERS) {
            throw ValidationException::withMessages([
                'accuracy' => "Presensi ditolak: Sinyal lokasi perangkat terlalu lemah ({$accuracy} meter). Pastikan layanan Lokasi/GPS perangkat aktif.",
            ]);
        }

        $isMock = !empty($payload['is_mock']);
        if ($isMock) {
            throw ValidationException::withMessages([
                'is_mock' => 'Presensi ditolak: Terdeteksi manipulasi peramban / otomasi emulator / Fake GPS (Mock Location Provider).',
            ]);
        }

        // 3. Pilar 2: Verifikasi Kamera Langsung (1-Click Live Selfie)
        $livenessVerified = array_key_exists('liveness_verified', $payload) ? (bool) $payload['liveness_verified'] : true;
        $livenessChallenge = $payload['liveness_challenge'] ?? 'live_camera';
        $faceSimilarityScore = isset($payload['face_similarity_score']) ? (float) $payload['face_similarity_score'] : 100.0;

        if (!$livenessVerified) {
            throw ValidationException::withMessages([
                'liveness_verified' => 'Presensi ditolak: Kamera langsung belum terverifikasi.',
            ]);
        }

        $latitude = (float) $payload['latitude'];
        $longitude = (float) $payload['longitude'];
        $photoBase64 = $payload['photo'] ?? null;
        $notes = $payload['notes'] ?? null;

        if (empty($photoBase64)) {
            throw ValidationException::withMessages([
                'photo' => 'Foto selfie wajib diambil langsung melalui kamera.',
            ]);
        }

        $today = $now->toDateString();
        $existingAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->first();

        // Tentukan aksi: check_in atau check_out
        $action = $payload['action'] ?? null;
        if (!$action) {
            $action = (!$existingAttendance || !$existingAttendance->check_in_time) ? 'check_in' : 'check_out';
        }

        // 1. Validasi Token Online vs Bukti Kriptografi Offline-First PWA
        $effectiveTime = $now;
        if ($isOfflineSync) {
            $rawCaptured = $payload['offline_captured_at'] ?? null;
            if (empty($rawCaptured) || !is_numeric($rawCaptured)) {
                throw ValidationException::withMessages([
                    'offline_captured_at' => 'Waktu perekaman presensi offline tidak valid.',
                ]);
            }

            $capturedAtSec = (int) ($rawCaptured > 10000000000 ? floor($rawCaptured / 1000) : $rawCaptured);
            $capturedTime  = Carbon::createFromTimestamp($capturedAtSec, 'Asia/Jakarta');

            // Waktu tangkap offline tidak boleh berada di masa depan (> 60 detik dari waktu server)
            // dan wajib berada pada tanggal hari kerja yang sama (maksimal 14 jam ke belakang)
            if ($capturedTime->timestamp > ($now->timestamp + 60)) {
                throw ValidationException::withMessages([
                    'offline_captured_at' => 'Presensi offline ditolak: Waktu perekaman perangkat melampaui waktu server resmi.',
                ]);
            }

            if ($capturedTime->toDateString() !== $today || ($now->timestamp - $capturedTime->timestamp) > 50400) {
                throw ValidationException::withMessages([
                    'offline_captured_at' => 'Presensi offline telah kedaluwarsa (melebihi batas hari kerja yang sama).',
                ]);
            }

            if (!$this->validateAndBurnOfflineProof($user, $payload, $type, $action, $capturedAtSec, $capturedTime)) {
                throw ValidationException::withMessages([
                    'offline_proof_hash' => 'Presensi offline ditolak: Tanda tangan kriptografi (Offline Proof Hash) tidak sah, telah dimodifikasi, atau sudah pernah disinkronkan.',
                ]);
            }

            $effectiveTime = $capturedTime;
            $syncNote = "[PWA Offline Sync: Direkam {$capturedTime->format('H:i')} WIB, Tersinkron {$now->format('H:i')} WIB]";
            $notes = $notes ? "{$notes} {$syncNote}" : $syncNote;
        } else {
            // Mode Online Real-Time: Anti-Replay Token (Single Use, 60s TTL)
            $token = $payload['token'] ?? null;
            if (!$this->validateAndBurnToken($user, $token)) {
                throw ValidationException::withMessages([
                    'token' => 'Sesi presensi telah kedaluwarsa atau token tidak valid (Anti-Replay Protection). Silakan refresh halaman dan lakukan presensi kembali.',
                ]);
            }

            // Validasi Anti-Tamper Waktu Perangkat (Timestamp Tamper Detection)
            if (!empty($payload['client_timestamp'])) {
                $clientTimeSec = (int) ($payload['client_timestamp'] > 10000000000 ? ($payload['client_timestamp'] / 1000) : $payload['client_timestamp']);
                $timeDifference = abs($now->timestamp - $clientTimeSec);
                if ($timeDifference > 300) { // Toleransi maksimal 5 menit
                    throw ValidationException::withMessages([
                        'client_timestamp' => 'Presensi ditolak: Waktu pada perangkat smartphone/browser Anda tidak sinkron dengan waktu server resmi (selisih ' . round($timeDifference / 60, 1) . ' menit). Pastikan jam perangkat diatur ke "Otomatis / Waktu Jaringan".',
                    ]);
                }
            }
        }

        if ($action === 'check_out') {
            if (!$existingAttendance) {
                throw ValidationException::withMessages([
                    'action' => 'Anda belum melakukan check-in hari ini.',
                ]);
            }
            if ($existingAttendance->check_out_time) {
                throw ValidationException::withMessages([
                    'action' => 'Anda sudah melakukan check-out hari ini pada ' . Carbon::parse($existingAttendance->check_out_time)->timezone('Asia/Jakarta')->translatedFormat('H:i') . ' WIB.',
                ]);
            }
        }

        // 4. Pilar 3: Integritas Perangkat (Anti-Titip Absen & Impossible Travel)
        $deviceFingerprint = $payload['device_fingerprint'] ?? null;
        $devicePlatform = $payload['device_platform'] ?? null;
        $altitude = isset($payload['altitude']) ? (float) $payload['altitude'] : null;
        $speed = isset($payload['speed']) ? (float) $payload['speed'] : null;
        $ipAddress = request()->ip();
        $userAgent = request()->userAgent();

        $isSuspicious = false;
        $suspiciousReasons = [];

        // Deteksi Multi-Akun pada 1 Perangkat di Hari yang Sama
        if ($deviceFingerprint) {
            $deviceCollisions = Attendance::whereDate('attendance_date', $today)
                ->where('device_fingerprint', $deviceFingerprint)
                ->where('user_id', '!=', $user->id)
                ->with('user')
                ->get();

            if ($deviceCollisions->isNotEmpty()) {
                $collidingNames = $deviceCollisions->pluck('user.name')->filter()->unique()->implode(', ');
                $isSuspicious = true;
                $suspiciousReasons[] = "Indikasi Multi-Akun / Titip Absen: Perangkat ini digunakan oleh pegawai lain ({$collidingNames}) pada hari yang sama.";
            }
        }

        // Deteksi Impossible Travel saat Check-out
        if ($action === 'check_out' && $existingAttendance && $existingAttendance->check_in_time && $existingAttendance->check_in_latitude && $existingAttendance->check_in_longitude) {
            $distanceFromCheckIn = $this->calculateDistance(
                (float) $existingAttendance->check_in_latitude,
                (float) $existingAttendance->check_in_longitude,
                $latitude,
                $longitude
            );
            $secondsElapsed = Carbon::parse($existingAttendance->check_in_time)->diffInSeconds($effectiveTime);
            if ($secondsElapsed > 0) {
                $speedKmh = ($distanceFromCheckIn / 1000) / ($secondsElapsed / 3600);
                // Jarak > 2 km dengan rata-rata kecepatan > 120 km/jam
                if ($distanceFromCheckIn > 2000 && $speedKmh > 120) {
                    $isSuspicious = true;
                    $minutesElapsed = max(1, round($secondsElapsed / 60));
                    $suspiciousReasons[] = "Impossible Travel: Terdeteksi perpindahan jarak " . round($distanceFromCheckIn) . " m dalam {$minutesElapsed} menit (kecepatan " . round($speedKmh, 1) . " km/jam).";
                }
            }
        }

        $suspiciousReasonText = !empty($suspiciousReasons) ? implode("\n", $suspiciousReasons) : null;

        // Ambil data titik acuan user
        $location = $this->getOrCreateLocation($user);
        $isLocked = $location->isLocked($type);
        $distanceMeters = 0.0;
        $justLocked = false;

        // Mekanisme One-Time Lock
        if (!$isLocked) {
            // Belum terkunci: koordinat saat ini otomatis dikunci sebagai titik acuan tetap
            if ($type === 'wfh') {
                $location->wfh_latitude = $latitude;
                $location->wfh_longitude = $longitude;
                $location->wfh_locked_at = $effectiveTime;
            } else {
                $location->wfo_latitude = $latitude;
                $location->wfo_longitude = $longitude;
                $location->wfo_locked_at = $effectiveTime;
            }
            $location->save();

            $distanceMeters = 0.0;
            $justLocked = true;
        } else {
            // Sudah terkunci: validasi radius toleransi maksimal 75 meter
            $refCoords = $location->getCoordinates($type);
            $distanceMeters = $this->calculateDistance(
                $latitude,
                $longitude,
                $refCoords['latitude'],
                $refCoords['longitude']
            );

            if ($distanceMeters > self::MAX_ALLOWED_RADIUS_METERS) {
                $unitTypeLabel = $type === 'wfh' ? 'Titik WFH' : 'Titik Kantor (WFO)';
                throw ValidationException::withMessages([
                    'radius' => "Anda berada di luar radius presensi {$unitTypeLabel} (Jarak: {$distanceMeters} meter. Maksimal: " . self::MAX_ALLOWED_RADIUS_METERS . " meter). Silakan mendekat ke lokasi acuan.",
                ]);
            }
        }

        // Simpan foto selfie Base64 ke disk storage
        $photoPath = $this->saveBase64Photo($photoBase64, $user->id, $action);

        return DB::transaction(function () use (
            $user, $type, $today, $action, $latitude, $longitude, $distanceMeters,
            $photoPath, $notes, $existingAttendance, $effectiveTime,
            $ipAddress, $userAgent, $accuracy, $altitude, $speed, $isMock,
            $livenessVerified, $livenessChallenge, $faceSimilarityScore,
            $deviceFingerprint, $devicePlatform, $isSuspicious, $suspiciousReasonText
        ) {
            if ($action === 'check_in') {
                if ($existingAttendance) {
                    // Update check-in jika belum check out
                    $existingAttendance->update([
                        'attendance_type' => $type,
                        'check_in_time' => $effectiveTime,
                        'check_in_latitude' => $latitude,
                        'check_in_longitude' => $longitude,
                        'check_in_distance_meters' => $distanceMeters,
                        'check_in_photo_path' => $photoPath,
                        'status' => $this->determineStatus($effectiveTime),
                        'notes' => $notes ?: $existingAttendance->notes,
                        'ip_address' => $ipAddress,
                        'user_agent' => $userAgent,
                        'gps_accuracy' => $accuracy,
                        'gps_altitude' => $altitude,
                        'gps_speed' => $speed,
                        'is_mock_location' => $isMock,
                        'liveness_verified' => $livenessVerified,
                        'liveness_challenge' => $livenessChallenge,
                        'face_similarity_score' => $faceSimilarityScore,
                        'device_fingerprint' => $deviceFingerprint,
                        'device_platform' => $devicePlatform,
                        'is_suspicious' => $existingAttendance->is_suspicious || $isSuspicious,
                        'suspicious_reason' => trim(($existingAttendance->suspicious_reason ? $existingAttendance->suspicious_reason . "\n" : '') . ($suspiciousReasonText ?? '')),
                    ]);
                    return $existingAttendance;
                }

                return Attendance::create([
                    'user_id' => $user->id,
                    'attendance_type' => $type,
                    'attendance_date' => $today,
                    'check_in_time' => $effectiveTime,
                    'check_in_latitude' => $latitude,
                    'check_in_longitude' => $longitude,
                    'check_in_distance_meters' => $distanceMeters,
                    'check_in_photo_path' => $photoPath,
                    'status' => $this->determineStatus($effectiveTime),
                    'notes' => $notes,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'gps_accuracy' => $accuracy,
                    'gps_altitude' => $altitude,
                    'gps_speed' => $speed,
                    'is_mock_location' => $isMock,
                    'liveness_verified' => $livenessVerified,
                    'liveness_challenge' => $livenessChallenge,
                    'face_similarity_score' => $faceSimilarityScore,
                    'device_fingerprint' => $deviceFingerprint,
                    'device_platform' => $devicePlatform,
                    'is_suspicious' => $isSuspicious,
                    'suspicious_reason' => $suspiciousReasonText,
                ]);
            }

            // Check-out
            $existingAttendance->update([
                'check_out_time' => $effectiveTime,
                'check_out_latitude' => $latitude,
                'check_out_longitude' => $longitude,
                'check_out_distance_meters' => $distanceMeters,
                'check_out_photo_path' => $photoPath,
                'notes' => $notes ? ($existingAttendance->notes ? $existingAttendance->notes . ' | ' . $notes : $notes) : $existingAttendance->notes,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'gps_accuracy' => $accuracy,
                'gps_altitude' => $altitude,
                'gps_speed' => $speed,
                'is_mock_location' => $isMock,
                'liveness_verified' => $livenessVerified,
                'liveness_challenge' => $livenessChallenge,
                'face_similarity_score' => $faceSimilarityScore,
                'device_fingerprint' => $deviceFingerprint,
                'device_platform' => $devicePlatform,
                'is_suspicious' => $existingAttendance->is_suspicious || $isSuspicious,
                'suspicious_reason' => trim(($existingAttendance->suspicious_reason ? $existingAttendance->suspicious_reason . "\n" : '') . ($suspiciousReasonText ?? '')),
            ]);

            return $existingAttendance;
        });
    }

    /**
     * Dapatkan rincian jadwal kerja resmi ASN UNRI berdasarkan tanggal tertentu.
     * - Senin - Kamis: 07:30 - 16:00 (Istirahat 12:00 - 13:00)
     * - Jumat: 07:30 - 16:30 (Istirahat 11:45 - 13:15)
     */
    public static function getScheduleForDate(Carbon $date): array
    {
        $dateStr = $date->toDateString();
        $isFriday = ($date->dayOfWeek === Carbon::FRIDAY);

        $start = Carbon::parse($dateStr . ' ' . self::WORK_START_TIME, 'Asia/Jakarta');
        $end = Carbon::parse($dateStr . ' ' . ($isFriday ? self::WORK_END_FRI : self::WORK_END_MON_THU), 'Asia/Jakarta');
        $breakStart = Carbon::parse($dateStr . ' ' . ($isFriday ? self::BREAK_START_FRI : self::BREAK_START_MON_THU), 'Asia/Jakarta');
        $breakEnd = Carbon::parse($dateStr . ' ' . ($isFriday ? self::BREAK_END_FRI : self::BREAK_END_MON_THU), 'Asia/Jakarta');

        return [
            'is_friday' => $isFriday,
            'start' => $start,
            'end' => $end,
            'break_start' => $breakStart,
            'break_end' => $breakEnd,
            'break_duration_minutes' => (int) $breakStart->diffInMinutes($breakEnd),
            'target_work_minutes' => self::STANDARD_WORK_MINUTES,
        ];
    }

    /**
     * Hitung durasi keterlambatan masuk (menit lewat dari 07:30 WIB)
     */
    public static function calculateLateMinutes(Carbon $checkInTime): int
    {
        $in = $checkInTime->copy()->timezone('Asia/Jakarta');
        $schedule = self::getScheduleForDate($in);
        if ($in->greaterThan($schedule['start'])) {
            return (int) $schedule['start']->diffInMinutes($in);
        }
        return 0;
    }

    /**
     * Hitung durasi pulang sebelum waktunya / PSW (menit sebelum 16:00 atau 16:30 WIB)
     */
    public static function calculateEarlyLeaveMinutes(Carbon $checkOutTime, Carbon $date): int
    {
        $out = $checkOutTime->copy()->timezone('Asia/Jakarta');
        $schedule = self::getScheduleForDate($date);
        if ($out->lessThan($schedule['end'])) {
            return (int) $out->diffInMinutes($schedule['end']);
        }
        return 0;
    }

    /**
     * Hitung durasi jam kerja efektif dalam detik.
     * Mengurangkan potongan irisan jam istirahat resmi jika rentang presensi melintasinya.
     */
    public static function calculateEffectiveWorkSeconds(Carbon $in, Carbon $out): int
    {
        $inJkt = $in->copy()->timezone('Asia/Jakarta');
        $outJkt = $out->copy()->timezone('Asia/Jakarta');

        if ($outJkt->lessThanOrEqualTo($inJkt)) {
            return 0;
        }

        $grossSeconds = $inJkt->diffInSeconds($outJkt);
        $schedule = self::getScheduleForDate($inJkt);

        $breakStart = $schedule['break_start'];
        $breakEnd = $schedule['break_end'];

        // Overlap antara rentang kerja [$inJkt, $outJkt] dan rentang istirahat [$breakStart, $breakEnd]
        $overlapStart = $inJkt->greaterThan($breakStart) ? $inJkt : $breakStart;
        $overlapEnd = $outJkt->lessThan($breakEnd) ? $outJkt : $breakEnd;

        $breakSeconds = 0;
        if ($overlapEnd->greaterThan($overlapStart)) {
            $breakSeconds = $overlapStart->diffInSeconds($overlapEnd);
        }

        return max(0, $grossSeconds - $breakSeconds);
    }

    /**
     * Tentukan status kehadiran (Hadir Tepat Waktu vs Terlambat).
     * Terlambat jika check-in melewati jam 07:30:00 WIB.
     */
    public function determineStatus(Carbon $time): string
    {
        $timeInJakarta = $time->copy()->timezone('Asia/Jakarta');
        $schedule = self::getScheduleForDate($timeInJakarta);
        return $timeInJakarta->greaterThan($schedule['start']) ? 'late' : 'present';
    }

    /**
     * Decode dan simpan gambar base64 ke disk public storage.
     * Path format: attendances/YYYY-MM-DD/user_{id}_{action}_{timestamp}.jpg
     */
    public function saveBase64Photo(string $base64String, int $userId, string $action): string
    {
        // Bersihkan header Data URL jika ada (e.g. data:image/jpeg;base64,...)
        if (preg_match('/^data:image\/(\w+);base64,/', $base64String, $type)) {
            $base64String = substr($base64String, strpos($base64String, ',') + 1);
            $extension = strtolower($type[1]);
            if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'])) {
                $extension = 'jpg';
            }
        } else {
            $extension = 'jpg';
        }

        $imageData = base64_decode($base64String);
        if ($imageData === false) {
            throw ValidationException::withMessages([
                'photo' => 'Format foto selfie tidak valid atau berkas rusak.',
            ]);
        }

        $dateFolder = Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $fileName = "attendances/{$dateFolder}/user_{$userId}_{$action}_" . time() . '_' . Str::random(6) . ".{$extension}";

        Storage::disk('public')->put($fileName, $imageData);

        return $fileName;
    }

    /**
     * Reset titik koordinat acuan (WFO, WFH, atau keduanya) oleh Admin/HR.
     */
    public function resetLocation(int $userId, string $type = 'all'): EmployeeAttendanceLocation
    {
        $user = User::findOrFail($userId);
        $location = $this->getOrCreateLocation($user);

        $type = strtolower($type);
        if ($type === 'wfo') {
            $location->wfo_latitude = null;
            $location->wfo_longitude = null;
            $location->wfo_locked_at = null;
        } elseif ($type === 'wfh') {
            $location->wfh_latitude = null;
            $location->wfh_longitude = null;
            $location->wfh_locked_at = null;
        } else {
            $location->wfo_latitude = null;
            $location->wfo_longitude = null;
            $location->wfo_locked_at = null;
            $location->wfh_latitude = null;
            $location->wfh_longitude = null;
            $location->wfh_locked_at = null;
        }

        $location->save();
        return $location;
    }

    /**
     * Filter presensi untuk panel rekap Admin & Pimpinan
     */
    public function filterAttendances(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Attendance::with(['user.pegawai.unitKerja', 'user.pegawai.jabatan'])
            ->latest('attendance_date')
            ->latest('check_in_time');

        if (isset($filters['bawahan_ids']) && is_array($filters['bawahan_ids'])) {
            $query->whereHas('user', function ($q) use ($filters) {
                $q->whereIn('pegawai_id', $filters['bawahan_ids']);
            });
        }

        if (!empty($filters['kategori']) && $filters['kategori'] !== 'all') {
            $kat = $filters['kategori'];
            $query->whereHas('user.pegawai', function ($q) use ($kat) {
                if ($kat === 'dosen') $q->dosen();
                elseif ($kat === 'tendik') $q->tendik();
                elseif ($kat === 'phl') $q->phl();
            });
        }

        if (!empty($filters['date'])) {
            $query->whereDate('attendance_date', $filters['date']);
        }

        if (!empty($filters['date_start']) && !empty($filters['date_end'])) {
            $query->whereBetween('attendance_date', [$filters['date_start'], $filters['date_end']]);
        }

        if (!empty($filters['attendance_type'])) {
            $query->where('attendance_type', $filters['attendance_type']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                   ->orWhere('email', 'like', "%{$search}%")
                   ->orWhereHas('pegawai', function ($qp) use ($search) {
                       $qp->where('nama', 'like', "%{$search}%")
                           ->orWhere('nip', 'like', "%{$search}%");
                   });
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Statistik Presensi Hari Ini
     */
    public function todayStatistics(?array $bawahanIds = null): array
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $pegawaiQuery = Pegawai::query();
        $attQuery = Attendance::whereDate('attendance_date', $today);

        if ($bawahanIds !== null) {
            $pegawaiQuery->whereIn('id', $bawahanIds);
            $attQuery->whereHas('user', fn($q) => $q->whereIn('pegawai_id', $bawahanIds));
        }

        $totalPegawai = $pegawaiQuery->count();
        if ($bawahanIds === null && $totalPegawai === 0) {
            $totalPegawai = User::count();
        }

        $totalUsers = $bawahanIds !== null ? $totalPegawai : User::count();
        $presentCount = (clone $attQuery)->count();
        $wfoCount = (clone $attQuery)->where('attendance_type', 'wfo')->count();
        $wfhCount = (clone $attQuery)->where('attendance_type', 'wfh')->count();
        $lateCount = (clone $attQuery)->where('status', 'late')->count();
        $suspiciousCount = Schema::hasColumn('attendances', 'is_suspicious')
            ? (clone $attQuery)->where('is_suspicious', true)->count()
            : 0;

        $cutiQuery = \App\Models\PengajuanCuti::where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today);
        if ($bawahanIds !== null) {
            $cutiQuery->whereIn('pegawai_id', $bawahanIds);
        }
        $cutiCount = $cutiQuery->distinct('pegawai_id')->count('pegawai_id');

        return [
            'total_users' => $totalPegawai,
            'total_pegawai' => $totalPegawai,
            'total_user_accounts' => $totalUsers,
            'total_present' => $presentCount,
            'total_wfo' => $wfoCount,
            'total_wfh' => $wfhCount,
            'total_late' => $lateCount,
            'total_cuti' => $cutiCount,
            'total_suspicious' => $suspiciousCount,
        ];
    }

    /**
     * Dapatkan Data Log Harian Terstruktur Per Pegawai (Model A: Accordion Lipatan Pegawai)
     * Mengelompokkan presensi per pegawai selama 1 bulan kerja (Senin - Jumat resmi, Sabtu & Minggu kondisional)
     * Terintegrasi pemisahan Dosen, Tendik, PHL serta status E-Cuti
     */
    public function getDailyAccordionData(
        int $month,
        int $year,
        ?string $kategori = 'all',
        ?string $search = null,
        ?array $bawahanIds = null,
        int $perPage = 10
    ): array {
        $startOfMonth = Carbon::createFromDate($year, $month, 1, 'Asia/Jakarta')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;
        $now = Carbon::now('Asia/Jakarta');
        $todayDateStr = $now->toDateString();

        // 1. Hitung total hari kerja resmi (Senin - Jumat) di bulan ini
        $officialWorkDaysInMonth = 0;
        $workDaysUpToToday = 0;
        $monthDaysMeta = [];

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date = Carbon::createFromDate($year, $month, $d, 'Asia/Jakarta');
            $dateStr = $date->toDateString();
            $isWeekend = $date->isWeekend();
            $isFuture = $date->isAfter($now->endOfDay());
            $isToday = ($dateStr === $todayDateStr);

            if (!$isWeekend) {
                $officialWorkDaysInMonth++;
                if (!$isFuture) {
                    $workDaysUpToToday++;
                }
            }

            $monthDaysMeta[$d] = [
                'day' => $d,
                'date' => $dateStr,
                'day_name' => $date->translatedFormat('l'), // Senin, Selasa, ...
                'day_short' => $date->translatedFormat('D'),
                'is_weekend' => $isWeekend,
                'is_future' => $isFuture,
                'is_today' => $isToday,
            ];
        }

        // 2. Query Pegawai sesuai cakupan bawahan dan kategori kepegawaian
        $pegawaiQuery = Pegawai::with([
            'unitKerja',
            'jabatan',
            'golongan',
            'user.attendances' => function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('attendance_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()]);
            },
            'pengajuanCuti' => function ($q) use ($startOfMonth, $endOfMonth) {
                $q->where('status', 'Disetujui')
                  ->where(function ($sq) use ($startOfMonth, $endOfMonth) {
                      $sq->whereBetween('tanggal_mulai', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                        ->orWhereBetween('tanggal_selesai', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                        ->orWhere(function ($ssq) use ($startOfMonth, $endOfMonth) {
                            $ssq->where('tanggal_mulai', '<=', $startOfMonth->toDateString())
                                ->where('tanggal_selesai', '>=', $endOfMonth->toDateString());
                        });
                  });
            }
        ])->where('status_pegawai', 'Aktif');

        if ($bawahanIds !== null) {
            $pegawaiQuery->whereIn('id', $bawahanIds);
        }

        // Hitung total per kategori sebelum filter kategori spesifik
        $counterQuery = clone $pegawaiQuery;
        $totalAll = (clone $counterQuery)->count();
        $totalDosen = (clone $counterQuery)->dosen()->count();
        $totalTendik = (clone $counterQuery)->tendik()->count();
        $totalPhl = (clone $counterQuery)->phl()->count();

        // Terapkan filter kategori (Dosen / Tendik / PHL)
        if ($kategori === 'dosen') {
            $pegawaiQuery->dosen();
        } elseif ($kategori === 'tendik') {
            $pegawaiQuery->tendik();
        } elseif ($kategori === 'phl') {
            $pegawaiQuery->phl();
        }

        if (!empty($search)) {
            $pegawaiQuery->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $paginator = \App\Support\DukOrdering::paginate($pegawaiQuery->get(), $perPage, request(), 'page', true);

        // 3. Susun Timeline Harian Per Pegawai
        $pegawaiItems = [];
        foreach ($paginator as $pegawai) {
            $attendancesByDate = [];
            if ($pegawai->user && $pegawai->user->attendances) {
                foreach ($pegawai->user->attendances as $att) {
                    $dateKey = Carbon::parse($att->attendance_date)->toDateString();
                    $attendancesByDate[$dateKey] = $att;
                }
            }

            // Kumpulan cuti yang disetujui
            $cutiList = $pegawai->pengajuanCuti ?? collect();

            $timeline = [];
            $totalHadir = 0;
            $totalWfo = 0;
            $totalWfh = 0;
            $totalLate = 0;
            $totalLateMinutes = 0;
            $totalPsw = 0;
            $totalPswMinutes = 0;
            $totalWorkSeconds = 0;
            $totalCuti = 0;
            $totalSuspicious = 0;

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dayMeta = $monthDaysMeta[$d];
                $dateStr = $dayMeta['date'];
                $att = $attendancesByDate[$dateStr] ?? null;

                // Cek apakah hari Sabtu/Minggu (weekend)
                if ($dayMeta['is_weekend']) {
                    // Hanya masukkan hari weekend JIKA pegawai melakukan presensi (Kondisional)
                    if (!$att) {
                        continue; // Lewati weekend jika tidak ada presensi
                    }
                    $isConditionalWeekend = true;
                } else {
                    $isConditionalWeekend = false;
                }

                // Cek status cuti jika tidak ada presensi pada hari kerja non-masa depan
                $cutiHariIni = null;
                if (!$att && !$dayMeta['is_future']) {
                    $cutiHariIni = $cutiList->first(function ($c) use ($dateStr) {
                        return $dateStr >= $c->tanggal_mulai->toDateString() && $dateStr <= $c->tanggal_selesai->toDateString();
                    });
                }

                if ($cutiHariIni) {
                    $totalCuti++;
                }

                // Kalkulasi statistik jika ada presensi
                if ($att) {
                    $totalHadir++;
                    if ($att->attendance_type === 'wfo') $totalWfo++;
                    if ($att->attendance_type === 'wfh') $totalWfh++;
                    if ($att->status === 'late' || $att->late_minutes > 0) {
                        $totalLate++;
                        $totalLateMinutes += $att->late_minutes;
                    }
                    if ($att->early_leave_minutes > 0) {
                        $totalPsw++;
                        $totalPswMinutes += $att->early_leave_minutes;
                    }
                    if ($att->work_duration_seconds > 0) {
                        $totalWorkSeconds += $att->work_duration_seconds;
                    }
                    if ($att->is_suspicious) {
                        $totalSuspicious++;
                    }
                }

                $timeline[] = [
                    'day' => $d,
                    'date' => $dateStr,
                    'day_name' => $dayMeta['day_name'],
                    'day_short' => $dayMeta['day_short'],
                    'is_weekend' => $dayMeta['is_weekend'],
                    'is_conditional_weekend' => $isConditionalWeekend,
                    'is_future' => $dayMeta['is_future'],
                    'is_today' => $dayMeta['is_today'],
                    'attendance' => $att,
                    'cuti' => $cutiHariIni,
                ];
            }

            // Hitung format durasi jam kerja
            $hours = floor($totalWorkSeconds / 3600);
            $minutes = floor(($totalWorkSeconds % 3600) / 60);
            $formattedTotalDuration = "{$hours} Jam {$minutes} Menit";

            $pegawaiItems[] = [
                'pegawai' => $pegawai,
                'user' => $pegawai->user,
                'kategori' => $pegawai->kategori_kepegawaian, // Dosen / Tendik / PHL
                'total_hadir' => $totalHadir,
                'total_wfo' => $totalWfo,
                'total_wfh' => $totalWfh,
                'total_late' => $totalLate,
                'total_late_minutes' => $totalLateMinutes,
                'total_psw' => $totalPsw,
                'total_psw_minutes' => $totalPswMinutes,
                'total_work_seconds' => $totalWorkSeconds,
                'total_work_duration' => $formattedTotalDuration,
                'total_cuti' => $totalCuti,
                'total_suspicious' => $totalSuspicious,
                'timeline' => $timeline,
                'timeline_count' => count($timeline),
            ];
        }

        return [
            'paginator' => $paginator,
            'pegawaiItems' => $pegawaiItems,
            'month' => $month,
            'year' => $year,
            'month_name' => $startOfMonth->translatedFormat('F Y'),
            'kategori' => $kategori ?? 'all',
            'search' => $search,
            'officialWorkDaysInMonth' => $officialWorkDaysInMonth,
            'workDaysUpToToday' => $workDaysUpToToday,
            'counts' => [
                'all' => $totalAll,
                'dosen' => $totalDosen,
                'tendik' => $totalTendik,
                'phl' => $totalPhl,
            ],
        ];
    }

    /**
     * Dapatkan data Matriks Presensi Bulanan (Kalender 1 - 31) untuk semua pegawai / bawahan
     */
    public function getMonthlyMatrix(int $month, int $year, ?string $search = null, int $perPage = 10, ?array $bawahanIds = null): array
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1, 'Asia/Jakarta')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;
        $now = Carbon::now('Asia/Jakarta');

        $days = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date = Carbon::createFromDate($year, $month, $d, 'Asia/Jakarta');
            $days[$d] = [
                'day' => $d,
                'date' => $date->toDateString(),
                'day_name' => $date->translatedFormat('D'), // Sen, Sel, Rab, Kam, Jum, Sab, Min
                'day_short' => $date->format('D'),
                'is_weekend' => $date->isWeekend(),
                'is_future' => $date->isAfter($now->endOfDay()),
                'is_today' => $date->isToday(),
            ];
        }

        $query = Pegawai::with([
            'unitKerja',
            'jabatan',
            'golongan',
            'user.attendances' => function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('attendance_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()]);
            },
            'pengajuanCuti' => function ($q) use ($startOfMonth, $endOfMonth) {
                $q->where('status', 'Disetujui')
                  ->where(function ($sq) use ($startOfMonth, $endOfMonth) {
                      $sq->whereBetween('tanggal_mulai', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                        ->orWhereBetween('tanggal_selesai', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                        ->orWhere(function ($ssq) use ($startOfMonth, $endOfMonth) {
                            $ssq->where('tanggal_mulai', '<=', $startOfMonth->toDateString())
                                ->where('tanggal_selesai', '>=', $endOfMonth->toDateString());
                        });
                  });
            }
        ])->where('status_pegawai', 'Aktif');

        if ($bawahanIds !== null) {
            $query->whereIn('id', $bawahanIds);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $pegawaiList = \App\Support\DukOrdering::paginate($query->get(), $perPage, request(), 'page', true);

        $matrixRows = [];
        foreach ($pegawaiList as $pegawai) {
            $attendancesByDay = [];
            if ($pegawai->user && $pegawai->user->attendances) {
                foreach ($pegawai->user->attendances as $att) {
                    $dayNum = (int) Carbon::parse($att->attendance_date)->format('j');
                    $attendancesByDay[$dayNum] = $att;
                }
            }

            $cutiList = $pegawai->pengajuanCuti ?? collect();

            $totalHadir = 0;
            $totalLateCount = 0;
            $totalEarlyCount = 0;
            $totalLateMinutes = 0;
            $totalEarlyMinutes = 0;
            $totalWfo = 0;
            $totalWfh = 0;
            $totalCuti = 0;
            $totalEffectiveSeconds = 0;

            $dayRecords = [];
            foreach ($days as $d => $dayInfo) {
                $att = $attendancesByDay[$d] ?? null;
                if ($att) {
                    $totalHadir++;
                    if ($att->attendance_type === 'wfh') {
                        $totalWfh++;
                    } else {
                        $totalWfo++;
                    }

                    $lateMinutes = 0;
                    $earlyMinutes = 0;

                    if ($att->check_in_time) {
                        $lateMinutes = self::calculateLateMinutes($att->check_in_time);
                        if ($lateMinutes > 0) {
                            $totalLateCount++;
                            $totalLateMinutes += $lateMinutes;
                        }
                    }

                    $attDate = $att->attendance_date ? Carbon::parse($att->attendance_date) : ($att->check_in_time ?? $now);
                    if ($att->check_out_time) {
                        $earlyMinutes = self::calculateEarlyLeaveMinutes($att->check_out_time, $attDate);
                        if ($earlyMinutes > 0) {
                            $totalEarlyCount++;
                            $totalEarlyMinutes += $earlyMinutes;
                        }
                    }

                    if ($att->check_in_time && $att->check_out_time) {
                        $effectiveSecs = self::calculateEffectiveWorkSeconds($att->check_in_time, $att->check_out_time);
                        $totalEffectiveSeconds += $effectiveSecs;
                    }

                    $dayRecords[$d] = [
                        'status' => $att->status,
                        'type' => $att->attendance_type,
                        'in' => $att->formatted_check_in_time,
                        'out' => $att->formatted_check_out_time,
                        'duration' => $att->work_duration,
                        'late_minutes' => $lateMinutes,
                        'early_leave_minutes' => $earlyMinutes,
                        'distance' => $att->check_in_distance_meters,
                        'photo_in' => $att->check_in_photo_url,
                        'photo_out' => $att->check_out_photo_url,
                        'notes' => $att->notes,
                        'badge' => $att->status === 'late' ? 'T' : ($att->status === 'leave' ? 'I' : 'H'),
                        'badge_color' => $att->status === 'late' ? 'yellow' : ($att->status === 'leave' ? 'blue' : 'green'),
                    ];
                } else {
                    if ($dayInfo['is_weekend']) {
                        $dayRecords[$d] = [
                            'status' => 'weekend',
                            'badge' => '—',
                            'badge_color' => 'gray',
                        ];
                    } else {
                        $dateStr = $dayInfo['date'];
                        $cutiHariIni = $cutiList->first(function ($c) use ($dateStr) {
                            return $dateStr >= $c->tanggal_mulai->toDateString() && $dateStr <= $c->tanggal_selesai->toDateString();
                        });

                        if ($cutiHariIni) {
                            $totalCuti++;
                            $dayRecords[$d] = [
                                'status' => 'leave',
                                'badge' => 'C',
                                'badge_color' => 'blue',
                                'jenis_cuti' => $cutiHariIni->jenis_cuti,
                                'notes' => 'Cuti: ' . ($cutiHariIni->jenis_cuti ?? 'Disetujui'),
                            ];
                        } elseif ($dayInfo['is_future']) {
                            $dayRecords[$d] = [
                                'status' => 'future',
                                'badge' => '·',
                                'badge_color' => 'lightgray',
                            ];
                        } else {
                            $dayRecords[$d] = [
                                'status' => 'absent',
                                'badge' => 'A',
                                'badge_color' => 'red',
                            ];
                        }
                    }
                }
            }

            $hours = floor($totalEffectiveSeconds / 3600);
            $minutes = floor(($totalEffectiveSeconds % 3600) / 60);
            $formattedTotalDuration = $hours > 0 ? "{$hours} Jam {$minutes} Menit" : ($minutes > 0 ? "{$minutes} Menit" : "-");

            // Total Pelanggaran Disiplin Waktu ASN UNRI (Keterlambatan + Pulang Cepat)
            $totalViolationMinutes = $totalLateMinutes + $totalEarlyMinutes;
            $sanksiHari = intdiv($totalViolationMinutes, self::STANDARD_WORK_MINUTES); // Setiap 450 menit = 1 hari sanksi
            $sisaMenitSanksi = $totalViolationMinutes % self::STANDARD_WORK_MINUTES;

            $vHours = floor($totalViolationMinutes / 60);
            $vMins = $totalViolationMinutes % 60;
            $formattedViolationTime = $vHours > 0 ? "{$vHours}j {$vMins}m" : "{$vMins}m";

            $formattedSanksi = $sanksiHari > 0
                ? "{$sanksiHari} Hari (Sisa {$sisaMenitSanksi}m)"
                : ($totalViolationMinutes > 0 ? "0 Hari ({$formattedViolationTime})" : "-");

            $matrixRows[] = [
                'pegawai' => $pegawai,
                'days' => $dayRecords,
                'total_hadir' => $totalHadir,
                'total_cuti' => $totalCuti,
                'total_late' => $totalLateCount,
                'total_late_minutes' => $totalLateMinutes,
                'total_early_count' => $totalEarlyCount,
                'total_early_minutes' => $totalEarlyMinutes,
                'total_violation_minutes' => $totalViolationMinutes,
                'formatted_violation_time' => $formattedViolationTime,
                'sanksi_hari' => $sanksiHari,
                'sisa_menit_sanksi' => $sisaMenitSanksi,
                'formatted_sanksi' => $formattedSanksi,
                'total_wfo' => $totalWfo,
                'total_wfh' => $totalWfh,
                'total_duration' => $formattedTotalDuration,
                'total_seconds' => $totalEffectiveSeconds,
            ];
        }

        return [
            'days' => $days,
            'days_in_month' => $daysInMonth,
            'month' => $month,
            'year' => $year,
            'month_name' => Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y'),
            'paginator' => $pegawaiList,
            'rows' => $matrixRows,
        ];
    }
}
