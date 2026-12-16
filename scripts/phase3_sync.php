<?php
/**
 * SIKAP FKP UNRI — Skrip CLI Aman Fase 3 (F-02 & F-08)
 * Mode:
 *   php scripts/phase3_sync.php --dry-run   (Read-only audit, tanpa mutasi DB)
 *   php scripts/phase3_sync.php --execute   (Eksekusi transaksional, wajib ada backup terbaru <= 60 menit)
 *   php scripts/phase3_sync.php --verify    (Verifikasi integritas data pasca-eksekusi)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI only.\n");
}

$mode = $argv[1] ?? '--help';
if (!in_array($mode, ['--dry-run', '--execute', '--verify'], true)) {
    echo "Penggunaan:\n";
    echo "  php scripts/phase3_sync.php --dry-run   (Audit read-only, tanpa mengubah DB)\n";
    echo "  php scripts/phase3_sync.php --execute   (Eksekusi transaksional DB::transaction)\n";
    echo "  php scripts/phase3_sync.php --verify    (Cek integritas data pasca-eksekusi)\n";
    exit(0);
}

$baseDir = dirname(__DIR__);
require $baseDir . '/vendor/autoload.php';
$app = require $baseDir . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

$appUrl = config('app.url');
$dbConn = config('database.default');
$dbName = config("database.connections.{$dbConn}.database");
$dbHost = config("database.connections.{$dbConn}.host");

echo "=================================================================\n";
echo "SIKAP FKP UNRI — FASE 3 SYNC ({$mode})\n";
echo "Target APP_URL : {$appUrl}\n";
echo "Target DB      : {$dbName} @ {$dbHost} ({$dbConn})\n";
echo "Waktu          : " . now()->format('Y-m-d H:i:s') . "\n";
echo "=================================================================\n\n";

// Data master Fase 3 yang sudah disetujui
$nonAsnList = [
    ['PHL-FKP-001', 'Said Salahuddin', null, null, 'PHL', 'SMU', 3],
    ['PHL-FKP-002', 'Arjuna', null, null, 'PHL', 'SMU', 3],
    ['PHL-FKP-003', 'Selamat Riadi', null, null, 'PHL', 'SMP', 3],
    ['PHL-FKP-004', 'Supriadi', null, null, 'PHL', 'SMU', 3],
    ['PHL-FKP-005', 'Muhadi Febro', null, 'SE., MM', 'PHL', 'S2 Ekonomi', 3],
    ['PHL-FKP-006', 'Sitoroso', null, null, 'PHL', 'SMK', 3],
    ['PHL-FKP-007', 'Rida', null, null, 'PHL', null, 3],
    ['ULP-FKP-001', 'Wattry Josri', 'Ns.', 'S.Kep', 'ULP', 'S1 Keperawatan', 14],
    ['ULP-FKP-002', 'Rafika Prizenia', 'Ns.', 'S.Kep', 'ULP', 'S1 Keperawatan', 14],
    ['ULP-FKP-003', 'Retni Rindayu Putri', null, 'Amd.Kep', 'ULP', 'S1 Keperawatan', 14],
];

// [nip_db_valid, terpakai_2025, terpakai_2026, catatan_2026]
$tendikQuotas = [
    ['197507122005011002', null, 0, null], // Bakhtiar
    ['197112232014092001', null, 9, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Zurriati Yusni
    ['196901141995032001', null, 10, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Yandrilita Sanra
    ['197605212014092001', 6, 12, 'Rekap penyesuaian kuota Cuti Tahunan 2026 (12 hari terpakai, Tgl Pengajuan 4 Mei 2026; rentang tanggal pelaksanaan tidak tercantum di Excel)'], // Dolli Vita
    ['198302172005012001', null, 12, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Eka Febriyanti
    ['198706222010121003', null, 2, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel; + CAP 10 hari)'], // Putra Mulia
    ['198702132010122005', null, 7, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Wandha Paramitha
    ['198704212010122007', null, 10, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel; transaksi ke-3 lintas tahun 5 Jan 2027)'], // Trivini Valencia
    ['197106142007011002', null, 6, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Djunizar
    ['197101022014091004', null, 0, null], // Deni Suryani
    ['197001161999032001', 12, 6, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel; lintas tahun 15 Des 2025 - 2 Jan 2026)'], // T. Nurul Aini
    ['196906142008101001', null, 0, null], // Saramaidus
    ['199409022025062004', null, 4, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Yusrina
    ['197401241995032001', null, 12, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Yandriwita
    ['197909112025211041', null, 4, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Zelfi Ardi
    ['198308062025212035', null, 0, null], // Sisriani
    ['199001022025212049', null, 6, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Atika Ayuningtyas
    ['199101272025212049', null, 7, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel: saldo terpakai 7 hari / sisa 5 hari; rentang 2-6 Nov 2026 = 5 hk; + Cuti Melahirkan 3 bln)'], // Rahayu Utami
    ['199209072025211055', null, 3, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Reski Utama
    ['199304042025212074', null, 7, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Rosnia Safitri
    ['199303242025212051', null, 10, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Cia Novita
    ['199008212025211043', null, 0, null], // Wendi Kurniawan
    ['198006152025211060', null, 4, 'Rekap Cuti Tendik ASN TA 2026 (Impor Excel)'], // Rahmad Hidayat
    ['199404262025211057', null, 0, null], // Yogi Ariangga Dewa
    ['197712162025212008', null, 0, null], // Yennawati
    ['198401012025211112', null, 0, null], // Syafei
    ['197307302025211017', null, 0, null], // Dandi Aznan
    ['198107212025211000', null, 0, null], // Pramuwasono Bela Negara
];

// [nip, jenis_cuti, mulai, selesai, jumlah_hari, tgl_pengajuan, alasan]
$cutiTransactions = [
    ['197112232014092001', 'Cuti Tahunan', '2026-09-14', '2026-09-21', 6, '2026-09-10', 'Rekapitulasi Cuti Tahunan 2026 Tahap 1 (Impor Excel)'],
    ['197112232014092001', 'Cuti Tahunan', '2026-12-21', '2026-12-23', 3, '2026-12-07', 'Rekapitulasi Cuti Tahunan 2026 Tahap 2 (Impor Excel)'],
    ['196901141995032001', 'Cuti Tahunan', '2026-06-22', '2026-06-24', 3, '2026-06-22', 'Rekapitulasi Cuti Tahunan 2026 Tahap 1 (Impor Excel)'],
    ['196901141995032001', 'Cuti Tahunan', '2026-10-15', '2026-10-23', 7, '2026-10-12', 'Rekapitulasi Cuti Tahunan 2026 Tahap 2 (Impor Excel)'],
    ['198302172005012001', 'Cuti Tahunan', '2026-09-07', '2026-09-10', 4, '2026-09-01', 'Rekapitulasi Cuti Tahunan 2026 Tahap 1 (Impor Excel)'],
    ['198302172005012001', 'Cuti Tahunan', '2026-11-18', '2026-11-20', 3, '2026-11-13', 'Rekapitulasi Cuti Tahunan 2026 Tahap 2 (Impor Excel)'],
    ['198302172005012001', 'Cuti Tahunan', '2026-12-21', '2026-12-23', 3, '2026-12-07', 'Rekapitulasi Cuti Tahunan 2026 Tahap 3 (Impor Excel)'],
    ['198302172005012001', 'Cuti Tahunan', '2026-12-28', '2026-12-29', 2, '2026-12-07', 'Rekapitulasi Cuti Tahunan 2026 Tahap 4 (Impor Excel)'],
    ['198706222010121003', 'Cuti Tahunan', '2026-06-17', '2026-06-18', 2, '2026-06-15', 'Rekapitulasi Cuti Tahunan 2026 (Impor Excel)'],
    ['198706222010121003', 'Cuti Karena Alasan Penting', '2026-12-15', '2026-12-31', 10, '2026-12-14', 'Rekapitulasi Cuti Karena Alasan Penting (CAP) 2026 (Impor Excel)'],
    ['198702132010122005', 'Cuti Tahunan', '2026-05-18', '2026-05-20', 3, '2026-05-13', 'Rekapitulasi Cuti Tahunan 2026 Tahap 1 (Impor Excel)'],
    ['198702132010122005', 'Cuti Tahunan', '2026-06-30', '2026-07-03', 4, '2026-06-25', 'Rekapitulasi Cuti Tahunan 2026 Tahap 2 (Impor Excel)'],
    ['198704212010122007', 'Cuti Tahunan', '2026-07-20', '2026-07-23', 4, '2026-07-19', 'Rekapitulasi Cuti Tahunan 2026 Tahap 1 (Impor Excel)'],
    ['198704212010122007', 'Cuti Tahunan', '2026-10-19', '2026-10-19', 1, '2026-10-14', 'Rekapitulasi Cuti Tahunan 2026 Tahap 2 (Impor Excel)'],
    ['198704212010122007', 'Cuti Tahunan', '2026-12-28', '2027-01-05', 5, '2026-12-03', 'Rekapitulasi Cuti Tahunan 2026 Tahap 3 lintas tahun (Impor Excel)'],
    ['197106142007011002', 'Cuti Tahunan', '2026-09-28', '2026-10-05', 6, '2026-09-25', 'Rekapitulasi Cuti Tahunan 2026 (Impor Excel)'],
    ['197001161999032001', 'Cuti Tahunan', '2025-12-15', '2026-01-02', 6, '2025-12-02', 'Rekapitulasi Cuti Tahunan lintas tahun 2025/2026 (Impor Excel)'],
    ['199409022025062004', 'Cuti Tahunan', '2026-12-28', '2026-12-31', 4, '2026-12-10', 'Rekapitulasi Cuti Tahunan 2026 (Impor Excel)'],
    ['197401241995032001', 'Cuti Tahunan', '2026-08-10', '2026-08-14', 5, '2026-08-04', 'Rekapitulasi Cuti Tahunan 2026 Tahap 1 (Impor Excel)'],
    ['197401241995032001', 'Cuti Tahunan', '2026-10-15', '2026-10-23', 7, '2026-10-12', 'Rekapitulasi Cuti Tahunan 2026 Tahap 2 (Impor Excel)'],
    ['197909112025211041', 'Cuti Tahunan', '2026-12-08', '2026-12-11', 4, '2026-12-14', 'Rekapitulasi Cuti Tahunan 2026 (Impor Excel)'],
    ['199001022025212049', 'Cuti Tahunan', '2026-12-16', '2026-12-18', 3, '2026-12-03', 'Rekapitulasi Cuti Tahunan 2026 Tahap 1 (Impor Excel)'],
    ['199001022025212049', 'Cuti Tahunan', '2026-12-21', '2026-12-23', 3, '2026-12-03', 'Rekapitulasi Cuti Tahunan 2026 Tahap 2 (Impor Excel)'],
    ['199101272025212049', 'Cuti Melahirkan', '2026-01-02', '2026-04-03', 90, '2025-12-23', 'Rekapitulasi Cuti Melahirkan 3 Bulan TA 2026 (Impor Excel)'],
    ['199101272025212049', 'Cuti Tahunan', '2026-11-02', '2026-11-06', 5, '2026-11-02', 'Rekapitulasi Cuti Tahunan 2026 (Impor Excel; saldo kuota 2026 mengikuti rekap 7 hari terpakai)'],
    ['199209072025211055', 'Cuti Tahunan', '2026-12-21', '2026-12-23', 3, '2026-12-09', 'Rekapitulasi Cuti Tahunan 2026 (Impor Excel)'],
    ['199304042025212074', 'Cuti Tahunan', '2026-10-14', '2026-10-16', 3, '2026-10-06', 'Rekapitulasi Cuti Tahunan 2026 Tahap 1 (Impor Excel)'],
    ['199304042025212074', 'Cuti Tahunan', '2026-12-28', '2026-12-31', 4, '2026-12-03', 'Rekapitulasi Cuti Tahunan 2026 Tahap 2 (Impor Excel)'],
    ['199303242025212051', 'Cuti Tahunan', '2026-12-07', '2026-12-18', 10, '2026-11-23', 'Rekapitulasi Cuti Tahunan 2026 (Impor Excel)'],
    ['198006152025211060', 'Cuti Tahunan', '2026-12-28', '2026-12-31', 4, '2026-12-14', 'Rekapitulasi Cuti Tahunan 2026 (Impor Excel)'],
];

$buildNipMap = function () {
    $map = [];
    foreach (DB::table('pegawai')->select('id', 'nip', 'nama')->get() as $p) {
        $clean = preg_replace('/[^0-9]/', '', (string) $p->nip);
        if ($clean !== '') {
            $map[$clean] = $p;
        }
    }
    return $map;
};

// =====================================================================
// MODE 1: --dry-run (100% READ-ONLY)
// =====================================================================
if ($mode === '--dry-run') {
    $badUsers = DB::table('users')->where('email', 'like', "'%")->orderBy('id')->get();
    $dupConflicts = 0;
    $seen = [];
    foreach ($badUsers as $u) {
        $clean = strtolower(ltrim(trim($u->email), "'"));
        $exists = DB::table('users')->whereRaw('LOWER(email) = ?', [$clean])->where('id', '!=', $u->id)->exists();
        if ($exists || isset($seen[$clean])) {
            $dupConflicts++;
        }
        $seen[$clean] = true;
    }

    $pegawaiByNip = $buildNipMap();
    $tendikMatched = 0;
    $tendikMissing = [];
    foreach ($tendikQuotas as [$nip]) {
        if (isset($pegawaiByNip[$nip])) {
            $tendikMatched++;
        } else {
            $tendikMissing[] = $nip;
        }
    }

    $nonAsnMissing = 0;
    foreach ($nonAsnList as [$nip, $nama, $gd, $gb, $jenis]) {
        $exists = DB::table('pegawai')
            ->where('nip', $nip)
            ->orWhere(fn($q) => $q->where('nama', $nama)->where('jenis_pegawai', $jenis))
            ->exists();
        if (!$exists) {
            $nonAsnMissing++;
        }
    }

    $cutiToInsert = 0;
    foreach ($cutiTransactions as [$nip, $jenis, $mulai, $selesai]) {
        if (!isset($pegawaiByNip[$nip])) {
            continue;
        }
        $exists = DB::table('pengajuan_cuti')
            ->where('pegawai_id', $pegawaiByNip[$nip]->id)
            ->where('jenis_cuti', $jenis)
            ->where('tanggal_mulai', $mulai)
            ->where('tanggal_selesai', $selesai)
            ->exists();
        if (!$exists) {
            $cutiToInsert++;
        }
    }

    $dosenNoUser = DB::table('pegawai as p')
        ->leftJoin('users as u', 'u.pegawai_id', '=', 'p.id')
        ->where('p.status_pegawai', 'Aktif')
        ->where('p.jenis_pegawai', 'like', '%Dosen%')
        ->whereNull('u.id')
        ->count();

    $dosenNoKuota = DB::table('pegawai as p')
        ->leftJoin('kuota_cuti_pegawai as k', fn($j) => $j->on('k.pegawai_id', '=', 'p.id')->where('k.tahun', '=', 2026))
        ->where('p.status_pegawai', 'Aktif')
        ->where('p.jenis_pegawai', 'like', '%Dosen%')
        ->whereNull('k.id')
        ->count();

    echo "[F-02] Email users berawalan (')       : " . $badUsers->count() . " baris (konflik duplikasi: {$dupConflicts})\n";
    echo "[F-08] Total pegawai saat ini          : " . DB::table('pegawai')->count() . " baris\n";
    echo "[F-08] Tendik ASN cocok NIP (target 28): {$tendikMatched} / 28\n";
    if (!empty($tendikMissing)) {
        echo "       WARNING NIP belum cocok         : " . implode(', ', $tendikMissing) . "\n";
    }
    echo "[F-08] Non-ASN (PHL+ULP) akan ditambah : {$nonAsnMissing} / 10\n";
    echo "[F-08] pengajuan_cuti saat ini         : " . DB::table('pengajuan_cuti')->count() . " (akan diimpor baru: {$cutiToInsert})\n";
    echo "[F-08] kuota_cuti_pegawai 2026 saat ini: " . DB::table('kuota_cuti_pegawai')->where('tahun', 2026)->count() . "\n";
    echo "[F-08] Dosen aktif belum punya akun    : {$dosenNoUser} akun\n";
    echo "[F-08] Dosen aktif belum punya kuota 26: {$dosenNoKuota} baris\n";
    echo "\nDRY-RUN SELESAI (TIDAK ADA PERUBAHAN DATA).\n";
    exit(0);
}

// =====================================================================
// MODE 2: --execute (TRANSAKSIONAL + SAFETY INTERLOCK BACKUP)
// =====================================================================
if ($mode === '--execute') {
    // Safety interlock: pastikan ada backup terbaru (<= 60 menit) di storage/app/backups/ atau backup/
    $backupDirs = [
        storage_path('app/backups'),
        $baseDir . '/backup',
    ];
    $latestBackup = null;
    $latestMtime = 0;
    foreach ($backupDirs as $dir) {
        if (!is_dir($dir)) {
            continue;
        }
        foreach (glob($dir . '/*.{zip,sql,sql.gz}', GLOB_BRACE) ?: [] as $f) {
            $mt = filemtime($f) ?: 0;
            $sz = filesize($f) ?: 0;
            if ($sz > 50000 && $mt > $latestMtime) {
                $latestMtime = $mt;
                $latestBackup = $f;
            }
        }
    }

    if (!$latestBackup || (time() - $latestMtime) > 3600) {
        fwrite(STDERR, "[STOP - SAFETY INTERLOCK] Backup penuh terbaru (<= 60 menit) tidak ditemukan!\n");
        fwrite(STDERR, "Jalankan terlebih dahulu: php artisan simpeg:backup\n");
        exit(1);
    }

    echo "[BACKUP TERVERIFIKASI] " . basename($latestBackup) . " (" . round(filesize($latestBackup) / 1024, 1) . " KB, dibuat " . date('Y-m-d H:i:s', $latestMtime) . ")\n\n";

    $now = now()->format('Y-m-d H:i:s');
    $rolePegawaiId = (int) (DB::table('roles')->where('name', 'pegawai')->value('id') ?: 3);

    DB::transaction(function () use ($now, $nonAsnList, $tendikQuotas, $cutiTransactions, $buildNipMap, $rolePegawaiId) {
        // 1. F-02
        $badUsers = DB::table('users')->where('email', 'like', "'%")->orderBy('id')->get();
        $f02 = 0;
        foreach ($badUsers as $u) {
            $cleanEmail = ltrim(trim($u->email), "'");
            $exists = DB::table('users')
                ->whereRaw('LOWER(email) = ?', [strtolower($cleanEmail)])
                ->where('id', '!=', $u->id)
                ->exists();
            if ($exists) {
                throw new RuntimeException("Konflik email pada user ID {$u->id}: {$cleanEmail}");
            }
            DB::table('users')->where('id', $u->id)->update([
                'email' => $cleanEmail,
                'updated_at' => $now,
            ]);
            $f02++;
        }
        echo "[1. F-02 ] Email apostrof dibersihkan    : {$f02} baris\n";

        // 2. Non-ASN (7 PHL + 3 ULP)
        $nonAsnInserted = 0;
        foreach ($nonAsnList as [$nip, $nama, $gd, $gb, $jenis, $pend, $unitId]) {
            $exists = DB::table('pegawai')
                ->where('nip', $nip)
                ->orWhere(fn($q) => $q->where('nama', $nama)->where('jenis_pegawai', $jenis))
                ->exists();
            if (!$exists) {
                DB::table('pegawai')->insert([
                    'sync_uuid' => (string) Str::uuid(),
                    'nip' => $nip,
                    'nama' => $nama,
                    'gelar_depan' => $gd,
                    'gelar_belakang' => $gb,
                    'pendidikan_terakhir' => $pend,
                    'jenis_pegawai' => $jenis,
                    'status_asn' => 'Non-ASN',
                    'unit_kerja_id' => $unitId,
                    'status_pegawai' => 'Aktif',
                    'jumlah_anak' => 0,
                    'mkg_tahun' => 0,
                    'mkg_bulan' => 0,
                    'angka_kredit' => 0.00,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $nonAsnInserted++;
            }
        }
        echo "[2. F-08a] Pegawai Non-ASN ditambahkan   : {$nonAsnInserted} baris\n";

        // 3. Kuota Cuti Tendik ASN
        $pegawaiByNip = $buildNipMap();
        $upsertKuota = function (int $pegawaiId, int $tahun, int $terpakai, ?string $catatan = null) use ($now) {
            $kuotaAwal = 12;
            $sisa = max(0, $kuotaAwal - $terpakai);
            $existing = DB::table('kuota_cuti_pegawai')
                ->where('pegawai_id', $pegawaiId)
                ->where('tahun', $tahun)
                ->first();
            if ($existing) {
                DB::table('kuota_cuti_pegawai')->where('id', $existing->id)->update([
                    'kuota_awal' => $kuotaAwal,
                    'kuota_terpakai' => $terpakai,
                    'sisa_kuota' => $sisa,
                    'catatan_penyesuaian' => $catatan,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('kuota_cuti_pegawai')->insert([
                    'pegawai_id' => $pegawaiId,
                    'tahun' => $tahun,
                    'kuota_awal' => $kuotaAwal,
                    'kuota_terpakai' => $terpakai,
                    'sisa_kuota' => $sisa,
                    'catatan_penyesuaian' => $catatan,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        };

        $k26 = 0;
        $k25 = 0;
        foreach ($tendikQuotas as [$nip, $t2025, $t2026, $cat]) {
            if (!isset($pegawaiByNip[$nip])) {
                throw new RuntimeException("Pegawai Tendik ASN tidak ditemukan untuk NIP: {$nip}");
            }
            $pid = (int) $pegawaiByNip[$nip]->id;
            if ($t2025 !== null) {
                $upsertKuota($pid, 2025, $t2025, 'Rekap Cuti Tendik ASN TA 2025 (Impor Excel)');
                $k25++;
            }
            $upsertKuota($pid, 2026, $t2026, $cat);
            $k26++;
        }
        echo "[3. F-08b] Kuota cuti Tendik di-upsert   : 2026={$k26}, 2025={$k25}\n";

        // 4. Riwayat pengajuan_cuti Tendik ASN (idempoten)
        $cutiInserted = 0;
        foreach ($cutiTransactions as [$nip, $jenis, $mulai, $selesai, $hari, $tglAju, $alasan]) {
            $pid = (int) $pegawaiByNip[$nip]->id;
            $exists = DB::table('pengajuan_cuti')
                ->where('pegawai_id', $pid)
                ->where('jenis_cuti', $jenis)
                ->where('tanggal_mulai', $mulai)
                ->where('tanggal_selesai', $selesai)
                ->exists();
            if (!$exists) {
                DB::table('pengajuan_cuti')->insert([
                    'sync_uuid' => (string) Str::uuid(),
                    'pegawai_id' => $pid,
                    'jenis_cuti' => $jenis,
                    'tanggal_mulai' => $mulai,
                    'tanggal_selesai' => $selesai,
                    'jumlah_hari' => $hari,
                    'alasan' => $alasan,
                    'status' => 'Disetujui',
                    'metode_ttd' => 'manual',
                    'status_arsip' => 'belum_diarsipkan',
                    'approved_at' => $tglAju . ' 12:00:00',
                    'created_at' => $tglAju . ' 09:00:00',
                    'updated_at' => $now,
                ]);
                $cutiInserted++;
            }
        }
        echo "[4. F-08c] Riwayat pengajuan_cuti diimpor: {$cutiInserted} transaksi\n";

        // 5. Akun user Dosen aktif yang belum punya akun
        $dosenNoUser = DB::table('pegawai as p')
            ->leftJoin('users as u', 'u.pegawai_id', '=', 'p.id')
            ->where('p.status_pegawai', 'Aktif')
            ->where('p.jenis_pegawai', 'like', '%Dosen%')
            ->whereNull('u.id')
            ->select('p.id', 'p.nip', 'p.nama')
            ->orderBy('p.id')
            ->get();

        $dosenUsersCreated = 0;
        foreach ($dosenNoUser as $d) {
            $cleanNip = preg_replace('/[^0-9]/', '', (string) $d->nip);
            $email = ($cleanNip !== '' ? $cleanNip : 'dosen.' . $d->id) . '@staff.unri.ac.id';
            if (DB::table('users')->whereRaw('LOWER(email) = ?', [strtolower($email)])->exists()) {
                throw new RuntimeException("Konflik email saat membuat user Dosen ID {$d->id}: {$email}");
            }
            $defaultPass = strlen($cleanNip) >= 8 ? substr($cleanNip, 0, 8) : 'SikapUnri2026!';
            DB::table('users')->insert([
                'sync_uuid' => (string) Str::uuid(),
                'role_id' => $rolePegawaiId,
                'pegawai_id' => $d->id,
                'name' => $d->nama,
                'email' => $email,
                'password' => Hash::make($defaultPass),
                'must_change_password' => 1,
                'is_suspended' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $dosenUsersCreated++;
        }
        echo "[5. F-08d] Akun user Dosen baru dibuat   : {$dosenUsersCreated} akun\n";

        // 6. Kuota cuti 2026 Dosen aktif yang belum ada
        $dosenNoKuota = DB::table('pegawai as p')
            ->leftJoin('kuota_cuti_pegawai as k', fn($j) => $j->on('k.pegawai_id', '=', 'p.id')->where('k.tahun', '=', 2026))
            ->where('p.status_pegawai', 'Aktif')
            ->where('p.jenis_pegawai', 'like', '%Dosen%')
            ->whereNull('k.id')
            ->select('p.id')
            ->orderBy('p.id')
            ->get();

        $dosenKuotaCreated = 0;
        foreach ($dosenNoKuota as $d) {
            $upsertKuota((int) $d->id, 2026, 0, 'Inisialisasi kuota cuti tahunan 2026 (Fase 3)');
            $dosenKuotaCreated++;
        }
        echo "[6. F-08e] Kuota cuti 2026 Dosen dibuat  : {$dosenKuotaCreated} baris\n";

        Cache::forget('dashboard_workflow_stats');
        Cache::forget('dashboard_workflow_stage_lists');

        echo "\nTRANSAKSI COMMIT SUKSES!\n";
    });
    exit(0);
}

// =====================================================================
// MODE 3: --verify (VERIFIKASI INTEGRITAS PASCA-EKSEKUSI)
// =====================================================================
if ($mode === '--verify') {
    $badEmails = DB::table('users')->where('email', 'like', "'%")->count();
    $dupEmails = count(DB::select("SELECT LOWER(email) as e, COUNT(*) as c FROM users GROUP BY LOWER(email) HAVING c > 1"));
    $totalPegawai = DB::table('pegawai')->count();
    $kuota2026 = DB::table('kuota_cuti_pegawai')->where('tahun', 2026)->count();
    $kuotaMismatch = DB::table('kuota_cuti_pegawai')->whereRaw('kuota_awal - kuota_terpakai != sisa_kuota')->count();
    $dosenNoKuota = DB::table('pegawai as p')
        ->leftJoin('kuota_cuti_pegawai as k', fn($j) => $j->on('k.pegawai_id', '=', 'p.id')->where('k.tahun', '=', 2026))
        ->where('p.status_pegawai', 'Aktif')->where('p.jenis_pegawai', 'like', '%Dosen%')->whereNull('k.id')->count();
    $totalCuti = DB::table('pengajuan_cuti')->count();
    $orphanCuti = DB::table('pengajuan_cuti as c')->leftJoin('pegawai as p', 'p.id', '=', 'c.pegawai_id')->whereNull('p.id')->count();
    $totalUsers = DB::table('users')->count();
    $dosenNoUser = DB::table('pegawai as p')->leftJoin('users as u', 'u.pegawai_id', '=', 'p.id')
        ->where('p.status_pegawai', 'Aktif')->where('p.jenis_pegawai', 'like', '%Dosen%')->whereNull('u.id')->count();
    $orphanUsers = DB::table('users as u')->leftJoin('pegawai as p', 'p.id', '=', 'u.pegawai_id')
        ->whereNotNull('u.pegawai_id')->whereNull('p.id')->count();

    echo sprintf("[F-02] Email berawalan (')          : %d (target: 0)\n", $badEmails);
    echo sprintf("[F-02] Duplikasi email users        : %d (target: 0)\n", $dupEmails);
    echo sprintf("[PEGAWAI] Total pegawai             : %d\n", $totalPegawai);
    foreach (DB::table('pegawai')->select('jenis_pegawai', DB::raw('COUNT(*) as c'))->groupBy('jenis_pegawai')->orderBy('jenis_pegawai')->get() as $r) {
        echo sprintf("  - %-20s : %d\n", $r->jenis_pegawai ?? '(NULL)', $r->c);
    }
    echo sprintf("[KUOTA] Baris tahun 2026            : %d\n", $kuota2026);
    echo sprintf("[KUOTA] Inkonsistensi saldo         : %d (target: 0)\n", $kuotaMismatch);
    echo sprintf("[KUOTA] Dosen aktif tanpa kuota 2026: %d (target: 0)\n", $dosenNoKuota);
    echo sprintf("[CUTI] Total pengajuan_cuti         : %d\n", $totalCuti);
    echo sprintf("[CUTI] Orphan pegawai_id            : %d (target: 0)\n", $orphanCuti);
    echo sprintf("[USERS] Total akun users            : %d\n", $totalUsers);
    echo sprintf("[USERS] Dosen aktif tanpa akun      : %d (target: 0)\n", $dosenNoUser);
    echo sprintf("[USERS] Orphan pegawai_id           : %d (target: 0)\n", $orphanUsers);

    $ok = ($badEmails === 0 && $dupEmails === 0 && $kuotaMismatch === 0 && $dosenNoKuota === 0 && $orphanCuti === 0 && $dosenNoUser === 0 && $orphanUsers === 0);
    echo "\nSTATUS INTEGRITAS: " . ($ok ? "100% VALID (SEMUA TARGET TERPENUHI)\n" : "PERLU PERHATIAN (ADA TARGET BELUM 0)\n");
    exit($ok ? 0 : 1);
}
