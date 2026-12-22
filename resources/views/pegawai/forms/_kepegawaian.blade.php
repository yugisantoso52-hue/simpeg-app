@php
    $pnsGolonganList = $golonganPns ?? ($golongan ?? collect())->filter(fn ($g) => !$g->isPppk());
    $pppkGolonganList = $golonganPppk ?? ($golongan ?? collect())->filter(fn ($g) => $g->isPppk());
    $selectedGolId = (int) old('golongan_id', $pegawai->golongan_id ?? 0);
    $isAdminUser = (bool) (auth()->user()?->hasRole('admin'));
    $currentPegawaiJabatan = isset($pegawai) && $pegawai->jabatan_id
        ? ($pegawai->relationLoaded('jabatan') ? $pegawai->jabatan : ($jabatan ?? collect())->firstWhere('id', $pegawai->jabatan_id))
        : null;
    $lockJabatanSelect = !$isAdminUser && $currentPegawaiJabatan && $currentPegawaiJabatan->isStructuralPimpinan();
@endphp

<x-enterprise.forms.section
    id="section-kepegawaian"
    title="Data Kepegawaian & Jabatan"
    description="Unit kerja, jabatan, golongan (PNS / PPPK), jenis jabatan, Angka Kredit PAK, dan Masa Kerja Golongan">

    <x-enterprise.forms.row cols="3">
        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Unit Kerja / Program Studi" :required="$canManage">
                <x-enterprise.select name="unit_kerja_id" id="field_unit_kerja_id" onchange="syncActiveRiwayatJabatan()" :required="$canManage">
                    <option value="">-- Pilih Unit Kerja --</option>
                    @foreach($unitKerja as $item)
                        <option value="{{ $item->id }}" @selected(old('unit_kerja_id', $pegawai->unit_kerja_id ?? '')==$item->id)>
                            @if($item->parent_id) └─ @endif {{ $item->nama_unit ?? $item->nama_unit_kerja ?? $item->nama }}
                        </option>
                    @endforeach
                </x-enterprise.select>
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Jabatan Struktural / Fungsional / Pelaksana"
                :hint="$isAdminUser ? null : ($lockJabatanSelect ? 'Jabatan struktural/pimpinan dikelola melalui verifikasi SK oleh Admin / Ka Pokja Keu-Kepeg.' : 'Jabatan fungsional/pelaksana dapat diperbarui mandiri. Jabatan struktural/pimpinan memerlukan verifikasi SK.')">
                <x-enterprise.select name="jabatan_id" id="field_jabatan_id" onchange="autoSyncUnitKerja(this)" :disabled="$lockJabatanSelect">
                    <option value="">-- Pilih Jabatan --</option>
                    @php
                        $groupedJabatan = $jabatan->groupBy(fn($j) => $j->kelompok_jabatan ?: 'Jabatan Lainnya');
                    @endphp
                    @foreach($groupedJabatan as $kelompok => $items)
                        <optgroup label="📂 {{ strtoupper($kelompok) }}">
                            @foreach($items as $item)
                                @php
                                    $isSelectedJab = (string) old('jabatan_id', $pegawai->jabatan_id ?? '') === (string) $item->id;
                                    $disableStructuralOption = !$isAdminUser && $item->isStructuralPimpinan() && !$isSelectedJab;
                                @endphp
                                <option value="{{ $item->id }}"
                                        data-unit-id="{{ $item->unit_kerja_id }}"
                                        @selected($isSelectedJab)
                                        @disabled($disableStructuralOption)>
                                    {{ $item->nama_jabatan ?? $item->nama }} @if($item->kelas_jabatan)(Grade {{ $item->kelas_jabatan }})@endif @if($disableStructuralOption)[Khusus Verifikasi SK]@endif
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-enterprise.select>
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        {{-- Golongan Terfilter Otomatis: PNS (I/a-IV/e) vs PPPK (I-XVII), Tersembunyi untuk Non-ASN --}}
        <x-enterprise.forms.field>
            <div x-show="isAsn">
                {{-- Dropdown Golongan PNS --}}
                <div x-show="isPns">
                    <x-enterprise.form-group label="Golongan / Pangkat (PNS)">
                        <x-enterprise.select name="golongan_id" id="field_golongan_id_pns"
                            x-bind:disabled="!isPns">
                            <option value="">-- Pilih Golongan PNS (I/a – IV/e) --</option>
                            @foreach($pnsGolonganList as $item)
                                <option value="{{ $item->id }}" @selected($selectedGolId === (int) $item->id)>
                                    {{ $item->nama_golongan }}@if(!empty($item->nama_pangkat)) — {{ $item->nama_pangkat }}@endif
                                </option>
                            @endforeach
                        </x-enterprise.select>
                    </x-enterprise.form-group>
                </div>

                {{-- Dropdown Golongan PPPK --}}
                <div x-show="isPppk">
                    <x-enterprise.form-group label="Golongan PPPK (Perpres No. 11/2024)">
                        <x-enterprise.select name="golongan_id" id="field_golongan_id_pppk"
                            x-bind:disabled="!isPppk">
                            <option value="">-- Pilih Golongan PPPK (I – XVII) --</option>
                            @foreach($pppkGolonganList as $item)
                                <option value="{{ $item->id }}" @selected($selectedGolId === (int) $item->id)>
                                    Golongan {{ $item->nama_golongan }}@if(!empty($item->nama_pangkat) && $item->nama_pangkat !== 'Golongan ' . $item->nama_golongan) — {{ str_replace('Golongan ' . $item->nama_golongan, '', $item->nama_pangkat) }}@endif
                                </option>
                            @endforeach
                        </x-enterprise.select>
                    </x-enterprise.form-group>
                </div>
            </div>
            <div x-show="isNonAsn" class="text-xs text-slate-400 pt-7 italic">
                Non-ASN (PHL / ULP) tidak memiliki golongan kepegawaian.
            </div>
        </x-enterprise.forms.field>
    </x-enterprise.forms.row>

    {{-- Hirarki Persetujuan & Verifikator Resmi --}}
    @php
        $listAtasan = $atasanList ?? \App\Models\Pegawai::where('status_pegawai', 'Aktif')->when(isset($pegawai->id), fn($q) => $q->where('id', '!=', $pegawai->id))->orderBy('nama')->get();
        $selectedAtasan = old('atasan_id', $pegawai->atasan_id ?? '');
        $selectedPenilai = old('pejabat_penilai_id', $pegawai->pejabat_penilai_id ?? '');
        $selectedAtasanCuti = old('atasan_cuti_id', $pegawai->atasan_cuti_id ?? '');
    @endphp

    <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200 my-4 space-y-4">
        <div class="font-bold text-slate-800 text-sm flex items-center justify-between">
            <span class="flex items-center gap-2">🏛️ Hirarki Alur Persetujuan &amp; Verifikator (Approval Flow)</span>
            <span class="text-xs text-slate-500 font-normal">*Digunakan untuk modul Logbook Kinerja &amp; E-Cuti</span>
        </div>

        <fieldset class="border-0 p-0 m-0 min-w-0 w-full">
            <x-enterprise.forms.row cols="3">
                <x-enterprise.forms.field>
                    <x-enterprise.form-group label="Atasan Langsung Utama" hint="Atasan umum struktural pegawai">
                        <x-enterprise.select name="atasan_id">
                            <option value="">-- Otomatis Sesuai Matriks Jabatan --</option>
                            @foreach($listAtasan as $item)
                                <option value="{{ $item->id }}" @selected($selectedAtasan == $item->id)>
                                    {{ $item->nama_lengkap ?? $item->nama }} {{ $item->jabatan ? '— ' . ($item->jabatan->nama_jabatan ?? $item->jabatan->nama) : '' }}
                                </option>
                            @endforeach
                        </x-enterprise.select>
                    </x-enterprise.form-group>
                </x-enterprise.forms.field>

                <x-enterprise.forms.field>
                    <x-enterprise.form-group label="Pejabat Penilai Kinerja (Logbook)" hint="Pejabat verifikator logbook harian & bulanan">
                        <x-enterprise.select name="pejabat_penilai_id">
                            <option value="">-- Ikut Atasan Langsung / Matriks --</option>
                            @foreach($listAtasan as $item)
                                <option value="{{ $item->id }}" @selected($selectedPenilai == $item->id)>
                                    {{ $item->nama_lengkap ?? $item->nama }} {{ $item->jabatan ? '— ' . ($item->jabatan->nama_jabatan ?? $item->jabatan->nama) : '' }}
                                </option>
                            @endforeach
                        </x-enterprise.select>
                    </x-enterprise.form-group>
                </x-enterprise.forms.field>

                <x-enterprise.forms.field>
                    <x-enterprise.form-group label="Atasan Pertimbangan Cuti (E-Cuti)" hint="Pejabat pemberi pertimbangan usulan cuti">
                        <x-enterprise.select name="atasan_cuti_id">
                            <option value="">-- Ikut Aturan Cuti Resmi --</option>
                            @foreach($listAtasan as $item)
                                <option value="{{ $item->id }}" @selected($selectedAtasanCuti == $item->id)>
                                    {{ $item->nama_lengkap ?? $item->nama }} {{ $item->jabatan ? '— ' . ($item->jabatan->nama_jabatan ?? $item->jabatan->nama) : '' }}
                                </option>
                            @endforeach
                        </x-enterprise.select>
                    </x-enterprise.form-group>
                </x-enterprise.forms.field>
            </x-enterprise.forms.row>
        </fieldset>

        <div class="text-xs text-slate-500 bg-white p-2.5 rounded-lg border border-slate-200 leading-relaxed">
            <span class="font-semibold text-slate-700 block mb-1">📌 Panduan Hirarki Penilai / Verifikator FKp UNRI:</span>
            <ul class="list-disc list-inside space-y-0.5 text-slate-600">
                <li><strong>Dosen:</strong> Pejabat Penilai Logbook adalah <em>Kaprodi / Ketua Jurusan</em>, Pertimbangan Cuti oleh <em>Ketua Jurusan</em> ➔ PYBMC <em>Dekan / Wadek II</em>.</li>
                <li><strong>Tendik:</strong> Pejabat Penilai Logbook adalah <em>Ka Pokja</em> ➔ <em>Kabag Umum</em>, Pertimbangan Cuti oleh <em>Kabag Umum</em> ➔ PYBMC <em>Wadek II / Dekan</em>.</li>
                <li><strong>Pimpinan Struktural:</strong> Disetujui langsung oleh atasan struktural di atasnya sesuai SK Ketetapan.</li>
            </ul>
        </div>
    </div>

    {{-- Legalitas Profesi Kesehatan (STR & SIP: Wajib relevan u/ Dosen, Opsional toggle u/ Tendik) --}}
    <div x-show="isAsn" class="my-4">
        {{-- Toggle opt-in khusus Tendik --}}
        <div x-show="isTendik && !showStrSipTendik" class="p-3 bg-emerald-50/40 rounded-xl border border-dashed border-emerald-300 flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs text-emerald-900">
                <strong>🩺 Legalitas STR &amp; SIP (Opsional untuk Tendik):</strong> Hanya diperlukan bagi Laboran / Ners / Tenaga Kesehatan.
            </span>
            <button type="button" @click="showStrSipTendik = true" class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition">
                + Tampilkan Kolom STR &amp; SIP
            </button>
        </div>

        <div x-show="isDosen || (isTendik && showStrSipTendik)">
            <fieldset x-bind:disabled="isNonAsn || (isTendik && !showStrSipTendik)" class="border-0 p-0 m-0 min-w-0 w-full">
                <div class="p-4 bg-emerald-50/60 rounded-xl border border-emerald-200 space-y-4">
                    <div class="font-bold text-emerald-900 text-sm flex flex-wrap items-center justify-between gap-2">
                        <span class="flex items-center gap-2">🩺 Legalitas Profesi Kesehatan (STR &amp; SIP Dosen / Tenaga Medis)</span>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-emerald-700 font-normal">*Khusus Dosen Keperawatan &amp; Tenaga Kesehatan/Ners</span>
                            <button x-show="isTendik" type="button" @click="showStrSipTendik = false" class="text-[11px] text-slate-600 hover:underline">Sembunyikan</button>
                        </div>
                    </div>

                    {{-- Section STR --}}
                    <div class="bg-white p-3.5 rounded-lg border border-emerald-100 space-y-3">
                        <span class="font-semibold text-xs text-emerald-800 uppercase tracking-wide flex items-center gap-1.5">
                            📜 Surat Tanda Registrasi (STR)
                        </span>
                        <x-enterprise.forms.row cols="3">
                            <x-enterprise.forms.field>
                                <x-enterprise.form-group label="Nomor STR">
                                    <x-enterprise.input name="nomor_str" :value="old('nomor_str', $pegawai->nomor_str ?? '')" placeholder="Nomor STR perawat/dosen..." />
                                </x-enterprise.form-group>
                            </x-enterprise.forms.field>

                            <x-enterprise.forms.field>
                                <x-enterprise.form-group label="Masa Berlaku STR (Tanggal Kadaluarsa)">
                                    <x-enterprise.date-picker name="tanggal_kadaluarsa_str" :value="old('tanggal_kadaluarsa_str', (isset($pegawai->tanggal_kadaluarsa_str) && $pegawai->tanggal_kadaluarsa_str) ? \Carbon\Carbon::parse($pegawai->tanggal_kadaluarsa_str)->format('Y-m-d') : '')" />
                                </x-enterprise.form-group>
                            </x-enterprise.forms.field>

                            <x-enterprise.forms.field>
                                <x-enterprise.form-group label="Upload Dokumen STR (PDF/Gambar)">
                                    <x-enterprise.file-upload name="file_str" accept=".pdf,.jpg,.jpeg,.png"/>
                                    @if(isset($pegawai->file_str) && $pegawai->file_str && $pegawai->file_str !== '-')
                                        <p class="text-xs text-gray-500 mt-1">File saat ini: <a href="{{ route('document.preview', ['path' => $pegawai->file_str]) }}" target="_blank" class="text-blue-600 underline font-semibold">Lihat Berkas STR</a></p>
                                    @endif
                                </x-enterprise.form-group>
                            </x-enterprise.forms.field>
                        </x-enterprise.forms.row>
                    </div>

                    {{-- Section SIP --}}
                    <div class="bg-white p-3.5 rounded-lg border border-emerald-100 space-y-3">
                        <span class="font-semibold text-xs text-emerald-800 uppercase tracking-wide flex items-center gap-1.5">
                            🏥 Surat Izin Praktik (SIP)
                        </span>
                        <x-enterprise.forms.row cols="3">
                            <x-enterprise.forms.field>
                                <x-enterprise.form-group label="Nomor SIP">
                                    <x-enterprise.input name="nomor_sip" :value="old('nomor_sip', $pegawai->nomor_sip ?? '')" placeholder="Nomor SIP..." />
                                </x-enterprise.form-group>
                            </x-enterprise.forms.field>

                            <x-enterprise.forms.field>
                                <x-enterprise.form-group label="Masa Berlaku SIP (Tanggal Kadaluarsa)">
                                    <x-enterprise.date-picker name="tanggal_kadaluarsa_sip" :value="old('tanggal_kadaluarsa_sip', (isset($pegawai->tanggal_kadaluarsa_sip) && $pegawai->tanggal_kadaluarsa_sip) ? \Carbon\Carbon::parse($pegawai->tanggal_kadaluarsa_sip)->format('Y-m-d') : '')" />
                                </x-enterprise.form-group>
                            </x-enterprise.forms.field>

                            <x-enterprise.forms.field>
                                <x-enterprise.form-group label="Upload Dokumen SIP (PDF/Gambar)">
                                    <x-enterprise.file-upload name="file_sip" accept=".pdf,.jpg,.jpeg,.png"/>
                                    @if(isset($pegawai->file_sip) && $pegawai->file_sip && $pegawai->file_sip !== '-')
                                        <p class="text-xs text-gray-500 mt-1">File saat ini: <a href="{{ route('document.preview', ['path' => $pegawai->file_sip]) }}" target="_blank" class="text-blue-600 underline font-semibold">Lihat Berkas SIP</a></p>
                                    @endif
                                </x-enterprise.form-group>
                            </x-enterprise.forms.field>
                        </x-enterprise.forms.row>
                    </div>
                </div>
            </fieldset>
        </div>
    </div>

    {{-- Jenis Jabatan ASN (Menggunakan Klasifikasi Baku agar selaras dengan BUP & Anjab) --}}
    <div x-show="isAsn" class="my-4">
        <fieldset x-bind:disabled="!isAsn" class="border-0 p-0 m-0 min-w-0 w-full">
            <x-enterprise.forms.row cols="1">
                <x-enterprise.forms.field>
                    <x-enterprise.form-group label="Klasifikasi Jenis Jabatan ASN">
                        @php
                            $standarJenisJabatan = [
                                'Fungsional'      => 'Jabatan Fungsional (Dosen / JFT / PLP / Pranata)',
                                'Struktural'      => 'Jabatan Struktural / Manajerial',
                                'Pelaksana'       => 'Jabatan Pelaksana / Staf Administrasi (JFU)',
                                'Pimpinan Tinggi' => 'Jabatan Pimpinan Tinggi (JPT)',
                                'Lainnya'         => 'Lainnya',
                            ];
                            $currentJenisJabatan = (string) old('jenis_jabatan', $pegawai->jenis_jabatan ?? '');
                        @endphp
                        <x-enterprise.select name="jenis_jabatan">
                            <option value="">-- Pilih Klasifikasi Jenis Jabatan --</option>
                            @foreach($standarJenisJabatan as $val => $label)
                                <option value="{{ $val }}" @selected($currentJenisJabatan === $val)>{{ $label }}</option>
                            @endforeach
                            @if($currentJenisJabatan !== '' && !array_key_exists($currentJenisJabatan, $standarJenisJabatan))
                                <option value="{{ $currentJenisJabatan }}" selected>{{ $currentJenisJabatan }}</option>
                            @endif
                        </x-enterprise.select>
                    </x-enterprise.form-group>
                </x-enterprise.forms.field>
            </x-enterprise.forms.row>
        </fieldset>
    </div>

    {{-- Penilaian Angka Kredit (PAK) - Dosen wajib/relevan, Tendik opsional untuk PLP/JFT, Non-ASN disembunyikan --}}
    <div x-show="isAsn" class="my-4">
        <div x-show="isTendik && !showPakTendik" class="p-3 bg-blue-50/40 rounded-xl border border-dashed border-blue-300 flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs text-blue-900">
                <strong>📊 Penilaian Angka Kredit / PAK (Opsional untuk Tendik):</strong> Hanya diisi bagi JFT / Pranata Laboratorium Pendidikan (PLP).
            </span>
            <button type="button" @click="showPakTendik = true" class="px-3 py-1 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition">
                + Tampilkan Kolom PAK
            </button>
        </div>

        <div x-show="isDosen || (isTendik && showPakTendik)">
            <fieldset x-bind:disabled="isNonAsn || (isTendik && !showPakTendik)" class="border-0 p-0 m-0 min-w-0 w-full">
                <div class="p-4 bg-blue-50/50 rounded-xl border border-blue-200 space-y-4">
                    <div class="font-bold text-blue-900 text-sm flex flex-wrap items-center justify-between gap-2">
                        <span class="flex items-center gap-2">📊 Penilaian Angka Kredit (PAK) — Dosen &amp; Pranata Laboratorium Pendidikan (PLP)</span>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-blue-600 font-normal">*Syarat Usulan Jabatan / KP Fungsional</span>
                            <button x-show="isTendik" type="button" @click="showPakTendik = false" class="text-[11px] text-slate-600 hover:underline">Sembunyikan</button>
                        </div>
                    </div>
                    <x-enterprise.forms.row cols="4">
                        <x-enterprise.forms.field>
                            <x-enterprise.form-group label="Angka Kredit Kumulatif">
                                <x-enterprise.input
                                    type="number"
                                    step="0.01"
                                    name="angka_kredit"
                                    :value="old('angka_kredit', $pegawai->angka_kredit ?? 0)"
                                    placeholder="Contoh: 150.00"
                                />
                            </x-enterprise.form-group>
                        </x-enterprise.forms.field>

                        <x-enterprise.forms.field>
                            <x-enterprise.form-group label="Nomor SK PAK">
                                <x-enterprise.input
                                    name="nomor_pak"
                                    :value="old('nomor_pak', $pegawai->nomor_pak ?? '')"
                                    placeholder="Nomor SK PAK..."
                                />
                            </x-enterprise.form-group>
                        </x-enterprise.forms.field>

                        <x-enterprise.forms.field>
                            <x-enterprise.form-group label="Tanggal SK PAK">
                                <x-enterprise.date-picker
                                    name="tanggal_pak"
                                    :value="old('tanggal_pak', (isset($pegawai->tanggal_pak) && $pegawai->tanggal_pak) ? \Carbon\Carbon::parse($pegawai->tanggal_pak)->format('Y-m-d') : '')"
                                />
                            </x-enterprise.form-group>
                        </x-enterprise.forms.field>

                        <x-enterprise.forms.field>
                            <x-enterprise.form-group label="Upload Dokumen/SK PAK (PDF/Gambar)">
                                <x-enterprise.file-upload name="file_pak" accept=".pdf,.jpg,.jpeg,.png"/>
                                @if(isset($pegawai->file_pak) && $pegawai->file_pak && $pegawai->file_pak !== '-')
                                    <p class="text-xs text-gray-500 mt-1">File saat ini: <a href="{{ route('document.preview', ['path' => $pegawai->file_pak]) }}" target="_blank" class="text-blue-600 underline font-semibold">Lihat Berkas PAK</a></p>
                                @endif
                            </x-enterprise.form-group>
                        </x-enterprise.forms.field>
                    </x-enterprise.forms.row>
                </div>
            </fieldset>
        </div>
    </div>

    {{-- Ringkasan Kategori (Single Source of Truth dari Selector 2-Sumbu) & Pendidikan Terakhir --}}
    <x-enterprise.forms.row cols="3">
        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Jenis Pegawai (Otomatis dari Selector)">
                <div class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800 flex items-center justify-between">
                    <span x-text="resolvedJenisPegawai"></span>
                    @if($canManage)
                        <a href="#category-selector-container" class="text-[11px] text-blue-600 hover:underline font-normal">Ubah di Atas ↑</a>
                    @endif
                </div>
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Status ASN Baku (Otomatis)">
                <div class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800 flex items-center justify-between">
                    <span x-text="resolvedStatusAsn"></span>
                    <span class="text-[11px] text-slate-500 font-normal" x-text="activeProfileLabel"></span>
                </div>
            </x-enterprise.form-group>
        </x-enterprise.forms.field>

        <x-enterprise.forms.field>
            <x-enterprise.form-group label="Pendidikan Terakhir">
                <x-enterprise.select name="pendidikan_terakhir">
                    <option value="">Pilih Jenjang Pendidikan</option>
                    @php
                        $standarJenjang = ['SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3', 'Profesi'];
                        $currentPend = old('pendidikan_terakhir', $pegawai->pendidikan_terakhir ?? '');
                    @endphp
                    @if($currentPend !== '' && !in_array($currentPend, $standarJenjang, true))
                        <option value="{{ $currentPend }}" selected>{{ $currentPend }}</option>
                    @endif
                    @foreach($standarJenjang as $jenjang)
                        <option value="{{ $jenjang }}" @selected($currentPend == $jenjang)>
                            {{ $jenjang }}
                        </option>
                    @endforeach
                </x-enterprise.select>
            </x-enterprise.form-group>
        </x-enterprise.forms.field>
    </x-enterprise.forms.row>

    {{-- Masa Kerja Golongan (MKG) - Khusus ASN (PNS & PPPK) --}}
    <div x-show="isAsn" class="mt-4">
        <fieldset x-bind:disabled="!isAsn" class="border-0 p-0 m-0 min-w-0 w-full space-y-2">
            <input type="hidden" name="mkg_mode" x-bind:value="mkgMode">

            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-xs"
                 :class="mkgMode === 'manual' ? 'border-amber-200 bg-amber-50/70' : 'border-emerald-200 bg-emerald-50/70'">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 font-semibold"
                          :class="mkgMode === 'manual' ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-300'"
                          x-text="mkgMode === 'manual' ? 'Override Manual' : 'Otomatis dari TMT'">
                    </span>
                    <span class="text-slate-700" x-show="mkgSourceDate">
                        Acuan: <strong x-text="mkgSourceLabel"></strong> (<span class="font-mono" x-text="formatDateId(mkgSourceDate)"></span> s.d. hari ini)
                        <template x-if="mkgIsFuture">
                            <span class="text-amber-700 font-medium"> — tanggal di masa depan, dihitung 0 Thn 0 Bln</span>
                        </template>
                        <template x-if="!mkgIsFuture && mkgMode === 'manual'">
                            <span class="text-slate-500"> &bull; Hitungan TMT: <span class="font-semibold" x-text="mkgAutoTahun + ' Thn ' + mkgAutoBulan + ' Bln'"></span></span>
                        </template>
                    </span>
                    <span class="text-slate-500 italic" x-show="!mkgSourceDate">
                        Isi TMT SK Pertama / Tanggal Masuk / TMT KGB pada bagian Administrasi Kepegawaian untuk hitung otomatis.
                    </span>
                </div>

                <button type="button"
                        @click="resetMkgToAuto()"
                        class="shrink-0 inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-[11px] font-semibold transition border"
                        :class="mkgMode === 'manual'
                            ? 'bg-amber-600 hover:bg-amber-700 text-white border-amber-600 shadow-xs'
                            : 'bg-white hover:bg-emerald-50 text-emerald-700 border-emerald-300'">
                    <span>↺</span> Hitung ulang dari TMT
                </button>
            </div>

            <x-enterprise.forms.row cols="2">
                <x-enterprise.forms.field>
                    <x-enterprise.form-group label="MKG — Masa Kerja Golongan (Tahun)">
                        <x-enterprise.input
                            type="number"
                            name="mkg_tahun"
                            :value="old('mkg_tahun', $pegawai->mkg_tahun ?? 0)"
                            x-model="mkgTahun"
                            @input="onManualMkgInput()"
                            min="0"
                            max="50"
                            placeholder="0"
                        />
                    </x-enterprise.form-group>
                </x-enterprise.forms.field>

                <x-enterprise.forms.field>
                    <x-enterprise.form-group label="MKG — Masa Kerja Golongan (Bulan)">
                        <x-enterprise.input
                            type="number"
                            name="mkg_bulan"
                            :value="old('mkg_bulan', $pegawai->mkg_bulan ?? 0)"
                            x-model="mkgBulan"
                            @input="onManualMkgInput()"
                            min="0"
                            max="11"
                            placeholder="0"
                        />
                    </x-enterprise.form-group>
                </x-enterprise.forms.field>
            </x-enterprise.forms.row>
        </fieldset>
    </div>

