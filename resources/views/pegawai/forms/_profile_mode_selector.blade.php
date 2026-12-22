<div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
    @if($canManage)
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3 px-1">
                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Langkah 1 — Pilih Kategori Pegawai:</span>
                <span class="text-xs text-blue-600 font-medium">Formulir otomatis menyesuaikan kolom sesuai Kategori &amp; Status</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3" id="category-selector-container">
                {{-- Kategori 1: Dosen --}}
                <button type="button"
                        id="btn-cat-dosen"
                        @click="setKategori('dosen')"
                        :class="isDosen
                            ? 'bg-blue-50 border-blue-600 text-blue-950 ring-2 ring-blue-500/20'
                            : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100 hover:border-slate-300'"
                        class="flex items-center gap-3.5 p-3.5 rounded-xl border-2 text-left cursor-pointer transition shadow-sm">
                    <div :class="isDosen ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-700'"
                         class="w-10 h-10 rounded-xl flex items-center justify-center text-lg shrink-0 font-bold">
                        👨‍🏫
                    </div>
                    <div>
                        <div class="font-bold text-sm">Dosen (Tenaga Pendidik)</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">NIDN/NUPTK, PAK, STR/SIP, Publikasi Ilmiah</div>
                    </div>
                </button>

                {{-- Kategori 2: Tendik --}}
                <button type="button"
                        id="btn-cat-tendik"
                        @click="setKategori('tendik')"
                        :class="isTendik
                            ? 'bg-emerald-50 border-emerald-600 text-emerald-950 ring-2 ring-emerald-500/20'
                            : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100 hover:border-slate-300'"
                        class="flex items-center gap-3.5 p-3.5 rounded-xl border-2 text-left cursor-pointer transition shadow-sm">
                    <div :class="isTendik ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700'"
                         class="w-10 h-10 rounded-xl flex items-center justify-center text-lg shrink-0 font-bold">
                        🧑‍💼
                    </div>
                    <div>
                        <div class="font-bold text-sm">Tenaga Kependidikan (Tendik)</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Administrasi, Arsiparis, PLP/Laboran, Teknisi</div>
                    </div>
                </button>

                {{-- Kategori 3: Non-ASN (PHL / ULP) --}}
                <button type="button"
                        id="btn-cat-phl"
                        @click="setKategori('non_asn')"
                        :class="isNonAsn
                            ? 'bg-amber-50 border-amber-600 text-amber-950 ring-2 ring-amber-500/20'
                            : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100 hover:border-slate-300'"
                        class="flex items-center gap-3.5 p-3.5 rounded-xl border-2 text-left cursor-pointer transition shadow-sm">
                    <div :class="isNonAsn ? 'bg-amber-600 text-white' : 'bg-slate-200 text-slate-700'"
                         class="w-10 h-10 rounded-xl flex items-center justify-center text-lg shrink-0 font-bold">
                        👷
                    </div>
                    <div>
                        <div class="font-bold text-sm">Non-ASN (PHL / ULP)</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Pegawai Harian Lepas &amp; Tenaga Kontrak Layanan</div>
                    </div>
                </button>
            </div>
        </div>

        {{-- Sumbu 2: Status ASN / Sub-Jenis Non-ASN --}}
        <div class="pt-3 border-t border-slate-100">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5 px-1">
                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider"
                      x-text="isAsn ? 'Langkah 2 — Pilih Status Kepegawaian ASN:' : 'Langkah 2 — Pilih Sub-Kategori Non-ASN:'"></span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold"
                      :class="isDosen ? 'bg-blue-100 text-blue-800' : (isTendik ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800')">
                    <span>Profil Aktif:</span>
                    <span x-text="activeProfileLabel"></span>
                </span>
            </div>

            {{-- Pilihan ASN: PNS vs PPPK --}}
            <div x-show="isAsn" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <button type="button"
                        id="btn-sub-pns"
                        @click="setSubStatus('PNS')"
                        :class="isPns
                            ? 'bg-indigo-50 border-indigo-600 text-indigo-950 ring-2 ring-indigo-500/20'
                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                        class="flex items-center justify-between gap-3 p-3 rounded-xl border-2 text-left cursor-pointer transition">
                    <div>
                        <div class="font-bold text-sm flex items-center gap-2">
                            <span>🏛️ PNS (Pegawai Negeri Sipil)</span>
                        </div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Golongan PNS (I/a–IV/e), KP 4 Thn, KARPEG, KGB 2 Thn, Satyalancana</div>
                    </div>
                    <span x-show="isPns" class="text-xs font-extrabold text-indigo-700 bg-indigo-100 px-2 py-0.5 rounded-full shrink-0">Dipilih</span>
                </button>

                <button type="button"
                        id="btn-sub-pppk"
                        @click="setSubStatus('PPPK')"
                        :class="isPppk
                            ? 'bg-teal-50 border-teal-600 text-teal-950 ring-2 ring-teal-500/20'
                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                        class="flex items-center justify-between gap-3 p-3 rounded-xl border-2 text-left cursor-pointer transition">
                    <div>
                        <div class="font-bold text-sm flex items-center gap-2">
                            <span>📄 PPPK (Perjanjian Kerja)</span>
                        </div>
                        <div class="text-[11px] text-slate-500 mt-0.5">NI PPPK (kode 21), Golongan I–XVII (Perpres 11/2024), Masa Perjanjian Kerja, KGB</div>
                    </div>
                    <span x-show="isPppk" class="text-xs font-extrabold text-teal-700 bg-teal-100 px-2 py-0.5 rounded-full shrink-0">Dipilih</span>
                </button>
            </div>

            {{-- Pilihan Non-ASN: PHL vs ULP --}}
            <div x-show="isNonAsn" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <button type="button"
                        id="btn-sub-phl"
                        @click="setSubStatus('PHL')"
                        :class="isPhl
                            ? 'bg-amber-50 border-amber-600 text-amber-950 ring-2 ring-amber-500/20'
                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                        class="flex items-center justify-between gap-3 p-3 rounded-xl border-2 text-left cursor-pointer transition">
                    <div>
                        <div class="font-bold text-sm">👷 PHL (Pegawai Harian Lepas)</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Format kode: PHL-FKP-XXX — Kontrak Kerja Fakultas</div>
                    </div>
                    <span x-show="isPhl" class="text-xs font-extrabold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full shrink-0">Dipilih</span>
                </button>

                <button type="button"
                        id="btn-sub-ulp"
                        @click="setSubStatus('ULP')"
                        :class="isUlp
                            ? 'bg-orange-50 border-orange-600 text-orange-950 ring-2 ring-orange-500/20'
                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                        class="flex items-center justify-between gap-3 p-3 rounded-xl border-2 text-left cursor-pointer transition">
                    <div>
                        <div class="font-bold text-sm">🧰 ULP (Tenaga Kontrak Layanan / ULP)</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Format kode: ULP-FKP-XXX — Kontrak Kerja ULP / Kebersihan / Layanan</div>
                    </div>
                    <span x-show="isUlp" class="text-xs font-extrabold text-orange-700 bg-orange-100 px-2 py-0.5 rounded-full shrink-0">Dipilih</span>
                </button>
            </div>
        </div>

        {{-- Banner Ringkasan Profil Aktif --}}
        <div id="category-status-banner"
             :class="isDosen
                ? 'bg-blue-50 border-blue-200 text-blue-900'
                : (isTendik ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900')"
             class="p-3 rounded-xl border text-xs font-semibold flex items-start gap-2.5">
            <span class="text-base leading-none" x-text="isDosen ? '👨‍🏫' : (isTendik ? '🧑‍💼' : '👷')"></span>
            <span x-text="activeProfileSummary"></span>
        </div>
    @else
        {{-- Tampilan Self-Service (Read-Only untuk Pegawai Biasa) --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center text-lg shrink-0">👤</div>
                <div>
                    <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Profil Kepegawaian Terdaftar (Pembaruan Mandiri / Self-Service)</div>
                    <div class="text-sm font-bold text-slate-900 mt-0.5">
                        {{ $existingPegawai?->profil_label ?? 'Pegawai SIKAP' }}
                        <span class="ml-2 font-mono text-xs font-semibold text-slate-600">({{ $existingPegawai?->nip ?? '-' }})</span>
                    </div>
                </div>
            </div>
            <div class="text-[11px] text-slate-600 bg-white px-3 py-1.5 rounded-lg border border-slate-200">
                NIP, Kategori/Status ASN, Status Pegawai &amp; Jabatan Struktural (Pimpinan) dikelola oleh Administrator Kepegawaian / Verifikasi SK.
            </div>
        </div>
    @endif

    {{-- Navigasi Cepat Antar Bagian Formulir (Disesuaikan Otomatis dengan Profil) --}}
    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 text-[11px] font-semibold">
        <span class="text-slate-400 mr-1">Lompat ke Bagian:</span>
        <a href="#section-pribadi" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">Identitas</a>
        <a href="#section-kontak" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">Kontak</a>
        <a href="#section-kepegawaian" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">Kepegawaian</a>
        <a href="#section-administrasi" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">Administrasi &amp; SK</a>
        @if($canManage)
            <a x-show="isPns" href="#section-pangkat" class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">Riwayat Pangkat</a>
        @endif
        <a href="#section-jabatan" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">Riwayat Jabatan</a>
        <a href="#section-penugasan" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">Penugasan Unit</a>
        <a href="#section-pendidikan" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">Pendidikan &amp; Diklat</a>
        <a href="#section-penghargaan-skp" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition"
           x-text="isAsn ? 'SKP &amp; Penghargaan' : 'Penghargaan'"></a>
        <a x-show="isDosen || showPublikasiTendik" href="#section-publikasi" class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 transition">Publikasi</a>
        @if($canManage)
            <a x-show="isAsn" href="#section-tugas-belajar" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">Tugas Belajar</a>
        @endif
    </div>
</div>
