<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\UnitKerjaController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\GolonganController;
use App\Http\Controllers\RiwayatPendidikanController;
use App\Http\Controllers\RiwayatJabatanController;
use App\Http\Controllers\RiwayatPangkatController;
use App\Http\Controllers\RiwayatDiklatController;
use App\Http\Controllers\RiwayatStrSipController;
use App\Http\Controllers\RiwayatSkpController;
use App\Http\Controllers\PengajuanCutiController;
use App\Http\Controllers\TugasBelajarController;
use App\Http\Controllers\MutasiPegawaiController;
use App\Http\Controllers\KgbController;
use App\Http\Controllers\KpController;
use App\Http\Controllers\SatyalancanaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RiwayatPenghargaanController;
use App\Http\Controllers\RiwayatOrganisasiController;
use App\Http\Controllers\RiwayatPublikasiController;
use App\Http\Controllers\CloudSyncController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\JenisJabatanController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Admin\AttendanceManageController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\Admin\LogbookManageController;
use App\Http\Controllers\TalentManagementController;

/*
|--------------------------------------------------------------------------
| Web Routes - SIMPEG Enterprise (Production Ready)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

/* Public Verification Endpoint (QR Code Document Scanner) */
Route::get('/verifikasi-dokumen/{code}', [\App\Http\Controllers\PublicVerificationController::class, 'verify'])
    ->middleware('throttle:30,1')
    ->name('verify.document');

/* Automated Deployment Webhook (POST only, HMAC-SHA256 verified) */
Route::post('/deploy-webhook', [\App\Http\Controllers\DeployWebhookController::class, 'handle'])
    ->middleware('throttle:10,1')
    ->name('deploy.webhook');

/* PWA Offline Fallback */
Route::get('/offline', function () {
    return view('offline');
})->name('offline');

