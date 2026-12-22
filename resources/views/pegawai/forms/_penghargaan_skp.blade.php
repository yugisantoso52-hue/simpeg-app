@php
    $skpWindow = \App\Support\SkpPeriodResolver::resolveWindow($pegawai ?? null);
    $tahunIni = $skpWindow['current_year'];
    $tahunPeriode1 = $skpWindow['periode_1_year'];
    $tahunPeriode2 = $skpWindow['periode_2_year'];
    $skp1 = $skpWindow['skp_periode_1'];
    $skp2 = $skpWindow['skp_periode_2'];
    $skpBerjalan = $skpWindow['skp_running_year'];
    $showRunningYearSlot = $skpWindow['show_running_year_slot'];

    $penilaiOptions = \App\Support\SkpPeriodResolver::pejabatPenilaiOptions(isset($pegawai) ? (int) $pegawai->id : null);
    $penilaiPimpinan = $penilaiOptions->where('is_pimpinan', true)->values();
    $penilaiLainnya = $penilaiOptions->where('is_pimpinan', false)->values();
    $defaultPenilaiNama = \App\Support\SkpPeriodResolver::resolveDefaultPejabatPenilai($pegawai ?? null);

    $skpSlots = [
        [
            'index'          => 0,
            'badge'          => '1',
            'title_prefix'   => 'Penilaian Kinerja / SKP Periode I',
            'period_tag'     => $skpWindow['periode_1_label'],
            'default_year'   => $tahunPeriode1,
            'record'         => $skp1,
            'is_running'     => false,
            'card_classes'   => 'bg-slate-50/70 border-slate-200',
            'badge_classes'  => 'bg-blue-600 text-white',
        ],
        [
            'index'          => 1,
            'badge'          => '2',
            'title_prefix'   => 'Penilaian Kinerja / SKP Periode II',
            'period_tag'     => $skpWindow['periode_2_label'],
            'default_year'   => $tahunPeriode2,
            'record'         => $skp2,
            'is_running'     => false,
            'card_classes'   => 'bg-slate-50/70 border-slate-200',
            'badge_classes'  => 'bg-indigo-600 text-white',
        ],
    ];

    if ($showRunningYearSlot) {
        $skpSlots[] = [
            'index'          => 2,
            'badge'          => '★',
            'title_prefix'   => 'SKP Tahun Berjalan (Rencana Awal / Evaluasi Akhir Tahun)',
            'period_tag'     => 'Tahun Berjalan',
            'default_year'   => $tahunIni,
            'record'         => $skpBerjalan,
            'is_running'     => true,
            'card_classes'   => 'bg-emerald-50/40 border-emerald-200',
            'badge_classes'  => 'bg-emerald-600 text-white',
        ];
    }

    $initOpenRunningSkp = (bool) (
        $skpBerjalan
        || old('riwayat_skp.2.predikat_kinerja')
        || old('riwayat_skp.2.pejabat_penilai')
    );

    $piagamTerakhir = isset($pegawai) 
        ? $pegawai->riwayatPenghargaan->where('jenis_penghargaan', 'Satyalancana')->first() 
        : null;

    $penghargaanLainnya = isset($pegawai)
        ? $pegawai->riwayatPenghargaan->filter(fn($p) => !$piagamTerakhir || $p->id !== $piagamTerakhir->id)->values()
        : collect();
@endphp

