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

    $formatInitDate = static function (mixed $raw): string {
        if (empty($raw) || $raw === '-') {
            return '';
        }
        try {
            return \Carbon\Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable $e) {
            return '';
        }
    };

    $initTanggalMasuk = $formatInitDate(old('tanggal_masuk', $existingPegawai?->tanggal_masuk));
    $initTmtSkPertama = $formatInitDate(old('tmt_sk_pertama', $existingPegawai?->tmt_sk_pertama));
    $initTmtPangkatTerakhir = $formatInitDate(old('tmt_pangkat_terakhir', $existingPegawai?->tmt_pangkat_terakhir));
    $initTmtKgbTerakhir = $formatInitDate(old('tmt_kgb_terakhir', $existingPegawai?->tmt_kgb_terakhir));

    $initIsAsn = $initProfilKategori !== 'non_asn';
    $initIsPns = $initIsAsn && $initSubStatus === 'PNS';
    $initMkgAuto = \App\Support\MkgCalculator::calculate([
        'tmt_sk_pertama'       => $initTmtSkPertama,
        'tanggal_masuk'        => $initTanggalMasuk,
        'tmt_kgb_terakhir'     => $initTmtKgbTerakhir,
        'tmt_pangkat_terakhir' => $initTmtPangkatTerakhir,
    ], $initIsAsn, $initIsPns);

    $oldMkgMode = old('mkg_mode');
    if (in_array($oldMkgMode, ['auto', 'manual'], true)) {
        $initMkgMode = $oldMkgMode;
        $initMkgTahun = max(0, min(\App\Support\MkgCalculator::MAX_TAHUN, (int) old('mkg_tahun', $initMkgAuto['tahun'])));
        $initMkgBulan = max(0, min(11, (int) old('mkg_bulan', $initMkgAuto['bulan'])));
    } elseif ($isEditMode && $existingPegawai) {
        $dbMkgTahun = (int) ($existingPegawai->mkg_tahun ?? 0);
        $dbMkgBulan = (int) ($existingPegawai->mkg_bulan ?? 0);

        if (!$initIsAsn) {
            $initMkgMode = 'auto';
            $initMkgTahun = 0;
            $initMkgBulan = 0;
        } elseif ($dbMkgTahun === 0 && $dbMkgBulan === 0 && $initMkgAuto['source_date'] !== null) {
            $initMkgMode = 'auto';
            $initMkgTahun = $initMkgAuto['tahun'];
            $initMkgBulan = $initMkgAuto['bulan'];
        } elseif ($dbMkgTahun === $initMkgAuto['tahun'] && $dbMkgBulan === $initMkgAuto['bulan']) {
            $initMkgMode = 'auto';
            $initMkgTahun = $dbMkgTahun;
            $initMkgBulan = $dbMkgBulan;
        } else {
            $initMkgMode = 'manual';
            $initMkgTahun = $dbMkgTahun;
            $initMkgBulan = $dbMkgBulan;
        }
    } else {
        $initMkgMode = 'auto';
        $initMkgTahun = $initMkgAuto['tahun'];
        $initMkgBulan = $initMkgAuto['bulan'];
    }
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
        'todayDate'            => now()->format('Y-m-d'),
        'mkgMode'              => $initMkgMode,
        'mkgTahun'             => $initMkgTahun,
        'mkgBulan'             => $initMkgBulan,
        'tanggalMasuk'         => $initTanggalMasuk,
        'tmtSkPertama'         => $initTmtSkPertama,
        'tmtPangkatTerakhir'   => $initTmtPangkatTerakhir,
        'tmtKgbTerakhir'       => $initTmtKgbTerakhir,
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
            todayDate: config.todayDate || '',
            mkgMode: config.mkgMode || 'auto',
            mkgTahun: Number.isFinite(Number(config.mkgTahun)) ? Number(config.mkgTahun) : 0,
            mkgBulan: Number.isFinite(Number(config.mkgBulan)) ? Number(config.mkgBulan) : 0,
            mkgAutoTahun: 0,
            mkgAutoBulan: 0,
            mkgSourceLabel: 'Belum ada tanggal TMT acuan',
            mkgSourceDate: '',
            mkgIsFuture: false,
            tanggalMasuk: config.tanggalMasuk || '',
            tmtSkPertama: config.tmtSkPertama || '',
            tmtPangkatTerakhir: config.tmtPangkatTerakhir || '',
            tmtKgbTerakhir: config.tmtKgbTerakhir || '',

            init() {
                this.recalculateMkg(false);
            },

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
                this.recalculateMkg(false);
            },
            setSubStatus(sub) {
                if (!this.canManageKepegawaian) return;
                this.subStatus = sub;
                if (!this.isEditMode) {
                    this.syncDefaultBup(false);
                }
                this.recalculateMkg(false);
            },
            syncDefaultBup(onlyIfEmpty) {
                const bupSelect = document.querySelector('select[name="batas_usia_pensiun"]');
                if (!bupSelect || this.isNonAsn) return;
                if (onlyIfEmpty && bupSelect.value) return;
                const val = bupSelect.value;
                if (!val || val === '58' || val === '65') {
                    bupSelect.value = this.isDosen ? '65' : '58';
                }
            },
            parseYmdParts(ymd) {
                const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(ymd || '').trim());
                if (!match) return null;
                const y = parseInt(match[1], 10);
                const m = parseInt(match[2], 10);
                const d = parseInt(match[3], 10);
                const probe = new Date(y, m - 1, d);
                if (probe.getFullYear() !== y || probe.getMonth() !== (m - 1) || probe.getDate() !== d) {
                    return null;
                }
                return { y, m, d, ymd: match[0] };
            },
            formatDateId(ymd) {
                const parts = this.parseYmdParts(ymd);
                if (!parts) return '-';
                const dd = String(parts.d).padStart(2, '0');
                const mm = String(parts.m).padStart(2, '0');
                return `${dd}/${mm}/${parts.y}`;
            },
            computeMkgFromDates() {
                if (!this.isAsn) {
                    return { tahun: 0, bulan: 0, sourceLabel: 'Non-ASN (tidak berlaku)', sourceDate: '', isFuture: false };
                }
                const candidates = [
                    { date: this.tmtSkPertama, label: this.isPns ? 'TMT SK CPNS / SK Pertama' : 'TMT SK Pengangkatan PPPK' },
                    { date: this.tanggalMasuk, label: 'Tanggal Masuk / TMT Awal' },
                    { date: this.tmtKgbTerakhir, label: 'TMT KGB Terakhir' },
                ];
                if (this.isPns) {
                    candidates.push({ date: this.tmtPangkatTerakhir, label: 'TMT Pangkat Terakhir' });
                }

                let chosen = null;
                for (const c of candidates) {
                    const parsed = this.parseYmdParts(c.date);
                    if (parsed) {
                        chosen = { ...parsed, label: c.label };
                        break;
                    }
                }

                if (!chosen) {
                    return { tahun: 0, bulan: 0, sourceLabel: 'Belum ada tanggal TMT acuan', sourceDate: '', isFuture: false };
                }

                const ref = this.parseYmdParts(this.todayDate);
                if (!ref) {
                    return { tahun: 0, bulan: 0, sourceLabel: chosen.label, sourceDate: chosen.ymd, isFuture: false };
                }

                if (
                    chosen.y > ref.y
                    || (chosen.y === ref.y && chosen.m > ref.m)
                    || (chosen.y === ref.y && chosen.m === ref.m && chosen.d > ref.d)
                ) {
                    return { tahun: 0, bulan: 0, sourceLabel: chosen.label, sourceDate: chosen.ymd, isFuture: true };
                }

                const totalMonths = (ref.y - chosen.y) * 12 + (ref.m - chosen.m) - (ref.d < chosen.d ? 1 : 0);
                if (totalMonths <= 0) {
                    return { tahun: 0, bulan: 0, sourceLabel: chosen.label, sourceDate: chosen.ymd, isFuture: false };
                }

                return {
                    tahun: Math.min(50, Math.floor(totalMonths / 12)),
                    bulan: totalMonths % 12,
                    sourceLabel: chosen.label,
                    sourceDate: chosen.ymd,
                    isFuture: false,
                };
            },
            recalculateMkg(force = false) {
                const calc = this.computeMkgFromDates();
                this.mkgAutoTahun = calc.tahun;
                this.mkgAutoBulan = calc.bulan;
                this.mkgSourceLabel = calc.sourceLabel;
                this.mkgSourceDate = calc.sourceDate;
                this.mkgIsFuture = calc.isFuture;

                if (!this.isAsn) {
                    this.mkgTahun = 0;
                    this.mkgBulan = 0;
                    return;
                }

                if (force || this.mkgMode === 'auto') {
                    this.mkgTahun = calc.tahun;
                    this.mkgBulan = calc.bulan;
                }
            },
            onManualMkgInput() {
                this.mkgMode = 'manual';
            },
            resetMkgToAuto() {
                this.mkgMode = 'auto';
                this.recalculateMkg(true);
            }
        };
    };
</script>