/* Sitemap XML Endpoint (Standar SEO & Keamanan Pemindaian Crawler) */
Route::get('/sitemap.xml', function () {
    $baseUrl = rtrim(url('/'), '/');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
         . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
         . '    <url><loc>' . htmlspecialchars($baseUrl . '/login', ENT_XML1, 'UTF-8') . '</loc><changefreq>weekly</changefreq><priority>1.0</priority></url>' . "\n"
         . '    <url><loc>' . htmlspecialchars($baseUrl . '/forgot-password', ENT_XML1, 'UTF-8') . '</loc><changefreq>monthly</changefreq><priority>0.5</priority></url>' . "\n"
         . '</urlset>';

    return response($xml, 200, [
        'Content-Type' => 'application/xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('sitemap');

/* Fallback Static Asset Handlers (Menangani Asset jika Web Server melempar 404 ke PHP) */
Route::get('/css/{path}', function (string $path) {
    if (str_contains($path, '..')) abort(404);
    $file = public_path('css/' . $path);
    if (!file_exists($file) || !is_file($file)) abort(404);
    return response()->file($file, [
        'Content-Type' => 'text/css; charset=utf-8',
        'Cache-Control' => 'no-cache, must-revalidate',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('path', '.*');

Route::get('/js/{path}', function (string $path) {
    if (str_contains($path, '..')) abort(404);
    $file = public_path('js/' . $path);
    if (!file_exists($file) || !is_file($file)) abort(404);
    return response()->file($file, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'public, max-age=2592000',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('path', '.*');
Route::get('/build/{path}', function (string $path) {
    if (str_contains($path, '..')) abort(404);
    $file = public_path('build/' . $path);
    if (!file_exists($file) || !is_file($file)) abort(404);
    $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
        'css' => 'text/css; charset=utf-8',
        'js', 'mjs' => 'application/javascript; charset=utf-8',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'svg' => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        default => 'application/octet-stream',
    };
    return response()->file($file, [
        'Content-Type' => $mime,
        'Cache-Control' => 'public, max-age=31536000, immutable',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('path', '.*');

Route::get('/fonts/{path}', function (string $path) {
    if (str_contains($path, '..')) abort(404);
    $file = public_path('fonts/' . $path);
    if (!file_exists($file) || !is_file($file)) abort(404);
    $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
        'css' => 'text/css; charset=utf-8',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        default => 'application/octet-stream',
    };
    return response()->file($file, [
        'Content-Type' => $mime,
        'Cache-Control' => 'public, max-age=2592000',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('path', '.*');

Route::get('/images/{path}', function (string $path) {
    if (str_contains($path, '..')) abort(404);
    $file = public_path('images/' . $path);
    if (!file_exists($file) || !is_file($file)) abort(404);
    $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        default => 'application/octet-stream',
    };
    return response()->file($file, [
        'Content-Type' => $mime,
        'Cache-Control' => 'public, max-age=2592000',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('path', '.*');

Route::get('/logo-unri.png', fn() => file_exists(public_path('logo-unri.png')) ? response()->file(public_path('logo-unri.png'), ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=2592000']) : abort(404));
Route::get('/logo-unri-bw.png', fn() => file_exists(public_path('logo-unri-bw.png')) ? response()->file(public_path('logo-unri-bw.png'), ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=2592000']) : abort(404));
Route::get('/logo-kemendiktisaintek.png', fn() => file_exists(public_path('logo-kemendiktisaintek.png')) ? response()->file(public_path('logo-kemendiktisaintek.png'), ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=2592000']) : abort(404));
Route::get('/manifest.json', fn() => file_exists(public_path('manifest.json')) ? response()->file(public_path('manifest.json'), ['Content-Type' => 'application/json']) : abort(404));
Route::get('/favicon.ico', fn() => file_exists(public_path('favicon.ico')) ? response()->file(public_path('favicon.ico'), ['Content-Type' => 'image/x-icon']) : abort(404));


// AUTHENTICATED USERS (Semua User Login)
Route::middleware(['auth', 'force.password.change'])->group(function () {

    /* Dashboard & Profile Akun User */
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /* Notifications & Document Preview & Foto Pegawai */
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');
    Route::get('/notifications/{id}/read', [NotificationController::class, 'readAndRedirect'])->name('notifications.readAndRedirect');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::get('/document-preview/{path}', [ReportController::class, 'streamPrivateFile'])->where('path', '.*')->name('document.preview');
    Route::get('/pegawai/{pegawai}/foto', [PegawaiController::class, 'foto'])->name('pegawai.foto');

    /* Modul Presensi Karyawan (GPS Geolocation & Selfie) */
    Route::get('/presensi', [AttendanceController::class, 'index'])->name('presensi.index');
    Route::post('/presensi', [AttendanceController::class, 'store'])->name('presensi.store');
    Route::get('/presensi/riwayat', [AttendanceController::class, 'history'])->name('presensi.history');
    Route::get('/presensi/foto/{id}/{type}', [AttendanceController::class, 'streamPhoto'])->name('presensi.photo');
    Route::get('/presensi/token', [AttendanceController::class, 'refreshToken'])->name('presensi.token');

    /* Modul E-Logbook Kinerja Harian Pegawai */
    Route::prefix('logbook')->name('logbook.')->group(function () {
        Route::get('/', [LogbookController::class, 'index'])->name('index');
        Route::get('/create', [LogbookController::class, 'create'])->name('create');
        Route::post('/', [LogbookController::class, 'store'])->name('store');
        Route::get('/export/pdf', [LogbookController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export/excel', [LogbookController::class, 'exportExcel'])->name('export.excel');
        Route::post('/submit-bulk', [LogbookController::class, 'submitBulk'])->name('submit-bulk');
        Route::get('/{id}', [LogbookController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('/{id}/edit', [LogbookController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [LogbookController::class, 'update'])->name('update');
        Route::delete('/{id}', [LogbookController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/submit', [LogbookController::class, 'submit'])->name('submit');
    });

    /* Transparansi Talenta Mandiri (Semua ASN) */
    Route::get('/talenta-saya', [TalentManagementController::class, 'myTalent'])->name('manajemen-talenta.my-talent');

    /* Layanan E-Surat Keterangan Mandiri Ber-QR Code */
    Route::prefix('layanan-surat')->name('layanan-surat.')->group(function () {
        Route::get('/', [\App\Http\Controllers\LayananSuratController::class, 'index'])->name('index');
        Route::post('/surat-aktif', [\App\Http\Controllers\LayananSuratController::class, 'storeSuratAktif'])->name('surat-aktif.store');
        Route::post('/surat-aktif/{id}/verifikasi', [\App\Http\Controllers\LayananSuratController::class, 'verifikasi'])->name('surat-aktif.verifikasi');
        Route::post('/surat-aktif/{id}/update-nomor', [\App\Http\Controllers\LayananSuratController::class, 'updateNomorSurat'])->name('surat-aktif.update-nomor');
        Route::post('/surat-aktif/{id}/cancel', [\App\Http\Controllers\LayananSuratController::class, 'cancel'])->name('surat-aktif.cancel');
        Route::get('/surat-aktif/{id}/cetak', [\App\Http\Controllers\LayananSuratController::class, 'cetakSuratAktif'])->name('surat-aktif.cetak');
        Route::get('/surat-aktif/{id}/download', [\App\Http\Controllers\LayananSuratController::class, 'cetakSuratAktif'])->name('surat-aktif.download');
    });

    /* Panduan & Landasan Regulasi Tata Naskah Dinas & Paraf Digital SIKAP */
    Route::get('/regulasi-tata-naskah', [\App\Http\Controllers\RegulasiTataNaskahController::class, 'index'])->name('regulasi-tata-naskah.index');
    Route::get('/regulasi-tata-naskah/pdf', [\App\Http\Controllers\RegulasiTataNaskahController::class, 'exportPdf'])->name('regulasi-tata-naskah.pdf');

    // ======================================================================
    // ROUTE PROFIL SAYA (Akses Data Diri Sendiri: Pegawai, Pimpinan & Admin)
    // ======================================================================
    Route::middleware(['role:admin,pimpinan,pegawai'])->group(function () {
        Route::get('/my-profile', function() {
            $user = auth()->user();
            $pegawaiId = $user->pegawai_id;

            if (!$pegawaiId) {
                $pegawai = \App\Models\Pegawai::where('email', $user->email)
                    ->orWhere('nip', $user->name)
                    ->first();
                if ($pegawai) {
                    $pegawaiId = $pegawai->id;
                    $user->update(['pegawai_id' => $pegawaiId]);
                }
            }

            if (!$pegawaiId) {
                if ($user->hasRole('admin')) {
                    return redirect()->route('profile.edit');
                }
                return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung dengan data pegawai.');
            }
            return redirect()->route('pegawai.show', $pegawaiId);
        })->name('pegawai.my-profile');
    });

    // ======================================================================
    // ROUTE EDIT PEGAWAI & CRUD RIWAYAT MANDIRI (ADMIN, PIMPINAN & PEGAWAI)
    // ======================================================================
    Route::middleware(['role:admin,pimpinan,pegawai'])->group(function () {
        Route::get('/pegawai/{pegawai}/edit', [PegawaiController::class, 'edit'])->name('pegawai.edit');
        Route::put('/pegawai/{pegawai}', [PegawaiController::class, 'update'])->name('pegawai.update');

        // CRUD Riwayat Mandiri Pegawai (Pangkat, Jabatan, STR/SIP, Tubel, SKP, Penghargaan, Organisasi, Publikasi, Pendidikan, Diklat)
        Route::resource('riwayat-pangkat', RiwayatPangkatController::class)->except(['index', 'show']);
        Route::resource('riwayat-jabatan', RiwayatJabatanController::class)->except(['index', 'show']);
        Route::get('/pegawai-mutasi/{id}', [MutasiPegawaiController::class, 'getPegawai'])->name('pegawai-mutasi');
        Route::resource('riwayat-pendidikan', RiwayatPendidikanController::class)->except(['index', 'show']);
        Route::resource('riwayat-diklat', RiwayatDiklatController::class)->except(['index', 'show']);
        Route::resource('riwayat-str-sip', RiwayatStrSipController::class)->except(['index', 'show']);
        Route::resource('tugas-belajar', TugasBelajarController::class)->except(['index', 'show']);
        Route::resource('riwayat-skp', RiwayatSkpController::class)->except(['index', 'show']);
        Route::resource('riwayat-penghargaan', RiwayatPenghargaanController::class)->except(['show']);
        Route::resource('riwayat-organisasi', RiwayatOrganisasiController::class)->except(['show']);
        Route::resource('riwayat-publikasi', RiwayatPublikasiController::class)->except(['show']);
    });

    // ======================================================================
    // ADMIN KEPEGAWAIAN (FULL WRITE & MANAGEMENT ACCESS)
    // ======================================================================
    Route::middleware(['role:admin'])->group(function () {

        Route::resource('unit-kerja', UnitKerjaController::class)->parameters(['unit-kerja' => 'unit_kerja'])->except(['show']);
        Route::resource('jabatan', JabatanController::class)->parameters(['jabatan' => 'jabatan'])->except(['show']);
        Route::resource('golongan', GolonganController::class)->parameters(['golongan' => 'golongan'])->except(['show']);
        Route::resource('jenis-jabatan', JenisJabatanController::class)->parameters(['jenis-jabatan' => 'jenis_jabatan'])->except(['show']);

        // Mutasi Pegawai (Khusus Admin)
        Route::resource('mutasi-pegawai', MutasiPegawaiController::class)->parameters(['mutasi-pegawai' => 'mutasi_pegawai'])->except(['show']);

        // KGB & KP (Khusus Eksekusi Admin)
        Route::post('/kgb/proses/{id}', [KgbController::class, 'proses'])->name('kgb.proses');
        Route::post('/kenaikan-pangkat/proses/{id}', [KpController::class, 'proses'])->name('kp.proses');

        // Impor & Template
        Route::get('/pegawai/template', [PegawaiController::class, 'downloadTemplate'])->name('pegawai.template');
        Route::post('/pegawai/import', [PegawaiController::class, 'import'])->name('pegawai.import');

        // Tambah & Hapus Pegawai (Khusus Admin)
        Route::get('/sync-from-cloud', [CloudSyncController::class, 'pullFromWeb'])->name('cloud-sync.pull-web');
        Route::get('/pegawai/create', [PegawaiController::class, 'create'])->name('pegawai.create');
        Route::post('/pegawai', [PegawaiController::class, 'store'])->name('pegawai.store');
        Route::post('/pegawai/bulk-delete', [PegawaiController::class, 'bulkDelete'])->name('pegawai.bulk-delete');
        Route::delete('/pegawai/{pegawai}', [PegawaiController::class, 'destroy'])->name('pegawai.destroy');
        Route::delete('/pengajuan-cuti/{id}', [PengajuanCutiController::class, 'destroy'])->name('pengajuan-cuti.destroy');
        Route::delete('/pengajuan-karir/{id}', [\App\Http\Controllers\PengajuanKarirController::class, 'destroy'])->name('pengajuan-karir.destroy');
        Route::delete('/satyalancana/{id}', [SatyalancanaController::class, 'destroy'])->name('satyalancana.destroy');
        Route::delete('/layanan-surat/{id}', [\App\Http\Controllers\LayananSuratController::class, 'destroy'])->name('layanan-surat.destroy');
        Route::post('/pengajuan-cuti/{id}/update-nomor', [PengajuanCutiController::class, 'updateNomorSurat'])->name('pengajuan-cuti.update-nomor');
        Route::post('/pengajuan-cuti/rekap-kuota/simpan', [PengajuanCutiController::class, 'simpanKuotaAdmin'])->name('pengajuan-cuti.rekap-kuota.simpan');
        Route::post('/pengajuan-cuti/rekap-kuota/koreksi-jenis', [PengajuanCutiController::class, 'koreksiJenisCutiAdmin'])->name('pengajuan-cuti.rekap-kuota.koreksi-jenis');
        Route::post('/pengajuan-cuti/rekap-kuota/bulk-init', [PengajuanCutiController::class, 'bulkInitKuotaAdmin'])->name('pengajuan-cuti.rekap-kuota.bulk-init');

        // Manajemen Akun & Keamanan Pegawai (Khusus Admin)
        Route::post('/pegawai/{pegawai}/unsuspend-account', [PegawaiController::class, 'unsuspendAccount'])->name('pegawai.unsuspend');
        Route::post('/pegawai/{pegawai}/reset-password', [PegawaiController::class, 'resetAccountPassword'])->name('pegawai.reset-password');

        // Backup & Restore Database & Storage Digital
        Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
        Route::get('/backup/export', [BackupController::class, 'export'])->name('backup.export');
        Route::get('/backup/export-storage', [BackupController::class, 'exportStorage'])->name('backup.export-storage');
        Route::post('/backup/run-full', [BackupController::class, 'runFullBackup'])->name('backup.run-full');
        Route::get('/backup/download/{filename}', [BackupController::class, 'downloadArchive'])->name('backup.download-archive');
        Route::post('/backup/restore', [BackupController::class, 'restore'])->name('backup.restore');
    });

    // ======================================================================
    // ADMIN, PIMPINAN & PEGAWAI (READ ACCESS / PROTECTED BY POLICY)
    // ======================================================================
    Route::middleware(['role:admin,pimpinan,pegawai'])->group(function () {
        Route::get('/pegawai/{pegawai}', [PegawaiController::class, 'show'])->name('pegawai.show');
        Route::get('/pegawai/{id}/download-pdf', [PegawaiController::class, 'exportProfilPdf'])->name('pegawai.download-pdf');
        Route::get('/pegawai/{pegawai}/cetak-drh', [PegawaiController::class, 'cetakDrh'])->name('pegawai.cetak-drh');

        /* Modul E-Cuti Pegawai (Self-Service) */
        Route::get('/pengajuan-cuti', [PengajuanCutiController::class, 'index'])->name('pengajuan-cuti.index');
        Route::get('/pengajuan-cuti/buku-cuti', [PengajuanCutiController::class, 'bukuCutiSaya'])->name('pengajuan-cuti.buku-cuti');
        Route::get('/pengajuan-cuti/buku-cuti/pdf', [PengajuanCutiController::class, 'exportBukuCutiPdf'])->name('pengajuan-cuti.buku-cuti.pdf');
        Route::get('/pengajuan-cuti/monitoring-pimpinan', [PengajuanCutiController::class, 'monitoringPimpinan'])->name('pengajuan-cuti.monitoring-pimpinan');
        Route::get('/pengajuan-cuti/rekap-kuota', [PengajuanCutiController::class, 'rekapKuotaAdmin'])->name('pengajuan-cuti.rekap-kuota');
        Route::get('/pengajuan-cuti/rekap-kuota/export-pdf', [PengajuanCutiController::class, 'exportRekapPdf'])->name('pengajuan-cuti.rekap-kuota.export-pdf');
        Route::get('/pengajuan-cuti/create', [PengajuanCutiController::class, 'create'])->name('pengajuan-cuti.create');
        Route::post('/pengajuan-cuti', [PengajuanCutiController::class, 'store'])->name('pengajuan-cuti.store');
        Route::get('/pengajuan-cuti/{id}', [PengajuanCutiController::class, 'show'])->whereNumber('id')->name('pengajuan-cuti.show');
        Route::get('/pengajuan-cuti/{id}/lampiran', [PengajuanCutiController::class, 'previewLampiran'])->name('pengajuan-cuti.lampiran');
        Route::get('/pengajuan-cuti/{id}/arsip-final', [PengajuanCutiController::class, 'previewArsipFinal'])->name('pengajuan-cuti.arsip-final');
        Route::post('/pengajuan-cuti/{id}/cancel', [PengajuanCutiController::class, 'cancel'])->name('pengajuan-cuti.cancel');
        Route::get('/pengajuan-cuti/{id}/cetak-pdf', [PengajuanCutiController::class, 'cetakFormPdf'])->name('pengajuan-cuti.cetak-pdf');
        Route::get('/pengajuan-cuti/{id}/print', [PengajuanCutiController::class, 'cetakFormPdf'])->name('pengajuan-cuti.print');

        /* Modul Pengajuan Karir (KGB & KP Mandiri Pegawai) */
        Route::get('/pengajuan-karir', [\App\Http\Controllers\PengajuanKarirController::class, 'index'])->name('pengajuan-karir.index');
        Route::get('/pengajuan-karir/create', [\App\Http\Controllers\PengajuanKarirController::class, 'create'])->name('pengajuan-karir.create');
        Route::post('/pengajuan-karir', [\App\Http\Controllers\PengajuanKarirController::class, 'store'])->name('pengajuan-karir.store');
        Route::get('/pengajuan-karir/{id}', [\App\Http\Controllers\PengajuanKarirController::class, 'show'])->whereNumber('id')->name('pengajuan-karir.show');
        Route::get('/pengajuan-karir/{id}/dokumen/{jenis}', [\App\Http\Controllers\PengajuanKarirController::class, 'previewDokumen'])->name('pengajuan-karir.dokumen');
        Route::post('/pengajuan-karir/{id}/cancel', [\App\Http\Controllers\PengajuanKarirController::class, 'cancel'])->name('pengajuan-karir.cancel');
        Route::get('/reports/kgb/{id}/pdf', [ReportController::class, 'exportKgbPdf'])->name('reports.kgb.pdf');
        Route::get('/reports/kp/{id}/pdf', [ReportController::class, 'exportUsulanKpPdf'])->name('reports.kp.pdf');

        /* Unduh Berkas Persyaratan & Cetak DRH Satyalancana Karya Satya */
        Route::get('/satyalancana/download-syarat', [SatyalancanaController::class, 'downloadSyarat'])->name('satyalancana.download-syarat');
        Route::get('/satyalancana/{pegawai}/cetak-drh', [SatyalancanaController::class, 'cetakDrh'])->name('satyalancana.cetak-drh');
        Route::get('/satyalancana/{id}/pdf', [SatyalancanaController::class, 'cetakPdf'])->whereNumber('id')->name('satyalancana.cetak-pdf');
        Route::get('/satyalancana/{id}', [SatyalancanaController::class, 'show'])->whereNumber('id')->name('satyalancana.show');
        Route::post('/satyalancana/{id}/cancel', [SatyalancanaController::class, 'cancel'])->name('satyalancana.cancel');

        /* Modul Karir & Monitoring (Akses Cerdas: Admin memantau seluruh ASN, Pegawai diarahkan ke layanan mandiri) */
        Route::get('/kgb', [KgbController::class, 'index'])->name('kgb.index');
        Route::get('/kenaikan-pangkat', [KpController::class, 'index'])->name('kp.index');
        Route::get('/satyalancana', [SatyalancanaController::class, 'index'])->name('satyalancana.index');
        Route::post('/satyalancana/{pegawai}/ajukan', [SatyalancanaController::class, 'ajukan'])->name('satyalancana.ajukan');
        Route::post('/pengajuan-karir/upload-syarat', [\App\Http\Controllers\PengajuanKarirController::class, 'uploadSyarat'])->name('pengajuan-karir.upload-syarat');

        /* Read-Only Riwayat List (Pegawai otomatis difilter miliknya sendiri di Controller) */
        Route::get('/riwayat-pendidikan', [RiwayatPendidikanController::class, 'index'])->name('riwayat-pendidikan.index');
        Route::get('/riwayat-jabatan', [RiwayatJabatanController::class, 'index'])->name('riwayat-jabatan.index');
        Route::get('/riwayat-pangkat', [RiwayatPangkatController::class, 'index'])->name('riwayat-pangkat.index');
        Route::get('/riwayat-diklat', [RiwayatDiklatController::class, 'index'])->name('riwayat-diklat.index');
        Route::get('/riwayat-str-sip', [RiwayatStrSipController::class, 'index'])->name('riwayat-str-sip.index');
        Route::get('/riwayat-skp', [RiwayatSkpController::class, 'index'])->name('riwayat-skp.index');

        /* Transparansi Struktur Organisasi & Peta Jabatan Digital (Akses Semua Pegawai) */
        Route::get('/anjab/peta-jabatan', [\App\Http\Controllers\PetaJabatanController::class, 'index'])->name('anjab.peta-jabatan');
        Route::get('/anjab/peta-jabatan/{jabatan}', [\App\Http\Controllers\PetaJabatanController::class, 'getJabatanDetail'])->name('anjab.peta-jabatan.detail');

        /* Transparansi DUK (Daftar Urut Kepangkatan) & Cetak Resmi (Akses Semua Pegawai, Pimpinan & Admin) */
        Route::get('/duk', [PegawaiController::class, 'duk'])->name('duk.index');
        Route::get('/reports/duk/pdf', [PegawaiController::class, 'exportDukPdf'])->name('reports.duk.pdf');
        Route::get('/reports/duk/excel', [PegawaiController::class, 'exportDukExcel'])->name('reports.duk.excel');

        /* Tugas Belajar & Izin Belajar (Pegawai memantau status studinya, Admin & Pimpinan memantau seluruh ASN) */
        Route::get('/tugas-belajar', [TugasBelajarController::class, 'index'])->name('tugas-belajar.index');

        /* Pengajuan & Verifikasi Jabatan Struktural Berbasis SK */
        Route::get('/pengajuan-jabatan', [\App\Http\Controllers\PengajuanJabatanController::class, 'index'])->name('pengajuan-jabatan.index');
        Route::post('/pengajuan-jabatan', [\App\Http\Controllers\PengajuanJabatanController::class, 'store'])->name('pengajuan-jabatan.store');
        Route::post('/pengajuan-jabatan/{id}/verifikasi', [\App\Http\Controllers\PengajuanJabatanController::class, 'verifikasi'])->name('pengajuan-jabatan.verifikasi');
    });

    // ======================================================================
    // APPROVAL CUTI, LOGBOOK & PRESENSI (ADMIN, PIMPINAN & ATASAN LANGSUNG)
    // ======================================================================
    Route::middleware(['role:admin,pimpinan,atasan'])->group(function () {
        /* Approval Pengajuan Cuti */
        Route::post('/pengajuan-cuti/{id}/approve', [PengajuanCutiController::class, 'approve'])->name('pengajuan-cuti.approve');
        Route::post('/pengajuan-cuti/{id}/verifikasi', [PengajuanCutiController::class, 'verifikasi'])->name('pengajuan-cuti.verifikasi');

        /* Monitoring & Verifikasi Logbook Kinerja Pegawai */
        Route::prefix('admin/logbook')->name('admin.logbook.')->group(function () {
            Route::get('/', [LogbookManageController::class, 'index'])->name('index');
            Route::post('/bulk-verify', [LogbookManageController::class, 'bulkVerify'])->name('bulk-verify');
            Route::post('/verify-pegawai', [LogbookManageController::class, 'verifyPegawaiBulanan'])->name('verify-pegawai');
            Route::post('/{id}/verify', [LogbookManageController::class, 'verify'])->name('verify');
            Route::get('/export/pdf', [LogbookManageController::class, 'exportRekapPdf'])->name('export.pdf');
            Route::get('/export/excel', [LogbookManageController::class, 'exportRekapExcel'])->name('export.excel');
        });

        /* Rekap Presensi Karyawan & Bawahan (Admin, Pimpinan & Atasan) */
        Route::prefix('admin/presensi')->name('admin.presensi.')->group(function () {
            Route::get('/', [AttendanceManageController::class, 'index'])->name('index');
            Route::get('/export/pdf', [AttendanceManageController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [AttendanceManageController::class, 'exportExcel'])->name('export.excel');
        });
    });

    // ======================================================================
    // ======================================================================
    // KHUSUS ADMIN & EXECUTIVE KEPEGAWAIAN (DEKAN, WADEK II, KABAG UMUM, KA POKJA KEU-KEPEG)
    // ======================================================================
    Route::middleware(['role:admin,executive_kepegawaian'])->group(function () {
        /* Executive Analytics Dashboard Dekanat & Pimpinan */
        Route::get('/pimpinan/analytics', [\App\Http\Controllers\Pimpinan\AnalyticsController::class, 'index'])->name('pimpinan.analytics');
        Route::get('/pimpinan/analytics/pdf', [\App\Http\Controllers\Pimpinan\AnalyticsController::class, 'exportPdf'])->name('pimpinan.analytics.pdf');
        Route::get('/pimpinan/executive-brief', [\App\Http\Controllers\Pimpinan\AnalyticsController::class, 'executiveBrief'])->name('pimpinan.executive-brief');

        /* Data Kepegawaian Berdasarkan Kategori (Dosen, Tendik, PHL) */
        Route::prefix('kepegawaian')->name('kepegawaian.')->group(function () {
            Route::get('/dosen', [PegawaiController::class, 'dosen'])->name('dosen.index');
            Route::get('/tendik', [PegawaiController::class, 'tendik'])->name('tendik.index');
            Route::get('/phl', [PegawaiController::class, 'phl'])->name('phl.index');
        });

        Route::get('/pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');

        /* Modul Karir & Monitoring Kepegawaian (Eksekutif & Verifikasi) */
        Route::post('/satyalancana/{id}/verifikasi', [SatyalancanaController::class, 'verifikasi'])->name('satyalancana.verifikasi');
        Route::post('/satyalancana/{id}/update-nomor', [SatyalancanaController::class, 'updateNomorSurat'])->name('satyalancana.update-nomor');
        Route::get('/satyalancana/cetak-surat-pengantar', [SatyalancanaController::class, 'cetakSuratPengantar'])->name('satyalancana.cetak-surat-pengantar');

        Route::get('/reports/reminder/pdf', [ReportController::class, 'exportReminderPdf'])->name('reports.reminder.pdf');
        Route::get('/reports/reminder/excel', [ReportController::class, 'exportReminderExcel'])->name('reports.reminder.excel');

        /* Verifikasi & Paraf Hirarkis Pengajuan Karir */
        Route::post('/pengajuan-karir/{id}/verifikasi', [\App\Http\Controllers\PengajuanKarirController::class, 'verifikasi'])->name('pengajuan-karir.verifikasi');
        Route::post('/pengajuan-karir/{id}/update-nomor', [\App\Http\Controllers\PengajuanKarirController::class, 'updateNomorSurat'])->name('pengajuan-karir.update-nomor');

        /* Pengaturan Titik Lokasi Acuan Presensi (Admin & Dekanat) */
        Route::prefix('admin/presensi')->name('admin.presensi.')->group(function () {
            Route::get('/locations', [AttendanceManageController::class, 'locations'])->name('locations');
            Route::post('/{userId}/reset-location', [AttendanceManageController::class, 'resetLocation'])->name('reset-location');
            Route::delete('/{id}', [AttendanceManageController::class, 'destroy'])->name('destroy');
        });

        /* Pusat Arsip & Rekapitulasi Persuratan Terpadu (TTE Elektronik + TTD Manual) */
        Route::post('/pengajuan-cuti/{id}/selesaikan-manual', [PengajuanCutiController::class, 'selesaikanManual'])->name('pengajuan-cuti.selesaikan-manual');

        Route::prefix('arsip-persuratan')->name('arsip-persuratan.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ArsipPersuratanController::class, 'index'])->name('index');
            Route::post('/{modul}/{id}/upload-scan', [\App\Http\Controllers\ArsipPersuratanController::class, 'uploadScan'])->name('upload-scan');
            Route::post('/{modul}/{id}/metode-ttd', [\App\Http\Controllers\ArsipPersuratanController::class, 'updateMetode'])->name('update-metode');
            Route::get('/{modul}/{id}/preview-scan', [\App\Http\Controllers\ArsipPersuratanController::class, 'previewScan'])->name('preview-scan');
            Route::get('/export/pdf', [\App\Http\Controllers\ArsipPersuratanController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [\App\Http\Controllers\ArsipPersuratanController::class, 'exportExcel'])->name('export.excel');
        });

        /* ======================================================================
         * MODUL ANALISIS JABATAN (ANJAB) & ANALISIS BEBAN KERJA (ABK)
         * Acuan: PermenPAN-RB No. 1/2020 & Peraturan BKN No. 12 & 19/2011
         * ====================================================================== */
        if (!\Illuminate\Support\Facades\Gate::has('canManageAnjabAbk')) {
            \Illuminate\Support\Facades\Gate::define('canManageAnjabAbk', fn ($user) => $user->canManageAnjabAbk());
        }

        // Analisis Beban Kerja (ABK) & Formasi — Read/Monitoring
        Route::get('/abk', [\App\Http\Controllers\AbkController::class, 'index'])->name('abk.index');
        Route::get('/abk/simulasi-formasi', [\App\Http\Controllers\AbkController::class, 'simulasiFormasi'])->name('abk.simulasi-formasi');
        Route::get('/abk/{anjab}/edit', [\App\Http\Controllers\AbkController::class, 'edit'])->name('abk.edit');
        Route::get('/abk/print/rekap', [\App\Http\Controllers\AbkController::class, 'printRekap'])->name('abk.print.rekap');

        // Analisis Jabatan (E-Anjab - 17 Butir PermenPAN-RB No. 1/2020 & SKJ PermenPAN-RB No. 38/2017) — Read/Monitoring
        Route::get('/anjab', [\App\Http\Controllers\AnjabController::class, 'index'])->name('anjab.index');
        Route::get('/anjab/skj', [\App\Http\Controllers\AnjabController::class, 'skjIndex'])->name('anjab.skj.index');
        Route::middleware('can:canManageAnjabAbk')->group(function () {
            Route::get('/anjab/skj/{jabatan}/edit', [\App\Http\Controllers\AnjabController::class, 'skjEdit'])->name('anjab.skj.edit');
            Route::put('/anjab/skj/{jabatan}', [\App\Http\Controllers\AnjabController::class, 'skjUpdate'])->name('anjab.skj.update');
            Route::get('/anjab/create', [\App\Http\Controllers\AnjabController::class, 'create'])->name('anjab.create');
            Route::post('/anjab', [\App\Http\Controllers\AnjabController::class, 'store'])->name('anjab.store');
            Route::get('/anjab/{anjab}/edit', [\App\Http\Controllers\AnjabController::class, 'edit'])->name('anjab.edit');
            Route::put('/anjab/{anjab}', [\App\Http\Controllers\AnjabController::class, 'update'])->name('anjab.update');
            Route::delete('/anjab/{anjab}', [\App\Http\Controllers\AnjabController::class, 'destroy'])->name('anjab.destroy');
            Route::post('/anjab/{anjab}/verifikasi', [\App\Http\Controllers\AnjabController::class, 'verifikasi'])->name('anjab.verifikasi');
            Route::post('/anjab/{anjab}/upload-doc', [\App\Http\Controllers\AnjabController::class, 'uploadDoc'])->name('anjab.upload-doc');
            Route::get('/anjab/{anjab}/evaluasi-jabatan', [\App\Http\Controllers\AnjabController::class, 'evaluasiJabatan'])->name('anjab.evaluasi-jabatan');
            Route::post('/anjab/{anjab}/evaluasi-jabatan', [\App\Http\Controllers\AnjabController::class, 'updateEvaluasiJabatan'])->name('anjab.evaluasi-jabatan.update');

            // Write/Mutasi Butir Tugas ABK (Khusus Pengelola Anjab & ABK: Admin & Ka Pokja Kepegawaian)
            Route::post('/abk/{anjab}/tugas', [\App\Http\Controllers\AbkController::class, 'storeTugas'])->name('abk.tugas.store');
            Route::put('/abk/tugas/{tugas}', [\App\Http\Controllers\AbkController::class, 'updateTugas'])->name('abk.tugas.update');
            Route::delete('/abk/tugas/{tugas}', [\App\Http\Controllers\AbkController::class, 'destroyTugas'])->name('abk.tugas.destroy');
        });
        Route::get('/anjab/{anjab}', [\App\Http\Controllers\AnjabController::class, 'show'])->name('anjab.show');
        Route::get('/anjab/{anjab}/print', [\App\Http\Controllers\AnjabController::class, 'print'])->name('anjab.print');

        /* ======================================================================
         * MODUL MANAJEMEN TALENTA ASN (PermenPAN-RB No. 3/2020 & UU No. 20/2023)
         * ====================================================================== */
        Route::prefix('manajemen-talenta')->name('manajemen-talenta.')->group(function () {
            Route::get('/', [TalentManagementController::class, 'index'])->name('index');
            Route::get('/rekap', [TalentManagementController::class, 'rekap'])->name('rekap');
            Route::post('/calculate', [TalentManagementController::class, 'calculate'])->name('calculate');
            Route::get('/pegawai/{pegawai}', [TalentManagementController::class, 'show'])->name('show');
            Route::post('/pegawai/{pegawai}/validasi', [TalentManagementController::class, 'validateStatus'])->name('validate');
            
            // Asesmen Kompetensi / Assessment Center BKN
            Route::get('/asesmen', [TalentManagementController::class, 'asesmenIndex'])->name('asesmen.index');
            Route::get('/asesmen/create', [TalentManagementController::class, 'asesmenCreate'])->name('asesmen.create');
            Route::post('/asesmen', [TalentManagementController::class, 'storeAsesmen'])->name('asesmen.store');
            Route::delete('/asesmen/{asesmen}', [TalentManagementController::class, 'destroyAsesmen'])->name('asesmen.destroy');

            // Rencana Suksesi Jabatan & Job Matching Anjab
            Route::get('/suksesi', [TalentManagementController::class, 'suksesiIndex'])->name('suksesi.index');
            Route::get('/suksesi/jabatan/{jabatan}', [TalentManagementController::class, 'suksesiJabatan'])->name('suksesi.jabatan');
            Route::get('/suksesi/jabatan/{jabatan}/komparasi', [TalentManagementController::class, 'komparasiKandidat'])->name('suksesi.komparasi');
            Route::post('/suksesi/nominasi', [TalentManagementController::class, 'storeSuksesiNominasi'])->name('suksesi.nominasi.store');
            Route::delete('/suksesi/nominasi/{plan}', [TalentManagementController::class, 'destroySuksesiNominasi'])->name('suksesi.nominasi.destroy');

            // Rencana Pengembangan Kompetensi Individu (IDP - Hak 20 JP Pegawai ASN)
            Route::get('/idp', [TalentManagementController::class, 'idpIndex'])->name('idp');
            Route::get('/pegawai/{pegawai}/idp', [TalentManagementController::class, 'idpDetail'])->name('pegawai.idp');

            // Sidang Komite Talenta & Berita Acara Penetapan Resmi
            Route::get('/sidang-komite', [TalentManagementController::class, 'sidangKomiteIndex'])->name('sidang-komite.index');
            Route::post('/sidang-komite/tetapkan', [TalentManagementController::class, 'tetapkanSidangKomite'])->name('sidang-komite.tetapkan');
            Route::get('/sidang-komite/cetak', [TalentManagementController::class, 'cetakBeritaAcara'])->name('sidang-komite.cetak');
        });
    });

    // ======================================================================
    // KHUSUS SUPERADMIN (AUDIT LOG & SYSTEM MAINTENANCE)
    // ======================================================================
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::post('/audit-logs/prune', [AuditLogController::class, 'prune'])->name('audit-logs.prune');
    });

    /* Fallback Route untuk modul yang masih tahap pengembangan / Coming Soon */
    Route::get('/feature/coming-soon/{module?}', [PegawaiController::class, 'comingSoon'])->name('coming.soon');
});

/* Endpoint Sinkronisasi Aman Data Cloud (Railway ke Localhost) */
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/api/cloud-sync/export', [CloudSyncController::class, 'export'])->name('cloud-sync.export');
    Route::get('/api/cloud-sync/file/{path}', [CloudSyncController::class, 'downloadFile'])->where('path', '.*')->name('cloud-sync.file');
    Route::get('/sync-db-production-simpeg-secure', [CloudSyncController::class, 'pullFromWeb'])->name('cloud-sync.legacy-halted');
});

require __DIR__ . '/auth.php';