</x-enterprise.forms.section>

<script>
    function autoSyncUnitKerja(selectElem) {
        const selectedOpt = selectElem.options[selectElem.selectedIndex];
        if (!selectedOpt) return;
        const unitId = selectedOpt.getAttribute('data-unit-id');
        const unitSelect = document.getElementById('field_unit_kerja_id');
        if (unitId && unitSelect && !unitSelect.disabled) {
            unitSelect.value = unitId;
        }
        syncActiveRiwayatJabatan();
    }

    function syncActiveRiwayatJabatan() {
        const unitSelect = document.getElementById('field_unit_kerja_id');
        const jabatanSelect = document.getElementById('field_jabatan_id');
        const unitId = unitSelect ? unitSelect.value : null;
        const jabId = jabatanSelect ? jabatanSelect.value : null;

        const rows = document.querySelectorAll('#jabatan-tbody tr.jabatan-row');
        rows.forEach(row => {
            const statusSelect = row.querySelector('select[name$="[status]"]');
            if (statusSelect && statusSelect.value.toLowerCase() === 'aktif') {
                if (unitId) {
                    const rUnit = row.querySelector('select[name$="[unit_kerja_id]"]');
                    if (rUnit) rUnit.value = unitId;
                }
                if (jabId) {
                    const rJab = row.querySelector('select[name$="[jabatan_id]"]');
                    if (rJab) rJab.value = jabId;
                }
            }
        });
    }

    function syncActiveRiwayatPangkat() {
        const golSelect = document.getElementById('field_golongan_id_pns');
        const tmtInput = document.querySelector('[name="tmt_pangkat_terakhir"]');
        const noSkInput = document.querySelector('[name="nomor_sk_pangkat_terakhir"]');
        const tglSkInput = document.querySelector('[name="tanggal_sk_pangkat_terakhir"]');

        const golVal = golSelect ? golSelect.value : null;
        const tmtVal = tmtInput ? tmtInput.value : '';
        const noSkVal = noSkInput ? noSkInput.value : '';
        const tglSkVal = tglSkInput ? tglSkInput.value : '';

        const rows = document.querySelectorAll('#pangkat-tbody tr.pangkat-row');
        rows.forEach(row => {
            const statusSelect = row.querySelector('select[name$="[status]"]');
            if (statusSelect && statusSelect.value.toLowerCase() === 'aktif') {
                if (golVal) {
                    const rGol = row.querySelector('select[name$="[golongan_id]"]');
                    if (rGol) rGol.value = golVal;
                }
                if (tmtVal) {
                    const rTmt = row.querySelector('input[name$="[tmt]"]');
                    if (rTmt) rTmt.value = tmtVal;
                }
                if (noSkVal !== '') {
                    const rNoSk = row.querySelector('input[name$="[nomor_sk]"]');
                    if (rNoSk) rNoSk.value = noSkVal;
                }
                if (tglSkVal) {
                    const rTglSk = row.querySelector('input[name$="[tanggal_sk]"]');
                    if (rTglSk) rTglSk.value = tglSkVal;
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const unitSelect = document.getElementById('field_unit_kerja_id');
        if (unitSelect) {
            unitSelect.addEventListener('change', syncActiveRiwayatJabatan);
        }
        const jabSelect = document.getElementById('field_jabatan_id');
        if (jabSelect) {
            jabSelect.addEventListener('change', syncActiveRiwayatJabatan);
        }

        ['#field_golongan_id_pns', '[name="tmt_pangkat_terakhir"]', '[name="nomor_sk_pangkat_terakhir"]', '[name="tanggal_sk_pangkat_terakhir"]'].forEach(selector => {
            const el = document.querySelector(selector);
            if (el) {
                el.addEventListener('change', syncActiveRiwayatPangkat);
            }
        });
    });
</script>
