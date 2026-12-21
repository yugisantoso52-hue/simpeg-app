<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WebhookAndBackupSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $pegawaiUser;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin Kepegawaian']);
        $pegawaiRole = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);

        $this->adminUser = User::factory()->create([
            'role_id' => $adminRole->id,
            'must_change_password' => false,
        ]);

        $this->pegawaiUser = User::factory()->create([
            'role_id' => $pegawaiRole->id,
            'must_change_password' => false,
        ]);
    }

    /**
     * Webhook deploy menolak request tanpa autentikasi (403 Forbidden)
     */
    public function test_webhook_rejects_unauthorized_request(): void
    {
        $response = $this->postJson(route('deploy.webhook'), []);
        $response->assertStatus(403);
    }

    /**
     * Webhook deploy menolak signature HMAC palsu/salah (403 Forbidden)
     */
    public function test_webhook_rejects_invalid_signature(): void
    {
        $response = $this->withHeaders([
            'X-Hub-Signature-256' => 'sha256=invalidsignaturehash1234567890abcdef',
        ])->post(route('deploy.webhook'), ['event' => 'push']);

        $response->assertStatus(403);
    }

    /**
     * Webhook deploy menolak metode GET (405 Method Not Allowed)
     */
    public function test_webhook_rejects_get_method(): void
    {
        $response = $this->get('/deploy-webhook');
        $response->assertStatus(405);
    }

    /**
     * Webhook deploy memverifikasi otorisasi dengan signature HMAC-SHA256 valid
     */
    public function test_webhook_authorizes_with_valid_signature_or_key(): void
    {
        config(['services.deploy.webhook_secret' => 'sikap_deploy_sec_2026_unri']);
        $secret = 'sikap_deploy_sec_2026_unri';
        $payload = json_encode(['test' => 'deployment']);
        $signature = 'sha256='.hash_hmac('sha256', $payload, $secret);

        // Request dengan valid HMAC signature lolos otorisasi 403
        // (Status bukan 403, melainkan melanjutkan eksekusi pipeline deploy)
        $response = $this->call(
            'POST',
            '/deploy-webhook',
            [],
            [],
            [],
            [
                'HTTP_X-Hub-Signature-256' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $payload
        );

        $this->assertNotEquals(403, $response->getStatusCode());
    }

    /**
     * Mode upload_zip menolak request tanpa key/signature valid (403)
     * dan lolos otorisasi (200 mocked in testing env) dengan key valid.
     */
    public function test_webhook_upload_zip_enforces_auth_and_accepts_valid_key(): void
    {
        config(['services.deploy.webhook_secret' => 'sikap_deploy_sec_2026_unri']);
        $fakeZip = UploadedFile::fake()->create('release.zip', 10, 'application/zip');

        $this->post('/deploy-webhook', [
            'mode'        => 'upload_zip',
            'release_zip' => $fakeZip,
        ])->assertStatus(403);

        $this->post('/deploy-webhook', [
            'key'         => 'sikap_deploy_sec_2026_unri',
            'mode'        => 'upload_zip',
            'release_zip' => $fakeZip,
        ])->assertOk()->assertJsonPath('status', 'success');
    }

    /**
     * Ekstraksi Direct ZIP Push hanya menulis file whitelist, melewati file tidak berubah,
     * memblokir .env & storage/*, dan menolak path traversal.
     */
    public function test_extract_uploaded_zip_whitelists_skips_unchanged_blocks_sensitive_and_traversal(): void
    {
        $controller = new \App\Http\Controllers\DeployWebhookController();
        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sikap_zip_test_' . uniqid();
        mkdir($tmpDir, 0777, true);

        $zipPath = $tmpDir . DIRECTORY_SEPARATOR . 'valid.zip';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);
        $zip->addFromString('app/Models/SampleModel.php', "<?php // v1\n");
        $zip->addFromString('resources/views/sample.blade.php', "<div>ok</div>\n");
        $zip->addFromString('artisan', "#!/usr/bin/env php\n");
        $zip->addFromString('.env', 'APP_KEY=EVIL');
        $zip->addFromString('.env.production', 'APP_KEY=EVIL2');
        $zip->addFromString('storage/evil.php', '<?php echo 1;');
        $zip->addFromString('vendor/evil.php', '<?php echo 2;');
        $zip->addFromString('bootstrap/cache/config.php', '<?php return [];');
        $zip->addFromString('tests/ShouldSkipTest.php', '<?php // skip');
        $zip->addFromString('random_root_file.php', '<?php // not whitelisted');
        $zip->close();

        try {
            $first = $controller->extractUploadedZipToDirectory($zipPath, $tmpDir);
            $this->assertEquals(3, $first['updated']);
            $this->assertEquals(0, $first['unchanged']);
            $this->assertEquals(7, $first['skipped']);
            $this->assertFileExists($tmpDir . '/app/Models/SampleModel.php');
            $this->assertFileExists($tmpDir . '/resources/views/sample.blade.php');
            $this->assertFileExists($tmpDir . '/artisan');
            $this->assertFileDoesNotExist($tmpDir . '/.env');
            $this->assertFileDoesNotExist($tmpDir . '/.env.production');
            $this->assertFileDoesNotExist($tmpDir . '/storage/evil.php');
            $this->assertFileDoesNotExist($tmpDir . '/vendor/evil.php');
            $this->assertFileDoesNotExist($tmpDir . '/bootstrap/cache/config.php');
            $this->assertFileDoesNotExist($tmpDir . '/tests/ShouldSkipTest.php');
            $this->assertFileDoesNotExist($tmpDir . '/random_root_file.php');

            // Jalankan ulang dengan isi identik -> seluruh 3 file dianggap unchanged
            $second = $controller->extractUploadedZipToDirectory($zipPath, $tmpDir);
            $this->assertEquals(0, $second['updated']);
            $this->assertEquals(3, $second['unchanged']);

            // Uji path traversal -> wajib melempar RuntimeException
            $evilZipPath = $tmpDir . DIRECTORY_SEPARATOR . 'evil.zip';
            $evilZip = new \ZipArchive();
            $this->assertTrue($evilZip->open($evilZipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);
            $evilZip->addFromString('../../evil.php', '<?php echo "hacked";');
            $evilZip->close();

            $this->expectException(\RuntimeException::class);
            $controller->extractUploadedZipToDirectory($evilZipPath, $tmpDir);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($tmpDir);
        }
    }

    /**
     * Backup restore menolak file dengan nama path traversal (regex validation)
     */
    public function test_backup_restore_rejects_path_traversal_filename(): void
    {
        // Karakter ';' atau spasi tidak lolos regex whitelist [a-zA-Z0-9_\-\.]+\.sql
        $file = UploadedFile::fake()->createWithContent('backup;rm-rf.sql', 'SELECT 1;');

        $response = $this->actingAs($this->adminUser)
            ->post(route('backup.restore'), [
                'backup_file' => $file,
            ]);

        $response->assertRedirect(route('backup.index'));
        $response->assertSessionHas('error', 'Nama file backup mengandung karakter tidak valid.');
    }

    /**
     * Backup restore menolak file dengan ekstensi selain .sql
     */
    public function test_backup_restore_rejects_non_sql_extension(): void
    {
        $file = UploadedFile::fake()->create('backdoor.php', 100, 'application/x-php');

        $response = $this->actingAs($this->adminUser)
            ->post(route('backup.restore'), [
                'backup_file' => $file,
            ]);

        $response->assertSessionHasErrors('backup_file');
    }

    /**
     * User bukan admin (pegawai biasa) tidak dapat mengakses menu backup (403 Forbidden)
     */
    public function test_regular_pegawai_cannot_access_backup(): void
    {
        $response = $this->actingAs($this->pegawaiUser)->get(route('backup.index'));
        $response->assertStatus(403);
    }
}
