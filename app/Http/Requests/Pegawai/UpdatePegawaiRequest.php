<?php

namespace App\Http\Requests\Pegawai;

use App\Http\Requests\Pegawai\Concerns\NormalizesPegawaiProfilInput;
use App\Models\Jabatan;
use App\Models\KelompokPenugasan;
use App\Models\Pegawai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePegawaiRequest extends FormRequest
{
    use NormalizesPegawaiProfilInput;

    protected function resolveRoutePegawai(): ?Pegawai
    {
        $pegawai = $this->route('pegawai');
        if ($pegawai instanceof Pegawai) {
            return $pegawai;
        }
        return $pegawai ? Pegawai::find($pegawai) : null;
    }

    public function authorize(): bool
    {
        if ($pegawaiModel = $this->resolveRoutePegawai()) {
            return $this->user()?->can('update', $pegawaiModel) ?? false;
        }

        return $this->user()?->hasRole('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        $canManageKepegawaian = $user && ($user->hasRole('admin') || $user->canAccessExecutiveKepegawaianMenus());

        $this->normalizePegawaiProfilInput($this->resolveRoutePegawai(), $canManageKepegawaian);
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);

        // Keamanan: Cegah privilege escalation untuk pegawai biasa (Employee Self-Service)
        // Pegawai diizinkan memperbarui data profil, unit kerja, golongan, jabatan fungsional/pelaksana,
        // hirarki atasan (selain dirinya sendiri), MKG, PAK, NIDN, KARPEG, dan data SK/TMT.
        // Bidang yang tetap terkunci (Admin/Pengelola saja): NIP, kategori/status ASN, status pegawai,
        // override manual tanggal pensiun, akun login, riwayat pangkat/jabatan/tugas belajar, serta
        // jabatan struktural/pimpinan (harus melalui pengajuan + verifikasi SK).
        $user = auth()->user();
        $isAdmin = (bool) ($user && $user->hasRole('admin'));
        $canManageKepegawaian = (bool) ($user && ($isAdmin || $user->canAccessExecutiveKepegawaianMenus()));
        $existingPegawai = $this->resolveRoutePegawai();

        if (!$isAdmin) {
            unset($data['riwayat_jabatan'], $data['riwayat_jabatan_submitted']);

            // Proteksi jabatan struktural/pimpinan:
            // - Pegawai yang sedang memegang jabatan struktural tidak boleh mengubah/melepas jabatannya sendiri.
            // - Pegawai non-struktural boleh memperbarui jabatan fungsional/pelaksana sendiri,
            //   tetapi dilarang memilih jabatan struktural/pimpinan secara langsung (harus via Pengajuan Jabatan + SK).
            if (is_array($data) && array_key_exists('jabatan_id', $data)) {
                $currentJabatan = $existingPegawai?->jabatan_id
                    ? ($existingPegawai->relationLoaded('jabatan') ? $existingPegawai->jabatan : Jabatan::find($existingPegawai->jabatan_id))
                    : null;
                $targetJabatan = !empty($data['jabatan_id'])
                    ? Jabatan::find($data['jabatan_id'])
                    : null;

                $currentIsStructural = $currentJabatan ? $currentJabatan->isStructuralPimpinan() : false;
                $targetIsStructural  = $targetJabatan ? $targetJabatan->isStructuralPimpinan() : false;

                if ($currentIsStructural || $targetIsStructural) {
                    unset($data['jabatan_id']);
                }
            }
        }

        if (!$canManageKepegawaian) {
            unset(
                $data['nip'],
                $data['status_pegawai'],
                $data['status_asn'],
                $data['jenis_pegawai'],
                $data['profil_kategori'],
                $data['sub_status'],
                $data['create_user_account'],
                $data['tanggal_pensiun'],
                $data['no_sk_pensiun'],
                $data['tmt_pensiun'],
                $data['riwayat_pangkat'],
                $data['riwayat_pangkat_submitted'],
                $data['tugas_belajar'],
                $data['tugas_belajar_submitted']
            );
        }

        if ($key === null && is_array($data)) {
            $targetIsDosen = $canManageKepegawaian
                ? $this->resolveTargetIsDosen($existingPegawai)
                : ($existingPegawai ? $existingPegawai->isDosen() : false);

            if (!$canManageKepegawaian) {
                $data['_penugasan_locked_categories'] = KelompokPenugasan::ADMIN_ONLY_KATEGORI;
            }

            if (isset($data['penugasan']) && is_array($data['penugasan'])) {
                $data['penugasan'] = $this->filterValidatedPenugasan(
                    $data['penugasan'],
                    $targetIsDosen,
                    (bool) $canManageKepegawaian,
                    $existingPegawai
                );
            }
        }

        return $data;
    }

    public function rules(): array
    {
        // Mengambil ID & model dari parameter route binding (/pegawai/{id} atau /pegawai/{pegawai})
        $pegawaiModel = $this->resolveRoutePegawai();
        $pegawai = $this->route('pegawai');
        $pegawaiId = $pegawaiModel?->id ?? (is_object($pegawai) ? $pegawai->id : $pegawai);

        $user = auth()->user();
        $canManageKepegawaian = $user && ($user->hasRole('admin') || $user->canAccessExecutiveKepegawaianMenus());

        return [
            // Wajib (Required): NIP required untuk Admin/Pengelola, opsional diabaikan untuk pegawai mandiri
            'nip'                  => $canManageKepegawaian
                ? ['required', 'string', 'max:50', Rule::unique('pegawai', 'nip')->ignore($pegawaiId)]
                : ['nullable', 'string', 'max:50'],
            'nama'                 => 'required|string|max:150',
            'nama_lengkap'         => 'nullable|string|max:150',

            // Opsional (Nullable): Seluruh kolom identitas & kontak
            'nik'                  => ['nullable', 'string', 'max:20', Rule::unique('pegawai', 'nik')->ignore($pegawaiId)],
            'npwp'                 => 'nullable|string|max:30',
            'bpjs_kesehatan'       => 'nullable|string|max:30',
            'bpjs_ketenagakerjaan' => 'nullable|string|max:30',
            'karpeg_karis_karsu'   => 'nullable|string|max:50',
            'nidn_nuptk'           => 'nullable|string|max:20',
            'gelar_depan'          => 'nullable|string|max:100',
            'gelar_belakang'       => 'nullable|string|max:100',
            'tempat_lahir'         => 'nullable|string|max:100',
            'tanggal_lahir'        => 'nullable|date',
            'jenis_kelamin'        => 'nullable|string|in:L,P,Laki-laki,Perempuan',
            'agama'                => 'nullable|string|max:30',
            'email'                => ['nullable', 'email', 'max:100', $this->emailUserUniqueClosure($pegawaiModel)],
            'no_hp'                => 'nullable|string|max:20',
            'alamat'               => 'nullable|string',
            'pendidikan_terakhir'  => 'nullable|string|max:100',
            'profil_kategori'      => 'nullable|string|in:dosen,tendik,non_asn,phl',
            'sub_status'           => 'nullable|string|in:PNS,PPPK,PHL,ULP',
            'create_user_account'  => 'nullable|boolean',
            '_profile_form_submitted' => 'nullable|boolean',
            'jenis_pegawai'        => 'nullable|in:Dosen,PNS,PPPK,PHL,ULP,Tendik',
            'kategori'             => 'nullable|string',
            'kategori_kepegawaian' => 'nullable|string|in:Dosen,Tendik,PHL',
            'status_asn'           => 'nullable|in:PNS,PPPK,Non-ASN',
            'status_pernikahan'    => 'nullable|string|max:50',
            'nama_pasangan'        => 'nullable|string|max:150',
            'jumlah_anak'          => 'nullable|integer|min:0',
            'mkg_tahun'            => 'nullable|integer|min:0|max:50',
            'mkg_bulan'            => 'nullable|integer|min:0|max:11',
            'mkg_mode'             => 'nullable|string|in:auto,manual',

            // Kontak Tambahan & Domisili
            'no_hp_darurat'            => 'nullable|string|max:20',
            'nama_kontak_darurat'      => 'nullable|string|max:100',
            'hubungan_kontak_darurat'  => 'nullable|string|max:50',
            'alamat_domisili'          => 'nullable|string',
            'kode_pos'                 => 'nullable|string|max:10',
            'kota_domisili'            => 'nullable|string|max:100',
            'provinsi'                 => 'nullable|string|max:100',

            // Kepegawaian Teknis
            'jenis_jabatan'            => 'nullable|string|max:100',
            'angka_kredit'             => 'nullable|numeric|min:0',
            'batas_usia_pensiun'       => 'nullable|integer|in:56,58,60,65,70',
            'tanggal_pensiun'          => 'nullable|date',
            'no_sk_pensiun'            => 'nullable|string|max:100',
            'tmt_pensiun'              => 'nullable|date',
            'jenis_kontrak'            => 'nullable|string|max:100',
            'tanggal_kontrak_mulai'    => 'nullable|date',
            'tanggal_kontrak_selesai'  => 'nullable|date|after_or_equal:tanggal_kontrak_mulai',

            // Relasi Utama & Alur Persetujuan (Approval Flow — dilarang menunjuk diri sendiri sebagai atasan)
            'unit_kerja_id'        => 'nullable|exists:unit_kerja,id',
            'jabatan_id'           => 'nullable|exists:jabatan,id',
            'atasan_id'            => array_filter(['nullable', 'exists:pegawai,id', $pegawaiId ? Rule::notIn([$pegawaiId]) : null]),
            'pejabat_penilai_id'   => array_filter(['nullable', 'exists:pegawai,id', $pegawaiId ? Rule::notIn([$pegawaiId]) : null]),
            'atasan_cuti_id'       => array_filter(['nullable', 'exists:pegawai,id', $pegawaiId ? Rule::notIn([$pegawaiId]) : null]),
            'golongan_id'          => 'nullable|exists:golongan,id',

            // Legalitas Profesi Kesehatan (STR & SIP Dosen/Nakes)
            'nomor_str'                => 'nullable|string|max:50',
            'tanggal_kadaluarsa_str'   => 'nullable|date',
            'file_str'                 => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'nomor_sip'                => 'nullable|string|max:50',
            'tanggal_kadaluarsa_sip'   => 'nullable|date',
            'file_sip'                 => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            // Tanggal, SK & Dokumen
            'tanggal_masuk'        => 'nullable|date',
            'tmt_sk_pertama'       => 'nullable|date',
            'tmt_pangkat_terakhir' => 'nullable|date',
            'tmt_kgb_terakhir'     => 'nullable|date',
            'nomor_sk_pertama'           => 'nullable|string|max:100',
            'tanggal_sk_pertama'         => 'nullable|date',
            'nomor_sk_pangkat_terakhir'   => 'nullable|string|max:100',
            'tanggal_sk_pangkat_terakhir' => 'nullable|date',
            'status_pegawai'       => 'nullable|in:Aktif,Tugas Belajar,Non Aktif,Pensiun',
            
            // Upload Berkas (Opsional)
            'foto'                 => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:10240',
            'file_sk_pertama'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'file_sk_pangkat_terakhir' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'file_sk_kgb_terakhir'     => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'file_karpeg'              => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'file_pak'                 => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'nomor_pak'                => 'nullable|string|max:100',
            'tanggal_pak'              => 'nullable|date',

            // Penugasan / keanggotaan non-struktural (KJFD, Unit Fungsional, Laboratorium - boleh diisi mandiri; SPMF & Senat dikelola Admin)
            'penugasan_submitted'                      => 'nullable|boolean',
            'penugasan'                                => 'nullable|array|max:60',
            'penugasan.*.kelompok_penugasan_id'        => 'required|integer|exists:kelompok_penugasan,id',
            'penugasan.*.peran'                        => 'nullable|string|in:Ketua,Sekretaris,Koordinator,Anggota,Staf',

            // Validasi Input Multi-Riwayat Pendidikan (Opsional)
            'riwayat_pendidikan_submitted'             => 'nullable|boolean',
            'riwayat_pendidikan'                       => 'nullable|array',
            'riwayat_pendidikan.*.id'                  => 'nullable|integer',
            'riwayat_pendidikan.*.jenjang'             => 'nullable|string|max:50',
            'riwayat_pendidikan.*.institusi'           => 'nullable|string|max:255',
            'riwayat_pendidikan.*.fakultas'            => 'nullable|string|max:150',
            'riwayat_pendidikan.*.jurusan'             => 'nullable|string|max:150',
            'riwayat_pendidikan.*.tahun_lulus'         => 'nullable|integer',
            'riwayat_pendidikan.*.ijazah'              => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            // Validasi Input Multi-Riwayat Pangkat (Opsional)
            'riwayat_pangkat_submitted'                => 'nullable|boolean',
            'riwayat_pangkat'                          => 'nullable|array',
            'riwayat_pangkat.*.id'                     => 'nullable|integer',
            'riwayat_pangkat.*.golongan_id'            => 'nullable|exists:golongan,id',
            'riwayat_pangkat.*.tmt'                    => 'nullable|date',
            'riwayat_pangkat.*.nomor_sk'               => 'nullable|string|max:100',
            'riwayat_pangkat.*.tanggal_sk'             => 'nullable|date',
            'riwayat_pangkat.*.status'                 => 'nullable|string|max:50',
            'riwayat_pangkat.*.file_sk'                => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            // Validasi Input Multi-Riwayat Jabatan (Opsional)
            'riwayat_jabatan_submitted'                => 'nullable|boolean',
            'riwayat_jabatan'                          => 'nullable|array',
            'riwayat_jabatan.*.id'                     => 'nullable|integer',
            'riwayat_jabatan.*.jabatan_id'             => 'nullable|exists:jabatan,id',
            'riwayat_jabatan.*.unit_kerja_id'          => 'nullable|exists:unit_kerja,id',
            'riwayat_jabatan.*.tmt_jabatan'            => 'nullable|date',
            'riwayat_jabatan.*.nomor_sk'               => 'nullable|string|max:100',
            'riwayat_jabatan.*.tanggal_sk'             => 'nullable|date',
            'riwayat_jabatan.*.status'                 => 'nullable|string|max:50',
            'riwayat_jabatan.*.file_sk'                => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            // Validasi Input Multi-Riwayat Diklat (Opsional)
            'riwayat_diklat_submitted'                 => 'nullable|boolean',
            'riwayat_diklat'                           => 'nullable|array',
            'riwayat_diklat.*.id'                      => 'nullable|integer',
            'riwayat_diklat.*.nama_diklat'             => 'nullable|string|max:255',
            'riwayat_diklat.*.penyelenggara'           => 'nullable|string|max:255',
            'riwayat_diklat.*.jenis_diklat'            => 'nullable|string|max:100',
            'riwayat_diklat.*.nomor_sertifikat'        => 'nullable|string|max:150',
            'riwayat_diklat.*.tanggal_mulai'           => 'nullable|date',
            'riwayat_diklat.*.tanggal_selesai'         => 'nullable|date',
            'riwayat_diklat.*.jumlah_jam'              => 'nullable|integer|min:0',
            'riwayat_diklat.*.status'                  => 'nullable|string|max:50',
            'riwayat_diklat.*.keterangan'              => 'nullable|string',
            'riwayat_diklat.*.file_sertifikat'         => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            // Validasi Penilaian Kinerja (SKP 2 Tahun Lalu)
            'riwayat_skp'                              => 'nullable|array',
            'riwayat_skp.*.id'                         => 'nullable|integer',
            'riwayat_skp.*.tahun'                      => 'nullable|integer',
            'riwayat_skp.*.predikat_kinerja'           => 'nullable|string|max:50',
            'riwayat_skp.*.pejabat_penilai'            => 'nullable|string|max:255',
            'riwayat_skp.*.file_rencana_skp'           => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'riwayat_skp.*.file_evaluasi_skp'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            // Validasi Piagam Satyalancana Terdahulu
            'piagam_satyalancana'                      => 'nullable|array',
            'piagam_satyalancana.id'                   => 'nullable|integer',
            'piagam_satyalancana.nama_penghargaan'     => 'nullable|string|max:255',
            'piagam_satyalancana.nomor_sk'              => 'nullable|string|max:100',
            'piagam_satyalancana.tanggal_sk'            => 'nullable|date',
            'piagam_satyalancana.instansi_pemberi'      => 'nullable|string|max:255',
            'piagam_satyalancana.file_sk'               => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            // Validasi Input Multi-Riwayat Penghargaan & Tanda Jasa Lainnya (Opsional)
            'riwayat_penghargaan_submitted'            => 'nullable|boolean',
            'riwayat_penghargaan'                      => 'nullable|array',
            'riwayat_penghargaan.*.id'                 => 'nullable|integer',
            'riwayat_penghargaan.*.nama_penghargaan'   => 'nullable|string|max:255',
            'riwayat_penghargaan.*.jenis_penghargaan'  => 'nullable|string|max:100',
            'riwayat_penghargaan.*.instansi_pemberi'   => 'nullable|string|max:255',
            'riwayat_penghargaan.*.nomor_sk'           => 'nullable|string|max:100',
            'riwayat_penghargaan.*.tanggal_terima'     => 'nullable|date',
            'riwayat_penghargaan.*.file_sk'            => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            // Validasi Input Multi-Riwayat Keanggotaan Organisasi (Opsional)
            'riwayat_organisasi_submitted'             => 'nullable|boolean',
            'riwayat_organisasi'                       => 'nullable|array',
            'riwayat_organisasi.*.id'                  => 'nullable|integer',
            'riwayat_organisasi.*.nama_organisasi'     => 'nullable|string|max:255',
            'riwayat_organisasi.*.jabatan_organisasi'  => 'nullable|string|max:150',
            'riwayat_organisasi.*.tahun_mulai'         => 'nullable|integer',
            'riwayat_organisasi.*.tahun_selesai'       => 'nullable|integer',
            'riwayat_organisasi.*.masih_aktif'         => 'nullable|boolean',

            // Validasi Input Multi-Riwayat Publikasi Ilmiah & Karya (Opsional)
            'riwayat_publikasi_submitted'              => 'nullable|boolean',
            'riwayat_publikasi'                        => 'nullable|array',
            'riwayat_publikasi.*.id'                   => 'nullable|integer',
            'riwayat_publikasi.*.judul_publikasi'      => 'nullable|string|max:500',
            'riwayat_publikasi.*.jenis_publikasi'      => 'nullable|string|max:100',
            'riwayat_publikasi.*.indeksasi'            => 'nullable|string|max:100',
            'riwayat_publikasi.*.nama_jurnal'          => 'nullable|string|max:255',
            'riwayat_publikasi.*.penerbit'             => 'nullable|string|max:255',
            'riwayat_publikasi.*.tahun_terbit'         => 'nullable|integer',
            'riwayat_publikasi.*.volume_nomor'         => 'nullable|string|max:100',
            'riwayat_publikasi.*.url_doi'              => 'nullable|string|max:500',
            'riwayat_publikasi.*.file_publikasi'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            // Validasi Input Multi-Riwayat Tugas Belajar & Izin Belajar (Opsional)
            'tugas_belajar_submitted'                  => 'nullable|boolean',
            'tugas_belajar'                            => 'nullable|array',
            'tugas_belajar.*.id'                       => 'nullable|integer',
            'tugas_belajar.*.jenis_pengembangan'       => 'nullable|string|max:100',
            'tugas_belajar.*.jenjang_studi'            => 'nullable|string|max:100',
            'tugas_belajar.*.perguruan_tinggi'         => 'nullable|string|max:255',
            'tugas_belajar.*.program_studi'            => 'nullable|string|max:255',
            'tugas_belajar.*.negara'                   => 'nullable|string|max:100',
            'tugas_belajar.*.sumber_pembiayaan'        => 'nullable|string|max:150',
            'tugas_belajar.*.nomor_sk'                 => 'nullable|string|max:100',
            'tugas_belajar.*.tanggal_mulai'            => 'nullable|date',
            'tugas_belajar.*.tanggal_selesai'          => 'nullable|date',
            'tugas_belajar.*.semester_berjalan'        => 'nullable|integer|min:1',
            'tugas_belajar.*.status_studi'             => 'nullable|string|max:100',
            'tugas_belajar.*.file_sk'                  => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];
    }

    public function attributes(): array
    {
        return [
            'nip'                         => 'NIP',
            'nama_lengkap'                => 'Nama Lengkap',
            'nama'                        => 'Nama Lengkap',
            'unit_kerja_id'               => 'Unit Kerja',
            'jabatan_id'                  => 'Jabatan',
            'golongan_id'                 => 'Golongan/Pangkat',
            'status_pegawai'              => 'Status Kepegawaian',
            'foto'                        => 'Foto Pegawai',
            'file_sk_pertama'             => 'Berkas SK Pengangkatan Pertama',
            'file_sk_pangkat_terakhir'    => 'Berkas SK Pangkat Terakhir',
            'file_sk_kgb_terakhir'        => 'Berkas SK KGB Terakhir',
            'file_karpeg'                 => 'Berkas KARPEG',
            'file_pak'                    => 'Berkas Dokumen PAK',
            'file_str'                    => 'Berkas Dokumen STR',
            'file_sip'                    => 'Berkas Dokumen SIP',
            'pendidikan_ijazah'           => 'File Ijazah Pendidikan',
            'diklat_sertifikat'           => 'File Sertifikat Diklat',
            'nomor_sk_pertama'            => 'Nomor SK Pertama',
            'tanggal_sk_pertama'          => 'Tanggal SK Pertama',
            'nomor_sk_pangkat_terakhir'   => 'Nomor SK Pangkat Terakhir',
            'tanggal_sk_pangkat_terakhir' => 'Tanggal SK Pangkat Terakhir',
            'nik'                         => 'NIK (Nomor Induk Kependudukan)',
            'npwp'                        => 'NPWP',
            'bpjs_kesehatan'              => 'Nomor BPJS Kesehatan',
            'bpjs_ketenagakerjaan'        => 'Nomor BPJS Ketenagakerjaan',
            'pejabat_penilai_id'          => 'Pejabat Penilai Kinerja',
            'atasan_cuti_id'              => 'Atasan Langsung Cuti',
            'nomor_str'                   => 'Nomor STR',
            'nomor_sip'                   => 'Nomor SIP',
            'riwayat_pendidikan.*.ijazah' => 'Berkas Ijazah',
            'riwayat_diklat.*.file_sertifikat' => 'Berkas Sertifikat Diklat',
            'riwayat_jabatan.*.file_sk'   => 'Berkas SK Jabatan',
            'riwayat_pangkat.*.file_sk'   => 'Berkas SK Pangkat',
            'riwayat_skp.*.file_rencana_skp' => 'Berkas Rencana SKP',
            'riwayat_skp.*.file_evaluasi_skp' => 'Berkas Evaluasi SKP',
            'piagam_satyalancana.file_sk' => 'Berkas Piagam Satyalancana',
            'riwayat_penghargaan.*.file_sk' => 'Berkas SK Penghargaan',
            'riwayat_publikasi.*.file_publikasi' => 'Berkas Publikasi Ilmiah',
            'tugas_belajar.*.file_sk'     => 'Berkas SK Tugas Belajar',
        ];
    }

    public function messages(): array
    {
        return [
            'nip.required'           => 'NIP wajib diisi.',
            'nip.unique'             => 'NIP sudah terdaftar pada pegawai lain.',
            'nama.required'          => 'Nama Lengkap wajib diisi.',
            'nama_lengkap.required'  => 'Nama Lengkap wajib diisi.',

            // Pesan Validasi Berkas Unggahan (MIME Type, Ekstensi & Ukuran Maksimal)
            'foto.mimes'             => 'Format foto profil harus berupa file gambar: JPG, JPEG, PNG, atau PDF.',
            'foto.max'               => 'Ukuran file foto profil tidak boleh melebihi 10 MB.',
            'foto.file'              => 'Berkas foto profil harus berupa file yang valid.',

            'file_sk_pertama.mimes'          => 'Format Berkas SK Pertama harus berupa dokumen PDF atau gambar (JPG, JPEG, PNG).',
            'file_sk_pertama.max'            => 'Ukuran Berkas SK Pertama tidak boleh melebihi 10 MB.',
            'file_sk_pangkat_terakhir.mimes' => 'Format Berkas SK Pangkat Terakhir harus berupa dokumen PDF atau gambar (JPG, JPEG, PNG).',
            'file_sk_pangkat_terakhir.max'   => 'Ukuran Berkas SK Pangkat Terakhir tidak boleh melebihi 10 MB.',
            'file_sk_kgb_terakhir.mimes'     => 'Format Berkas SK KGB Terakhir harus berupa dokumen PDF atau gambar (JPG, JPEG, PNG).',
            'file_sk_kgb_terakhir.max'       => 'Ukuran Berkas SK KGB Terakhir tidak boleh melebihi 10 MB.',
            'file_karpeg.mimes'              => 'Format Berkas KARPEG harus berupa dokumen PDF atau gambar (JPG, JPEG, PNG).',
            'file_karpeg.max'                => 'Ukuran Berkas KARPEG tidak boleh melebihi 10 MB.',
            'file_pak.mimes'                 => 'Format Berkas PAK harus berupa dokumen PDF atau gambar (JPG, JPEG, PNG).',
            'file_pak.max'                   => 'Ukuran Berkas PAK tidak boleh melebihi 10 MB.',
            'file_str.mimes'                 => 'Format Berkas STR harus berupa dokumen PDF atau gambar (JPG, JPEG, PNG).',
            'file_str.max'                   => 'Ukuran Berkas STR tidak boleh melebihi 10 MB.',
            'file_sip.mimes'                 => 'Format Berkas SIP harus berupa dokumen PDF atau gambar (JPG, JPEG, PNG).',
            'file_sip.max'                   => 'Ukuran Berkas SIP tidak boleh melebihi 10 MB.',

            // Pesan Validasi Berkas Multi-Riwayat
            'riwayat_pendidikan.*.ijazah.mimes'          => 'Berkas ijazah harus berformat PDF, JPG, JPEG, atau PNG.',
            'riwayat_pendidikan.*.ijazah.max'            => 'Ukuran berkas ijazah maksimal adalah 10 MB.',
            'riwayat_diklat.*.file_sertifikat.mimes'     => 'Berkas sertifikat diklat harus berformat PDF, JPG, JPEG, atau PNG.',
            'riwayat_diklat.*.file_sertifikat.max'       => 'Ukuran berkas sertifikat diklat maksimal adalah 10 MB.',
            'riwayat_jabatan.*.file_sk.mimes'            => 'Berkas SK jabatan harus berformat PDF, JPG, JPEG, atau PNG.',
            'riwayat_jabatan.*.file_sk.max'              => 'Ukuran berkas SK jabatan maksimal adalah 10 MB.',
            'riwayat_pangkat.*.file_sk.mimes'            => 'Berkas SK pangkat harus berformat PDF, JPG, JPEG, atau PNG.',
            'riwayat_pangkat.*.file_sk.max'              => 'Ukuran berkas SK pangkat maksimal adalah 10 MB.',
            'riwayat_skp.*.file_rencana_skp.mimes'       => 'Berkas rencana SKP harus berformat PDF, JPG, JPEG, atau PNG.',
            'riwayat_skp.*.file_rencana_skp.max'         => 'Ukuran berkas rencana SKP maksimal adalah 10 MB.',
            'riwayat_skp.*.file_evaluasi_skp.mimes'      => 'Berkas evaluasi SKP harus berformat PDF, JPG, JPEG, atau PNG.',
            'riwayat_skp.*.file_evaluasi_skp.max'        => 'Ukuran berkas evaluasi SKP maksimal adalah 10 MB.',
            'piagam_satyalancana.file_sk.mimes'          => 'Berkas piagam satyalancana harus berformat PDF, JPG, JPEG, atau PNG.',
            'piagam_satyalancana.file_sk.max'            => 'Ukuran berkas piagam satyalancana maksimal adalah 10 MB.',
            'riwayat_penghargaan.*.file_sk.mimes'        => 'Berkas SK penghargaan harus berformat PDF, JPG, JPEG, atau PNG.',
            'riwayat_penghargaan.*.file_sk.max'          => 'Ukuran berkas SK penghargaan maksimal adalah 10 MB.',
            'riwayat_publikasi.*.file_publikasi.mimes'   => 'Berkas dokumen publikasi harus berformat PDF, JPG, JPEG, atau PNG.',
            'riwayat_publikasi.*.file_publikasi.max'     => 'Ukuran berkas dokumen publikasi maksimal adalah 10 MB.',
            'tugas_belajar.*.file_sk.mimes'              => 'Berkas SK tugas/izin belajar harus berformat PDF, JPG, JPEG, atau PNG.',
            'tugas_belajar.*.file_sk.max'                => 'Ukuran berkas SK tugas/izin belajar maksimal adalah 10 MB.',

            // Pesan fallback umum
            'mimes'                  => 'Format berkas :attribute tidak didukung. Harap unggah dokumen PDF atau gambar (JPG, JPEG, PNG).',
            'max'                    => 'Ukuran berkas :attribute terlalu besar. Batas maksimal yang diizinkan adalah 10 MB.',
            'file'                   => 'Unggahan :attribute harus berupa file dokumen atau gambar yang sah.',
        ];
    }
}