<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Logbook;
use App\Models\Pegawai;
use App\Models\RiwayatSkp;
use App\Models\Role;
use App\Models\User;
use App\Services\TalentScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TalentScoringGuardrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_below_min_records_falls_back_to_100_percent_skp_and_activates_at_5_records(): void
    {
        $role = Role::firstOrCreate(['name' => 'pegawai'], ['display_name' => 'Pegawai']);
        $pegawai = Pegawai::create([
            'nip'            => '199001012020011001',
            'nama'           => 'Pegawai Uji Guardrail',
            'jenis_pegawai'  => 'PNS',
            'status_pegawai' => 'Aktif',
        ]);
        $user = User::factory()->create([
            'role_id'              => $role->id,
            'pegawai_id'           => $pegawai->id,
            'must_change_password' => false,
        ]);

        $year = 2026;
        RiwayatSkp::create([
            'pegawai_id'       => $pegawai->id,
            'tahun'            => $year - 1,
            'predikat_kinerja' => 'Baik',
            'nilai_skp'        => 85.00,
        ]);

        // 1. Tambah 1 rekaman absen terlambat (< 5) -> HARUS diabaikan (null) & skor tetap 85.00
        Attendance::create([
            'user_id'            => $user->id,
            'attendance_date'    => '2026-01-05',
            'check_in_time'      => '09:00:00',
            'check_in_latitude'  => 0.4785,
            'check_in_longitude' => 101.3806,
            'check_in_photo_path' => 'attendances/dummy.jpg',
            'status'             => 'late',
        ]);

        $svc = app(TalentScoringService::class);
        $mappingLow = $svc->calculatePegawaiTalent($pegawai->fresh(), $year);
        $this->assertNull($mappingLow->skor_disiplin_kehadiran);
        $this->assertNull($mappingLow->skor_aktivitas_logbook);
        $this->assertEquals(85.00, (float) $mappingLow->sumbu_kinerja_nilai);

        // Pastikan halaman /talenta-saya menampilkan keterangan transparan logbook.unri.ac.id
        $this->actingAs($user)
            ->get(route('manajemen-talenta.my-talent', ['tahun' => $year]))
            ->assertOk()
            ->assertSee('logbook.unri.ac.id')
            ->assertSee('Bobot dialihkan 100% ke SKP');

        // 2. Tambah hingga 5 rekaman presensi & 5 logbook -> HARUS otomatis aktif bobot 80/10/10
        for ($d = 6; $d <= 9; $d++) {
            Attendance::create([
                'user_id'            => $user->id,
                'attendance_date'    => sprintf('2026-01-%02d', $d),
                'check_in_time'      => '07:45:00',
                'check_in_latitude'  => 0.4785,
                'check_in_longitude' => 101.3806,
                'check_in_photo_path' => 'attendances/dummy.jpg',
                'status'             => 'present',
            ]);
        }
        for ($d = 5; $d <= 9; $d++) {
            Logbook::create([
                'pegawai_id'        => $pegawai->id,
                'user_id'           => $user->id,
                'tanggal'           => sprintf('2026-01-%02d', $d),
                'jam_mulai'         => '08:00:00',
                'jam_selesai'       => '10:00:00',
                'durasi_menit'      => 120,
                'kategori_kegiatan'  => 'Tugas Pokok',
                'aktivitas'          => 'Aktivitas ' . $d,
                'deskripsi_kegiatan' => 'Deskripsi aktivitas rutin hari ke-' . $d,
                'status'             => Logbook::STATUS_DISETUJUI,
            ]);
        }

        // 4 hadir tepat waktu dari 5 = 80.00%; 5 disetujui dari 5 = 100.00%
        // Skor = (85 * 0.80) + (80 * 0.10) + (100 * 0.10) = 68 + 8 + 10 = 86.00
        $mappingFull = $svc->calculatePegawaiTalent($pegawai->fresh(), $year);
        $this->assertEquals(80.00, (float) $mappingFull->skor_disiplin_kehadiran);
        $this->assertEquals(100.00, (float) $mappingFull->skor_aktivitas_logbook);
        $this->assertEquals(86.00, (float) $mappingFull->sumbu_kinerja_nilai);
    }
}
