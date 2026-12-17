@php
    $existingPegawai = $pegawai ?? null;
    $canManage = $canManageKepegawaian ?? (auth()->user()?->hasRole('admin') || auth()->user()?->canAccessExecutiveKepegawaianMenus());

    // 1. Tentukan Kategori Profil awal (prioritas: old() -> $pegawai -> parameter ?kategori=)
    $oldProfilKat = strtolower((string) old('profil_kategori', ''));
    $oldKatLegacy = strtolower((string) old('kategori', ''));
    $oldJenisPeg  = strtoupper(trim((string) old('jenis_pegawai', '')));
    $oldStatusAsn = strtoupper(trim((string) old('status_asn', '')));

    if (in_array($oldProfilKat, ['dosen', 'tendik', 'non_asn'], true)) {
        $initProfilKategori = $oldProfilKat;
    } elseif ($oldKatLegacy === 'phl' || in_array($oldJenisPeg, ['PHL', 'ULP', 'HONORER', 'TENAGA KONTRAK'], true) || in_array($oldStatusAsn, ['NON-ASN', 'NON ASN'], true)) {
        $initProfilKategori = 'non_asn';
    } elseif ($oldKatLegacy === 'dosen' || $oldJenisPeg === 'DOSEN') {
        $initProfilKategori = 'dosen';
    } elseif ($oldKatLegacy === 'tendik' || in_array($oldJenisPeg, ['PNS', 'PPPK', 'TENDIK'], true)) {
        $initProfilKategori = 'tendik';
    } elseif ($existingPegawai) {
        $initProfilKategori = $existingPegawai->isNonAsn() ? 'non_asn' : ($existingPegawai->isDosen() ? 'dosen' : 'tendik');
    } else {
        $reqKat = strtolower((string) ($kategori ?? 'all'));
        $initProfilKategori = match ($reqKat) {
            'tendik' => 'tendik',
            'phl', 'non_asn', 'ulp' => 'non_asn',
            default => 'dosen',
        };
    }

    // 2. Tentukan Sub-Status awal ('PNS'|'PPPK' untuk ASN, 'PHL'|'ULP' untuk Non-ASN)
    $oldSubStatus = strtoupper(trim((string) old('sub_status', '')));
    if ($initProfilKategori === 'non_asn') {
        if (in_array($oldSubStatus, ['PHL', 'ULP'], true)) {
            $initSubStatus = $oldSubStatus;
        } elseif (in_array($oldJenisPeg, ['PHL', 'ULP'], true)) {
            $initSubStatus = $oldJenisPeg;
        } elseif ($existingPegawai) {
            $initSubStatus = $existingPegawai->profil_kategori === 'ulp' ? 'ULP' : 'PHL';
        } else {
            $initSubStatus = 'PHL';
        }
    } else {
        if (in_array($oldSubStatus, ['PNS', 'PPPK'], true)) {
            $initSubStatus = $oldSubStatus;
        } elseif ($oldStatusAsn === 'PPPK' || $oldJenisPeg === 'PPPK') {
            $initSubStatus = 'PPPK';
        } elseif ($oldStatusAsn === 'PNS' || $oldJenisPeg === 'PNS') {
            $initSubStatus = 'PNS';
        } elseif ($existingPegawai) {
            $initSubStatus = $existingPegawai->isPppk() ? 'PPPK' : 'PNS';
        } else {
            $initSubStatus = 'PNS';
        }
    }

    $initNipValue = (string) old('nip', $existingPegawai->nip ?? '');
    $initHasStrSip = ($existingPegawai && (!empty($existingPegawai->nomor_str) || !empty($existingPegawai->nomor_sip) || ($existingPegawai->riwayatStrSip && $existingPegawai->riwayatStrSip->isNotEmpty())))
        || !empty(old('nomor_str')) || !empty(old('nomor_sip'));
    $initHasPak = ($existingPegawai && (((float) ($existingPegawai->angka_kredit ?? 0) > 0) || !empty($existingPegawai->nomor_pak) || !empty($existingPegawai->file_pak)))
        || !empty(old('nomor_pak')) || ((float) old('angka_kredit', 0) > 0);
    $initHasPublikasi = ($existingPegawai && ($existingPegawai->riwayatPublikasi && $existingPegawai->riwayatPublikasi->isNotEmpty()))
        || !empty(old('riwayat_publikasi'));
    $initHasExistingUser = (bool) ($existingPegawai && $existingPegawai->user !== null);
    $isEditMode = (bool) ($existingPegawai && $existingPegawai->exists);
    $hasOldBup = old('batas_usia_pensiun') !== null && old('batas_usia_pensiun') !== '';
