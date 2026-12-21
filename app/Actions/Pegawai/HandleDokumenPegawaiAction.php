<?php

namespace App\Actions\Pegawai;

use App\Models\Pegawai;
use App\Services\GoogleDriveGasService;
use App\Services\PegawaiStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class HandleDokumenPegawaiAction
{
    public const SK_FIELDS = [
        'file_sk_pertama'          => ['type' => 'sk_pertama', 'folder' => '02_RIWAYAT_SK', 'doc_title' => 'SK CPNS'],
        'file_sk_pangkat_terakhir' => ['type' => 'sk_pangkat', 'folder' => '02_RIWAYAT_SK', 'doc_title' => 'SK PANGKAT'],
        'file_sk_kgb_terakhir'     => ['type' => 'sk_kgb',     'folder' => '02_RIWAYAT_SK', 'doc_title' => 'SK KGB'],
        'file_karpeg'              => ['type' => 'karpeg',     'folder' => '01_DOKUMEN_UTAMA', 'doc_title' => 'KARPEG'],
        'file_pak'                 => ['type' => 'pak',        'folder' => '04_KINERJA_PENILAIAN', 'doc_title' => 'PAK'],
        'file_str'                 => ['type' => 'str_sip',    'folder' => '01_DOKUMEN_UTAMA', 'doc_title' => 'STR', 'extra' => 'STR'],
        'file_sip'                 => ['type' => 'str_sip',    'folder' => '01_DOKUMEN_UTAMA', 'doc_title' => 'SIP', 'extra' => 'SIP'],
    ];

    protected ?GoogleDriveGasService $gasDriveService;

    public function __construct(?GoogleDriveGasService $gasDriveService = null)
    {
        $this->gasDriveService = $gasDriveService;
    }

    /**
     * Memproses berkas foto dan seluruh SK utama pegawai (upload, hapus berkas lama, dan sinkronisasi ke cloud drive)
     *
     * @param array $files Berkas dari request ($request->allFiles())
     * @param Pegawai|array|null $pegawai Model pegawai saat ini atau data array calon pegawai (jika proses create)
     * @return array Atribut path file yang telah diproses untuk disimpan ke database
     */
    public function execute(array $files, Pegawai|array|null $pegawai = null): array
    {
        $processed = [];
        $isUpdate = $pegawai instanceof Pegawai;

        // 1. Foto Profil
        if (!empty($files['foto'])) {
            if ($isUpdate && !empty($pegawai->foto)) {
                $this->deleteFile($pegawai->foto);
            }
            $processed['foto'] = $this->uploadFoto($files['foto'], $pegawai);
        }

        // 2. Berkas SK Utama
        foreach (self::SK_FIELDS as $field => $config) {
            if (!empty($files[$field])) {
                if ($isUpdate && !empty($pegawai->{$field})) {
                    $this->deleteFile($pegawai->{$field});
                }
                $extra = $config['extra'] ?? null;
                $processed[$field] = $this->uploadSK($files[$field], $pegawai, $config['type'], $extra);

                // Sinkronisasi otomatis ke Google Drive SIKAP-ARSIP
                if ($isUpdate && $pegawai) {
                    $this->syncFileToDrive($pegawai, $files[$field], $config['doc_title'], $config['folder']);
                }
            }
        }

        return $processed;
    }

    /**
     * Sinkronisasi seluruh berkas utama yang diunggah saat proses Create dengan folder Drive yang konsisten
     */
    public function syncUploadedFilesToDrive(Pegawai $pegawai, array $files): void
    {
        if (!empty($files['foto']) && $files['foto'] instanceof UploadedFile) {
            $this->syncFileToDrive($pegawai, $files['foto'], 'FOTO PROFIL', '01_DOKUMEN_UTAMA');
        }

        foreach (self::SK_FIELDS as $field => $config) {
            if (!empty($files[$field]) && $files[$field] instanceof UploadedFile) {
                $this->syncFileToDrive($pegawai, $files[$field], $config['doc_title'], $config['folder']);
            }
        }
    }

    /**
     * Upload foto profil pegawai
     */
    protected function uploadFoto(UploadedFile $foto, Pegawai|array|null $pegawai = null): ?string
    {
        return PegawaiStorageService::store($foto, $pegawai, 'foto');
    }

    /**
     * Upload SK/Dokumen pegawai
     */
    protected function uploadSK(UploadedFile $file, Pegawai|array|null $pegawai = null, string $tipe = 'sk_pertama', ?string $extra = null): ?string
    {
        return PegawaiStorageService::store($file, $pegawai, $tipe, $extra);
    }

    /**
     * Hapus berkas fisik
     */
    public function deleteFile(?string $path): void
    {
        if ($path) {
            PegawaiStorageService::delete($path);
        }
    }

    /**
     * Sinkronisasikan berkas ke Google Drive GAS
     */
    public function syncFileToDrive(?Pegawai $pegawai, $file, string $tipeDokumen, string $kategoriFolder = '00_BERKAS_LAINNYA'): void
    {
        if (!$file || !($file instanceof UploadedFile) || !$pegawai) {
            return;
        }

        try {
            $driveService = $this->gasDriveService ?? app(GoogleDriveGasService::class);
            if ($driveService) {
                $driveService->uploadEmployeeFile($pegawai, $file, $tipeDokumen, $kategoriFolder);
            }
        } catch (\Throwable $e) {
            Log::warning("Gagal auto-sync berkas [{$tipeDokumen}] ke Google Drive untuk Pegawai ID {$pegawai->id}: " . $e->getMessage());
        }
    }
}