<x-enterprise.forms.section
    id="section-penghargaan-skp"
    title="Pengarsipan SKP (2 Tahun) & Riwayat Penghargaan / Satyalancana"
    description="Basis data penilaian SKP, Piagam Satyalancana (PNS), dan penghargaan/tanda jasa lainnya">

    <div x-show="isAsn" x-cloak x-data="{ showRunningSkp: @js($initOpenRunningSkp) }">
        <fieldset x-bind:disabled="!isAsn" class="border-0 p-0 m-0 min-w-0">
    <div class="mb-4 text-xs text-blue-800 bg-blue-50/80 p-3.5 rounded-xl border border-blue-200 leading-relaxed">
        <span class="font-bold block mb-1">📌 Regulasi SKP 2 Tahun (PermenPAN-RB No. 6/2022) &amp; Layanan Kepegawaian (KP/KGB/Satyalancana):</span>
        <ul class="list-disc list-inside space-y-0.5 text-blue-900">
            <li><strong>Perhitungan Otomatis 2 Tahun Evaluasi:</strong> Sistem otomatis menampilkan 2 tahun evaluasi final terakhir (<strong>{{ $tahunPeriode1 }} &amp; {{ $tahunPeriode2 }}</strong>). @if($showRunningYearSlot) Begitu Evaluasi SKP <strong>{{ $tahunIni }}</strong> diisi atau memasuki <strong>1 Januari {{ $tahunIni + 1 }}</strong>, jendela otomatis bergeser menjadi <strong>{{ $tahunIni }} &amp; {{ $tahunIni - 1 }}</strong> tanpa menghapus arsip lama. @else Evaluasi SKP {{ $tahunIni }} telah tercatat sehingga jendela aktif menggunakan <strong>{{ $tahunPeriode1 }} &amp; {{ $tahunPeriode2 }}</strong>. @endif Tahun pada setiap kotak tetap dapat diubah manual bila perlu.</li>
            <li><strong>Syarat Predikat &amp; Satyalancana:</strong> Penilaian prestasi kerja sekurang-kurangnya bernilai <em>"Baik"</em> berturut-turut dalam 2 tahun terakhir. Untuk Satyalancana 20/30 Tahun, unggah scan Piagam sebelumnya; untuk usulan perdana (10 Tahun), biarkan opsi <em>"Tidak Ada / Usulan Perdana"</em>.</li>
        </ul>
    </div>

    @foreach($skpSlots as $slot)
        @php
            $idx = $slot['index'];
            $rec = $slot['record'];
            $initTahun = (int) old("riwayat_skp.{$idx}.tahun", $rec->tahun ?? $slot['default_year']);
            $initPredikat = (string) old("riwayat_skp.{$idx}.predikat_kinerja", $rec->predikat_kinerja ?? '');
            $storedPenilai = (string) old("riwayat_skp.{$idx}.pejabat_penilai", $rec->pejabat_penilai ?? '');
            $matchedPenilai = \App\Support\SkpPeriodResolver::matchPejabatPenilaiOption($storedPenilai, $penilaiOptions);
        @endphp

        @if($slot['is_running'])
            <div x-show="!showRunningSkp" class="mb-4 p-3.5 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/40 flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs text-emerald-900">
                    <strong>📅 SKP Tahun Berjalan ({{ $tahunIni }} — Opsional):</strong> Unggah <em>Rencana SKP {{ $tahunIni }}</em> di awal tahun atau lengkapi <em>Evaluasi SKP {{ $tahunIni }}</em> di akhir tahun.
                </div>
                <button type="button" @click="showRunningSkp = true"
                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition shadow-2xs">
                    + Input SKP Tahun Berjalan {{ $tahunIni }}
                </button>
            </div>
        @endif

        <div @if($slot['is_running']) x-show="showRunningSkp" @endif
             x-data="{
                 tahunVal: @js((string) $initTahun),
                 predikatVal: @js($initPredikat),
                 penilaiSelect: @js($matchedPenilai['selected']),
                 penilaiManual: @js($matchedPenilai['manual']),
                 defaultPenilai: @js($defaultPenilaiNama),
                 get effectivePenilai() {
                     return this.penilaiSelect === '__manual__' ? this.penilaiManual : this.penilaiSelect;
                 },
                 autoFillDefaultPenilai() {
                     if (!this.effectivePenilai && this.defaultPenilai) {
                         this.penilaiSelect = this.defaultPenilai;
                         this.penilaiManual = '';
                     }
                 },
                 applyProfilePenilai() {
                     if (this.defaultPenilai) {
                         this.penilaiSelect = this.defaultPenilai;
                         this.penilaiManual = '';
                     }
                 }
             }"
             class="p-4 rounded-xl border mb-4 space-y-3 {{ $slot['card_classes'] }}">
            <fieldset @if($slot['is_running']) x-bind:disabled="!showRunningSkp" @endif class="border-0 p-0 m-0 min-w-0 w-full space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-slate-800 text-xs uppercase tracking-wider flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold {{ $slot['badge_classes'] }}">{{ $slot['badge'] }}</span>
                        <span>{{ $slot['title_prefix'] }} (Tahun <span x-text="tahunVal || '{{ $slot['default_year'] }}'">{{ $initTahun }}</span>)</span>
                    </span>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white border border-slate-200 text-slate-600">
                            {{ $slot['period_tag'] }} &bull; Tahun <span x-text="tahunVal || '{{ $slot['default_year'] }}'">{{ $initTahun }}</span>
                        </span>
                        @if($slot['is_running'] && !$rec)
                            <button type="button" @click="showRunningSkp = false" class="text-[11px] text-slate-500 hover:underline">Sembunyikan</button>
                        @endif
                    </div>
                </div>

                <input type="hidden" name="riwayat_skp[{{ $idx }}][id]" value="{{ $rec->id ?? '' }}">
                <input type="hidden" name="riwayat_skp[{{ $idx }}][pejabat_penilai]" x-bind:value="effectivePenilai">

                <x-enterprise.forms.row cols="3">
                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Tahun SKP" hint="Otomatis sesuai periode; boleh ubah manual jika diperlukan">
                            <x-enterprise.input
                                type="number"
                                min="1990"
                                max="2099"
                                name="riwayat_skp[{{ $idx }}][tahun]"
                                x-model="tahunVal"
                                :value="$initTahun"
                                placeholder="{{ $slot['default_year'] }}"
                            />
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>

                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Predikat Kinerja SKP">
                            <x-enterprise.select name="riwayat_skp[{{ $idx }}][predikat_kinerja]"
                                x-model="predikatVal"
                                @change="if (predikatVal) autoFillDefaultPenilai()">
                                <option value="">{{ $slot['is_running'] ? '-- Belum Ada Predikat (Rencana / Berjalan) --' : '-- Pilih Predikat Kinerja --' }}</option>
                                @foreach(['Sangat Baik', 'Baik', 'Butuh Perbaikan', 'Kurang', 'Sangat Kurang'] as $predikat)
                                    <option value="{{ $predikat }}" @selected($initPredikat === $predikat)>
                                        {{ $predikat }}
                                    </option>
                                @endforeach
                            </x-enterprise.select>
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>

                    <x-enterprise.forms.field>
                        <div class="w-full">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <label class="block text-sm font-medium text-slate-700">Pejabat Penilai Kinerja</label>
                                @if($defaultPenilaiNama !== '')
                                    <button type="button"
                                            @click="applyProfilePenilai()"
                                            class="text-[11px] font-semibold text-blue-600 hover:text-blue-800 hover:underline">
                                        ✨ Sesuai Profil
                                    </button>
                                @endif
                            </div>
                            <select x-model="penilaiSelect"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                <option value="">-- Pilih Pejabat Penilai Kinerja --</option>
                                @if($penilaiPimpinan->isNotEmpty())
                                    <optgroup label="🏛️ Pimpinan / Pejabat Struktural FKp UNRI">
                                        @foreach($penilaiPimpinan as $opt)
                                            <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if($penilaiLainnya->isNotEmpty())
                                    <optgroup label="👤 Pegawai Aktif Lainnya">
                                        @foreach($penilaiLainnya as $opt)
                                            <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                <option value="__manual__">✍️ Pejabat Lainnya / Terdahulu (Ketik Manual)...</option>
                            </select>

                            <div x-show="penilaiSelect === '__manual__'" x-cloak class="mt-2">
                                <input type="text"
                                       x-model="penilaiManual"
                                       placeholder="Ketik Nama &amp; Gelar Pejabat Penilai terdahulu/eksternal..."
                                       class="w-full rounded-xl border border-amber-300 bg-amber-50/40 px-3.5 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            </div>
                        </div>
                    </x-enterprise.forms.field>
                </x-enterprise.forms.row>

                <x-enterprise.forms.row cols="2">
                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Upload 1. Rencana SKP (PDF/Gambar)">
                            <x-enterprise.file-upload name="riwayat_skp[{{ $idx }}][file_rencana_skp]" accept=".pdf,.jpg,.jpeg,.png" @change="autoFillDefaultPenilai()"/>
                            @if(isset($rec) && $rec->file_rencana_skp && $rec->file_rencana_skp !== '-')
                                <p class="text-xs text-blue-700 mt-1 flex items-center gap-1 font-semibold">
                                    <span>📄 Rencana SKP saat ini:</span>
                                    <a href="{{ route('document.preview', ['path' => $rec->file_rencana_skp]) }}" target="_blank" class="underline hover:text-blue-900">Lihat Rencana SKP {{ $rec->tahun }}</a>
                                </p>
                            @endif
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>

                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Upload 2. Evaluasi SKP (PDF/Gambar)">
                            <x-enterprise.file-upload name="riwayat_skp[{{ $idx }}][file_evaluasi_skp]" accept=".pdf,.jpg,.jpeg,.png" @change="autoFillDefaultPenilai()"/>
                            @if(isset($rec) && $rec->file_evaluasi_skp && $rec->file_evaluasi_skp !== '-')
                                <p class="text-xs text-emerald-700 mt-1 flex items-center gap-1 font-semibold">
                                    <span>📑 Evaluasi SKP saat ini:</span>
                                    <a href="{{ route('document.preview', ['path' => $rec->file_evaluasi_skp]) }}" target="_blank" class="underline hover:text-emerald-900">Lihat Evaluasi SKP {{ $rec->tahun }}</a>
                                </p>
                            @endif
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>
                </x-enterprise.forms.row>
            </fieldset>
        </div>
    @endforeach
        </fieldset>
    </div>

    {{-- ========================================================================= --}}
    {{-- 3. PIAGAM TANDA KEHORMATAN SATYALANCANA KARYA SATYA SEBELUMNYA (KHUSUS PNS)--}}
    {{-- ========================================================================= --}}
    <div x-show="isPns" x-cloak>
        <fieldset x-bind:disabled="!isPns" class="border-0 p-0 m-0 min-w-0">
    <div class="p-4 bg-amber-50/60 rounded-xl border border-amber-200 space-y-3 mb-4">
        <div class="flex items-center justify-between">
            <span class="font-bold text-amber-950 text-xs uppercase tracking-wider flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-[10px] font-bold">🎖️</span>
                Piagam Satyalancana Karya Satya Terdahulu (Jika Pernah Memperoleh)
            </span>
            <span class="text-[11px] text-amber-800 font-normal">*Syarat Wajib Usulan Satyalancana 20 & 30 Tahun</span>
        </div>

        <input type="hidden" name="piagam_satyalancana[id]" value="{{ $piagamTerakhir->id ?? '' }}">

        <x-enterprise.forms.row cols="3">
            <x-enterprise.forms.field>
                <x-enterprise.form-group label="Tanda Kehormatan Sebelumnya">
                    @php
                        $currentPenghargaan = old('piagam_satyalancana.nama_penghargaan', $piagamTerakhir->nama_penghargaan ?? ($pegawai->satyalancana_terakhir ?? ''));
                    @endphp
                    <x-enterprise.select name="piagam_satyalancana[nama_penghargaan]">
                        <option value="">-- Belum Ada / Usulan Perdana (10 Tahun) --</option>
                        <option value="Satyalancana Karya Satya 10 Tahun" @selected(str_contains($currentPenghargaan, '10') || $currentPenghargaan == 'Perunggu')>
                            Satyalancana Karya Satya 10 Tahun (Perunggu)
                        </option>
                        <option value="Satyalancana Karya Satya 20 Tahun" @selected(str_contains($currentPenghargaan, '20') || $currentPenghargaan == 'Perak')>
                            Satyalancana Karya Satya 20 Tahun (Perak)
                        </option>
                        <option value="Satyalancana Karya Satya 30 Tahun" @selected(str_contains($currentPenghargaan, '30') || $currentPenghargaan == 'Emas')>
                            Satyalancana Karya Satya 30 Tahun (Emas)
                        </option>
                    </x-enterprise.select>
                </x-enterprise.form-group>
            </x-enterprise.forms.field>

            <x-enterprise.forms.field>
                <x-enterprise.form-group label="Nomor SK / Keppres Piagam">
                    <x-enterprise.input 
                        name="piagam_satyalancana[nomor_sk]" 
                        :value="old('piagam_satyalancana.nomor_sk', $piagamTerakhir->nomor_sk ?? '')" 
                        placeholder="Contoh: Keppres No. 12/TK/2015..." 
                    />
                </x-enterprise.form-group>
            </x-enterprise.forms.field>

            <x-enterprise.forms.field>
                <x-enterprise.form-group label="Tanggal SK / Piagam">
                    <x-enterprise.date-picker 
                        name="piagam_satyalancana[tanggal_sk]" 
                        :value="old('piagam_satyalancana.tanggal_sk', (isset($piagamTerakhir->tanggal_terima) && $piagamTerakhir->tanggal_terima) ? \Carbon\Carbon::parse($piagamTerakhir->tanggal_terima)->format('Y-m-d') : '')" 
                    />
                </x-enterprise.form-group>
            </x-enterprise.forms.field>
        </x-enterprise.forms.row>

        <x-enterprise.forms.row cols="2">
            <x-enterprise.forms.field>
                <x-enterprise.form-group label="Instansi Pemberi">
                    <x-enterprise.input 
                        name="piagam_satyalancana[instansi_pemberi]" 
                        :value="old('piagam_satyalancana.instansi_pemberi', $piagamTerakhir->instansi_pemberi ?? 'Presiden Republik Indonesia')" 
                        placeholder="Presiden Republik Indonesia" 
                    />
                </x-enterprise.form-group>
            </x-enterprise.forms.field>

            <x-enterprise.forms.field>
                <x-enterprise.form-group label="Upload Scan Piagam Satyalancana (PDF/Gambar)">
                    <x-enterprise.file-upload name="piagam_satyalancana[file_sk]" accept=".pdf,.jpg,.jpeg,.png"/>
                    @if(isset($piagamTerakhir) && $piagamTerakhir->file_sk && $piagamTerakhir->file_sk !== '-')
                        <p class="text-xs text-amber-900 mt-1 flex items-center gap-1 font-semibold">
                            <span>📜 File piagam saat ini:</span>
                            <a href="{{ route('document.preview', ['path' => $piagamTerakhir->file_sk]) }}" target="_blank" class="underline hover:text-amber-950">Lihat Berkas Piagam</a>
                        </p>
                    @endif
                </x-enterprise.form-group>
            </x-enterprise.forms.field>
        </x-enterprise.forms.row>
    </div>
        </fieldset>
    </div>

    {{-- ========================================================================= --}}
    {{-- 4. RIWAYAT PENGHARGAAN & TANDA JASA LAINNYA                               --}}
    {{-- ========================================================================= --}}
    <div class="mt-4 pt-4 border-t border-gray-200 space-y-3">
        <input type="hidden" name="riwayat_penghargaan_submitted" value="1">
        <div class="flex justify-between items-center">
            <div>
                <h4 class="text-sm font-bold text-gray-800">Riwayat Penghargaan & Tanda Jasa Lainnya</h4>
                <p class="text-xs text-gray-500">Penghargaan prestasi akademik, inovasi, pengabdian, atau tanda jasa lainnya</p>
            </div>
            <button type="button" id="add-penghargaan-btn" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm transition">
                + Tambah Penghargaan
            </button>
        </div>

        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="min-w-full divide-y divide-gray-200 text-sm" id="penghargaan-table">
                <thead class="bg-gray-50 text-gray-700 font-medium">
                    <tr>
                        <th class="px-3 py-2 text-left w-1/4">Nama Penghargaan</th>
                        <th class="px-3 py-2 text-left w-36">Jenis</th>
                        <th class="px-3 py-2 text-left">Instansi Pemberi</th>
                        <th class="px-3 py-2 text-left w-36">Nomor SK</th>
                        <th class="px-3 py-2 text-center w-36">Tanggal Terima</th>
                        <th class="px-3 py-2 text-left">Berkas SK/Piagam</th>
                        <th class="px-3 py-2 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white" id="penghargaan-tbody">
                    @php
                        $oldPenghargaan = old('riwayat_penghargaan', $penghargaanLainnya->all());
                        $penghargaanList = is_array($oldPenghargaan) && count($oldPenghargaan) > 0 ? array_values($oldPenghargaan) : [null];
                    @endphp
                    @foreach($penghargaanList as $index => $p)
                        @php
                            $idVal = is_array($p) ? ($p['id'] ?? '') : ($p->id ?? '');
                            $namaVal = is_array($p) ? ($p['nama_penghargaan'] ?? '') : ($p->nama_penghargaan ?? '');
                            $jenisVal = is_array($p) ? ($p['jenis_penghargaan'] ?? '') : ($p->jenis_penghargaan ?? '');
                            $instansiVal = is_array($p) ? ($p['instansi_pemberi'] ?? '') : ($p->instansi_pemberi ?? '');
                            $noSkVal = is_array($p) ? ($p['nomor_sk'] ?? '') : ($p->nomor_sk ?? '');
                            $tglVal = is_array($p) ? ($p['tanggal_terima'] ?? '') : (isset($p->tanggal_terima) && $p->tanggal_terima ? \Carbon\Carbon::parse($p->tanggal_terima)->format('Y-m-d') : '');
                            $fileVal = is_object($p) ? ($p->file_sk ?? null) : null;
                        @endphp
                        <tr class="penghargaan-row" data-index="{{ $index }}">
                            @if($idVal)
                                <input type="hidden" name="riwayat_penghargaan[{{ $index }}][id]" value="{{ $idVal }}">
                            @endif
                            <td class="px-3 py-2">
                                <input type="text" name="riwayat_penghargaan[{{ $index }}][nama_penghargaan]" value="{{ $namaVal }}" class="w-full border rounded px-2 py-1 text-xs" placeholder="Nama Penghargaan...">
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="riwayat_penghargaan[{{ $index }}][jenis_penghargaan]" value="{{ $jenisVal }}" class="w-full border rounded px-2 py-1 text-xs" placeholder="Prestasi / Inovasi">
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="riwayat_penghargaan[{{ $index }}][instansi_pemberi]" value="{{ $instansiVal }}" class="w-full border rounded px-2 py-1 text-xs" placeholder="Universitas Riau / Kemendikbud">
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="riwayat_penghargaan[{{ $index }}][nomor_sk]" value="{{ $noSkVal }}" class="w-full border rounded px-2 py-1 text-xs" placeholder="Nomor SK/Piagam">
                            </td>
                            <td class="px-3 py-2">
                                <input type="date" name="riwayat_penghargaan[{{ $index }}][tanggal_terima]" value="{{ $tglVal }}" class="w-full border rounded px-2 py-1 text-xs text-center">
                            </td>
                            <td class="px-3 py-2 text-xs">
                                @if($fileVal && $fileVal !== '-')
                                    <div class="mb-1 text-slate-500 truncate max-w-xs">
                                        <a href="{{ route('document.preview', ['path' => $fileVal]) }}" target="_blank" class="text-blue-600 underline">Lihat SK</a>
                                    </div>
                                @endif
                                <input type="file" name="riwayat_penghargaan[{{ $index }}][file_sk]" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                            </td>
                            <td class="px-3 py-2 text-center">
                                <button type="button" class="text-red-600 hover:text-red-800 text-xs remove-penghargaan-btn">Hapus</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</x-enterprise.forms.section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('penghargaan-tbody');
    const addBtn = document.getElementById('add-penghargaan-btn');

    if (addBtn && tbody) {
        addBtn.addEventListener('click', function () {
            let maxIndex = -1;
            tbody.querySelectorAll('.penghargaan-row').forEach(row => {
                let idx = parseInt(row.getAttribute('data-index'));
                if (idx > maxIndex) {
                    maxIndex = idx;
                }
            });
            const newIndex = maxIndex + 1;

            const tr = document.createElement('tr');
            tr.className = 'penghargaan-row';
            tr.setAttribute('data-index', newIndex);
            tr.innerHTML = `
                <td class="px-3 py-2">
                    <input type="text" name="riwayat_penghargaan[${newIndex}][nama_penghargaan]" class="w-full border rounded px-2 py-1 text-xs" placeholder="Nama Penghargaan...">
                </td>
                <td class="px-3 py-2">
                    <input type="text" name="riwayat_penghargaan[${newIndex}][jenis_penghargaan]" class="w-full border rounded px-2 py-1 text-xs" placeholder="Prestasi / Inovasi">
                </td>
                <td class="px-3 py-2">
                    <input type="text" name="riwayat_penghargaan[${newIndex}][instansi_pemberi]" class="w-full border rounded px-2 py-1 text-xs" placeholder="Universitas Riau / Kemendikbud">
                </td>
                <td class="px-3 py-2">
                    <input type="text" name="riwayat_penghargaan[${newIndex}][nomor_sk]" class="w-full border rounded px-2 py-1 text-xs" placeholder="Nomor SK/Piagam">
                </td>
                <td class="px-3 py-2">
                    <input type="date" name="riwayat_penghargaan[${newIndex}][tanggal_terima]" class="w-full border rounded px-2 py-1 text-xs text-center">
                </td>
                <td class="px-3 py-2">
                    <input type="file" name="riwayat_penghargaan[${newIndex}][file_sk]" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                </td>
                <td class="px-3 py-2 text-center">
                    <button type="button" class="text-red-600 hover:text-red-800 text-xs remove-penghargaan-btn">Hapus</button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        tbody.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-penghargaan-btn')) {
                const row = e.target.closest('.penghargaan-row');
                if (row) {
                    row.remove();
                }
            }
        });
    }
});
</script>