@endphp

<script>
    window.__pegawaiProfilFormInit = @js([
        'profilKategori'       => $initProfilKategori,
        'subStatus'            => $initSubStatus,
        'nipCode'              => $initNipValue,
        'createUserAccount'    => (bool) old('create_user_account'),
        'canManageKepegawaian' => (bool) $canManage,
        'isEditMode'           => $isEditMode,
        'hasExistingUser'      => $initHasExistingUser,
        'showStrSipTendik'     => $initHasStrSip,
        'showPakTendik'        => $initHasPak,
        'showPublikasiTendik'  => $initHasPublikasi,
    ]);

    window.pegawaiProfilFormState = function(config) {
        return {
            profilKategori: config.profilKategori,
            subStatus: config.subStatus,
            nipCode: config.nipCode || '',
            createUserAccount: Boolean(config.createUserAccount),
            canManageKepegawaian: Boolean(config.canManageKepegawaian),
            isEditMode: Boolean(config.isEditMode),
            hasExistingUser: Boolean(config.hasExistingUser),
            showStrSipTendik: Boolean(config.showStrSipTendik),
            showPakTendik: Boolean(config.showPakTendik),
            showPublikasiTendik: Boolean(config.showPublikasiTendik),

            get isDosen() { return this.profilKategori === 'dosen'; },
            get isTendik() { return this.profilKategori === 'tendik'; },
            get isNonAsn() { return this.profilKategori === 'non_asn'; },
            get isAsn() { return !this.isNonAsn; },
            get isPns() { return this.isAsn && this.subStatus === 'PNS'; },
            get isPppk() { return this.isAsn && this.subStatus === 'PPPK'; },
            get isPhl() { return this.isNonAsn && this.subStatus === 'PHL'; },
            get isUlp() { return this.isNonAsn && this.subStatus === 'ULP'; },

            get resolvedJenisPegawai() {
                if (this.isDosen) return 'Dosen';
                if (this.isTendik) return this.isPppk ? 'PPPK' : 'PNS';
                return this.isUlp ? 'ULP' : 'PHL';
            },
            get resolvedStatusAsn() {
                if (this.isNonAsn) return 'Non-ASN';
                return this.isPppk ? 'PPPK' : 'PNS';
            },
            get activeProfileLabel() {
                if (this.isDosen && this.isPns) return 'Dosen PNS';
                if (this.isDosen && this.isPppk) return 'Dosen PPPK';
                if (this.isTendik && this.isPns) return 'Tendik PNS';
                if (this.isTendik && this.isPppk) return 'Tendik PPPK';
                return this.isUlp ? 'Non-ASN (ULP)' : 'Non-ASN (PHL)';
            },
            get activeProfileSummary() {
                if (this.isDosen && this.isPns) {
                    return 'Dosen PNS — Menampilkan NIDN/NUPTK, Golongan PNS (I/a–IV/e), PAK, STR/SIP, SK CPNS/PNS & Kenaikan Pangkat, KGB, SKP 2 Tahun, Satyalancana, BUP 65/70, dan Publikasi Ilmiah.';
                }
                if (this.isDosen && this.isPppk) {
                    return 'Dosen PPPK — Menampilkan NI PPPK (digit 21), NIDN/NUPTK, Golongan PPPK (I–XVII), PAK, STR/SIP, SK Pengangkatan & Masa Perjanjian Kerja PPPK, KGB, SKP 2 Tahun, dan Publikasi. Tanpa KARPEG/KP PNS/Satyalancana.';
                }
                if (this.isTendik && this.isPns) {
                    return 'Tendik PNS — Menampilkan NIP, Golongan PNS (I/a–IV/e), SK CPNS/PNS & Pangkat Terakhir, KGB, SKP 2 Tahun, Satyalancana, dan BUP 58/60. Kolom STR/SIP & PAK tersedia opsional.';
                }
                if (this.isTendik && this.isPppk) {
                    return 'Tendik PPPK — Menampilkan NI PPPK, Golongan PPPK (I–XVII), SK Pengangkatan & Masa Perjanjian Kerja PPPK, KGB, dan SKP 2 Tahun. Bebas kolom KARPEG, Pangkat/KP PNS, Satyalancana, NIDN, & Publikasi.';
                }
                if (this.isUlp) {
                    return 'Non-ASN (ULP) — Menampilkan Kode ULP (cth: ULP-FKP-001), Identitas, Kontak/Keluarga, Unit Kerja, Kontrak Kerja, Penghargaan, & opsi pembuatan akun login SIKAP.';
                }
                return 'Non-ASN (PHL) — Menampilkan Kode PHL (cth: PHL-FKP-001), Identitas, Kontak/Keluarga, Unit Kerja, Kontrak Kerja, Penghargaan, & opsi pembuatan akun login SIKAP.';
            },
            get nipLabel() {
                if (this.isPppk) return 'NI PPPK (Nomor Induk PPPK 18 Digit)';
                if (this.isNonAsn) return this.isUlp ? 'Kode Pegawai ULP' : 'Kode Pegawai PHL';
                return 'NIP (Nomor Induk Pegawai 18 Digit)';
            },
            get nipPlaceholder() {
                if (this.isPppk) return 'Contoh NI PPPK 18 digit (kode 21)...';
                if (this.isUlp) return 'Contoh: ULP-FKP-001';
                if (this.isPhl) return 'Contoh: PHL-FKP-001';
                return 'NIP 18 digit pegawai PNS...';
            },
            get skPertamaLabel() {
                if (this.isPppk) return 'TMT SK Pengangkatan PPPK / SPMT';
                if (this.isNonAsn) return 'TMT SK Kontrak Awal';
                return 'TMT SK CPNS / SK Pertama';
            },
            get nomorSkPertamaLabel() {
                if (this.isPppk) return 'Nomor SK Pengangkatan PPPK';
                if (this.isNonAsn) return 'Nomor SK Kontrak Awal';
                return 'Nomor SK Pertama / CPNS';
            },
            get previewEmailNonAsn() {
                const raw = String(this.nipCode || '').replace(/[^A-Za-z0-9]/g, '').toLowerCase();
                const fallback = this.isUlp ? 'ulpfkp001' : 'phlfkp001';
                return (raw || fallback) + '@staff.unri.ac.id';
            },

            setKategori(kat) {
                if (!this.canManageKepegawaian) return;
                this.profilKategori = kat;
                if (kat === 'non_asn') {
                    if (this.subStatus !== 'PHL' && this.subStatus !== 'ULP') {
                        this.subStatus = 'PHL';
                    }
                } else {
                    if (this.subStatus !== 'PNS' && this.subStatus !== 'PPPK') {
                        this.subStatus = 'PNS';
                    }
                }
                if (!this.isEditMode) {
                    this.syncDefaultBup(false);
                }
            },
            setSubStatus(sub) {
                if (!this.canManageKepegawaian) return;
                this.subStatus = sub;
                if (!this.isEditMode) {
                    this.syncDefaultBup(false);
                }
            },
            syncDefaultBup(onlyIfEmpty) {
                const bupSelect = document.querySelector('select[name="batas_usia_pensiun"]');
                if (!bupSelect || this.isNonAsn) return;
                if (onlyIfEmpty && bupSelect.value) return;
                const val = bupSelect.value;
                if (!val || val === '58' || val === '65') {
                    bupSelect.value = this.isDosen ? '65' : '58';
                }
            }
        };
    };
</script>
