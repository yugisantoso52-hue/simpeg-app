<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\UnitKerja;

class UnitKerjaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            [
                'kode_unit'  => 'UK-001',
                'nama_unit'  => 'Dekanat / Pimpinan Fakultas',
                'tipe_unit'  => 'Pimpinan Fakultas',
                'urutan'     => 1,
                'keterangan' => 'Unsur Pimpinan Fakultas Keperawatan UNRI (Dekan & para Wadek)',
                'parent'     => null,
            ],
            [
                'kode_unit'  => 'UK-002',
                'nama_unit'  => 'Senat Fakultas',
                'tipe_unit'  => 'Badan Pertimbangan Normatif',
                'urutan'     => 2,
                'keterangan' => 'Unsur Pertimbangan Normatif dan Perwakilan Fakultas',
                'parent'     => 'UK-001',
            ],
            [
                'kode_unit'  => 'UK-003',
                'nama_unit'  => 'Satuan Penjamin Mutu (SPMF) & GPM',
                'tipe_unit'  => 'Penjaminan Mutu',
                'urutan'     => 3,
                'keterangan' => 'Unsur Penjaminan Mutu Fakultas & Prodi (GPM S1, S2, S3, Ners)',
                'parent'     => 'UK-001',
            ],
            [
                'kode_unit'  => 'UK-004',
                'nama_unit'  => 'Jurusan Keperawatan',
                'tipe_unit'  => 'Jurusan Induk',
                'urutan'     => 4,
                'keterangan' => 'Unit Pengelola Jurusan Induk Keperawatan Fakultas Keperawatan',
                'parent'     => 'UK-001',
            ],
            [
                'kode_unit'  => 'UK-005',
                'nama_unit'  => 'Jurusan Preklinik Keperawatan',
                'tipe_unit'  => 'Jurusan Bidang',
                'urutan'     => 5,
                'keterangan' => 'Jurusan Preklinik Keperawatan Fakultas Keperawatan',
                'parent'     => 'UK-004',
            ],
            [
                'kode_unit'  => 'UK-009',
                'nama_unit'  => 'Program Studi S1 Keperawatan',
                'tipe_unit'  => 'Program Studi',
                'urutan'     => 6,
                'keterangan' => 'Program Studi Sarjana Keperawatan (S1)',
                'parent'     => 'UK-005',
            ],
            [
                'kode_unit'  => 'UK-007',
                'nama_unit'  => 'Program Studi S2 Keperawatan',
                'tipe_unit'  => 'Program Studi',
                'urutan'     => 7,
                'keterangan' => 'Program Studi Magister Keperawatan (S2)',
                'parent'     => 'UK-005',
            ],
            [
                'kode_unit'  => 'UK-016',
                'nama_unit'  => 'Program Studi S3 Keperawatan',
                'tipe_unit'  => 'Program Studi',
                'urutan'     => 8,
                'keterangan' => 'Program Studi Doktor Keperawatan (S3)',
                'parent'     => 'UK-005',
            ],
            [
                'kode_unit'  => 'UK-006',
                'nama_unit'  => 'Jurusan Klinik dan Komunitas',
                'tipe_unit'  => 'Jurusan Bidang',
                'urutan'     => 9,
                'keterangan' => 'Jurusan Klinik dan Komunitas Fakultas Keperawatan',
                'parent'     => 'UK-004',
            ],
            [
                'kode_unit'  => 'UK-008',
                'nama_unit'  => 'Program Studi Profesi Ners',
                'tipe_unit'  => 'Program Studi',
                'urutan'     => 10,
                'keterangan' => 'Program Studi Pendidikan Profesi Ners',
                'parent'     => 'UK-006',
            ],
            [
                'kode_unit'  => 'UK-010',
                'nama_unit'  => 'Bagian Umum',
                'tipe_unit'  => 'Tata Usaha / Umum',
                'urutan'     => 11,
                'keterangan' => 'Bagian Tata Usaha & Administrasi Umum Fakultas Keperawatan',
                'parent'     => 'UK-001',
            ],
            [
                'kode_unit'  => 'UK-011',
                'nama_unit'  => 'Pokja Akademik dan Kemahasiswaan',
                'tipe_unit'  => 'Kelompok Kerja (Pokja)',
                'urutan'     => 12,
                'keterangan' => 'Kelompok Kerja Bidang Akademik dan Kemahasiswaan',
                'parent'     => 'UK-010',
            ],
            [
                'kode_unit'  => 'UK-012',
                'nama_unit'  => 'Pokja Keuangan dan Kepepegawaian',
                'tipe_unit'  => 'Kelompok Kerja (Pokja)',
                'urutan'     => 13,
                'keterangan' => 'Kelompok Kerja Keuangan dan Kepepegawaian',
                'parent'     => 'UK-010',
            ],
            [
                'kode_unit'  => 'UK-013',
                'nama_unit'  => 'Pokja Umum Sarana Akademik',
                'tipe_unit'  => 'Kelompok Kerja (Pokja)',
                'urutan'     => 14,
                'keterangan' => 'Kelompok Kerja Umum Sarana Akademik',
                'parent'     => 'UK-010',
            ],
            [
                'kode_unit'  => 'UK-014',
                'nama_unit'  => 'Laboratorium Keperawatan',
                'tipe_unit'  => 'Unit Pelaksana Teknis Lab',
                'urutan'     => 15,
                'keterangan' => 'Unit Pelaksana Teknis Laboratorium Keperawatan (9 Ruang Lab)',
                'parent'     => 'UK-001',
            ],
            [
                'kode_unit'  => 'UK-015',
                'nama_unit'  => 'Unit-Unit Fungsional',
                'tipe_unit'  => 'Unit Fungsional Khusus',
                'urutan'     => 16,
                'keterangan' => 'Unit Etik, CBT, NEDU, P2M, Kerjasama, Konseling, Humas, PPID',
                'parent'     => 'UK-001',
            ],
            [
                'kode_unit'  => 'UK-017',
                'nama_unit'  => 'Organisasi Kemahasiswaan (BEM, DPM) & Alumni',
                'tipe_unit'  => 'Kemahasiswaan',
                'urutan'     => 17,
                'keterangan' => 'Organisasi Kemahasiswaan (BEM, DPM) & Ikatan Alumni',
                'parent'     => 'UK-001',
            ],
            [
                'kode_unit'  => 'FKP-01',
                'nama_unit'  => 'Fakultas Keperawatan',
                'tipe_unit'  => 'Fakultas',
                'urutan'     => 18,
                'keterangan' => 'Unit Induk Tenaga Pendidik / Dosen Fakultas Keperawatan',
                'parent'     => null,
            ],
        ];

        $kodeToId = [];
        foreach ($units as $item) {
            $unit = UnitKerja::updateOrCreate(
                ['kode_unit' => $item['kode_unit']],
                [
                    'nama_unit'  => $item['nama_unit'],
                    'tipe_unit'  => $item['tipe_unit'],
                    'urutan'     => $item['urutan'],
                    'keterangan' => $item['keterangan'],
                ]
            );
            $kodeToId[$item['kode_unit']] = $unit->id;
        }

        foreach ($units as $item) {
            $parentId = $item['parent'] ? ($kodeToId[$item['parent']] ?? null) : null;
            UnitKerja::where('kode_unit', $item['kode_unit'])->update(['parent_id' => $parentId]);
        }
    }
}