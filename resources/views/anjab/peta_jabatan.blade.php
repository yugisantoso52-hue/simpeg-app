<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-blue-100 text-blue-800">Bagan Interaktif</span>
                    <span class="text-xs text-gray-500 font-mono">BKN & PermenPAN-RB No. 1/2020</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-gray-900 mt-1 flex items-center gap-2">
                    <span>🏛️</span> Peta Jabatan Fakultas Keperawatan UNRI
                </h1>
                <p class="text-xs text-gray-600 mt-0.5 flex flex-wrap items-center gap-2">
                    <span>Visualisasi Struktur Organisasi, Rantai Komando &amp; Formasi Kuota ABK vs Bezetting</span>
                    <span class="text-gray-300 hidden sm:inline">•</span>
                    <span class="text-blue-700 font-medium">💡 Klik kotak jabatan untuk melihat data pejabat, SK &amp; rincian tugas</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                {{-- Tombol SOP Peta Jabatan & ABK --}}
                <x-sop-modal title="SOP Analisis Jabatan & Beban Kerja (Anjab - ABK)" 
                             buttonLabel="SOP Anjab & ABK" 
                             badge="PermenPAN-RB No. 1/2020" 
                             color="indigo">
                    <div class="space-y-4">
                        <div class="p-3.5 rounded-2xl bg-indigo-50 border border-indigo-200">
                            <h4 class="font-bold text-indigo-950 text-xs mb-1 flex items-center gap-1.5">
                                <x-icon name="network" class="w-4 h-4 text-indigo-700" />
                                Dasar Hukum &amp; Tujuan Penyusunan
                            </h4>
                            <p class="text-indigo-900 text-[11px] leading-relaxed">
                                Berdasarkan <strong>PermenPAN-RB No. 1 Tahun 2020</strong>, peta jabatan dan ABK menyajikan gambaran komprehensif formasi jabatan struktural, fungsional dosen, dan pelaksana untuk menghitung kebutuhan riil aparatur berdasarkan beban kerja 1.250 jam/tahun.
                            </p>
                        </div>

                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-2 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px]">1</span>
                                Cara Membaca Indikator Formasi Bagan
                            </h4>
                            <div class="space-y-2 ps-2 border-l-2 border-indigo-200">
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Bezetting (Kondisi Riil)</strong>
                                    <span class="text-slate-600 text-[11px]">Jumlah ASN (PNS &amp; PPPK) yang secara aktual menduduki jabatan tersebut saat ini.</span>
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Kebutuhan Formasi (Hasil ABK)</strong>
                                    <span class="text-slate-600 text-[11px]">Jumlah ideal personil yang dihitung dari total volume kerja tahunan dibagi jam kerja efektif.</span>
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Status Keseimbangan Formasi</strong>
                                    <span class="text-slate-600 text-[11px]">
                                        <span class="text-emerald-700 font-semibold">🟢 Ideal:</span> Formasi terpenuhi pas.<br>
                                        <span class="text-rose-700 font-semibold">🔴 Kurang (Defisit):</span> Kekurangan SDM, menjadi prioritas usulan formasi baru ke kementerian.<br>
                                        <span class="text-amber-700 font-semibold">🟡 Lebih (Surplus):</span> Kelebihan personil, bahan evaluasi untuk redistribusi/mutasi internal.
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-2 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px]">2</span>
                                17 Unsur Dokumen Anjab &amp; Alur Pemutakhiran
                            </h4>
                            <div class="space-y-2 ps-2 border-l-2 border-emerald-200">
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Akses Dokumen Spesifikasi</strong>
                                    <span class="text-slate-600 text-[11px]">Klik salah satu kotak jabatan pada bagan untuk langsung membuka rincian 17 unsur Anjab (kualifikasi, uraian tugas pokok, bahan/perangkat kerja, wewenang, dan risiko).</span>
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Pengusulan Pembaruan</strong>
                                    <span class="text-slate-600 text-[11px]">Setiap terjadi perubahan OTK (Organisasi dan Tata Kerja), Subbagian Tata Usaha / Kepegawaian memperbarui matriks tugas dan disahkan Dekan.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-sop-modal>

                <button onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 shadow-sm transition">
                    <span>🖨️</span> Cetak Bagan
                </button>
                @if(Auth::user()->canAccessExecutiveKepegawaianMenus())
                    <a href="{{ route('abk.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 shadow-sm transition">
                        <span>🧮</span> Rekap ABK & Formasi
                    </a>
                    <a href="{{ route('anjab.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 shadow-sm transition">
                        <span>📑</span> Katalog Anjab
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    @php
        $anjabByKodeSafe = $anjabByKode ?? collect();

        $getAnjab = function($namaKey, ?string $kodeAnjab = null) use ($anjabMap, $anjabByKodeSafe) {
            $anjab = null;

            // 1. Prioritas utama: pencocokan eksak berdasarkan kode_anjab resmi (menghindari tabrakan substring)
            if (!empty($kodeAnjab)) {
                $anjab = $anjabByKodeSafe[strtoupper(trim($kodeAnjab))] ?? null;
            }

            $key = strtolower(trim((string) $namaKey));

            // 2. Pencocokan eksak nama jabatan lowercase
            if (!$anjab && $key !== '') {
                $anjab = $anjabMap[$key] ?? null;
            }

            // 3. Fallback substring aman dengan eksklusi ketat angka Romawi & jabatan struktural
            if (!$anjab && $key !== '') {
                $isPureDekan   = $key === 'dekan';
                $isWadek1Key   = (bool) preg_match('/\b(i|1)\b/', $key) && str_contains($key, 'wakil dekan') && !str_contains($key, 'ii') && !str_contains($key, 'iii');
                $isWadek2Key   = (str_contains($key, 'wakil dekan ii') || (str_contains($key, 'wakil dekan') && str_contains($key, 'keuangan'))) && !str_contains($key, 'iii');
                $isWadek3Key   = str_contains($key, 'wakil dekan iii') || (str_contains($key, 'wakil dekan') && str_contains($key, 'kemahasiswaan'));
                $isKajurInduk  = str_contains($key, 'ketua jurusan') && !str_contains($key, 'preklinik') && !str_contains($key, 'klinik');
                $isSekjurInduk = str_contains($key, 'sekretaris jurusan') && !str_contains($key, 'preklinik') && !str_contains($key, 'klinik');
                $isPureDosen   = $key === 'dosen';

                foreach ($anjabMap as $k => $item) {
                    if ($isPureDekan && (str_contains($k, 'wakil') || str_contains($k, 'wadek'))) continue;
                    if ($isWadek1Key && (str_contains($k, 'wakil dekan ii') || str_contains($k, 'wakil dekan iii') || str_contains($k, 'keuangan') || str_contains($k, 'kemahasiswaan'))) continue;
                    if ($isWadek2Key && (str_contains($k, 'wakil dekan iii') || str_contains($k, 'akademik') || str_contains($k, 'kemahasiswaan'))) continue;
                    if ($isWadek3Key && (str_contains($k, 'akademik') || str_contains($k, 'keuangan'))) continue;
                    if (($isKajurInduk || $isSekjurInduk) && (str_contains($k, 'preklinik') || str_contains($k, 'klinik'))) continue;
                    if ($isPureDosen && (str_contains($k, 'koordinator') || str_contains($k, 'prodi') || str_contains($k, 'kaprodi'))) continue;

                    if (str_contains($k, $key) || str_contains($key, $k)) {
                        $anjab = $item;
                        break;
                    }
                }
            }

            if (!$anjab && $key !== '') {
                if (str_contains($key, 'keuangan') || str_contains($key, 'keu')) {
                    foreach ($anjabMap as $k => $item) {
                        if (str_contains($k, 'keu') && str_contains($k, 'pokja')) { $anjab = $item; break; }
                    }
                } elseif (str_contains($key, 'sarana') || (str_contains($key, 'umum') && str_contains($key, 'pokja'))) {
                    foreach ($anjabMap as $k => $item) {
                        if (str_contains($k, 'sarana') && str_contains($k, 'pokja')) { $anjab = $item; break; }
                    }
                } elseif (str_contains($key, 'akademik') && str_contains($key, 'pokja')) {
                    foreach ($anjabMap as $k => $item) {
                        if (str_contains($k, 'akademik') && str_contains($k, 'pokja') && !str_contains($k, 'sarana')) { $anjab = $item; break; }
                    }
                }
            }

            $isCalculated = $anjab ? (bool) $anjab->is_abk_calculated : false;
            $bezetting = $anjab ? (int) $anjab->bezetting : 0;
            $kebutuhan = $anjab ? (int) $anjab->formasi_pembulatan : 0;
            $selisih = $isCalculated ? ($bezetting - $kebutuhan) : 0;
            $status = !$anjab
                ? 'Belum Ada Anjab'
                : (!$isCalculated
                    ? 'Belum Dihitung ABK'
                    : ($selisih < 0 ? ('🔴 Kurang ' . abs($selisih)) : ($selisih > 0 ? ('🟡 Lebih +' . $selisih) : '🟢 Ideal')));

            return (object) [
                'id'             => $anjab?->id,
                'jabatan_id'     => $anjab?->jabatan_id,
                'kode_anjab'     => $anjab?->kode_anjab,
                'is_calculated'  => $isCalculated,
                'kebutuhan'      => $kebutuhan,
                'bezetting'      => $bezetting,
                'selisih'        => $selisih,
                'status'         => $status,
                'status_raw'     => $anjab ? $anjab->status_formasi : 'Belum Ada Anjab',
                'status_color'   => $anjab ? $anjab->status_color : 'slate',
                'ikhtisar'       => $anjab->ikhtisar_jabatan ?? 'Melaksanakan tugas pokok dan fungsi sesuai mandat organisasi.',
                'anjab_url'      => $anjab ? route('anjab.show', $anjab->id) : '#',
                'abk_url'        => $anjab ? route('abk.edit', $anjab->id) : route('abk.index'),
            ];
        };

        $kelompokByKategori = $kelompokByKategori ?? ($kelompokPenugasan ?? collect())
            ->groupBy('kategori')
            ->map(fn ($items) => $items->keyBy(fn ($k) => strtolower(trim($k->nama))));

        $getKelompok = function($cleanName, ?string $kategori = null) use ($kelompokMap, $kelompokByKategori) {
            $k = strtolower(trim(preg_replace('/^\d+\.\s*/', '', (string)$cleanName)));
            $sourceMap = $kategori !== null
                ? ($kelompokByKategori->get($kategori) ?? collect())
                : $kelompokMap;
            $found = $sourceMap->get($k);
            if (!$found) {
                foreach ($sourceMap as $name => $item) {
                    if (str_contains($name, $k) || str_contains($k, $name)) {
                        $found = $item;
                        break;
                    }
                }
            }
            $pegawaiList = $found ? $found->penugasan->map(function($p) {
                $peg = $p->pegawai;
                if (!$peg) return null;
                $namaGelar = trim(($peg->gelar_depan ? $peg->gelar_depan . ' ' : '') . $peg->nama . ($peg->gelar_belakang ? ', ' . $peg->gelar_belakang : ''));
                return [
                    'id' => $peg->id,
                    'nama' => $peg->nama,
                    'gelar_depan' => $peg->gelar_depan,
                    'gelar_belakang' => $peg->gelar_belakang,
                    'nama_lengkap' => $namaGelar ?: $peg->nama,
                    'nip' => $peg->nip,
                    'foto' => $peg->foto,
                    'peran' => $p->peran ?: 'Anggota',
                    'keterangan' => $p->keterangan,
                ];
            })->filter()->values() : collect();
            $bezetting = $pegawaiList->count();
            $kebutuhan = $found?->kebutuhan ?? 1;
            $selisih = $bezetting - $kebutuhan;
            $status = $selisih < 0 ? ('🔴 Kurang ' . abs($selisih)) : ($selisih > 0 ? ('🟡 Lebih +' . $selisih) : '🟢 Ideal');
            return (object) [
                'item'        => $found,
                'bezetting'   => $bezetting,
                'kebutuhan'   => $kebutuhan,
                'status'      => $status,
                'pegawaiList' => $pegawaiList,
            ];
        };

        $getPejabatFormasi = function(array $jabatanKeywords, array $kelompokKeywords, int $targetKebutuhan = 1, array $excludeKeywords = []) use ($kelompokPenugasan) {
            $fromKelompok = collect();
            foreach ($kelompokPenugasan as $kel) {
                $kName = strtolower(trim($kel->nama));
                $match = false;
                foreach ($kelompokKeywords as $kw) {
                    if (str_contains($kName, strtolower(trim($kw)))) {
                        $match = true;
                        break;
                    }
                }
                if ($match) {
                    foreach ($kel->penugasan as $pen) {
                        $p = $pen->pegawai;
                        if ($p && ($p->status_pegawai === 'Aktif' || empty($p->status_pegawai))) {
                            $namaGelar = trim(($p->gelar_depan ? $p->gelar_depan . ' ' : '') . $p->nama . ($p->gelar_belakang ? ', ' . $p->gelar_belakang : ''));
                            $rJab = method_exists($p, 'riwayatJabatan') ? $p->riwayatJabatan()->whereRaw("LOWER(status) = 'aktif'")->latest('tmt_jabatan')->first() : null;
                            $fromKelompok->push([
                                'id'             => $p->id,
                                'nama'           => $p->nama,
                                'gelar_depan'    => $p->gelar_depan,
                                'gelar_belakang' => $p->gelar_belakang,
                                'nama_lengkap'   => $namaGelar ?: $p->nama,
                                'nip'            => $p->nip,
                                'foto'           => $p->foto,
                                'peran'          => $pen->peran ?: 'Anggota',
                                'nomor_sk'       => $rJab?->nomor_sk,
                                'tmt_jabatan'    => $rJab?->tmt_jabatan ? $rJab->tmt_jabatan->format('d/m/Y') : null,
                                'keterangan'     => $pen->keterangan,
                            ]);
                        }
                    }
                }
            }

            $fromJabatan = \App\Models\Pegawai::where('status_pegawai', 'Aktif')
                ->where(function($q) use ($jabatanKeywords, $excludeKeywords) {
                    $q->whereHas('jabatan', function($sq) use ($jabatanKeywords, $excludeKeywords) {
                        $sq->where(function($ssq) use ($jabatanKeywords) {
                            foreach ($jabatanKeywords as $kw) {
                                $ssq->orWhere('nama_jabatan', 'like', "%{$kw}%");
                            }
                        });
                        foreach ($excludeKeywords as $exc) {
                            $sq->where('nama_jabatan', 'not like', "%{$exc}%");
                        }
                    })->orWhereHas('riwayatJabatan', function($sq) use ($jabatanKeywords, $excludeKeywords) {
                        $sq->whereRaw("LOWER(status) = 'aktif'")
                           ->whereHas('jabatan', function($ssq) use ($jabatanKeywords, $excludeKeywords) {
                               $ssq->where(function($sssq) use ($jabatanKeywords) {
                                   foreach ($jabatanKeywords as $kw) {
                                       $sssq->orWhere('nama_jabatan', 'like', "%{$kw}%");
                                   }
                               });
                               foreach ($excludeKeywords as $exc) {
                                   $ssq->where('nama_jabatan', 'not like', "%{$exc}%");
                               }
                           });
                    });
                })
                ->orderBy('nama')
                ->get(['id', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'foto'])
                ->map(function($p) {
                    $namaGelar = trim(($p->gelar_depan ? $p->gelar_depan . ' ' : '') . $p->nama . ($p->gelar_belakang ? ', ' . $p->gelar_belakang : ''));
                    $rJab = method_exists($p, 'riwayatJabatan') ? $p->riwayatJabatan()->whereRaw("LOWER(status) = 'aktif'")->latest('tmt_jabatan')->first() : null;
                    return [
                        'id'             => $p->id,
                        'nama'           => $p->nama,
                        'gelar_depan'    => $p->gelar_depan,
                        'gelar_belakang' => $p->gelar_belakang,
                        'nama_lengkap'   => $namaGelar ?: $p->nama,
                        'nip'            => $p->nip,
                        'foto'           => $p->foto,
                        'peran'          => 'Pejabat',
                        'nomor_sk'       => $rJab?->nomor_sk,
                        'tmt_jabatan'    => $rJab?->tmt_jabatan ? $rJab->tmt_jabatan->format('d/m/Y') : null,
                        'keterangan'     => null,
                    ];
                });

            $pegawaiList = $fromKelompok->concat($fromJabatan)->unique('id')->values();
            $bezetting = $pegawaiList->count();
            $kebutuhan = $targetKebutuhan;
            $selisih = $bezetting - $kebutuhan;
            $status = $selisih < 0 ? ('🔴 Kurang ' . abs($selisih)) : ($selisih > 0 ? ('🟡 Lebih +' . $selisih) : '🟢 Ideal');

            return (object) [
                'bezetting'    => $bezetting,
                'kebutuhan'    => $kebutuhan,
                'selisih'      => $selisih,
                'status'       => $status,
                'pegawaiList'  => $pegawaiList,
                'pejabatUtama' => $pegawaiList->first(),
            ];
        };

        $formatPegawaiWithSk = function($pegawais, $peranDefault = 'Pejabat', ?callable $peranResolver = null) {
            if (!$pegawais) return collect();
            $collection = $pegawais instanceof \Illuminate\Support\Collection ? $pegawais : collect([$pegawais]);
            return $collection->filter()->map(function($p) use ($peranDefault, $peranResolver) {
                if (is_array($p)) {
                    $resolved = $peranResolver ? ($peranResolver($p) ?: $peranDefault) : ($p['peran'] ?? $peranDefault);
                    return array_merge([
                        'peran' => $peranDefault,
                        'nomor_sk' => null,
                        'tmt_jabatan' => null,
                    ], $p, ['peran' => $resolved]);
                }
                $namaGelar = trim(($p->gelar_depan ? $p->gelar_depan . ' ' : '') . $p->nama . ($p->gelar_belakang ? ', ' . $p->gelar_belakang : ''));
                $rJab = method_exists($p, 'riwayatJabatan') ? $p->riwayatJabatan()->whereRaw("LOWER(status) = 'aktif'")->latest('tmt_jabatan')->first() : null;
                $peran = $peranResolver ? ($peranResolver($p) ?: $peranDefault) : $peranDefault;
                return [
                    'id'             => $p->id,
                    'nama'           => $p->nama,
                    'gelar_depan'    => $p->gelar_depan,
                    'gelar_belakang' => $p->gelar_belakang,
                    'nama_lengkap'   => $namaGelar ?: $p->nama,
                    'nip'            => $p->nip,
                    'foto'           => $p->foto,
                    'peran'          => $peran,
                    'nomor_sk'       => $rJab?->nomor_sk,
                    'tmt_jabatan'    => $rJab?->tmt_jabatan ? $rJab->tmt_jabatan->format('d/m/Y') : null,
                    'keterangan'     => null,
                ];
            })->unique('id')->values();
        };

        $getPejabatByAnjabOrKeywords = function ($anjabObj, array $includeKeywords, array $excludeKeywords = [], string $peranDefault = 'Pejabat', array $kelompokKeywords = [], bool $preferCurrentJabatanOnly = false) use ($formatPegawaiWithSk, $kelompokPenugasan) {
            $jabatanId = is_object($anjabObj) ? ($anjabObj->jabatan_id ?? null) : null;

            $fromKelompok = collect();
            if (!empty($kelompokKeywords)) {
                foreach ($kelompokPenugasan as $kel) {
                    $kName = strtolower(trim($kel->nama));
                    $match = false;
                    foreach ($kelompokKeywords as $kw) {
                        if (str_contains($kName, strtolower(trim($kw)))) {
                            $match = true;
                            break;
                        }
                    }
                    if ($match) {
                        foreach ($kel->penugasan as $pen) {
                            $p = $pen->pegawai;
                            if ($p && ($p->status_pegawai === 'Aktif' || empty($p->status_pegawai))) {
                                $namaGelar = trim(($p->gelar_depan ? $p->gelar_depan . ' ' : '') . $p->nama . ($p->gelar_belakang ? ', ' . $p->gelar_belakang : ''));
                                $rJab = method_exists($p, 'riwayatJabatan') ? $p->riwayatJabatan()->whereRaw("LOWER(status) = 'aktif'")->latest('tmt_jabatan')->first() : null;
                                $fromKelompok->push([
                                    'id'             => $p->id,
                                    'nama'           => $p->nama,
                                    'gelar_depan'    => $p->gelar_depan,
                                    'gelar_belakang' => $p->gelar_belakang,
                                    'nama_lengkap'   => $namaGelar ?: $p->nama,
                                    'nip'            => $p->nip,
                                    'foto'           => $p->foto,
                                    'peran'          => $pen->peran ?: $peranDefault,
                                    'nomor_sk'       => $rJab?->nomor_sk,
                                    'tmt_jabatan'    => $rJab?->tmt_jabatan ? $rJab->tmt_jabatan->format('d/m/Y') : null,
                                    'keterangan'     => $pen->keterangan,
                                ]);
                            }
                        }
                    }
                }
            }

            $applyIncludeExclude = function ($q) use ($includeKeywords, $excludeKeywords) {
                $q->where(function ($sq) use ($includeKeywords) {
                    foreach ($includeKeywords as $kw) {
                        $sq->orWhere('nama_jabatan', 'like', "%{$kw}%");
                    }
                });
                foreach ($excludeKeywords as $exc) {
                    $q->where('nama_jabatan', 'not like', "%{$exc}%");
                }
            };

            $currentJabatanScope = function ($main) use ($jabatanId, $includeKeywords, $excludeKeywords, $applyIncludeExclude) {
                if ($jabatanId) {
                    $main->orWhere(function ($q) use ($jabatanId, $excludeKeywords) {
                        $q->where('jabatan_id', $jabatanId);
                        if (!empty($excludeKeywords)) {
                            $q->whereHas('jabatan', function ($jq) use ($excludeKeywords) {
                                foreach ($excludeKeywords as $exc) {
                                    $jq->where('nama_jabatan', 'not like', "%{$exc}%");
                                }
                            });
                        }
                    });
                }
                if (!empty($includeKeywords)) {
                    $main->orWhereHas('jabatan', $applyIncludeExclude);
                }
            };

            $riwayatJabatanScope = function ($main) use ($jabatanId, $includeKeywords, $applyIncludeExclude) {
                $main->whereHas('riwayatJabatan', function ($rq) use ($jabatanId, $includeKeywords, $applyIncludeExclude) {
                    $rq->whereRaw("LOWER(status) = 'aktif'")
                       ->where(function ($rjSub) use ($jabatanId, $includeKeywords, $applyIncludeExclude) {
                           if ($jabatanId) {
                               $rjSub->orWhere('jabatan_id', $jabatanId);
                           }
                           if (!empty($includeKeywords)) {
                               $rjSub->orWhereHas('jabatan', $applyIncludeExclude);
                           }
                       });
                });
            };

            $pegawais = collect();
            if ($jabatanId || !empty($includeKeywords)) {
                if ($preferCurrentJabatanOnly) {
                    $pegawais = \App\Models\Pegawai::where('status_pegawai', 'Aktif')
                        ->where(function ($main) use ($currentJabatanScope) {
                            $currentJabatanScope($main);
                        })
                        ->orderBy('nama')
                        ->get(['id', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'foto']);

                    if ($pegawais->isEmpty()) {
                        $pegawais = \App\Models\Pegawai::where('status_pegawai', 'Aktif')
                            ->where(function ($main) use ($riwayatJabatanScope) {
                                $riwayatJabatanScope($main);
                            })
                            ->orderBy('nama')
                            ->get(['id', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'foto']);
                    }
                } else {
                    $pegawais = \App\Models\Pegawai::where('status_pegawai', 'Aktif')
                        ->where(function ($main) use ($currentJabatanScope, $riwayatJabatanScope, $includeKeywords) {
                            $currentJabatanScope($main);
                            if (!empty($includeKeywords)) {
                                $main->orWhere(function ($sub) use ($riwayatJabatanScope) {
                                    $riwayatJabatanScope($sub);
                                });
                            }
                        })
                        ->orderBy('nama')
                        ->get(['id', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'foto']);
                }
            }

            $formattedJab = $formatPegawaiWithSk($pegawais, $peranDefault);
            $pegawaiList = $fromKelompok->concat($formattedJab)->unique('id')->values();
            $bezetting = $pegawaiList->count();
            $kebutuhan = max(1, (int) ($anjabObj->kebutuhan ?? 1));
            $selisih = $bezetting - $kebutuhan;
            $status = $selisih < 0 ? ('🔴 Kurang ' . abs($selisih)) : ($selisih > 0 ? ('🟡 Lebih +' . $selisih) : '🟢 Ideal');

            return (object) [
                'bezetting'    => $bezetting,
                'kebutuhan'    => $kebutuhan,
                'selisih'      => $selisih,
                'status'       => $status,
                'pegawaiList'  => $pegawaiList,
                'pejabatUtama' => $pegawaiList->first(),
            ];
        };
    @endphp

    <div class="py-6" x-data="{
        showModal: false,
        activeNode: null,
        loading: false,
        openDetail(title, subtitle, bezetting, kebutuhan, status, pegawaiList, ikhtisar, anjabUrl, abkUrl) {
            this.activeNode = {
                title: title,
                subtitle: subtitle,
                bezetting: bezetting,
                kebutuhan: kebutuhan,
                status: status,
                pegawaiList: pegawaiList || [],
                ikhtisar: ikhtisar || 'Belum ada ikhtisar tugas.',
                anjabUrl: anjabUrl || '#',
                abkUrl: abkUrl || '#'
            };
            this.showModal = true;
        }
    }">
        <div class="w-full max-w-[1920px] mx-auto space-y-6 px-3 sm:px-6 lg:px-8 xl:px-10">

            {{-- Strip Ringkasan Sinkronisasi Organisasi, ABK, SKJ & Data Kepegawaian --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white rounded-xl border border-blue-200/80 p-3.5 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Unit Kerja SOTK</span>
                        <span class="text-xl font-black text-slate-900">{{ $totalUnitKerja ?? 0 }}</span>
                        <span class="text-[11px] text-slate-500">Unit Aktif</span>
                    </div>
                    <span class="w-9 h-9 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 flex items-center justify-center text-base">🏛️</span>
                </div>
                <div class="bg-white rounded-xl border border-indigo-200/80 p-3.5 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Master Jabatan &amp; SKJ</span>
                        <span class="text-xl font-black text-indigo-900">{{ $totalJabatan ?? 0 }}</span>
                        <span class="text-[11px] text-indigo-700 font-semibold">({{ $totalSkj ?? 0 }} SKJ)</span>
                    </div>
                    <span class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center justify-center text-base">🛡️</span>
                </div>
                <div class="bg-white rounded-xl border border-emerald-200/80 p-3.5 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Dokumen Anjab &amp; ABK</span>
                        <span class="text-xl font-black text-emerald-900">{{ $totalDokumenAnjab ?? 0 }}</span>
                        <span class="text-[11px] text-rose-600 font-semibold">Defisit: {{ $totalDefisitAbk ?? 0 }} Formasi</span>
                    </div>
                    <span class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center text-base">📑</span>
                </div>
                <div class="bg-white rounded-xl border border-amber-200/80 p-3.5 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Bezetting ABK / Kebutuhan</span>
                        <span class="text-xl font-black text-slate-900">{{ $totalBezettingAbk ?? 0 }} <span class="text-sm font-bold text-slate-400">/ {{ $totalKebutuhan ?? 0 }}</span></span>
                        <span class="text-[11px] text-blue-700 font-semibold block">ASN Aktif Kepegawaian: {{ $totalPegawaiAktif ?? 0 }} Org</span>
                    </div>
                    <span class="w-9 h-9 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center text-base">👥</span>
                </div>
            </div>



            {{-- Alert Pengajuan Jabatan Struktural Menunggu Verifikasi --}}
            @if(isset($pengajuanMenunggu) && $pengajuanMenunggu->isNotEmpty())
                <div class="p-3.5 bg-amber-50 border border-amber-200 rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs text-amber-900 shadow-2xs">
                    <div class="flex items-center gap-2.5">
                        <span class="text-xl">⏳</span>
                        <div>
                            <strong>Terdapat {{ $pengajuanMenunggu->count() }} pengajuan jabatan struktural</strong> yang sedang menunggu verifikasi SK.
                            Posisi struktur organisasi akan otomatis terisi dan bezetting bertambah setelah berkas SK disetujui.
                        </div>
                    </div>
                    @if(auth()->user()->canVerifyJabatan())
                        <a href="{{ route('pengajuan-jabatan.index', ['status' => 'menunggu']) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-lg transition shrink-0">
                            Verifikasi Sekarang ➔
                        </a>
                    @endif
                </div>
            @endif

            {{-- KANVAS BAGAN STRUKTUR ORGANISASI (SESUAI DOKUMEN RESMI TERBARU FKP UNRI) --}}
            <div class="bg-gradient-to-b from-sky-50/50 via-white to-gray-50 rounded-2xl border-2 border-blue-200/80 p-6 md:p-8 shadow-md overflow-x-auto">

                {{-- Header Resmi Bagan (Tanpa Dobel Logo Web) --}}
                <div class="text-center pb-5 border-b-2 border-blue-200/80 mb-8">
                    <div class="inline-flex items-center justify-center gap-2 mb-1.5">
                        <span class="text-[10.5px] font-black uppercase tracking-widest px-3 py-0.5 rounded-full bg-sky-100 text-sky-800 border border-sky-200">
                            Bagan Resmi Organisasi &amp; Tata Kerja (OTK)
                        </span>
                    </div>
                    <h2 class="text-xl md:text-2xl font-black uppercase tracking-wider" style="color: #0284c7 !important; letter-spacing: 0.5px;">
                        STRUKTUR ORGANISASI
                    </h2>
                    <h3 class="text-base md:text-lg font-black uppercase tracking-wide mt-0.5" style="color: #0369a1 !important;">
                        FAKULTAS KEPERAWATAN UNIVERSITAS RIAU
                    </h3>

                    {{-- Indikator Status Formasi ABK Terpusat & Rapi --}}
                    <div class="mt-3.5 inline-flex flex-wrap items-center justify-center gap-2.5 px-4 py-2 bg-white/90 border border-blue-200 rounded-xl shadow-2xs text-xs">
                        <span class="font-bold text-slate-700 uppercase tracking-wider text-[11px]">Status Formasi ABK:</span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 text-[11px]">
                            🟢 Ideal (Cukup)
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-bold bg-rose-100 text-rose-800 border border-rose-300 text-[11px]">
                            🔴 Kurang Pegawai
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800 border border-amber-300 text-[11px]">
                            🟡 Kelebihan Pegawai
                        </span>
                    </div>
                </div>

                {{-- TREE DIAGRAM CONTAINER --}}
                <div class="min-w-[1150px] flex flex-col items-center gap-6">

                    {{-- ========================================================================= --}}
                    {{-- LEVEL 1: DEKAN, SATUAN PENJAMINAN MUTU (SPMF), DAN SENAT FAKULTAS         --}}
                    {{-- ========================================================================= --}}
                    <div class="w-full flex items-center justify-center relative">

                        {{-- Sayap Kiri: SATUAN PENJAMINAN MUTU (SPMF) dengan Kepala SPMF dan GPM S1, S2, NERS --}}
                        @php
                            $spmfAnjab = $getAnjab('Kepala SPMF / GPM', 'ANJAB-SPM-001');
                            $gpmS1Anjab = $getAnjab('Ketua GPM S1 Keperawatan', 'ANJAB-GPM-001');
                            $kepalaSpmf = $getPejabatFormasi(['Kepala SPMF / GPM', 'Kepala SPMF', 'Ketua SPMF'], ['Kepala / Ketua SPMF', 'Kepala SPMF', 'Ketua SPMF'], 1);
                            $gpmS1 = $getPejabatFormasi(['GPM S1', 'GPM%S1', 'GPM S1 Keperawatan'], ['GPM S1'], 1);
                            $gpmS2 = $getPejabatFormasi(['GPM S2', 'GPM%S2', 'GPM S2 Keperawatan'], ['GPM S2'], 1);
                            $gpmNers = $getPejabatFormasi(['GPM Profesi Ners', 'GPM NERS', 'GPM%Ners', 'GPM%Profesi Ners'], ['GPM NERS', 'GPM-NERS', 'GPM Profesi Ners'], 1);
                            $gpmS3Active = (bool) ($kelompokByKategori->get('spmf')?->get('gpm s3')?->is_active ?? false);
                            $gpmS3 = $gpmS3Active
                                ? $getPejabatFormasi(['GPM S3', 'GPM%S3', 'GPM S3 Keperawatan'], ['GPM S3'], 1)
                                : null;

                            $spmfTotalBezetting = $kepalaSpmf->bezetting + $gpmS1->bezetting + $gpmS2->bezetting + $gpmNers->bezetting + ($gpmS3 ? $gpmS3->bezetting : 0);
                            $spmfTotalKebutuhan = 4 + ($gpmS3 ? 1 : 0);
                            $spmfSelisih = $spmfTotalBezetting - $spmfTotalKebutuhan;
                            $spmfStatus = $spmfSelisih < 0 ? ('🔴 Kurang ' . abs($spmfSelisih)) : ($spmfSelisih > 0 ? ('🟡 Lebih +' . $spmfSelisih) : '🟢 Ideal');
                            $spmfListAll = $kepalaSpmf->pegawaiList
                                ->concat($gpmS1->pegawaiList)
                                ->concat($gpmS2->pegawaiList)
                                ->concat($gpmNers->pegawaiList)
                                ->concat($gpmS3 ? $gpmS3->pegawaiList : collect())
                                ->unique('id')
                                ->values();
                        @endphp
                        <div class="w-80 shrink-0">
                            <div class="p-3.5 rounded-xl shadow-md transition"
                                 style="background-color: #ffffff !important; border: 2px solid #0284c7 !important;">
                                <div class="cursor-pointer hover:opacity-95 transition"
                                     style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 11px; letter-spacing: 0.3px; padding: 6px 8px; border-radius: 6px; text-align: center; text-transform: uppercase;"
                                     @click="openDetail(
                                         'SATUAN PENJAMINAN MUTU (SPMF)',
                                         'Unsur Penjaminan Mutu & Gugus Penjamin Mutu (Kepala SPMF, GPM S1, S2, Profesi Ners{{ $gpmS3 ? ', S3' : '' }})',
                                         {{ $spmfTotalBezetting }},
                                         {{ $spmfTotalKebutuhan }},
                                         '{{ $spmfStatus }}',
                                         {{ $spmfListAll }},
                                         '{{ addslashes($spmfAnjab->ikhtisar) }}',
                                         '{{ $spmfAnjab->anjab_url }}',
                                         '{{ $spmfAnjab->abk_url }}'
                                     )">
                                    SATUAN PENJAMINAN MUTU (SPMF)
                                </div>
                                <div class="mt-2.5 space-y-2 text-xs">
                                    {{-- Kepala / Ketua SPMF (1 org) --}}
                                    <div class="p-2 rounded-lg cursor-pointer hover:scale-[1.01] transition"
                                         style="background-color: #e0f2fe !important; border: 1.5px solid #7dd3fc !important;"
                                         @click.stop="openDetail(
                                             'Kepala / Ketua SPMF',
                                             'Penanggung Jawab Satuan Penjaminan Mutu Fakultas (Formasi: 1 Org)',
                                             {{ $kepalaSpmf->bezetting }},
                                             1,
                                             '{{ $kepalaSpmf->status }}',
                                             {{ $kepalaSpmf->pegawaiList }},
                                             '{{ addslashes($spmfAnjab->ikhtisar) }}',
                                             '{{ $spmfAnjab->anjab_url }}',
                                             '{{ $spmfAnjab->abk_url }}'
                                         )">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-[11px]" style="color: #0c4a6e !important;">KEPALA / KETUA SPMF</span>
                                            <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded-full {{ $kepalaSpmf->bezetting >= 1 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                {{ $kepalaSpmf->bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[10.5px] font-medium text-slate-700 truncate">
                                            @if($kepalaSpmf->pejabatUtama)
                                                <span class="text-blue-700 font-bold">👤 {{ $kepalaSpmf->pejabatUtama['nama_lengkap'] }}</span>
                                            @else
                                                <span class="italic text-slate-400">👤 (Menunggu SK Penetapan)</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-[9.5px] text-slate-500">
                                            Bezetting: <strong class="text-slate-800">{{ $kepalaSpmf->bezetting }}</strong> / Butuh: <strong>1</strong> org
                                        </div>
                                    </div>

                                    {{-- GPM S1 (1 org) --}}
                                    <div class="p-2 rounded-lg cursor-pointer hover:scale-[1.01] transition"
                                         style="background-color: #f0f9ff !important; border: 1.5px solid #bae6fd !important;"
                                         @click.stop="openDetail(
                                             'Gugus Penjamin Mutu (GPM) S1 Keperawatan',
                                             'Petugas Penjaminan Mutu Program Studi S1 Keperawatan (Formasi: 1 Org)',
                                             {{ $gpmS1->bezetting }},
                                             1,
                                             '{{ $gpmS1->status }}',
                                             {{ $gpmS1->pegawaiList }},
                                             '{{ addslashes($gpmS1Anjab->ikhtisar) }}',
                                             '{{ $gpmS1Anjab->anjab_url }}',
                                             '{{ $gpmS1Anjab->abk_url }}'
                                         )">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-[11px]" style="color: #0369a1 !important;">GPM S1</span>
                                            <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded-full {{ $gpmS1->bezetting >= 1 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                {{ $gpmS1->bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[10.5px] font-medium text-slate-700 truncate">
                                            @if($gpmS1->pejabatUtama)
                                                <span class="text-blue-700 font-bold">👤 {{ $gpmS1->pejabatUtama['nama_lengkap'] }}</span>
                                            @else
                                                <span class="italic text-slate-400">👤 (Menunggu SK Penetapan)</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-[9.5px] text-slate-500">
                                            Bezetting: <strong class="text-slate-800">{{ $gpmS1->bezetting }}</strong> / Butuh: <strong>1</strong> org
                                        </div>
                                    </div>

                                    {{-- GPM S2 (1 org) --}}
                                    <div class="p-2 rounded-lg cursor-pointer hover:scale-[1.01] transition"
                                         style="background-color: #f0f9ff !important; border: 1.5px solid #bae6fd !important;"
                                         @click.stop="openDetail(
                                             'Gugus Penjamin Mutu (GPM) S2 Keperawatan',
                                             'Petugas Penjaminan Mutu Program Studi Magister (S2) Keperawatan (Formasi: 1 Org)',
                                             {{ $gpmS2->bezetting }},
                                             1,
                                             '{{ $gpmS2->status }}',
                                             {{ $gpmS2->pegawaiList }},
                                             'Melaksanakan penjaminan mutu proses pembelajaran, riset tesis, dan kurikulum Prodi S2 Keperawatan.'
                                         )">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-[11px]" style="color: #0369a1 !important;">GPM S2</span>
                                            <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded-full {{ $gpmS2->bezetting >= 1 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                {{ $gpmS2->bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[10.5px] font-medium text-slate-700 truncate">
                                            @if($gpmS2->pejabatUtama)
                                                <span class="text-blue-700 font-bold">👤 {{ $gpmS2->pejabatUtama['nama_lengkap'] }}</span>
                                            @else
                                                <span class="italic text-slate-400">👤 (Menunggu SK Penetapan)</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-[9.5px] text-slate-500">
                                            Bezetting: <strong class="text-slate-800">{{ $gpmS2->bezetting }}</strong> / Butuh: <strong>1</strong> org
                                        </div>
                                    </div>

                                    {{-- GPM NERS (1 org) --}}
                                    <div class="p-2 rounded-lg cursor-pointer hover:scale-[1.01] transition"
                                         style="background-color: #f0f9ff !important; border: 1.5px solid #bae6fd !important;"
                                         @click.stop="openDetail(
                                             'Gugus Penjamin Mutu (GPM) Profesi Ners',
                                             'Petugas Penjaminan Mutu Program Studi Profesi Ners (Formasi: 1 Org)',
                                             {{ $gpmNers->bezetting }},
                                             1,
                                             '{{ $gpmNers->status }}',
                                             {{ $gpmNers->pegawaiList }},
                                             'Melaksanakan penjaminan mutu stase klinik, uji kompetensi, dan evaluasi praktik Profesi Ners.'
                                         )">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-[11px]" style="color: #0369a1 !important;">GPM NERS</span>
                                            <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded-full {{ $gpmNers->bezetting >= 1 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                {{ $gpmNers->bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[10.5px] font-medium text-slate-700 truncate">
                                            @if($gpmNers->pejabatUtama)
                                                <span class="text-blue-700 font-bold">👤 {{ $gpmNers->pejabatUtama['nama_lengkap'] }}</span>
                                            @else
                                                <span class="italic text-slate-400">👤 (Menunggu SK Penetapan)</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-[9.5px] text-slate-500">
                                            Bezetting: <strong class="text-slate-800">{{ $gpmNers->bezetting }}</strong> / Butuh: <strong>1</strong> org
                                        </div>
                                    </div>

                                    @if($gpmS3)
                                    {{-- GPM S3 (1 org, tampil jika operasional aktif) --}}
                                    <div class="p-2 rounded-lg cursor-pointer hover:scale-[1.01] transition"
                                         style="background-color: #f0f9ff !important; border: 1.5px solid #bae6fd !important;"
                                         @click.stop="openDetail(
                                             'Gugus Penjamin Mutu (GPM) S3 Keperawatan',
                                             'Petugas Penjaminan Mutu Program Studi Doktor (S3) Keperawatan (Formasi: 1 Org)',
                                             {{ $gpmS3->bezetting }},
                                             1,
                                             '{{ $gpmS3->status }}',
                                             {{ $gpmS3->pegawaiList }},
                                             'Melaksanakan penjaminan mutu standar publikasi ilmiah, disertasi, dan kurikulum Program Studi S3 Keperawatan.'
                                         )">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-[11px]" style="color: #0369a1 !important;">GPM S3</span>
                                            <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded-full {{ $gpmS3->bezetting >= 1 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                {{ $gpmS3->bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[10.5px] font-medium text-slate-700 truncate">
                                            @if($gpmS3->pejabatUtama)
                                                <span class="text-blue-700 font-bold">👤 {{ $gpmS3->pejabatUtama['nama_lengkap'] }}</span>
                                            @else
                                                <span class="italic text-slate-400">👤 (Menunggu SK Penetapan)</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-[9.5px] text-slate-500">
                                            Bezetting: <strong class="text-slate-800">{{ $gpmS3->bezetting }}</strong> / Butuh: <strong>1</strong> org
                                        </div>
                                    </div>
                                    @endif
                                </div>

                                {{-- Footer Total Bezetting SPMF --}}
                                <div class="mt-2.5 pt-2 flex items-center justify-between text-[10px] border-t border-sky-100 text-slate-600">
                                    <span>Total: <strong>{{ $spmfTotalBezetting }}</strong> / Butuh: <strong>{{ $spmfTotalKebutuhan }}</strong></span>
                                    <span class="font-bold px-2 py-0.5 rounded-full {{ $spmfTotalBezetting >= $spmfTotalKebutuhan ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                        {{ $spmfTotalBezetting >= $spmfTotalKebutuhan ? 'Terisi Lengkap' : ($spmfTotalBezetting > 0 ? 'Terisi Sebagian' : 'Butuh SK') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Garis Solid Penghubung Kiri ke Dekan --}}
                        <div class="h-0.5 w-12 shrink-0" style="background-color: #0284c7 !important;"></div>

                        {{-- Pusat Puncak: KOTAK DEKAN --}}
                        @php
                            $dekanAnjab = $getAnjab('Dekan', 'ANJAB-DKN-001');
                            $dekanFormasi = $getPejabatByAnjabOrKeywords($dekanAnjab, ['Dekan'], ['Wakil', 'Wadek'], 'Dekan');
                            $dekanPejabat = $dekanFormasi->pejabatUtama;
                            $dekanList = $dekanFormasi->pegawaiList;
                            $dekanBezetting = max($dekanFormasi->bezetting, $dekanAnjab->bezetting);
                            $dekanKebutuhan = max(1, $dekanAnjab->kebutuhan);
                            $dekanSelisih = $dekanBezetting - $dekanKebutuhan;
                            $dekanStatus = $dekanSelisih < 0 ? ('🔴 Kurang ' . abs($dekanSelisih)) : ($dekanSelisih > 0 ? ('🟡 Lebih +' . $dekanSelisih) : '🟢 Ideal');
                        @endphp
                        <div class="w-80 shrink-0">
                            <div class="p-4 rounded-2xl shadow-xl hover:scale-105 transition cursor-pointer"
                                 style="background: linear-gradient(135deg, #1e3a8a 0%, #0f172a 100%) !important; color: #ffffff !important; border: 2.5px solid #fbbf24 !important; box-shadow: 0 6px 15px rgba(30, 58, 138, 0.4) !important;"
                                 @click="openDetail(
                                     'DEKAN',
                                     'Pimpinan Tertinggi Fakultas Keperawatan UNRI (Grade 15)',
                                     {{ $dekanBezetting }},
                                     {{ $dekanKebutuhan }},
                                     '{{ $dekanStatus }}',
                                     {{ $dekanList }},
                                     '{{ addslashes($dekanAnjab->ikhtisar) }}',
                                     '{{ $dekanAnjab->anjab_url }}',
                                     '{{ $dekanAnjab->abk_url }}'
                                 )">
                                <div class="flex items-center justify-between text-[10px]">
                                    <span style="background-color: #fbbf24 !important; color: #1e3a8a !important; font-weight: 900; padding: 2px 8px; border-radius: 4px; text-transform: uppercase;">PIMPINAN FAKULTAS</span>
                                    <span style="background-color: rgba(255,255,255,0.2) !important; color: #ffffff !important; font-weight: 800; padding: 2px 8px; border-radius: 4px; font-family: monospace;">Grade 15</span>
                                </div>
                                <div class="text-lg font-black tracking-wider uppercase mt-2 text-center" style="color: #ffffff !important; letter-spacing: 1px;">
                                    DEKAN
                                </div>
                                @if($dekanPejabat)
                                    <div class="text-[11px] text-amber-300 font-bold text-center truncate mt-0.5" title="{{ $dekanPejabat['nama_lengkap'] }}">
                                        👤 {{ $dekanPejabat['nama_lengkap'] }}
                                    </div>
                                @else
                                    <div class="text-[10px] text-amber-200/80 italic text-center mt-0.5">
                                        (Menunggu SK Penetapan)
                                    </div>
                                @endif
                                <div class="text-xs text-center font-semibold mt-0.5" style="color: #93c5fd !important;">
                                    Fakultas Keperawatan UNRI
                                </div>
                                <div class="mt-3 pt-2 flex items-center justify-between text-xs" style="border-top: 1px solid rgba(255,255,255,0.2) !important; color: #e0e7ff !important;">
                                    <span>Bezetting: <strong style="color: #ffffff !important;">{{ $dekanBezetting }}</strong> / Butuh: <strong style="color: #ffffff !important;">{{ $dekanKebutuhan }}</strong></span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background-color: {{ $dekanBezetting < 1 ? '#f59e0b' : '#10b981' }} !important; color: {{ $dekanBezetting < 1 ? '#78350f' : '#ffffff' }} !important;">
                                        {{ $dekanBezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Garis Putus-putus Penghubung Kanan ke Senat (Pertimbangan) --}}
                        <div class="h-0.5 w-12 shrink-0 border-t-2 border-dashed" style="border-color: #64748b !important;"></div>

                        {{-- Sayap Kanan: SENAT FAKULTAS (Ketua, Sekretaris, Komisi Akademik & Etik) --}}
                        @php
                            $ketuaSenat = $getPejabatFormasi(['Ketua Senat', 'Ketua Senat Fakultas'], ['Ketua Senat'], 1);
                            $sekretarisSenat = $getPejabatFormasi(['Sekretaris Senat', 'Sekretaris Senat Fakultas'], ['Sekretaris Senat'], 1);
                            $komisiSenat = $getPejabatFormasi(['Komisi Akademik & Etik', 'Komisi Akademik', 'Akademik & Etik Senat'], ['Komisi Akademik & Etik', 'Komisi Akademik'], 3);

                            $senatTotalBezetting = $ketuaSenat->bezetting + $sekretarisSenat->bezetting + $komisiSenat->bezetting;
                            $senatTotalKebutuhan = 1 + 1 + $komisiSenat->kebutuhan;
                            $senatSelisih = $senatTotalBezetting - $senatTotalKebutuhan;
                            $senatStatus = $senatSelisih < 0 ? ('🔴 Kurang ' . abs($senatSelisih)) : ($senatSelisih > 0 ? ('🟡 Lebih +' . $senatSelisih) : '🟢 Ideal');
                            $senatListAll = $ketuaSenat->pegawaiList->concat($sekretarisSenat->pegawaiList)->concat($komisiSenat->pegawaiList)->unique('id')->values();
                        @endphp
                        <div class="w-80 shrink-0">
                            <div class="p-3.5 rounded-xl shadow-md transition"
                                 style="background-color: #ffffff !important; border: 2px dashed #475569 !important;">
                                <div class="cursor-pointer hover:opacity-95 transition"
                                     style="background: linear-gradient(135deg, #334155 0%, #1e293b 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 11px; letter-spacing: 0.3px; padding: 6px 8px; border-radius: 6px; text-align: center; text-transform: uppercase;"
                                     @click="openDetail(
                                         'SENAT FAKULTAS',
                                         'Badan Pertimbangan Normatif Fakultas (Ketua, Sekretaris, Komisi Akademik & Etik)',
                                         {{ $senatTotalBezetting }},
                                         {{ $senatTotalKebutuhan }},
                                         '{{ $senatStatus }}',
                                         {{ $senatListAll }},
                                         'Merumuskan kebijakan akademik, memberikan pertimbangan dan pengawasan terhadap pelaksanaan proses akademik di lingkungan Fakultas Keperawatan.'
                                     )">
                                    SENAT FAKULTAS
                                </div>
                                <div class="mt-2.5 space-y-2 text-xs">
                                    {{-- Ketua Senat (1 org) --}}
                                    <div class="p-2 rounded-lg cursor-pointer hover:scale-[1.01] transition"
                                         style="background-color: #f8fafc !important; border: 1.5px solid #cbd5e1 !important;"
                                         @click.stop="openDetail(
                                             'Ketua Senat Fakultas Keperawatan',
                                             'Pimpinan Badan Normatif Senat Fakultas (Formasi: 1 Org)',
                                             {{ $ketuaSenat->bezetting }},
                                             1,
                                             '{{ $ketuaSenat->status }}',
                                             {{ $ketuaSenat->pegawaiList }},
                                             'Memimpin rapat senat, mengoordinasikan perumusan norma akademik, dan memberikan pertimbangan kepada pimpinan fakultas.'
                                         )">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-[11px]" style="color: #1e293b !important;">KETUA SENAT</span>
                                            <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded-full {{ $ketuaSenat->bezetting >= 1 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                {{ $ketuaSenat->bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[10.5px] font-medium text-slate-700 truncate">
                                            @if($ketuaSenat->pejabatUtama)
                                                <span class="text-indigo-900 font-bold">👤 {{ $ketuaSenat->pejabatUtama['nama_lengkap'] }}</span>
                                            @else
                                                <span class="italic text-slate-400">👤 (Menunggu SK Penetapan)</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-[9.5px] text-slate-500">
                                            Bezetting: <strong class="text-slate-800">{{ $ketuaSenat->bezetting }}</strong> / Butuh: <strong>1</strong> org
                                        </div>
                                    </div>

                                    {{-- Sekretaris Senat (1 org) --}}
                                    <div class="p-2 rounded-lg cursor-pointer hover:scale-[1.01] transition"
                                         style="background-color: #f8fafc !important; border: 1.5px solid #cbd5e1 !important;"
                                         @click.stop="openDetail(
                                             'Sekretaris Senat Fakultas Keperawatan',
                                             'Sekretariat & Administrasi Pertimbangan Senat Fakultas (Formasi: 1 Org)',
                                             {{ $sekretarisSenat->bezetting }},
                                             1,
                                             '{{ $sekretarisSenat->status }}',
                                             {{ $sekretarisSenat->pegawaiList }},
                                             'Mengelola administrasi persidangan senat, notulensi rapat, dan dokumentasi pertimbangan senat.'
                                         )">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-[11px]" style="color: #1e293b !important;">SEKRETARIS SENAT</span>
                                            <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded-full {{ $sekretarisSenat->bezetting >= 1 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                {{ $sekretarisSenat->bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[10.5px] font-medium text-slate-700 truncate">
                                            @if($sekretarisSenat->pejabatUtama)
                                                <span class="text-indigo-900 font-bold">👤 {{ $sekretarisSenat->pejabatUtama['nama_lengkap'] }}</span>
                                            @else
                                                <span class="italic text-slate-400">👤 (Menunggu SK Penetapan)</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-[9.5px] text-slate-500">
                                            Bezetting: <strong class="text-slate-800">{{ $sekretarisSenat->bezetting }}</strong> / Butuh: <strong>1</strong> org
                                        </div>
                                    </div>

                                    {{-- Komisi Akademik & Etik (beberapa org) --}}
                                    <div class="p-2 rounded-lg cursor-pointer hover:scale-[1.01] transition"
                                         style="background-color: #f8fafc !important; border: 1.5px solid #cbd5e1 !important;"
                                         @click.stop="openDetail(
                                             'Komisi Akademik & Etik Senat Fakultas',
                                             'Komisi Penegakan Kode Etik & Standar Akademik Senat (Formasi: {{ $komisiSenat->kebutuhan }} Org)',
                                             {{ $komisiSenat->bezetting }},
                                             {{ $komisiSenat->kebutuhan }},
                                             '{{ $komisiSenat->status }}',
                                             {{ $komisiSenat->pegawaiList }},
                                             'Membahas dan memberikan pertimbangan terkait integritas akademik, kode etik civitas akademika, dan kurikulum fakultas.'
                                         )">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-[11px]" style="color: #1e293b !important;">KOMISI AKADEMIK &amp; ETIK</span>
                                            <span class="text-[9.5px] font-bold px-1.5 py-0.5 rounded-full {{ $komisiSenat->bezetting >= $komisiSenat->kebutuhan ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : ($komisiSenat->bezetting > 0 ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-amber-100 text-amber-800 border border-amber-300') }}">
                                                {{ $komisiSenat->bezetting >= $komisiSenat->kebutuhan ? 'Terisi' : ($komisiSenat->bezetting > 0 ? 'Terisi Sebagian' : 'Butuh SK') }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[10.5px] font-medium text-slate-700 truncate">
                                            @if($komisiSenat->bezetting > 0)
                                                <span class="text-indigo-900 font-bold">👥 {{ $komisiSenat->pegawaiList->pluck('nama_lengkap')->join(', ') }}</span>
                                            @else
                                                <span class="italic text-slate-400">👥 (Menunggu SK Penetapan)</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-[9.5px] text-slate-500">
                                            Bezetting: <strong class="text-slate-800">{{ $komisiSenat->bezetting }}</strong> / Butuh: <strong>{{ $komisiSenat->kebutuhan }}</strong> org
                                        </div>
                                    </div>
                                </div>

                                {{-- Footer Total Bezetting Senat --}}
                                <div class="mt-2.5 pt-2 flex items-center justify-between text-[10px] border-t border-slate-200 text-slate-600">
                                    <span>Total: <strong>{{ $senatTotalBezetting }}</strong> / Butuh: <strong>{{ $senatTotalKebutuhan }}</strong></span>
                                    <span class="font-bold px-2 py-0.5 rounded-full {{ $senatTotalBezetting >= $senatTotalKebutuhan ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                        {{ $senatTotalBezetting >= $senatTotalKebutuhan ? 'Terisi Lengkap' : ($senatTotalBezetting > 0 ? 'Terisi Sebagian' : 'Butuh SK') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Garis Vertikal dari Dekan ke Tiga Wakil Dekan --}}
                    <div class="w-0.5 h-6" style="background-color: #1e3a8a !important;"></div>

                    {{-- ========================================================================= --}}
                    {{-- LEVEL 2: TIGA SAYAP WAKIL DEKAN BESERTA SELURUH UNIT PELAKSANA DI BAWAHNYA--}}
                    {{-- ========================================================================= --}}
                    <div class="w-full relative">

                        {{-- Garis Horizontal Penghubung 3 Sayap Wakil Dekan --}}
                        <div class="w-5/6 mx-auto h-0.5" style="background-color: #1e3a8a !important;"></div>

                        <div class="w-full grid grid-cols-3 gap-6 items-start mt-2">

                            {{-- ================================================================= --}}
                            {{-- SAYAP 1 (KIRI): WAKIL DEKAN BIDANG AKADEMIK                       --}}
                            {{-- ================================================================= --}}
                            <div class="flex flex-col items-center">
                                <div class="w-0.5 h-4" style="background-color: #1e3a8a !important;"></div>

                                {{-- Kartu WD I --}}
                                @php
                                    $wd1Anjab = $getAnjab('Wakil Dekan I (Bid. Akademik)', 'ANJAB-WD1-001');
                                    $wd1Formasi = $getPejabatByAnjabOrKeywords(
                                        $wd1Anjab,
                                        ['Wakil Dekan I', 'Wakil Dekan Bidang Akademik', 'Wakil Dekan Akedemik', 'Bid. Akademik'],
                                        ['Wakil Dekan II', 'Wakil Dekan III', 'WD II', 'WD III', 'Keuangan', 'Kemahasiswaan'],
                                        'Wakil Dekan I'
                                    );
                                    $wd1Pejabat = $wd1Formasi->pejabatUtama;
                                    $wd1List = $wd1Formasi->pegawaiList;
                                    $wd1Bezetting = max($wd1Formasi->bezetting, $wd1Anjab->bezetting);
                                    $wd1Kebutuhan = max(1, $wd1Anjab->kebutuhan);
                                    $wd1Selisih = $wd1Bezetting - $wd1Kebutuhan;
                                    $wd1Status = $wd1Selisih < 0 ? ('🔴 Kurang ' . abs($wd1Selisih)) : ($wd1Selisih > 0 ? ('🟡 Lebih +' . $wd1Selisih) : '🟢 Ideal');
                                @endphp
                                <div class="w-full p-4 rounded-xl shadow-lg hover:scale-[1.02] transition cursor-pointer"
                                     style="background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%) !important; color: #ffffff !important; border: 2px solid #60a5fa !important; box-shadow: 0 4px 10px rgba(30, 58, 138, 0.3) !important;"
                                     @click="openDetail(
                                         'WAKIL DEKAN BIDANG AKADEMIK (WD I)',
                                         'Unsur Pimpinan Bidang Pendidikan, Kurikulum & Penjaminan Mutu (Grade 13)',
                                         {{ $wd1Bezetting }},
                                         {{ $wd1Kebutuhan }},
                                         '{{ $wd1Status }}',
                                         {{ $wd1List }},
                                         '{{ addslashes($wd1Anjab->ikhtisar) }}',
                                         '{{ $wd1Anjab->anjab_url }}',
                                         '{{ $wd1Anjab->abk_url }}'
                                     )">
                                    <div class="flex justify-between items-center text-[10px]">
                                        <span style="background-color: rgba(255,255,255,0.2) !important; color: #ffffff !important; font-weight: 800; padding: 2px 8px; border-radius: 4px;">UNSUR PIMPINAN</span>
                                        <span style="background-color: #fbbf24 !important; color: #1e3a8a !important; font-weight: 900; padding: 2px 8px; border-radius: 4px; font-family: monospace;">Grade 13</span>
                                    </div>
                                    <div class="font-black text-xs uppercase mt-2 text-center" style="color: #ffffff !important; letter-spacing: 0.3px; font-size: 12.5px;">
                                        WAKIL DEKAN BIDANG AKADEMIK
                                    </div>
                                    @if($wd1Pejabat)
                                        <div class="text-[10.5px] text-sky-200 font-bold text-center truncate mt-1" title="{{ $wd1Pejabat['nama_lengkap'] }}">
                                            👤 {{ $wd1Pejabat['nama_lengkap'] }}
                                        </div>
                                    @else
                                        <div class="text-[9.5px] text-sky-200/80 italic text-center mt-0.5">
                                            (Menunggu SK Penetapan)
                                        </div>
                                    @endif
                                    <div class="mt-3 pt-2 flex justify-between items-center text-[11px]" style="border-top: 1px solid rgba(255,255,255,0.3) !important; color: #e0e7ff !important;">
                                        <span>Bezetting: <strong style="color: #ffffff !important;">{{ $wd1Bezetting }}</strong> / Butuh: <strong style="color: #ffffff !important;">{{ $wd1Kebutuhan }}</strong></span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background-color: {{ $wd1Bezetting < 1 ? '#f59e0b' : '#10b981' }} !important; color: {{ $wd1Bezetting < 1 ? '#78350f' : '#ffffff' }} !important;">
                                            {{ $wd1Bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Garis Turun ke Ketua Jurusan & Sek. Jurusan --}}
                                <div class="w-0.5 h-4" style="background-color: #0d9488 !important;"></div>

                                {{-- KOTAK TERPADU: PIMPINAN JURUSAN (KETUA & SEKRETARIS JURUSAN DISATUKAN) --}}
                                @php
                                    $kajurAnjab = $getAnjab('Ketua Jurusan Keperawatan', 'ANJAB-KJR-001');
                                    $sekjurAnjab = $getAnjab('Sekretaris Jurusan Keperawatan', 'ANJAB-SJR-001');

                                    $kajurFormasi = $getPejabatByAnjabOrKeywords(
                                        $kajurAnjab,
                                        ['Ketua Jurusan Keperawatan', 'Ketua Jurusan (Kajur)', 'Ketua Jurusan'],
                                        ['Sekretaris', 'Preklinik', 'Klinik'],
                                        'Ketua Jurusan',
                                        ['Ketua Jurusan', 'Kajur']
                                    );
                                    $sekjurFormasi = $getPejabatByAnjabOrKeywords(
                                        $sekjurAnjab,
                                        ['Sekretaris Jurusan Keperawatan', 'Sekretaris Jurusan'],
                                        ['Preklinik', 'Klinik'],
                                        'Sekretaris Jurusan',
                                        ['Sekretaris Jurusan', 'Sekjur']
                                    );

                                    $kajurPejabat = $kajurFormasi->pejabatUtama;
                                    $kajurBezetting = max($kajurFormasi->bezetting, $kajurAnjab->bezetting);
                                    $kajurKebutuhan = max(1, $kajurAnjab->kebutuhan);
                                    $kajurListFormatted = $kajurFormasi->pegawaiList;
                                    $kajurStatus = $kajurBezetting < $kajurKebutuhan ? ('🔴 Kurang ' . ($kajurKebutuhan - $kajurBezetting)) : '🟢 Ideal';

                                    $sekjurPejabat = $sekjurFormasi->pejabatUtama;
                                    $sekjurBezetting = max($sekjurFormasi->bezetting, $sekjurAnjab->bezetting);
                                    $sekjurKebutuhan = max(1, $sekjurAnjab->kebutuhan);
                                    $sekjurListFormatted = $sekjurFormasi->pegawaiList;
                                    $sekjurStatus = $sekjurBezetting < $sekjurKebutuhan ? ('🔴 Kurang ' . ($sekjurKebutuhan - $sekjurBezetting)) : '🟢 Ideal';
                                @endphp
                                <div class="w-full p-3 rounded-xl shadow-md transition"
                                     style="background: linear-gradient(135deg, #0f766e 0%, #115e59 100%) !important; color: #ffffff !important; border: 2px solid #2dd4bf !important; box-shadow: 0 4px 10px rgba(15, 118, 110, 0.3) !important;">
                                    <div class="flex justify-between items-center text-[10px] pb-1.5 border-b border-teal-500/40">
                                        <span style="background-color: rgba(255,255,255,0.2) !important; color: #ffffff !important; font-weight: 800; padding: 2px 8px; border-radius: 4px;">PIMPINAN JURUSAN</span>
                                        <span style="background-color: #fbbf24 !important; color: #0f766e !important; font-weight: 900; padding: 2px 8px; border-radius: 4px; font-family: monospace;">Grade 11 &amp; 10</span>
                                    </div>

                                    <div class="mt-2.5 space-y-2 text-xs">
                                        {{-- Atas: KETUA JURUSAN --}}
                                        <div class="p-2.5 rounded-lg bg-teal-900/40 border border-teal-400/30 cursor-pointer hover:bg-teal-900/60 transition text-center"
                                             @click="openDetail(
                                                 'KETUA JURUSAN (KAJUR)',
                                                 'Pimpinan Jurusan Keperawatan (Grade 11)',
                                                 {{ $kajurBezetting }},
                                                 1,
                                                 '{{ $kajurBezetting > 0 ? 'Ideal' : 'Kurang 1' }}',
                                                 {{ $kajurListFormatted }},
                                                 '{{ addslashes($kajurAnjab->ikhtisar) }}',
                                                 '{{ $kajurAnjab->anjab_url }}',
                                                 '{{ $kajurAnjab->abk_url }}'
                                             )">
                                            <div class="flex justify-between items-center text-[9px] mb-1">
                                                <span style="background-color: rgba(255,255,255,0.2) !important; color: #ffffff !important; font-weight: 800; padding: 1px 6px; border-radius: 3px;">KAJUR</span>
                                                <span style="background-color: #fbbf24 !important; color: #0f766e !important; font-weight: 900; padding: 1px 6px; border-radius: 3px; font-family: monospace;">Grade 11</span>
                                            </div>
                                            <div class="font-black text-[11.5px] uppercase tracking-wide text-white">
                                                KETUA JURUSAN
                                            </div>
                                            @if($kajurPejabat)
                                                <div class="text-[10.5px] text-amber-300 font-bold truncate mt-1" title="{{ is_array($kajurPejabat) ? $kajurPejabat['nama_lengkap'] : $kajurPejabat->nama_lengkap }}">
                                                    👤 {{ is_array($kajurPejabat) ? $kajurPejabat['nama_lengkap'] : $kajurPejabat->nama_lengkap }}
                                                </div>
                                            @else
                                                <div class="text-[9.5px] text-teal-200/70 italic mt-0.5">
                                                    (Menunggu SK Penetapan)
                                                </div>
                                            @endif
                                            <div class="text-[9.5px] mt-1.5 pt-1.5 border-t border-teal-500/30 text-teal-100 flex justify-between items-center">
                                                <span>Bezetting: <strong>{{ $kajurBezetting }}</strong> / 1</span>
                                                <span class="text-[8.5px] px-2 py-0.5 rounded font-bold {{ $kajurBezetting > 0 ? 'bg-emerald-500 text-white' : 'bg-amber-400 text-amber-900' }}">
                                                    {{ $kajurBezetting > 0 ? 'Terisi' : 'Butuh SK' }}
                                                </span>
                                            </div>
                                        </div>

                                        {{-- Garis Hubung Vertikal Antara Kajur dan Sekjur --}}
                                        <div class="flex justify-center -my-1">
                                            <div class="w-0.5 h-2 bg-teal-400/50"></div>
                                        </div>

                                        {{-- Bawah: SEKRETARIS JURUSAN --}}
                                        <div class="p-2.5 rounded-lg bg-teal-900/40 border border-teal-400/30 cursor-pointer hover:bg-teal-900/60 transition text-center"
                                             @click="openDetail(
                                                 'SEKRETARIS JURUSAN (SEKJUR)',
                                                 'Pimpinan Administrasi Jurusan Keperawatan (Grade 10)',
                                                 {{ $sekjurBezetting }},
                                                 1,
                                                 '{{ $sekjurBezetting > 0 ? 'Ideal' : 'Kurang 1' }}',
                                                 {{ $sekjurListFormatted }},
                                                 '{{ addslashes($sekjurAnjab->ikhtisar) }}',
                                                 '{{ $sekjurAnjab->anjab_url }}',
                                                 '{{ $sekjurAnjab->abk_url }}'
                                             )">
                                            <div class="flex justify-between items-center text-[9px] mb-1">
                                                <span style="background-color: rgba(255,255,255,0.2) !important; color: #ffffff !important; font-weight: 800; padding: 1px 6px; border-radius: 3px;">SEKJUR</span>
                                                <span style="background-color: #fbbf24 !important; color: #0d9488 !important; font-weight: 900; padding: 1px 6px; border-radius: 3px; font-family: monospace;">Grade 10</span>
                                            </div>
                                            <div class="font-black text-[11.5px] uppercase tracking-wide text-white">
                                                SEKRETARIS JURUSAN
                                            </div>
                                            @if($sekjurPejabat)
                                                <div class="text-[10.5px] text-amber-300 font-bold truncate mt-1" title="{{ is_array($sekjurPejabat) ? $sekjurPejabat['nama_lengkap'] : $sekjurPejabat->nama_lengkap }}">
                                                    👤 {{ is_array($sekjurPejabat) ? $sekjurPejabat['nama_lengkap'] : $sekjurPejabat->nama_lengkap }}
                                                </div>
                                            @else
                                                <div class="text-[9.5px] text-teal-200/70 italic mt-0.5">
                                                    (Menunggu SK Penetapan)
                                                </div>
                                            @endif
                                            <div class="text-[9.5px] mt-1.5 pt-1.5 border-t border-teal-500/30 text-teal-100 flex justify-between items-center">
                                                <span>Bezetting: <strong>{{ $sekjurBezetting }}</strong> / 1</span>
                                                <span class="text-[8.5px] px-2 py-0.5 rounded font-bold {{ $sekjurBezetting > 0 ? 'bg-emerald-500 text-white' : 'bg-amber-400 text-amber-900' }}">
                                                    {{ $sekjurBezetting > 0 ? 'Terisi' : 'Butuh SK' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Garis Turun Bercabang ke 2 Jurusan --}}
                                <div class="w-0.5 h-3" style="background-color: #0d9488 !important;"></div>
                                <div class="w-4/5 h-0.5" style="background-color: #0d9488 !important;"></div>

                                {{-- Cabang 2 Jurusan: Preklinik & Klinik Komunitas --}}
                                @php
                                    $prodiS1Anjab = $getAnjab('Koordinator Program Studi S1 Keperawatan', 'ANJAB-KPS-001');
                                    $prodiS2Anjab = $getAnjab('Koordinator Program Studi S2 Keperawatan', 'ANJAB-KPS-002');
                                    $prodiS3Anjab = $getAnjab('Koordinator Prodi S3 Keperawatan', 'ANJAB-KPS-003');
                                    $prodiNersAnjab = $getAnjab('Koordinator Program Studi Profesi Ners', 'ANJAB-KPS-004');

                                    $prodiS1Formasi = $getPejabatByAnjabOrKeywords($prodiS1Anjab, ['Koordinator Prodi S1', 'Koordinator Program Studi S1', 'Kaprodi S1'], ['GPM'], 'Koordinator Prodi S1');
                                    $prodiS1List = $prodiS1Formasi->pegawaiList;
                                    $prodiS1Pejabat = $prodiS1Formasi->pejabatUtama;
                                    $prodiS1Bezetting = max($prodiS1Formasi->bezetting, $prodiS1Anjab->bezetting);
                                    $prodiS1Kebutuhan = max(1, $prodiS1Anjab->kebutuhan);
                                    $prodiS1Status = $prodiS1Bezetting < $prodiS1Kebutuhan ? ('🔴 Kurang ' . ($prodiS1Kebutuhan - $prodiS1Bezetting)) : '🟢 Ideal';

                                    $prodiS2Formasi = $getPejabatByAnjabOrKeywords($prodiS2Anjab, ['Koordinator Prodi S2', 'Koordinator Program Studi S2', 'Kaprodi S2'], ['GPM'], 'Koordinator Prodi S2');
                                    $prodiS2List = $prodiS2Formasi->pegawaiList;
                                    $prodiS2Pejabat = $prodiS2Formasi->pejabatUtama;
                                    $prodiS2Bezetting = max($prodiS2Formasi->bezetting, $prodiS2Anjab->bezetting);
                                    $prodiS2Kebutuhan = max(1, $prodiS2Anjab->kebutuhan);
                                    $prodiS2Status = $prodiS2Bezetting < $prodiS2Kebutuhan ? ('🔴 Kurang ' . ($prodiS2Kebutuhan - $prodiS2Bezetting)) : '🟢 Ideal';

                                    $prodiS3Formasi = $getPejabatByAnjabOrKeywords($prodiS3Anjab, ['Koordinator Prodi S3', 'Koordinator Program Studi S3', 'Kaprodi S3'], ['GPM'], 'Koordinator Prodi S3');
                                    $prodiS3List = $prodiS3Formasi->pegawaiList;
                                    $prodiS3Pejabat = $prodiS3Formasi->pejabatUtama;
                                    $prodiS3Bezetting = max($prodiS3Formasi->bezetting, $prodiS3Anjab->bezetting);
                                    $prodiS3Kebutuhan = max(1, $prodiS3Anjab->kebutuhan);
                                    $prodiS3Status = $prodiS3Bezetting < $prodiS3Kebutuhan ? ('🔴 Kurang ' . ($prodiS3Kebutuhan - $prodiS3Bezetting)) : '🟢 Ideal';

                                    $prodiNersFormasi = $getPejabatByAnjabOrKeywords($prodiNersAnjab, ['Koordinator Prodi Ners', 'Koordinator Program Studi Profesi Ners', 'Kaprodi Ners'], ['GPM'], 'Koordinator Prodi Ners');
                                    $prodiNersList = $prodiNersFormasi->pegawaiList;
                                    $prodiNersPejabat = $prodiNersFormasi->pejabatUtama;
                                    $prodiNersBezetting = max($prodiNersFormasi->bezetting, $prodiNersAnjab->bezetting);
                                    $prodiNersKebutuhan = max(1, $prodiNersAnjab->kebutuhan);
                                    $prodiNersStatus = $prodiNersBezetting < $prodiNersKebutuhan ? ('🔴 Kurang ' . ($prodiNersKebutuhan - $prodiNersBezetting)) : '🟢 Ideal';
                                @endphp
                                <div class="w-full grid grid-cols-2 gap-3 mt-1.5">

                                    {{-- 1. JURUSAN PREKLINIK KEPERAWATAN --}}
                                    <div class="p-2.5 rounded-xl shadow-sm" style="background-color: #ffffff !important; border: 2px solid #059669 !important;">
                                        <div style="background: linear-gradient(135deg, #059669 0%, #047857 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 10.5px; letter-spacing: 0.3px; padding: 5px 6px; border-radius: 6px; text-align: center; text-transform: uppercase;">
                                            JURUSAN PREKLINIK KEPERAWATAN
                                        </div>

                                        <div class="mt-2">
                                            <div style="background-color: #d1fae5 !important; color: #064e3b !important; font-weight: 800; font-size: 9px; text-transform: uppercase; padding: 3px 6px; border-radius: 4px; text-align: center; margin-bottom: 5px;">
                                                KOORDINATOR PROGRAM STUDI
                                            </div>
                                            <div class="space-y-1.5 text-xs">
                                                {{-- S1 --}}
                                                <div class="p-1.5 rounded cursor-pointer hover:opacity-90 transition"
                                                     style="background-color: #f0fdf4 !important; border: 1px solid #86efac !important;"
                                                     @click="openDetail(
                                                         'Koordinator Program Studi S1 Keperawatan',
                                                         'Program Studi Sarjana Keperawatan (Grade 10)',
                                                         {{ $prodiS1Bezetting }},
                                                         {{ $prodiS1Kebutuhan }},
                                                         '{{ $prodiS1Status }}',
                                                         {{ $prodiS1List }},
                                                         '{{ addslashes($prodiS1Anjab->ikhtisar) }}',
                                                         '{{ $prodiS1Anjab->anjab_url }}',
                                                         '{{ $prodiS1Anjab->abk_url }}'
                                                     )">
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-black text-[10.5px]" style="color: #064e3b !important;">1. S1 KEPERAWATAN</span>
                                                        <span class="text-[8px] font-bold px-1.5 py-0.2 rounded {{ $prodiS1Bezetting > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                            {{ $prodiS1Bezetting > 0 ? 'Terisi' : 'Butuh SK' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-[9.5px] truncate mt-0.5">
                                                        @if($prodiS1Pejabat)
                                                            <span class="text-emerald-800 font-bold">👤 {{ $prodiS1Pejabat['nama_lengkap'] }}</span>
                                                        @else
                                                            <span class="text-gray-400 italic">👤 (Menunggu SK Penetapan)</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-[9px] text-gray-500 mt-0.5">Bezetting: <strong>{{ $prodiS1Bezetting }}</strong> / Butuh: {{ $prodiS1Kebutuhan }}</div>
                                                </div>
                                                {{-- S2 --}}
                                                <div class="p-1.5 rounded cursor-pointer hover:opacity-90 transition"
                                                     style="background-color: #f0fdf4 !important; border: 1px solid #86efac !important;"
                                                     @click="openDetail(
                                                         'Koordinator Program Studi S2 Keperawatan',
                                                         'Program Studi Magister Keperawatan (Grade 10)',
                                                         {{ $prodiS2Bezetting }},
                                                         {{ $prodiS2Kebutuhan }},
                                                         '{{ $prodiS2Status }}',
                                                         {{ $prodiS2List }},
                                                         '{{ addslashes($prodiS2Anjab->ikhtisar) }}',
                                                         '{{ $prodiS2Anjab->anjab_url }}',
                                                         '{{ $prodiS2Anjab->abk_url }}'
                                                     )">
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-black text-[10.5px]" style="color: #064e3b !important;">2. S2 KEPERAWATAN</span>
                                                        <span class="text-[8px] font-bold px-1.5 py-0.2 rounded {{ $prodiS2Bezetting > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                            {{ $prodiS2Bezetting > 0 ? 'Terisi' : 'Butuh SK' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-[9.5px] truncate mt-0.5">
                                                        @if($prodiS2Pejabat)
                                                            <span class="text-emerald-800 font-bold">👤 {{ $prodiS2Pejabat['nama_lengkap'] }}</span>
                                                        @else
                                                            <span class="text-gray-400 italic">👤 (Menunggu SK Penetapan)</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-[9px] text-gray-500 mt-0.5">Bezetting: <strong>{{ $prodiS2Bezetting }}</strong> / Butuh: {{ $prodiS2Kebutuhan }}</div>
                                                </div>
                                                {{-- S3 --}}
                                                <div class="p-1.5 rounded cursor-pointer hover:opacity-90 transition"
                                                     style="background-color: #f0fdf4 !important; border: 1px solid #86efac !important;"
                                                     @click="openDetail(
                                                         'Koordinator Program Studi S3 Keperawatan',
                                                         'Program Studi Doktor Keperawatan (Grade 10)',
                                                         {{ $prodiS3Bezetting }},
                                                         {{ $prodiS3Kebutuhan }},
                                                         '{{ $prodiS3Status }}',
                                                         {{ $prodiS3List }},
                                                         '{{ addslashes($prodiS3Anjab->ikhtisar) }}',
                                                         '{{ $prodiS3Anjab->anjab_url }}',
                                                         '{{ $prodiS3Anjab->abk_url }}'
                                                     )">
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-black text-[10.5px]" style="color: #064e3b !important;">3. S3 KEPERAWATAN</span>
                                                        <span class="text-[8px] font-bold px-1.5 py-0.2 rounded {{ $prodiS3Bezetting > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                            {{ $prodiS3Bezetting > 0 ? 'Terisi' : 'Butuh SK' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-[9.5px] truncate mt-0.5">
                                                        @if($prodiS3Pejabat)
                                                            <span class="text-emerald-800 font-bold">👤 {{ $prodiS3Pejabat['nama_lengkap'] }}</span>
                                                        @else
                                                            <span class="text-gray-400 italic">👤 (Menunggu SK Penetapan)</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-[9px] text-gray-500 mt-0.5">Bezetting: <strong>{{ $prodiS3Bezetting }}</strong> / Butuh: {{ $prodiS3Kebutuhan }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 2. JURUSAN KLINIK DAN KOMUNITAS --}}
                                    <div class="p-2.5 rounded-xl shadow-sm" style="background-color: #ffffff !important; border: 2px solid #0d9488 !important;">
                                        <div style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 10.5px; letter-spacing: 0.3px; padding: 5px 6px; border-radius: 6px; text-align: center; text-transform: uppercase;">
                                            JURUSAN KLINIK & KOMUNITAS
                                        </div>

                                        <div class="mt-2">
                                            <div style="background-color: #ccfbf1 !important; color: #115e59 !important; font-weight: 800; font-size: 9px; text-transform: uppercase; padding: 3px 6px; border-radius: 4px; text-align: center; margin-bottom: 5px;">
                                                KOORDINATOR PROGRAM STUDI
                                            </div>
                                            <div class="space-y-1.5 text-xs">
                                                {{-- NERS --}}
                                                <div class="p-2 rounded cursor-pointer hover:opacity-90 transition"
                                                     style="background-color: #f0fdfa !important; border: 1px solid #99f6e4 !important;"
                                                     @click="openDetail(
                                                         'Koordinator Program Studi Profesi Ners',
                                                         'Program Studi Profesi Ners (Grade 10)',
                                                         {{ $prodiNersBezetting }},
                                                         {{ $prodiNersKebutuhan }},
                                                         '{{ $prodiNersStatus }}',
                                                         {{ $prodiNersList }},
                                                         '{{ addslashes($prodiNersAnjab->ikhtisar) }}',
                                                         '{{ $prodiNersAnjab->anjab_url }}',
                                                         '{{ $prodiNersAnjab->abk_url }}'
                                                     )">
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-black text-[11px]" style="color: #115e59 !important;">1. NERS</span>
                                                        <span class="text-[8px] font-bold px-1.5 py-0.2 rounded {{ $prodiNersBezetting > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                            {{ $prodiNersBezetting > 0 ? 'Terisi' : 'Butuh SK' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-[9.5px] truncate mt-0.5">
                                                        @if($prodiNersPejabat)
                                                            <span class="text-teal-900 font-bold">👤 {{ $prodiNersPejabat['nama_lengkap'] }}</span>
                                                        @else
                                                            <span class="text-gray-400 italic">👤 (Menunggu SK Penetapan)</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-[9.5px] text-gray-500 mt-0.5">Bezetting: <strong>{{ $prodiNersBezetting }}</strong> / Butuh: {{ $prodiNersKebutuhan }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            {{-- ================================================================= --}}
                            {{-- SAYAP 2 (TENGAH): WAKIL DEKAN BIDANG KEUANGAN DAN UMUM             --}}
                            {{-- ================================================================= --}}
                            @php
                                $wd2Anjab = $getAnjab('Wakil Dekan II (Bid. Keuangan dan Umum)', 'ANJAB-WD2-001');
                                $kabagAnjab = $getAnjab('Kepala Bagian Umum', 'ANJAB-KBU-001');
                                $pokjaAkadAnjab = $getAnjab('Ketua Pokja Akademik dan Kemahasiswaan', 'ANJAB-KPA-001');
                                $pokjaKeuAnjab = $getAnjab('Ketua Pokja Keuangan dan Kepegawaian', 'ANJAB-KPK-001');
                                $pokjaUmumAnjab = $getAnjab('Ketua Pokja Umum dan Sarana Akademik', 'ANJAB-KPU-001');
                            @endphp
                            <div class="flex flex-col items-center">
                                <div class="w-0.5 h-4" style="background-color: #1e3a8a !important;"></div>

                                {{-- Kartu WD II --}}
                                @php
                                    $wd2Formasi = $getPejabatByAnjabOrKeywords(
                                        $wd2Anjab,
                                        ['Wakil Dekan II', 'Wakil Dekan Keuangan', 'Wakil Dekan Bidang Keuangan'],
                                        ['Wakil Dekan III', 'Akademik', 'Akedemik', 'Kemahasiswaan'],
                                        'Wakil Dekan II'
                                    );
                                    $wd2Pejabat = $wd2Formasi->pejabatUtama;
                                    $wd2List = $wd2Formasi->pegawaiList;
                                    $wd2Bezetting = max($wd2Formasi->bezetting, $wd2Anjab->bezetting);
                                    $wd2Kebutuhan = max(1, $wd2Anjab->kebutuhan);
                                    $wd2Selisih = $wd2Bezetting - $wd2Kebutuhan;
                                    $wd2Status = $wd2Selisih < 0 ? ('🔴 Kurang ' . abs($wd2Selisih)) : ($wd2Selisih > 0 ? ('🟡 Lebih +' . $wd2Selisih) : '🟢 Ideal');
                                @endphp
                                <div class="w-full p-4 rounded-xl shadow-lg hover:scale-[1.02] transition cursor-pointer"
                                     style="background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%) !important; color: #ffffff !important; border: 2px solid #60a5fa !important; box-shadow: 0 4px 10px rgba(30, 58, 138, 0.3) !important;"
                                     @click="openDetail(
                                         'WAKIL DEKAN BIDANG KEUANGAN DAN UMUM (WD II)',
                                         'Unsur Pimpinan Bidang Perencanaan, Anggaran & Kepegawaian (Grade 13)',
                                         {{ $wd2Bezetting }},
                                         {{ $wd2Kebutuhan }},
                                         '{{ $wd2Status }}',
                                         {{ $wd2List }},
                                         '{{ addslashes($wd2Anjab->ikhtisar) }}',
                                         '{{ $wd2Anjab->anjab_url }}',
                                         '{{ $wd2Anjab->abk_url }}'
                                     )">
                                    <div class="flex justify-between items-center text-[10px]">
                                        <span style="background-color: rgba(255,255,255,0.2) !important; color: #ffffff !important; font-weight: 800; padding: 2px 8px; border-radius: 4px;">UNSUR PIMPINAN</span>
                                        <span style="background-color: #fbbf24 !important; color: #1e3a8a !important; font-weight: 900; padding: 2px 8px; border-radius: 4px; font-family: monospace;">Grade 13</span>
                                    </div>
                                    <div class="font-black text-xs uppercase mt-2 text-center" style="color: #ffffff !important; letter-spacing: 0.3px; font-size: 12.5px;">
                                        WAKIL DEKAN BIDANG KEUANGAN DAN UMUM
                                    </div>
                                    @if($wd2Pejabat)
                                        <div class="text-[10.5px] text-sky-200 font-bold text-center truncate mt-1" title="{{ $wd2Pejabat['nama_lengkap'] }}">
                                            👤 {{ $wd2Pejabat['nama_lengkap'] }}
                                        </div>
                                    @else
                                        <div class="text-[9.5px] text-sky-200/80 italic text-center mt-0.5">
                                            (Menunggu SK Penetapan)
                                        </div>
                                    @endif
                                    <div class="mt-3 pt-2 flex justify-between items-center text-[11px]" style="border-top: 1px solid rgba(255,255,255,0.3) !important; color: #e0e7ff !important;">
                                        <span>Bezetting: <strong style="color: #ffffff !important;">{{ $wd2Bezetting }}</strong> / Butuh: <strong style="color: #ffffff !important;">{{ $wd2Kebutuhan }}</strong></span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background-color: {{ $wd2Bezetting < 1 ? '#f59e0b' : '#10b981' }} !important; color: {{ $wd2Bezetting < 1 ? '#78350f' : '#ffffff' }} !important;">
                                            {{ $wd2Bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Garis Turun ke Kepala Bagian Umum --}}
                                <div class="w-0.5 h-4" style="background-color: #d97706 !important;"></div>

                                {{-- Kotak KEPALA BAGIAN UMUM --}}
                                @php
                                    $kabagFormasi = $getPejabatByAnjabOrKeywords(
                                        $kabagAnjab,
                                        ['Kepala Bagian Umum', 'Kabag Umum'],
                                        ['Wakil', 'Wadek', 'Pokja'],
                                        'Kepala Bagian Umum',
                                        [],
                                        true
                                    );
                                    $kabagPejabat = $kabagFormasi->pejabatUtama;
                                    $kabagList = $kabagFormasi->pegawaiList;
                                    $kabagBezetting = max($kabagFormasi->bezetting, $kabagAnjab->bezetting);
                                    $kabagKebutuhan = max(1, $kabagAnjab->kebutuhan);
                                    $kabagSelisih = $kabagBezetting - $kabagKebutuhan;
                                    $kabagStatus = $kabagSelisih < 0 ? ('🔴 Kurang ' . abs($kabagSelisih)) : ($kabagSelisih > 0 ? ('🟡 Lebih +' . $kabagSelisih) : '🟢 Ideal');
                                @endphp
                                <div class="w-full p-2.5 rounded-lg shadow-sm cursor-pointer hover:opacity-95 transition"
                                     style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%) !important; color: #ffffff !important; border: 1.5px solid #fde68a !important;"
                                     @click="openDetail(
                                         'KEPALA BAGIAN UMUM',
                                         'Kepala Bagian Tata Usaha Fakultas Keperawatan (Grade 11)',
                                         {{ $kabagBezetting }},
                                         {{ $kabagKebutuhan }},
                                         '{{ $kabagStatus }}',
                                         {{ $kabagList }},
                                         '{{ addslashes($kabagAnjab->ikhtisar) }}',
                                         '{{ $kabagAnjab->anjab_url }}',
                                         '{{ $kabagAnjab->abk_url }}'
                                     )">
                                    <div class="text-center font-black text-xs uppercase tracking-wide" style="color: #ffffff !important;">
                                        KEPALA BAGIAN UMUM
                                    </div>
                                    @if($kabagPejabat)
                                        <div class="text-[10px] text-amber-100 font-bold text-center truncate mt-0.5" title="{{ $kabagPejabat['nama_lengkap'] }}">
                                            👤 {{ $kabagPejabat['nama_lengkap'] }}
                                        </div>
                                    @else
                                        <div class="text-[9.5px] text-amber-200/80 italic text-center mt-0.5">
                                            (Menunggu SK Penetapan)
                                        </div>
                                    @endif
                                    <div class="text-[9.5px] mt-1.5 pt-1 border-t border-white/20 text-amber-100 flex justify-between items-center px-1">
                                        <span>Bezetting: <strong>{{ $kabagBezetting }}</strong>/{{ $kabagKebutuhan }}</span>
                                        <span class="text-[8.5px] px-1.5 py-0.2 rounded font-bold {{ $kabagBezetting < 1 ? 'bg-amber-400 text-amber-900' : 'bg-emerald-500 text-white' }}">
                                            {{ $kabagBezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Garis Turun ke 3 Pokja --}}
                                <div class="w-0.5 h-3" style="background-color: #d97706 !important;"></div>

                                {{-- 3 Kotak Ka. POKJA --}}
                                @php
                                    $excludeStrukturalAtasan = fn ($q) => $q->where(function ($jq) {
                                        $jq->where('nama_jabatan', 'like', '%Kepala Bagian%')
                                           ->orWhere('nama_jabatan', 'like', '%Kabag%')
                                           ->orWhere('nama_jabatan', 'like', '%Dekan%')
                                           ->orWhere('nama_jabatan', 'like', '%Wakil Dekan%')
                                           ->orWhere('nama_jabatan', 'like', '%Wadek%');
                                    });

                                    $isPokjaChair = function ($p): bool {
                                        $jName = strtolower((string) ($p->jabatan?->nama_jabatan ?? ''));
                                        if (
                                            $jName === ''
                                            || str_contains($jName, 'staff')
                                            || str_contains($jName, 'staf')
                                            || str_contains($jName, 'kepala bagian')
                                            || str_contains($jName, 'kabag')
                                            || str_contains($jName, 'dekan')
                                            || str_contains($jName, 'wadek')
                                        ) {
                                            return false;
                                        }

                                        return str_contains($jName, 'ketua pokja')
                                            || str_contains($jName, 'ka pokja')
                                            || str_contains($jName, 'ka. pokja')
                                            || str_contains($jName, 'kepala pokja');
                                    };

                                    // 1. Pokja Akademik
                                    $pokjaAkadFormasi = $getPejabatByAnjabOrKeywords(
                                        $pokjaAkadAnjab,
                                        ['Ketua Pokja Akademik', 'Ka Pokja Akademik', 'Ka. Pokja Akademik', 'Kepala Pokja Akademik'],
                                        ['Sarana', 'Staff', 'Staf', 'Kepala Bagian', 'Kabag'],
                                        'Ka. Pokja Akademik dan Kemahasiswaan',
                                        [],
                                        true
                                    );
                                    $pokjaAkadPejabat = $pokjaAkadFormasi->pejabatUtama;
                                    $pokjaAkadChairIds = $pokjaAkadFormasi->pegawaiList->pluck('id')->all();
                                    $pokjaAkadListRaw = \App\Models\Pegawai::with('jabatan')
                                        ->where('status_pegawai', 'Aktif')
                                        ->whereDoesntHave('jabatan', $excludeStrukturalAtasan)
                                        ->where(function ($main) use ($pokjaAkadAnjab) {
                                            if ($pokjaAkadAnjab->jabatan_id) {
                                                $main->orWhere('jabatan_id', $pokjaAkadAnjab->jabatan_id);
                                            }
                                            $main->orWhereHas('jabatan', fn($q) =>
                                                $q->where('nama_jabatan', 'like', '%Pokja%')
                                                  ->where('nama_jabatan', 'like', '%Akademik%')
                                                  ->where('nama_jabatan', 'not like', '%Sarana%')
                                                  ->where('nama_jabatan', 'not like', '%Umum%')
                                            )->orWhereHas('unitKerja', fn($q) =>
                                                $q->where('nama_unit', 'like', '%Pokja%')
                                                  ->where('nama_unit', 'like', '%Akademik%')
                                                  ->where('nama_unit', 'not like', '%Sarana%')
                                            );
                                        })
                                        ->orderBy('nama')
                                        ->get(['id', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'foto', 'jabatan_id']);
                                    $pokjaAkadList = $pokjaAkadListRaw
                                        ->sortBy(fn($p) => (($isPokjaChair($p) || in_array($p->id, $pokjaAkadChairIds, true)) ? '0_' : '1_') . strtolower((string) $p->nama))
                                        ->values();
                                    $pokjaAkadModalList = $formatPegawaiWithSk(
                                        $pokjaAkadList,
                                        'Personil Pokja Akademik',
                                        fn($p) => ($isPokjaChair($p) || in_array($p->id, $pokjaAkadChairIds, true))
                                            ? 'Ka. Pokja Akademik dan Kemahasiswaan'
                                            : ($p->jabatan?->nama_jabatan ?: 'Personil Pokja Akademik')
                                    );
                                    $pokjaAkadBezetting = max($pokjaAkadFormasi->bezetting, $pokjaAkadAnjab->bezetting);
                                    $pokjaAkadStatus = $pokjaAkadBezetting < 1 ? '🔴 Kurang 1' : ($pokjaAkadBezetting > 1 ? ('🟡 Lebih +' . ($pokjaAkadBezetting - 1)) : '🟢 Ideal');

                                    // 2. Pokja Keuangan & Kepegawaian
                                    $pokjaKeuFormasi = $getPejabatByAnjabOrKeywords(
                                        $pokjaKeuAnjab,
                                        ['Ketua Pokja Keuangan', 'Ka Pokja Keu', 'Ka. Pokja Keu', 'Kepala Pokja Keu'],
                                        ['Staff', 'Staf', 'Kepala Bagian', 'Kabag'],
                                        'Ka. Pokja Keuangan dan Kepegawaian',
                                        [],
                                        true
                                    );
                                    $pokjaKeuPejabat = $pokjaKeuFormasi->pejabatUtama;
                                    $pokjaKeuChairIds = $pokjaKeuFormasi->pegawaiList->pluck('id')->all();
                                    $pokjaKeuListRaw = \App\Models\Pegawai::with('jabatan')
                                        ->where('status_pegawai', 'Aktif')
                                        ->whereDoesntHave('jabatan', $excludeStrukturalAtasan)
                                        ->where(function ($main) use ($pokjaKeuAnjab) {
                                            if ($pokjaKeuAnjab->jabatan_id) {
                                                $main->orWhere('jabatan_id', $pokjaKeuAnjab->jabatan_id);
                                            }
                                            $main->orWhereHas('jabatan', fn($q) =>
                                                $q->where('nama_jabatan', 'like', '%Pokja%')
                                                  ->where(fn($sq) => $sq->where('nama_jabatan', 'like', '%Keuangan%')->orWhere('nama_jabatan', 'like', '%Keu%'))
                                            )->orWhereHas('unitKerja', fn($q) =>
                                                $q->where('nama_unit', 'like', '%Pokja%')
                                                  ->where(fn($sq) => $sq->where('nama_unit', 'like', '%Keuangan%')->orWhere('nama_unit', 'like', '%Keu%'))
                                            );
                                        })
                                        ->orderBy('nama')
                                        ->get(['id', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'foto', 'jabatan_id']);
                                    $pokjaKeuList = $pokjaKeuListRaw
                                        ->sortBy(fn($p) => (($isPokjaChair($p) || in_array($p->id, $pokjaKeuChairIds, true)) ? '0_' : '1_') . strtolower((string) $p->nama))
                                        ->values();
                                    $pokjaKeuModalList = $formatPegawaiWithSk(
                                        $pokjaKeuList,
                                        'Personil Pokja Keuangan',
                                        fn($p) => ($isPokjaChair($p) || in_array($p->id, $pokjaKeuChairIds, true))
                                            ? 'Ka. Pokja Keuangan dan Kepegawaian'
                                            : ($p->jabatan?->nama_jabatan ?: 'Personil Pokja Keuangan')
                                    );
                                    $pokjaKeuBezetting = max($pokjaKeuFormasi->bezetting, $pokjaKeuAnjab->bezetting);
                                    $pokjaKeuStatus = $pokjaKeuBezetting < 1 ? '🔴 Kurang 1' : ($pokjaKeuBezetting > 1 ? ('🟡 Lebih +' . ($pokjaKeuBezetting - 1)) : '🟢 Ideal');

                                    // 3. Pokja Umum & Sarana Akademik
                                    $pokjaUmumFormasi = $getPejabatByAnjabOrKeywords(
                                        $pokjaUmumAnjab,
                                        ['Ketua Pokja Umum', 'Ka Pokja Umum', 'Ka. Pokja Umum', 'Kepala Pokja Umum'],
                                        ['Staff', 'Staf', 'Kepala Bagian', 'Kabag'],
                                        'Ka. Pokja Umum dan Sarana Akademik',
                                        [],
                                        true
                                    );
                                    $pokjaUmumPejabat = $pokjaUmumFormasi->pejabatUtama;
                                    $pokjaUmumChairIds = $pokjaUmumFormasi->pegawaiList->pluck('id')->all();
                                    $pokjaUmumListRaw = \App\Models\Pegawai::with('jabatan')
                                        ->where('status_pegawai', 'Aktif')
                                        ->whereDoesntHave('jabatan', $excludeStrukturalAtasan)
                                        ->where(function ($main) use ($pokjaUmumAnjab) {
                                            if ($pokjaUmumAnjab->jabatan_id) {
                                                $main->orWhere('jabatan_id', $pokjaUmumAnjab->jabatan_id);
                                            }
                                            $main->orWhereHas('jabatan', fn($q) =>
                                                $q->where('nama_jabatan', 'like', '%Pokja%')
                                                  ->where(fn($sq) => $sq->where('nama_jabatan', 'like', '%Sarana%')->orWhere('nama_jabatan', 'like', '%Umum Sarana%'))
                                            )->orWhereHas('unitKerja', fn($q) =>
                                                $q->where('nama_unit', 'like', '%Pokja%')
                                                  ->where(fn($sq) => $sq->where('nama_unit', 'like', '%Sarana%')->orWhere('nama_unit', 'like', '%Umum Sarana%'))
                                            );
                                        })
                                        ->orderBy('nama')
                                        ->get(['id', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'foto', 'jabatan_id']);
                                    $pokjaUmumList = $pokjaUmumListRaw
                                        ->sortBy(fn($p) => (($isPokjaChair($p) || in_array($p->id, $pokjaUmumChairIds, true)) ? '0_' : '1_') . strtolower((string) $p->nama))
                                        ->values();
                                    $pokjaUmumModalList = $formatPegawaiWithSk(
                                        $pokjaUmumList,
                                        'Personil Pokja Umum',
                                        fn($p) => ($isPokjaChair($p) || in_array($p->id, $pokjaUmumChairIds, true))
                                            ? 'Ka. Pokja Umum dan Sarana Akademik'
                                            : ($p->jabatan?->nama_jabatan ?: 'Personil Pokja Umum')
                                    );
                                    $pokjaUmumBezetting = max($pokjaUmumFormasi->bezetting, $pokjaUmumAnjab->bezetting);
                                    $pokjaUmumStatus = $pokjaUmumBezetting < 1 ? '🔴 Kurang 1' : ($pokjaUmumBezetting > 1 ? ('🟡 Lebih +' . ($pokjaUmumBezetting - 1)) : '🟢 Ideal');
                                @endphp
                                <div class="w-full space-y-2 mt-1">
                                    {{-- Pokja 1: Akademik & Kemahasiswaan --}}
                                    <div class="p-2.5 rounded-lg cursor-pointer hover:opacity-90 transition"
                                         style="background-color: #fffbeb !important; border: 1.5px solid #fde68a !important;"
                                         @click="openDetail(
                                             'Ketua Pokja Akademik dan Kemahasiswaan',
                                             'Kelompok Kerja Layanan Registrasi, Perkuliahan & Kemahasiswaan (Grade 9 & 6)',
                                             {{ $pokjaAkadBezetting }},
                                             1,
                                             '{{ $pokjaAkadStatus }}',
                                             {{ $pokjaAkadModalList }},
                                             '{{ addslashes($pokjaAkadAnjab->ikhtisar) }}',
                                             '{{ $pokjaAkadAnjab->anjab_url }}',
                                             '{{ $pokjaAkadAnjab->abk_url }}'
                                         )">
                                        <div class="font-black text-[11px]" style="color: #78350f !important;">Ka. POKJA AKADEMIK DAN KEMAHASISWAAN</div>
                                        @if($pokjaAkadPejabat)
                                            <div class="text-[10px] text-amber-900 font-bold truncate mt-0.5" title="{{ $pokjaAkadPejabat['nama_lengkap'] }}">
                                                👤 {{ $pokjaAkadPejabat['nama_lengkap'] }}
                                            </div>
                                        @else
                                            <div class="text-[9px] text-amber-700/80 italic mt-0.5">
                                                (Menunggu SK Penetapan)
                                            </div>
                                        @endif
                                        <div class="text-[9.5px] text-gray-600 mt-0.5 flex justify-between items-center">
                                            <span>Bezetting: <strong>{{ $pokjaAkadBezetting }}</strong>/1 ({{ $pokjaAkadList->count() }} personil)</span>
                                            <span class="text-[8.5px] font-bold px-1.5 rounded {{ $pokjaAkadBezetting < 1 ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-100 text-emerald-800' }}">{{ $pokjaAkadBezetting >= 1 ? 'Terisi' : 'Butuh SK' }}</span>
                                        </div>
                                    </div>

                                    {{-- Pokja 2: Keuangan & Kepegawaian --}}
                                    <div class="p-2.5 rounded-lg cursor-pointer hover:opacity-90 transition"
                                         style="background-color: #fffbeb !important; border: 1.5px solid #fde68a !important;"
                                         @click="openDetail(
                                             'Ketua Pokja Keuangan dan Kepegawaian',
                                             'Kelompok Kerja Pengelolaan Anggaran, Presensi & Karir ASN (Grade 9 & 6)',
                                             {{ $pokjaKeuBezetting }},
                                             1,
                                             '{{ $pokjaKeuStatus }}',
                                             {{ $pokjaKeuModalList }},
                                             '{{ addslashes($pokjaKeuAnjab->ikhtisar) }}',
                                             '{{ $pokjaKeuAnjab->anjab_url }}',
                                             '{{ $pokjaKeuAnjab->abk_url }}'
                                         )">
                                        <div class="font-black text-[11px]" style="color: #78350f !important;">Ka. POKJA KEUANGAN DAN KEPEGAWAIAN</div>
                                        @if($pokjaKeuPejabat)
                                            <div class="text-[10px] text-amber-900 font-bold truncate mt-0.5" title="{{ $pokjaKeuPejabat['nama_lengkap'] }}">
                                                👤 {{ $pokjaKeuPejabat['nama_lengkap'] }}
                                            </div>
                                        @else
                                            <div class="text-[9px] text-amber-700/80 italic mt-0.5">
                                                (Menunggu SK Penetapan)
                                            </div>
                                        @endif
                                        <div class="text-[9.5px] text-gray-600 mt-0.5 flex justify-between items-center">
                                            <span>Bezetting: <strong>{{ $pokjaKeuBezetting }}</strong>/1 ({{ $pokjaKeuList->count() }} personil)</span>
                                            <span class="text-[8.5px] font-bold px-1.5 rounded {{ $pokjaKeuBezetting < 1 ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-100 text-emerald-800' }}">{{ $pokjaKeuBezetting >= 1 ? 'Terisi' : 'Butuh SK' }}</span>
                                        </div>
                                    </div>

                                    {{-- Pokja 3: Umum dan Sarana Akademik --}}
                                    <div class="p-2.5 rounded-lg cursor-pointer hover:opacity-90 transition"
                                         style="background-color: #fffbeb !important; border: 1.5px solid #fde68a !important;"
                                         @click="openDetail(
                                             'Ketua Pokja Umum dan Sarana Akademik',
                                             'Kelompok Kerja Pengelolaan BMN, Perlengkapan & Sarana (Grade 9 & 6)',
                                             {{ $pokjaUmumBezetting }},
                                             1,
                                             '{{ $pokjaUmumStatus }}',
                                             {{ $pokjaUmumModalList }},
                                             '{{ addslashes($pokjaUmumAnjab->ikhtisar) }}',
                                             '{{ $pokjaUmumAnjab->anjab_url }}',
                                             '{{ $pokjaUmumAnjab->abk_url }}'
                                         )">
                                        <div class="font-black text-[11px]" style="color: #78350f !important;">Ka. POKJA UMUM DAN SARANA AKADEMIK</div>
                                        @if($pokjaUmumPejabat)
                                            <div class="text-[10px] text-amber-900 font-bold truncate mt-0.5" title="{{ $pokjaUmumPejabat['nama_lengkap'] }}">
                                                👤 {{ $pokjaUmumPejabat['nama_lengkap'] }}
                                            </div>
                                        @else
                                            <div class="text-[9px] text-amber-700/80 italic mt-0.5">
                                                (Menunggu SK Penetapan)
                                            </div>
                                        @endif
                                        <div class="text-[9.5px] text-gray-600 mt-0.5 flex justify-between items-center">
                                            <span>Bezetting: <strong>{{ $pokjaUmumBezetting }}</strong>/1 ({{ $pokjaUmumList->count() }} personil)</span>
                                            <span class="text-[8.5px] font-bold px-1.5 rounded {{ $pokjaUmumBezetting < 1 ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-100 text-emerald-800' }}">{{ $pokjaUmumBezetting >= 1 ? 'Terisi' : 'Butuh SK' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- ================================================================= --}}
                            {{-- SAYAP 3 (KANAN): WAKIL DEKAN BIDANG KEMAHASISWAAN, ALUMNI & KERJASAMA--}}
                            {{-- ================================================================= --}}
                            @php
                                $wd3Anjab = $getAnjab('Wakil Dekan III (Bid. Kemahasiswaan, Alumni dan Kerjasama)', 'ANJAB-WD3-001');
                                $wd3Formasi = $getPejabatByAnjabOrKeywords(
                                    $wd3Anjab,
                                    ['Wakil Dekan III', 'Wakil Dekan Bidang Kemahasiswaan', 'Alumni dan Kerjasama'],
                                    ['Akademik', 'Akedemik', 'Keuangan'],
                                    'Wakil Dekan III'
                                );
                                $wd3Pejabat = $wd3Formasi->pejabatUtama;
                                $wd3List = $wd3Formasi->pegawaiList;
                                $wd3Bezetting = max($wd3Formasi->bezetting, $wd3Anjab->bezetting);
                                $wd3Kebutuhan = max(1, $wd3Anjab->kebutuhan);
                                $wd3Selisih = $wd3Bezetting - $wd3Kebutuhan;
                                $wd3Status = $wd3Selisih < 0 ? ('🔴 Kurang ' . abs($wd3Selisih)) : ($wd3Selisih > 0 ? ('🟡 Lebih +' . $wd3Selisih) : '🟢 Ideal');
                            @endphp
                            <div class="flex flex-col items-center">
                                <div class="w-0.5 h-4" style="background-color: #1e3a8a !important;"></div>

                                {{-- Kartu WD III --}}
                                <div class="w-full p-4 rounded-xl shadow-lg hover:scale-[1.02] transition cursor-pointer"
                                     style="background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%) !important; color: #ffffff !important; border: 2px solid #60a5fa !important; box-shadow: 0 4px 10px rgba(30, 58, 138, 0.3) !important;"
                                     @click="openDetail(
                                         'WAKIL DEKAN BIDANG KEMAHASISWAAN, ALUMNI & KERJASAMA (WD III)',
                                         'Unsur Pimpinan Bidang Penalaran, Minat Bakat, Tracer Study & Kemitraan (Grade 13)',
                                         {{ $wd3Bezetting }},
                                         {{ $wd3Kebutuhan }},
                                         '{{ $wd3Status }}',
                                         {{ $wd3List }},
                                         '{{ addslashes($wd3Anjab->ikhtisar) }}',
                                         '{{ $wd3Anjab->anjab_url }}',
                                         '{{ $wd3Anjab->abk_url }}'
                                     )">
                                    <div class="flex justify-between items-center text-[10px]">
                                        <span style="background-color: rgba(255,255,255,0.2) !important; color: #ffffff !important; font-weight: 800; padding: 2px 8px; border-radius: 4px;">UNSUR PIMPINAN</span>
                                        <span style="background-color: #fbbf24 !important; color: #1e3a8a !important; font-weight: 900; padding: 2px 8px; border-radius: 4px; font-family: monospace;">Grade 13</span>
                                    </div>
                                    <div class="font-black text-xs uppercase mt-2 text-center" style="color: #ffffff !important; letter-spacing: 0.3px; font-size: 12px; line-height: 1.3;">
                                        WAKIL DEKAN BIDANG KEMAHASISWAAN, ALUMNI DAN KERJASAMA
                                    </div>
                                    @if($wd3Pejabat)
                                        <div class="text-[10.5px] text-sky-200 font-bold text-center truncate mt-1" title="{{ $wd3Pejabat['nama_lengkap'] }}">
                                            👤 {{ $wd3Pejabat['nama_lengkap'] }}
                                        </div>
                                    @else
                                        <div class="text-[9.5px] text-sky-200/80 italic text-center mt-0.5">
                                            (Menunggu SK Penetapan)
                                        </div>
                                    @endif
                                    <div class="mt-3 pt-2 flex justify-between items-center text-[11px]" style="border-top: 1px solid rgba(255,255,255,0.3) !important; color: #e0e7ff !important;">
                                        <span>Bezetting: <strong style="color: #ffffff !important;">{{ $wd3Bezetting }}</strong> / Butuh: <strong style="color: #ffffff !important;">{{ $wd3Kebutuhan }}</strong></span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background-color: {{ $wd3Bezetting < 1 ? '#f59e0b' : '#10b981' }} !important; color: {{ $wd3Bezetting < 1 ? '#78350f' : '#ffffff' }} !important;">
                                            {{ $wd3Bezetting >= 1 ? 'Terisi' : 'Butuh SK' }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Garis Turun ke BEM, DPM, ALUMNI --}}
                                <div class="w-0.5 h-4" style="background-color: #7c3aed !important;"></div>
                                <div class="w-5/6 h-0.5" style="background-color: #7c3aed !important;"></div>

                                {{-- 3 Kotak Organisasi Mahasiswa & Alumni: BEM, DPM, ALUMNI --}}
                                <div class="w-full grid grid-cols-3 gap-2 mt-2">
                                    {{-- BEM --}}
                                    <div class="p-2.5 rounded-xl shadow-sm text-center cursor-pointer hover:scale-105 transition"
                                         style="background-color: #ffffff !important; border: 1.5px solid #8b5cf6 !important;"
                                         @click="openDetail(
                                             'BADAN EKSEKUTIF MAHASISWA (BEM)',
                                             'Lembaga Eksekutif Kemahasiswaan Fakultas Keperawatan',
                                             1, 1, 'Ideal', [],
                                             'Melaksanakan program kerja penalaran, advokasi, pengabdian mahasiswa kepada masyarakat, dan minat bakat sivitas mahasiswa.'
                                         )">
                                        <div style="background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 11px; padding: 4px 6px; border-radius: 6px; text-transform: uppercase;">
                                             BEM
                                        </div>
                                        <div class="text-[9.5px] font-bold mt-1.5" style="color: #5b21b6 !important;">
                                             BADAN EKSEKUTIF MAHASISWA
                                        </div>
                                    </div>

                                    {{-- DPM --}}
                                    <div class="p-2.5 rounded-xl shadow-sm text-center cursor-pointer hover:scale-105 transition"
                                         style="background-color: #ffffff !important; border: 1.5px solid #8b5cf6 !important;"
                                         @click="openDetail(
                                             'DEWAN PERWAKILAN MAHASISWA (DPM)',
                                             'Lembaga Legislatif dan Pengawasan Kemahasiswaan',
                                             1, 1, 'Ideal', [],
                                             'Melaksanakan fungsi legislasi kemahasiswaan, pengawasan program BEM, dan penyaluran aspirasi mahasiswa fakultas.'
                                         )">
                                        <div style="background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 11px; padding: 4px 6px; border-radius: 6px; text-transform: uppercase;">
                                             DPM
                                        </div>
                                        <div class="text-[9.5px] font-bold mt-1.5" style="color: #5b21b6 !important;">
                                             DEWAN PERWAKILAN MAHASISWA
                                        </div>
                                    </div>

                                    {{-- ALUMNI --}}
                                    <div class="p-2.5 rounded-xl shadow-sm text-center cursor-pointer hover:scale-105 transition"
                                         style="background-color: #ffffff !important; border: 1.5px solid #8b5cf6 !important;"
                                         @click="openDetail(
                                             'IKATAN ALUMNI FAKULTAS KEPERAWATAN',
                                             'Organisasi Alumni & Jejaring Kemitraan Profesi',
                                             1, 1, 'Ideal', [],
                                             'Mewadahi jejaring alumni perawat, tracer study lulusan, pendayagunaan karir ners di RS nasional dan internasional.'
                                         )">
                                        <div style="background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 11px; padding: 4px 6px; border-radius: 6px; text-transform: uppercase;">
                                             ALUMNI
                                        </div>
                                        <div class="text-[9.5px] font-bold mt-1.5" style="color: #5b21b6 !important;">
                                             IKATAN ALUMNI FKp
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    {{-- Garis Penghubung Vertikal Besar Menuju Tiga Pilar Fungsional Bawah --}}
                    <div class="w-full relative my-3">
                        <div class="w-full h-0.5" style="background-color: #0284c7 !important;"></div>
                        <div class="absolute left-1/2 -top-1.5 w-3.5 h-3.5 rounded-full -translate-x-1/2" style="background-color: #0284c7 !important;"></div>
                    </div>

                    {{-- ========================================================================= --}}
                    {{-- LEVEL 3: TIGA PILAR UTAMA FUNGSIONAL & PENUNJANG (3 KOLOM BERDAMPINGAN)   --}}
                    {{-- ========================================================================= --}}
                    @php
                        $dosenAnjab = $getAnjab('Dosen', 'ANJAB-DSN-001');
                        $kepalaLabAnjab = $getAnjab('Kepala UPT Laboratorium Keperawatan', 'ANJAB-KPL-001');
                        $plpMudaAnjab = $getAnjab('Pranata Laboratorium Pendidikan Ahli Muda', 'ANJAB-PLP-001');
                        $plpTerampilAnjab = $getAnjab('Pranata Laboratorium Pendidikan Terampil', 'ANJAB-PLP-002');

                        $labStaffRaw = \App\Models\Pegawai::with('jabatan')
                            ->where('status_pegawai', 'Aktif')
                            ->whereHas('jabatan', fn($q) =>
                                $q->where('nama_jabatan', 'like', '%Kepala UPT Laboratorium%')
                                  ->orWhere('nama_jabatan', 'like', '%Kepala Laboratorium%')
                                  ->orWhere('nama_jabatan', 'like', '%Pranata Laboratorium%')
                                  ->orWhere('nama_jabatan', 'like', '%Laboran%')
                                  ->orWhere('nama_jabatan', 'like', '%PLP%')
                            )
                            ->orderBy('nama')
                            ->get(['id', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'foto', 'jabatan_id'])
                            ->sortBy(fn($p) => (str_contains(strtolower((string) ($p->jabatan?->nama_jabatan ?? '')), 'kepala') ? '0_' : '1_') . strtolower((string) $p->nama))
                            ->values();
                        $labStaffList = $formatPegawaiWithSk(
                            $labStaffRaw,
                            'PLP / Laboratorium',
                            fn($p) => $p->jabatan?->nama_jabatan ?: 'PLP / Laboratorium'
                        );
                        $labTotalBezetting = $labStaffList->count();
                        $labTotalKebutuhan = ($kepalaLabAnjab->kebutuhan ?? 0) + ($plpMudaAnjab->kebutuhan ?? 0) + ($plpTerampilAnjab->kebutuhan ?? 0);
                        $labSelisih = $labTotalBezetting - $labTotalKebutuhan;
                        $labStatus = $labSelisih < 0 ? ('🔴 Kurang ' . abs($labSelisih)) : ($labSelisih > 0 ? ('🟡 Lebih +' . $labSelisih) : '🟢 Ideal');

                        $unitFungKodeMap = [
                            '2. KOMITE ETIK'                                => 'ANJAB-ETK-001',
                            '3. COMPUTER BASED TEST (CBT)'                  => 'ANJAB-CBT-001',
                            '4. KERJASAMA'                                  => 'ANJAB-KSM-001',
                            '5. PENELITIAN DAN PENGABMAS'                   => 'ANJAB-P3M-001',
                            '6. NURSING EDUCATION DEVELOPMENT UNIT (NEDU)'  => 'ANJAB-NDU-001',
                            '7. BIMBINGAN KONSELING'                        => 'ANJAB-BKS-001',
                        ];
                        $unitFung = [
                            '1. ETIK RISET',
                            '2. KOMITE ETIK',
                            '3. COMPUTER BASED TEST (CBT)',
                            '4. KERJASAMA',
                            '5. PENELITIAN DAN PENGABMAS',
                            '6. NURSING EDUCATION DEVELOPMENT UNIT (NEDU)',
                            '7. BIMBINGAN KONSELING',
                            '8. HUMAS',
                            '9. PPID',
                        ];

                        $ufItemsResolved = [];
                        $ufAllPegawaiList = collect();
                        $ufHeaderKebutuhan = 0;
                        foreach ($unitFung as $ufName) {
                            $ufKel = $getKelompok($ufName, 'unit_fungsional');
                            $ufKode = $unitFungKodeMap[$ufName] ?? null;
                            $ufAnjab = $ufKode ? $getAnjab('', $ufKode) : null;
                            $mergedList = $ufKel->pegawaiList;
                            if ($ufAnjab && $ufAnjab->id) {
                                $ufJabFormasi = $getPejabatByAnjabOrKeywords($ufAnjab, [], [], 'Penanggung Jawab');
                                $mergedList = $mergedList->concat($ufJabFormasi->pegawaiList)->unique('id')->values();
                                $ufHeaderKebutuhan += max(1, (int) $ufAnjab->kebutuhan);
                            }
                            $ufBez = $mergedList->count();
                            $ufKeb = $ufAnjab ? max(1, (int) $ufAnjab->kebutuhan) : max(1, (int) $ufKel->kebutuhan);
                            $ufSel = $ufBez - $ufKeb;
                            $ufStat = $ufSel < 0 ? ('🔴 Kurang ' . abs($ufSel)) : ($ufSel > 0 ? ('🟡 Lebih +' . $ufSel) : '🟢 Ideal');
                            $ufAllPegawaiList = $ufAllPegawaiList->concat($mergedList);
                            $ufItemsResolved[$ufName] = (object) [
                                'bezetting'   => $ufBez,
                                'kebutuhan'   => $ufKeb,
                                'status'      => $ufStat,
                                'pegawaiList' => $mergedList,
                                'ikhtisar'    => 'Melaksanakan fungsi penunjang akademik, kepatuhan etik, pengujian CBT, kemitraan institusi, bimbingan konseling dan layanan keterbukaan informasi publik. ' . ($ufAnjab?->ikhtisar ?? ''),
                                'anjab_url'   => $ufAnjab?->anjab_url ?? '#',
                                'abk_url'     => $ufAnjab?->abk_url ?? route('abk.index'),
                            ];
                        }
                        $ufAllPegawaiList = $ufAllPegawaiList->unique('id')->values();
                        $ufHeaderBezetting = $ufAllPegawaiList->count();
                        $ufHeaderKebutuhan = max(count($unitFungKodeMap), $ufHeaderKebutuhan);
                        $ufHeaderSelisih = $ufHeaderBezetting - $ufHeaderKebutuhan;
                        $ufHeaderStatus = $ufHeaderSelisih < 0 ? ('🔴 Kurang ' . abs($ufHeaderSelisih)) : ($ufHeaderSelisih > 0 ? ('🟡 Lebih +' . $ufHeaderSelisih) : '🟢 Ideal');
                    @endphp
                    <div class="w-full grid grid-cols-3 gap-6 items-start">

                        {{-- --------------------------------------------------------------------- --}}
                        {{-- PILAR 1 (KIRI): KELOMPOK JABATAN FUNGSIONAL DOSEN (KJFD - 9 BIDANG)   --}}
                        {{-- --------------------------------------------------------------------- --}}
                        <div class="p-4 rounded-xl shadow-sm" style="background-color: #ffffff !important; border: 2.5px solid #059669 !important;">
                            <div style="background: linear-gradient(135deg, #059669 0%, #047857 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 11.5px; letter-spacing: 0.5px; padding: 8px 10px; border-radius: 8px; text-align: center; text-transform: uppercase; box-shadow: 0 2px 4px rgba(5, 150, 105, 0.3); margin-bottom: 6px;">
                                KELOMPOK JABATAN FUNGSIONAL DOSEN (KJFD)
                            </div>
                            <div class="text-[9.5px] p-1.5 mb-2 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 flex justify-between items-center font-bold">
                                <span>Bezetting: <strong>{{ $dosenAnjab->bezetting }}</strong> / Butuh: <strong>{{ $dosenAnjab->kebutuhan }}</strong></span>
                                <span class="px-1.5 py-0.2 rounded {{ $dosenAnjab->selisih < 0 ? 'bg-rose-500 text-white' : 'bg-emerald-500 text-white' }}">{{ $dosenAnjab->status }}</span>
                            </div>
                            <div class="space-y-1.5 text-xs">
                                @php
                                    $kjfds = [
                                        '1. MEDIKAL BEDAH',
                                        '2. GAWAT DARURAT',
                                        '3. MATERNITAS',
                                        '4. ANAK',
                                        '5. KELUARGA KOMUNITAS',
                                        '6. GERONTIK',
                                        '7. JIWA',
                                        '8. KLINIK',
                                        '9. KOMUNITAS',
                                    ];
                                @endphp
                                @foreach($kjfds as $idx => $k)
                                    @php
                                        $kInfo = $getKelompok($k, 'kjfd');
                                    @endphp
                                    <div class="p-2 rounded flex items-center justify-between cursor-pointer hover:opacity-90 transition"
                                         style="background-color: #f0fdf4 !important; border: 1px solid #86efac !important; font-weight: 800;"
                                         @click="openDetail(
                                             'KJFD Keperawatan: {{ $k }}',
                                             'Kelompok Jabatan Fungsional Dosen (Grade 9-14)',
                                             {{ $kInfo->bezetting }},
                                             {{ $kInfo->kebutuhan }},
                                             '{{ $kInfo->status }}',
                                             {{ $kInfo->pegawaiList }},
                                             'Melaksanakan tridharma perguruan tinggi pada rumpun keahlian {{ $k }}, pembimbingan tugas akhir, praktikum klinik dan riset keperawatan. {{ addslashes($dosenAnjab->ikhtisar) }}',
                                             '{{ $dosenAnjab->anjab_url }}',
                                             '{{ $dosenAnjab->abk_url }}'
                                         )">
                                        <div class="flex flex-col text-left">
                                            <span style="color: #064e3b !important; font-size: 11px;">{{ $k }}</span>
                                            <span class="text-[9.5px] font-semibold text-emerald-700">
                                                Terisi: <strong>{{ $kInfo->bezetting }}</strong> dosen
                                            </span>
                                        </div>
                                        <span class="text-[9.5px] px-1.5 py-0.5 rounded font-bold {{ $kInfo->bezetting > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-500' }}">
                                            {{ $kInfo->bezetting > 0 ? $kInfo->bezetting . ' Dosen ➔' : 'Detail ➔' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- --------------------------------------------------------------------- --}}
                        {{-- PILAR 2 (TENGAH): UNIT-UNIT FUNGSIONAL (9 UNIT)                       --}}
                        {{-- --------------------------------------------------------------------- --}}
                        <div class="p-4 rounded-xl shadow-sm" style="background-color: #ffffff !important; border: 2.5px solid #0284c7 !important;">
                            <div class="cursor-pointer hover:opacity-95 transition"
                                 style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 11.5px; letter-spacing: 0.5px; padding: 8px 10px; border-radius: 8px; text-align: center; text-transform: uppercase; box-shadow: 0 2px 4px rgba(2, 132, 199, 0.3); margin-bottom: 6px;"
                                 @click="openDetail(
                                     'UNIT-UNIT FUNGSIONAL FAKULTAS KEPERAWATAN',
                                     'Koordinator 9 Unit Fungsional Khusus Fakultas',
                                     {{ $ufHeaderBezetting }},
                                     {{ $ufHeaderKebutuhan }},
                                     '{{ $ufHeaderStatus }}',
                                     {{ $ufAllPegawaiList }},
                                     'Unit penunjang akademik, etik penelitian, CBT, kerjasama, P3M, NEDU, bimbingan konseling, humas, dan PPID fakultas.',
                                     '{{ route('anjab.index') }}',
                                     '{{ route('abk.index') }}'
                                 )">
                                UNIT-UNIT FUNGSIONAL
                            </div>
                            <div class="text-[9.5px] p-1.5 mb-2 rounded bg-sky-50 border border-sky-200 text-sky-800 flex justify-between items-center font-bold">
                                <span>Bezetting: <strong>{{ $ufHeaderBezetting }}</strong> / Butuh: <strong>{{ $ufHeaderKebutuhan }}</strong></span>
                                <span class="px-1.5 py-0.2 rounded {{ $ufHeaderSelisih < 0 ? 'bg-rose-500 text-white' : 'bg-emerald-500 text-white' }}">{{ $ufHeaderStatus }}</span>
                            </div>
                            <div class="space-y-1.5 text-xs">
                                @foreach($unitFung as $uf)
                                    @php
                                        $ufInfo = $ufItemsResolved[$uf];
                                    @endphp
                                    <div class="p-2 rounded flex items-center justify-between cursor-pointer hover:opacity-90 transition"
                                         style="background-color: #f0f9ff !important; border: 1px solid #bae6fd !important; font-weight: 800;"
                                         @click="openDetail(
                                             '{{ $uf }}',
                                             'Unit Fungsional Khusus Fakultas',
                                             {{ $ufInfo->bezetting }},
                                             {{ $ufInfo->kebutuhan }},
                                             '{{ $ufInfo->status }}',
                                             {{ $ufInfo->pegawaiList }},
                                             '{{ addslashes($ufInfo->ikhtisar) }}',
                                             '{{ $ufInfo->anjab_url }}',
                                             '{{ $ufInfo->abk_url }}'
                                         )">
                                        <div class="flex flex-col text-left">
                                            <span style="color: #0c4a6e !important; font-size: 11px;">{{ $uf }}</span>
                                            <span class="text-[9.5px] font-semibold text-sky-700">
                                                Terisi: <strong>{{ $ufInfo->bezetting }}</strong> personil
                                            </span>
                                        </div>
                                        <span class="text-[9.5px] px-1.5 py-0.5 rounded font-bold {{ $ufInfo->bezetting > 0 ? 'bg-sky-100 text-sky-800' : 'bg-gray-100 text-gray-500' }}">
                                            {{ $ufInfo->bezetting > 0 ? $ufInfo->bezetting . ' Orang ➔' : 'Detail ➔' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- --------------------------------------------------------------------- --}}
                        {{-- PILAR 3 (KANAN): LABORATORIUM / RUANG KEPERAWATAN (9 RUANG)           --}}
                        {{-- --------------------------------------------------------------------- --}}
                        <div class="p-4 rounded-xl shadow-sm" style="background-color: #ffffff !important; border: 2.5px solid #4f46e5 !important;">
                            <div style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%) !important; color: #ffffff !important; font-weight: 900; font-size: 11.5px; letter-spacing: 0.5px; padding: 8px 10px; border-radius: 8px; text-align: center; text-transform: uppercase; box-shadow: 0 2px 4px rgba(79, 70, 229, 0.3); margin-bottom: 8px;">
                                LABORATORIUM / RUANG KEPERAWATAN
                            </div>

                            {{-- Badge Pranata Lab (PLP) --}}
                            <div class="p-2 rounded text-center mb-2.5 cursor-pointer hover:opacity-90 transition"
                                 style="background-color: #eef2ff !important; border: 1.5px solid #c7d2fe !important;"
                                 @click="openDetail(
                                     'Kepala Lab & Pranata Laboratorium Pendidikan (PLP)',
                                     'Kepala UPT Laboratorium & Fungsional PLP Ahli Muda / Terampil (Grade 6-10)',
                                     {{ $labTotalBezetting }},
                                     {{ $labTotalKebutuhan }},
                                     '{{ $labStatus }}',
                                     {{ $labStaffList }},
                                     '{{ addslashes($plpMudaAnjab->ikhtisar) }}',
                                     '{{ $plpMudaAnjab->anjab_url }}',
                                     '{{ $plpMudaAnjab->abk_url }}'
                                 )">
                                <div class="font-black text-[11px]" style="color: #312e81 !important;">Kepala Lab &amp; Pranata Lab (PLP)</div>
                                <span class="font-extrabold text-[9.5px] block mt-0.5" style="color: {{ $labSelisih < 0 ? '#dc2626' : '#059669' }} !important;">
                                    Bezetting: {{ $labTotalBezetting }} / Kebutuhan: {{ $labTotalKebutuhan }} ({{ $labStatus }})
                                </span>
                            </div>

                            <div class="space-y-1.5 text-xs">
                                @php
                                    $labs = [
                                        '1. BIOMEDIK',
                                        '2. MEDIKAL BEDAH',
                                        '3. GAWAT DARURAT',
                                        '4. JIWA',
                                        '5. KELUARGA KOMUNITAS',
                                        '6. GERONTIK',
                                        '7. MATERNITAS',
                                        '8. ANAK',
                                        '9. TUMBUH KEMBANG ANAK',
                                    ];
                                @endphp
                                @foreach($labs as $lb)
                                    @php
                                        $lbInfo = $getKelompok($lb, 'laboratorium');
                                    @endphp
                                    <div class="p-2 rounded flex items-center justify-between cursor-pointer hover:opacity-90 transition"
                                         style="background-color: #f8fafc !important; border: 1px solid #e2e8f0 !important; font-weight: 800;"
                                         @click="openDetail(
                                             '{{ $lb }}',
                                             'Ruang Praktikum Laboratorium Keperawatan',
                                             {{ $lbInfo->bezetting }},
                                             {{ $lbInfo->kebutuhan }},
                                             '{{ $lbInfo->status }}',
                                             {{ $lbInfo->pegawaiList }},
                                             'Fasilitas praktikum simulasi medis, manikin keperawatan, dan ujian Objective Structured Clinical Examination (OSCE). {{ addslashes($kepalaLabAnjab->ikhtisar) }}',
                                             '{{ $kepalaLabAnjab->anjab_url }}',
                                             '{{ $kepalaLabAnjab->abk_url }}'
                                         )">
                                        <div class="flex flex-col text-left">
                                            <span style="color: #1e1b4b !important; font-size: 11px;">{{ $lb }}</span>
                                            <span class="text-[9.5px] font-semibold text-indigo-700">
                                                Terisi: <strong>{{ $lbInfo->bezetting }}</strong> personil
                                            </span>
                                        </div>
                                        <span class="text-[9.5px] px-1.5 py-0.5 rounded font-bold {{ $lbInfo->bezetting > 0 ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-500' }}">
                                            {{ $lbInfo->bezetting > 0 ? $lbInfo->bezetting . ' Orang ➔' : 'Detail ➔' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                    </div>

                </div>

            </div>

        </div>

        {{-- MODAL / DRAWER DETAIL JABATAN & PEGAWAI RIIL --}}
        <div x-show="showModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4"
             style="display: none;">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-200 relative" @click.away="showModal = false">
                <button @click="showModal = false" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 text-xl font-bold">
                    ✕
                </button>

                <div class="pr-6">
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-black uppercase rounded bg-blue-100 text-blue-800 leading-snug" x-text="activeNode ? activeNode.subtitle : ''"></span>
                    <h3 class="text-lg font-black text-gray-900 mt-1" x-text="activeNode ? activeNode.title : ''"></h3>
                </div>

                <div class="mt-4 p-3 bg-gray-50 rounded-xl border border-gray-200 flex items-center justify-between text-xs">
                    <div>
                        <span class="text-gray-500 block">Kondisi Riil (Bezetting):</span>
                        <span class="text-base font-black text-gray-900" x-text="activeNode ? activeNode.bezetting + ' Orang' : ''"></span>
                    </div>
                    <div>
                        <span class="text-gray-500 block">Kebutuhan (ABK):</span>
                        <span class="text-base font-black text-blue-700" x-text="activeNode ? activeNode.kebutuhan + ' Orang' : ''"></span>
                    </div>
                    <div>
                        <span class="text-gray-500 block">Status Formasi:</span>
                        <span class="font-bold px-2 py-0.5 rounded text-[11px] bg-blue-50 text-blue-800" x-text="activeNode ? activeNode.status : ''"></span>
                    </div>
                </div>

                <div class="mt-4">
                    <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Ikhtisar & Fungsi Jabatan:</h4>
                    <p class="text-xs text-gray-600 leading-relaxed bg-blue-50/50 p-3 rounded-lg border border-blue-100" x-text="activeNode ? activeNode.ikhtisar : ''"></p>
                </div>

                <div class="mt-4">
                    <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Pejabat / Pegawai yang Menduduki:</h4>
                    <template x-if="activeNode && activeNode.pegawaiList && activeNode.pegawaiList.length > 0">
                        <div class="space-y-2.5 max-h-60 overflow-y-auto pr-1">
                            <template x-for="p in activeNode.pegawaiList" :key="p.nip">
                                <div class="p-2.5 rounded-xl bg-gray-50 border border-gray-200 text-xs shadow-2xs">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs shrink-0 overflow-hidden shadow-xs">
                                            <template x-if="p.foto">
                                                <img :src="'/storage/' + p.foto" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!p.foto">
                                                <span x-text="(p.nama || p.nama_lengkap || '').substring(0, 1)"></span>
                                            </template>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                                                <span class="font-bold text-gray-900 leading-snug" x-text="(p.gelar_depan ? p.gelar_depan + ' ' : '') + (p.nama || p.nama_lengkap || '') + (p.gelar_belakang ? ', ' + p.gelar_belakang : '')"></span>
                                                <template x-if="p.peran">
                                                    <span class="px-2 py-0.5 text-[9.5px] font-bold rounded shrink-0"
                                                          :class="['Koordinator', 'Ketua', 'Pejabat', 'Dekan'].includes(p.peran) || /^(Ka\.?\s+Pokja|Ketua|Kepala|Wakil Dekan|Sekretaris|Koordinator)/i.test(p.peran || '') ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200'"
                                                          x-text="p.peran"></span>
                                                </template>
                                            </div>
                                            <div class="text-[11px] text-gray-500 font-mono" x-text="'NIP: ' + p.nip"></div>
                                        </div>
                                    </div>

                                    {{-- Dokumen SK Penetapan Pejabat --}}
                                    <div class="mt-2 pt-2 border-t border-gray-200/80 flex flex-wrap items-center justify-between gap-1.5 text-[10.5px]">
                                        <div class="flex items-center gap-1.5 text-slate-700 min-w-0">
                                            <span class="text-xs">📜</span>
                                            <span class="font-semibold text-slate-500 shrink-0">SK:</span>
                                            <span class="font-mono font-bold text-indigo-900 truncate" x-text="p.nomor_sk ? p.nomor_sk : (p.keterangan ? p.keterangan : 'SK Definitif Pejabat')"></span>
                                        </div>
                                        <template x-if="p.tmt_jabatan">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[9.5px] shrink-0" x-text="'TMT: ' + p.tmt_jabatan"></span>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                    <template x-if="!activeNode || !activeNode.pegawaiList || activeNode.pegawaiList.length === 0">
                        <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-amber-900 text-xs">
                            <div class="flex items-center gap-2 font-bold text-amber-950">
                                <span class="text-base">⏳</span> Status: Menunggu SK Penetapan
                            </div>
                            <p class="text-[11px] text-amber-800 mt-1 leading-relaxed">
                                Formasi jabatan ini saat ini belum terisi pejabat definitif aktif di pangkalan data SIMPEG. Menunggu penerbitan/verifikasi SK Penetapan Pejabat dari Rektor / Dekan.
                            </p>
                        </div>
                    </template>
                </div>

                <div class="mt-6 pt-4 border-t border-gray-200 flex flex-wrap items-center justify-end gap-2">
                    <button @click="showModal = false" class="px-3.5 py-2 text-xs font-semibold text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                        Tutup
                    </button>
                    @if(Auth::user()->canAccessExecutiveKepegawaianMenus())
                        <template x-if="activeNode && activeNode.anjabUrl && activeNode.anjabUrl !== '#'">
                            <a :href="activeNode.anjabUrl" class="px-3.5 py-2 text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition">
                                📑 Dokumen Anjab
                            </a>
                        </template>
                        <template x-if="activeNode && activeNode.abkUrl && activeNode.abkUrl !== '#'">
                            <a :href="activeNode.abkUrl" class="px-3.5 py-2 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                                🧮 Rincian / Formasi ABK ➔
                            </a>
                        </template>
                        <template x-if="!activeNode || !activeNode.abkUrl || activeNode.abkUrl === '#'">
                            <a :href="'{{ route('abk.index') }}'" class="px-3.5 py-2 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                                Buka Rekap ABK ➔
                            </a>
                        </template>
                    @endif
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
