@php
    $activeJabatan = isset($pegawai) ? $pegawai->riwayatJabatan()->whereIn('status', ['aktif', 'Aktif'])->first() : null;
    $activePangkat = isset($pegawai) ? $pegawai->riwayatPangkat()->whereIn('status', ['aktif', 'Aktif'])->first() : null;
@endphp
<x-enterprise.forms.section
    id="section-administrasi"
    title="Administrasi Kepegawaian & Legalitas"
    description="Data tanggal masuk, TMT, upload SK, masa perjanjian kerja / kontrak, dan pensiun">

    <div class="w-full space-y-4">
        <x-enterprise.forms.row cols="2">
            <x-enterprise.forms.field>
                <x-enterprise.form-group label="Tanggal Masuk / TMT Awal">
                    <x-enterprise.date-picker name="tanggal_masuk" :value="old('tanggal_masuk', isset($pegawai->tanggal_masuk) ? \Carbon\Carbon::parse($pegawai->tanggal_masuk)->format('Y-m-d') : '')" x-model="tanggalMasuk" @change="recalculateMkg()" @input="recalculateMkg()"/>
                </x-enterprise.form-group>
            </x-enterprise.forms.field>

            <x-enterprise.forms.field>
                <x-enterprise.form-group label="Status Pegawai"
                    :hint="$canManage ? null : 'Status aktif/non-aktif/pensiun dikelola oleh Administrator Kepegawaian.'">
                    <x-enterprise.select name="status_pegawai" :disabled="!$canManage">
                        <option value="Aktif"         @selected(old('status_pegawai', $pegawai->status_pegawai ?? 'Aktif') == 'Aktif')>Aktif</option>
                        <option value="Tugas Belajar" @selected(old('status_pegawai', $pegawai->status_pegawai ?? '') == 'Tugas Belajar')>Tugas Belajar</option>
                        <option value="Non Aktif"     @selected(old('status_pegawai', $pegawai->status_pegawai ?? '') == 'Non Aktif')>Non Aktif</option>
                        <option value="Pensiun"       @selected(old('status_pegawai', $pegawai->status_pegawai ?? '') == 'Pensiun')>Pensiun</option>
                    </x-enterprise.select>
                </x-enterprise.form-group>
            </x-enterprise.forms.field>
        </x-enterprise.forms.row>

        {{-- SK Pengangkatan Pertama / PPPK / Kontrak Awal (Berlaku untuk semua kategori dengan label adaptif) --}}
        <x-enterprise.forms.row cols="2">
            <x-enterprise.forms.field>
                <div class="w-full">
                    <label for="tmt_sk_pertama" class="mb-2 block text-sm font-medium text-slate-700" x-text="skPertamaLabel">TMT SK Pertama</label>
                    <x-enterprise.date-picker name="tmt_sk_pertama" :value="old('tmt_sk_pertama', isset($pegawai->tmt_sk_pertama) ? \Carbon\Carbon::parse($pegawai->tmt_sk_pertama)->format('Y-m-d') : '')" x-model="tmtSkPertama" @change="recalculateMkg()" @input="recalculateMkg()"/>
                </div>
            </x-enterprise.forms.field>

            <x-enterprise.forms.field>
                <div class="w-full">
                    <label for="file_sk_pertama" class="mb-2 block text-sm font-medium text-slate-700"
                           x-text="isPppk ? 'Upload SK Pengangkatan PPPK / SPMT (PDF/Gambar)' : (isNonAsn ? 'Upload SK Kontrak Awal (PDF/Gambar)' : 'Upload SK Pertama / CPNS (PDF/Gambar)')">
                        Upload SK Pertama (PDF/Gambar)
                    </label>
                    <x-enterprise.file-upload name="file_sk_pertama" accept=".pdf,.jpg,.jpeg,.png"/>
                    @if(isset($pegawai->file_sk_pertama) && $pegawai->file_sk_pertama && $pegawai->file_sk_pertama !== '-')
                        <p class="text-xs text-gray-500 mt-1">File saat ini: <a href="{{ route('document.preview', ['path' => $pegawai->file_sk_pertama]) }}" target="_blank" class="text-blue-600 underline">Lihat Dokumen</a></p>
                    @endif
                </div>
            </x-enterprise.forms.field>
        </x-enterprise.forms.row>

        <x-enterprise.forms.row cols="2">
            <x-enterprise.forms.field>
                <div class="w-full">
                    <label for="nomor_sk_pertama" class="mb-2 block text-sm font-medium text-slate-700" x-text="nomorSkPertamaLabel">Nomor SK Pertama</label>
                    <x-enterprise.input name="nomor_sk_pertama" :value="old('nomor_sk_pertama', $pegawai->nomor_sk_pertama ?? $activeJabatan->nomor_sk ?? '')" placeholder="Masukkan Nomor SK..."/>
                </div>
            </x-enterprise.forms.field>

            <x-enterprise.forms.field>
                <div class="w-full">
                    <label for="tanggal_sk_pertama" class="mb-2 block text-sm font-medium text-slate-700"
                           x-text="isPppk ? 'Tanggal SK Pengangkatan PPPK' : (isNonAsn ? 'Tanggal SK Kontrak Awal' : 'Tanggal SK Pertama')">
                        Tanggal SK Pertama
                    </label>
                    <x-enterprise.date-picker name="tanggal_sk_pertama" :value="old('tanggal_sk_pertama', (isset($pegawai->tanggal_sk_pertama) && $pegawai->tanggal_sk_pertama) ? \Carbon\Carbon::parse($pegawai->tanggal_sk_pertama)->format('Y-m-d') : ((isset($activeJabatan->tanggal_sk) && $activeJabatan->tanggal_sk) ? \Carbon\Carbon::parse($activeJabatan->tanggal_sk)->format('Y-m-d') : ''))"/>
                </div>
            </x-enterprise.forms.field>
        </x-enterprise.forms.row>

        {{-- MASA PERJANJIAN KERJA (PPPK) & MASA KONTRAK KERJA (NON-ASN PHL/ULP) --}}
        <div x-show="isPppk || isNonAsn">
            <fieldset x-bind:disabled="isPns" class="border-0 p-0 m-0 min-w-0 w-full">
                <div :class="isPppk ? 'bg-teal-50/70 border-teal-200' : 'bg-amber-50 border-amber-200'"
                     class="p-4 rounded-xl border my-2 space-y-4">
                    <div :class="isPppk ? 'text-teal-900' : 'text-amber-900'"
                         class="font-bold text-sm flex items-center justify-between gap-2">
                        <span x-text="isPppk ? '📄 Masa Perjanjian Kerja PPPK' : '👷 Detail Kontrak Kerja (PHL / ULP)'"></span>
                        <span class="text-[11px] font-normal" x-text="isPppk ? 'Dipantau untuk reminder perpanjangan SK Perjanjian Kerja PPPK' : 'Dipantau untuk reminder perpanjangan kontrak PHL/ULP'"></span>
                    </div>
                    <x-enterprise.forms.row cols="3">
                        <x-enterprise.forms.field>
                            <div class="w-full">
                                <label for="jenis_kontrak" class="mb-2 block text-sm font-medium text-slate-700"
                                       x-text="isPppk ? 'Status / Jenis Perjanjian Kerja PPPK' : 'Jenis Kontrak'">Jenis Kontrak</label>
                                <input type="text"
                                       name="jenis_kontrak"
                                       id="jenis_kontrak"
                                       list="jenis_kontrak_suggestions"
                                       value="{{ old('jenis_kontrak', $pegawai->jenis_kontrak ?? '') }}"
                                       x-bind:placeholder="isPppk ? 'Contoh: PPPK Penuh Waktu / Kontrak 5 Tahun' : 'Contoh: PHL Fakultas / Tenaga ULP'"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                <datalist id="jenis_kontrak_suggestions">
                                    <option value="PPPK Penuh Waktu"></option>
                                    <option value="PPPK Paruh Waktu"></option>
                                    <option value="Perpanjangan Perjanjian Kerja PPPK"></option>
                                    <option value="PHL Fakultas"></option>
                                    <option value="Tenaga ULP"></option>
                                    <option value="Kontrak Tahunan BLU"></option>
                                </datalist>
                            </div>
                        </x-enterprise.forms.field>

                        <x-enterprise.forms.field>
                            <x-enterprise.form-group label="Tanggal Mulai Berlaku">
                                <x-enterprise.date-picker name="tanggal_kontrak_mulai" :value="old('tanggal_kontrak_mulai', (isset($pegawai->tanggal_kontrak_mulai) && $pegawai->tanggal_kontrak_mulai) ? \Carbon\Carbon::parse($pegawai->tanggal_kontrak_mulai)->format('Y-m-d') : '')"/>
                            </x-enterprise.form-group>
                        </x-enterprise.forms.field>

                        <x-enterprise.forms.field>
                            <x-enterprise.form-group label="Tanggal Berakhir Kontrak / Perjanjian Kerja">
                                <x-enterprise.date-picker name="tanggal_kontrak_selesai" :value="old('tanggal_kontrak_selesai', (isset($pegawai->tanggal_kontrak_selesai) && $pegawai->tanggal_kontrak_selesai) ? \Carbon\Carbon::parse($pegawai->tanggal_kontrak_selesai)->format('Y-m-d') : '')"/>
                            </x-enterprise.form-group>
                        </x-enterprise.forms.field>
                    </x-enterprise.forms.row>
                </div>
            </fieldset>
        </div>

        {{-- KHUSUS PNS: Pangkat Terakhir & Detail SK Pangkat (Tidak berlaku untuk PPPK & Non-ASN) --}}
        <div x-show="isPns">
            <fieldset x-bind:disabled="!isPns" class="border-0 p-0 m-0 min-w-0 w-full space-y-4">
                <x-enterprise.forms.row cols="2">
                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="TMT Pangkat Terakhir (Khusus PNS)">
                            <x-enterprise.date-picker name="tmt_pangkat_terakhir" :value="old('tmt_pangkat_terakhir', isset($pegawai->tmt_pangkat_terakhir) ? \Carbon\Carbon::parse($pegawai->tmt_pangkat_terakhir)->format('Y-m-d') : '')" x-model="tmtPangkatTerakhir" @change="recalculateMkg()" @input="recalculateMkg()"/>
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>

                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Upload SK Pangkat Terakhir (PDF/Gambar)">
                            <x-enterprise.file-upload name="file_sk_pangkat_terakhir" accept=".pdf,.jpg,.jpeg,.png"/>
                            @if(isset($pegawai->file_sk_pangkat_terakhir) && $pegawai->file_sk_pangkat_terakhir && $pegawai->file_sk_pangkat_terakhir !== '-')
                                <p class="text-xs text-gray-500 mt-1">File saat ini: <a href="{{ route('document.preview', ['path' => $pegawai->file_sk_pangkat_terakhir]) }}" target="_blank" class="text-blue-600 underline">Lihat Dokumen</a></p>
                            @endif
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>
                </x-enterprise.forms.row>

                <x-enterprise.forms.row cols="2">
                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Nomor SK Pangkat Terakhir">
                            <x-enterprise.input name="nomor_sk_pangkat_terakhir" :value="old('nomor_sk_pangkat_terakhir', $pegawai->nomor_sk_pangkat_terakhir ?? $activePangkat->nomor_sk ?? '')" placeholder="Masukkan Nomor SK Pangkat Terakhir..."/>
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>

                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Tanggal SK Pangkat Terakhir">
                            <x-enterprise.date-picker name="tanggal_sk_pangkat_terakhir" :value="old('tanggal_sk_pangkat_terakhir', (isset($pegawai->tanggal_sk_pangkat_terakhir) && $pegawai->tanggal_sk_pangkat_terakhir) ? \Carbon\Carbon::parse($pegawai->tanggal_sk_pangkat_terakhir)->format('Y-m-d') : ((isset($activePangkat->tanggal_sk) && $activePangkat->tanggal_sk) ? \Carbon\Carbon::parse($activePangkat->tanggal_sk)->format('Y-m-d') : ''))"/>
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>
                </x-enterprise.forms.row>
            </fieldset>
        </div>

        {{-- KHUSUS ASN (PNS & PPPK): KGB Terakhir & Batas Usia Pensiun (BUP) --}}
        <div x-show="isAsn">
            <fieldset x-bind:disabled="!isAsn" class="border-0 p-0 m-0 min-w-0 w-full space-y-4">
                <x-enterprise.forms.row cols="2">
                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="TMT KGB Terakhir (PNS & PPPK)">
                            <x-enterprise.date-picker name="tmt_kgb_terakhir" :value="old('tmt_kgb_terakhir', isset($pegawai->tmt_kgb_terakhir) ? \Carbon\Carbon::parse($pegawai->tmt_kgb_terakhir)->format('Y-m-d') : '')" x-model="tmtKgbTerakhir" @change="recalculateMkg()" @input="recalculateMkg()"/>
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>

                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Upload SK KGB Terakhir (PDF/Gambar)">
                            <x-enterprise.file-upload name="file_sk_kgb_terakhir" accept=".pdf,.jpg,.jpeg,.png"/>
                            @if(isset($pegawai->file_sk_kgb_terakhir) && $pegawai->file_sk_kgb_terakhir && $pegawai->file_sk_kgb_terakhir !== '-')
                                <p class="text-xs text-gray-500 mt-1">File saat ini: <a href="{{ route('document.preview', ['path' => $pegawai->file_sk_kgb_terakhir]) }}" target="_blank" class="text-blue-600 underline">Lihat Dokumen</a></p>
                            @endif
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>
                </x-enterprise.forms.row>

                <x-enterprise.forms.row cols="2">
                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Batas Usia Pensiun (BUP)">
                            <x-enterprise.select name="batas_usia_pensiun">
                                <option value="">Pilih BUP (Otomatis sesuai Jabatan jika kosong)</option>
                                <option value="56" @selected(old('batas_usia_pensiun', $pegawai->batas_usia_pensiun ?? '') == 56)>56 Tahun</option>
                                <option value="58" @selected(old('batas_usia_pensiun', $pegawai->batas_usia_pensiun ?? '') == 58)>58 Tahun (Tendik Pelaksana / Fungsional Pertama-Muda)</option>
                                <option value="60" @selected(old('batas_usia_pensiun', $pegawai->batas_usia_pensiun ?? '') == 60)>60 Tahun (Fungsional Ahli Madya / JPT / Kabag)</option>
                                <option value="65" @selected(old('batas_usia_pensiun', $pegawai->batas_usia_pensiun ?? '') == 65)>65 Tahun (Dosen: Asisten Ahli / Lektor / Lektor Kepala)</option>
                                <option value="70" @selected(old('batas_usia_pensiun', $pegawai->batas_usia_pensiun ?? '') == 70)>70 Tahun (Guru Besar / Profesor)</option>
                            </x-enterprise.select>
                            <span class="text-[11px] text-gray-500 mt-1 block">Otomatis dihitung dari tanggal lahir + BUP jika dikosongkan.</span>
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>

                    <x-enterprise.forms.field>
                        <x-enterprise.form-group label="Tanggal Pensiun (Manual Override)"
                            :hint="$canManage ? null : 'Override manual tanggal pensiun dikelola oleh Administrator Kepegawaian.'">
                            <x-enterprise.date-picker name="tanggal_pensiun" :disabled="!$canManage" :value="old('tanggal_pensiun', (isset($pegawai->tanggal_pensiun) && $pegawai->tanggal_pensiun) ? \Carbon\Carbon::parse($pegawai->tanggal_pensiun)->format('Y-m-d') : '')"/>
                        </x-enterprise.form-group>
                    </x-enterprise.forms.field>
                </x-enterprise.forms.row>
            </fieldset>
        </div>
    </div>

    {{-- Baris Foto Pegawai (Dapat diunggah oleh Admin maupun Pegawai Self-Service) --}}
    <div class="mt-4">
        <x-enterprise.forms.row cols="1">
            <x-enterprise.forms.field>
                <x-enterprise.form-group label="Foto Pegawai">
                    @if(isset($pegawai) && $pegawai->foto)
                        <div class="mb-2">
                            <img src="{{ $pegawai->foto_url }}" width="100" class="rounded border shadow-sm h-28 w-24 object-cover">
                            <span class="text-xs text-gray-500 block mt-1">Foto saat ini</span>
                        </div>
                    @endif
                    <x-enterprise.file-upload name="foto" accept="image/*"/>
                </x-enterprise.form-group>
            </x-enterprise.forms.field>
        </x-enterprise.forms.row>
    </div>

</x-enterprise.forms.section>
