<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
                    <span>🏖️</span> {{ ($isPegawaiOnly || ($showMine ?? false)) ? 'Permohonan Cuti Saya' : 'E-Cuti Pegawai (Monitoring Seluruh Cuti)' }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Layanan Mandiri Pengajuan Cuti Online &amp; Verifikasi Persetujuan Pimpinan — Mengacu UU No. 20/2023, PerBKN No. 24/2017 jo. 7/2021 (PNS) &amp; PerBKN No. 7/2022 (PPPK)
                </p>
            </div>

            <div class="flex items-center gap-2">
                {{-- Tombol Buku Cuti Mandiri / Pegawai --}}
                <a href="{{ route('pengajuan-cuti.buku-cuti') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-teal-300 bg-teal-50 px-3.5 py-2.5 text-xs font-semibold text-teal-800 shadow-xs hover:bg-teal-100 transition">
                    <span>📖</span> {{ Auth::user()->pegawai_id ? 'Buku Cuti Saya' : 'Buku Kendali Cuti' }}
                </a>

                {{-- Khusus Admin & Pimpinan / Eksekutif --}}
                @if(Auth::user()->hasRole(['admin', 'pimpinan']) || Auth::user()->canAccessExecutiveKepegawaianMenus())
                    <a href="{{ route('pengajuan-cuti.rekap-kuota') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-300 bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-800 shadow-xs hover:bg-indigo-100 transition">
                        <span>📊</span> Rekap Kuota Pegawai
                    </a>
                @endif

                @if(Auth::user()->hasRole('pimpinan') || Auth::user()->hasRole('admin') || Auth::user()->isAtasan())
                    <a href="{{ route('pengajuan-cuti.monitoring-pimpinan') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-purple-300 bg-purple-50 px-3.5 py-2.5 text-xs font-semibold text-purple-800 shadow-xs hover:bg-purple-100 transition">
                        <span>🏛️</span> Monitoring Pimpinan
                    </a>
                @endif

                {{-- Tombol SOP E-Cuti --}}
                <x-sop-modal title="SOP Pengajuan & Pemisahan Hak Cuti ASN (PNS vs PPPK)" 
                             buttonLabel="SOP & Syarat Cuti" 
                             badge="UU 20/2023 • PerBKN 7/2021 (PNS) & 7/2022 (PPPK)" 
                             color="amber">
                    <div class="space-y-4">
                        <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200">
                            <h4 class="font-bold text-amber-950 text-xs mb-1 flex items-center gap-1.5">
                                <x-icon name="calendar-off" class="w-4 h-4 text-amber-700" />
                                Dasar Hukum &amp; Pemisahan Hak Cuti PNS dan PPPK
                            </h4>
                            <p class="text-amber-900 text-[11px] leading-relaxed">
                                • <strong>Payung Hukum ASN</strong>: UU Nomor 20 Tahun 2023 tentang Aparatur Sipil Negara.<br>
                                • <strong>PNS (7 Jenis Cuti — PP No. 11/2017 jo. PP No. 17/2020; PerBKN No. 24/2017 jo. No. 7/2021)</strong>: Cuti Tahunan (12 hk), Cuti Besar (3 bln, MK ≥ 5 thn), Cuti Sakit, Cuti Melahirkan (3 bln), Cuti Alasan Penting / CAP (maks 1 bln), CLTN (maks 3 thn), dan Cuti Bersama.<br>
                                • <strong>PPPK (4 Jenis Cuti — PP No. 49/2018; Pasal 4 PerBKN No. 7/2022; SE MenPANRB No. 14/2023)</strong>: Hanya berhak atas <strong>Cuti Tahunan (12 hk), Cuti Sakit (maks 1 bln / kecelakaan kerja), Cuti Melahirkan (3 bln), dan Cuti Bersama</strong>. PPPK tidak memiliki Cuti Besar, CAP tersendiri, maupun CLTN. Keperluan mendesak keluarga inti sakit keras/meninggal atau pernikahan pertama bagi PPPK menggunakan <strong>Cuti Tahunan Pasal 9 (maks 6 hari kerja)</strong>.
                            </p>
                        </div>

                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-2 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-[10px]">1</span>
                                Syarat &amp; Berkas Bukti Dukung Utama
                            </h4>
                            <div class="space-y-2 ps-2 border-l-2 border-amber-200">
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Cuti Tahunan &amp; Pengecualian Pasal 9 PPPK</strong>
                                    <span class="text-slate-600 text-[11px]">Masa kerja minimal 1 tahun (12 hk). Akumulasi N-1 maks 18 hk (kontrak &gt; 2 thn), N-2 maks 24 hk (kontrak &gt; 3 thn). Khusus PPPK masa kerja &lt; 1 tahun dengan alasan mendesak Pasal 9 diberikan maks 6 hk (wajib Surat Rawat Inap jika keluarga sakit keras).</span>
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Cuti Sakit (Pasal 12 – 17)</strong>
                                    <span class="text-slate-600 text-[11px]">Sakit 1–14 hari wajib melampirkan Surat Keterangan Dokter. Bagi PPPK sakit &gt; 14 hari (maks 1 bulan) wajib melampirkan <strong>Surat Keterangan Dokter Pemerintah</strong>. Gugur kandungan maks 1,5 bulan.</span>
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Cuti Melahirkan (Pasal 18 – 19)</strong>
                                    <span class="text-slate-600 text-[11px]">Diberikan selama 3 bulan untuk kelahiran anak ke-1 s.d. ke-3 (bagi PPPK dihitung saat sudah berstatus PPPK). Melampirkan surat keterangan HPL dari dokter/bidan.</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-2 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px]">2</span>
                                Alur Verifikasi &amp; Persetujuan 4 Tahap (Elektronik &amp; Manual)
                            </h4>
                            <div class="space-y-2 ps-2 border-l-2 border-emerald-200">
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Tahap 1: Admin Screening Berkas &amp; Penomoran Surat</strong>
                                    <span class="text-slate-600 text-[11px]">Admin Kepegawaian memeriksa kelengkapan lampiran &amp; kuota cuti, menetapkan nomor surat dinas resmi, serta memilih metode pengesahan (<strong>TTE Elektronik</strong> atau <strong>TTD &amp; Paraf Manual/Basah</strong>).</span>
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Tahap 2: Paraf Koordinasi Ka Pokja Keu-Kepeg</strong>
                                    <span class="text-slate-600 text-[11px]">Ka Pokja Keuangan &amp; Kepegawaian memverifikasi tata naskah dan membubuhkan paraf koordinasi berjenjang.</span>
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Tahap 3: Pertimbangan Atasan Langsung (Bagian VI)</strong>
                                    <span class="text-slate-600 text-[11px]">Atasan langsung (Kabag Umum / Kajur / Dekan sesuai hierarki) memberikan pertimbangan menyetujui, mengubah, menangguhkan, atau menolak.</span>
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">Tahap 4: Keputusan Pejabat Yang Berwenang / PYBMC (Bagian VII) &amp; Arsip Final</strong>
                                    <span class="text-slate-600 text-[11px]">PYBMC (Wadek II / Dekan) menetapkan keputusan final. Pada jalur <strong>Elektronik</strong> dokumen otomatis terarsip dengan QR Code TTE; pada jalur <strong>Manual (Basah)</strong> formulir dicetak, ditandatangani &amp; diparaf basah, lalu <strong>diunggah scan finalnya (maks. 10 MB)</strong> ke arsip privat terproteksi RBAC.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-sop-modal>

                <a href="{{ route('pengajuan-cuti.create') }}"
                   class="inline-flex items-center rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow hover:bg-emerald-700 transition">
                    + Ajukan Cuti Baru
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full max-w-[1920px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-10 space-y-6">

            @if(session('success'))
                <div class="rounded-lg border border-green-300 bg-green-50 px-5 py-4 text-green-700 flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" class="text-green-700 font-bold hover:text-green-900" onclick="this.parentElement.remove()">×</button>
                </div>
            @endif

            @if(session('error'))
                <div class="rounded-lg border border-red-300 bg-red-50 px-5 py-4 text-red-700 flex items-center justify-between shadow-sm">
                    <span>{{ session('error') }}</span>
                    <button type="button" class="text-red-700 font-bold hover:text-red-900" onclick="this.parentElement.remove()">×</button>
                </div>
            @endif

            {{-- JIKA PEGAWAI BIASA ATAU TAB PERMOHONAN CUTI SAYA: TAMPILKAN KARTU KUOTA CUTI TAHUNAN (N, N-1, N-2) --}}
            @if(($isPegawaiOnly || ($showMine ?? false)) && $pegawai)
                @php
                    $catatanCutiIndex = $pegawai->getCatatanCutiTahunan((int) now()->year);
                    $isPppkIndex = $pegawai->isPppk();
                @endphp
                <x-enterprise.stat-grid :cols="3">
                    <x-enterprise.stat-card
                        :title="'Sisa Kuota Cuti Tahunan (Tahun ' . now()->year . ')'"
                        :value="$pegawai->sisa_cuti_tahunan"
                        suffix="/ 12 Hari Kerja"
                        icon="cuti"
                        color="emerald"
                        :trend="'Status: ' . $pegawai->status_asn_cuti"
                        trendDirection="up"
                        :subtitle="$isPppkIndex ? '4 Jenis Hak Cuti — Perbkn No. 7/2022' : '7 Jenis Hak Cuti ASN'"
                    >
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-600">
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200 font-semibold">
                                {{ $catatanCutiIndex['N']['label_tahun'] }}: <strong>{{ $catatanCutiIndex['N']['sisa_formatted'] }}</strong>
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200">
                                {{ $catatanCutiIndex['N-1']['label_tahun'] }}: <strong>{{ $catatanCutiIndex['N-1']['sisa_formatted'] }}</strong>
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200">
                                {{ $catatanCutiIndex['N-2']['label_tahun'] }}: <strong>{{ $catatanCutiIndex['N-2']['sisa_formatted'] }}</strong>
                            </span>
                        </div>
                    </x-enterprise.stat-card>

                    <x-enterprise.stat-card
                        title="Total Cuti Diajukan"
                        :value="$statistics['total'] ?? 0"
                        suffix="Permohonan"
                        icon="clipboard-list"
                        color="blue"
                        subtitle="Seluruh riwayat pengajuan cuti Anda"
                        :href="route('pengajuan-cuti.index', array_merge(request()->except(['status', 'hari_ini', 'cuti_khusus', 'page']), ($showMine ?? false) ? ['mine' => 1] : []))"
                        :active="!request('status') && !($hariIni ?? false)"
                    />

                    <x-enterprise.stat-card
                        title="Sedang Diproses"
                        :value="$statistics['menunggu'] ?? 0"
                        suffix="Permohonan"
                        icon="hourglass"
                        color="amber"
                        subtitle="Menunggu verifikasi & persetujuan"
                        :href="route('pengajuan-cuti.index', array_merge(request()->except(['hari_ini', 'cuti_khusus', 'page']), ($showMine ?? false) ? ['mine' => 1] : [], ['status' => request('status') === 'Menunggu Persetujuan' ? '' : 'Menunggu Persetujuan']))"
                        :active="request('status') === 'Menunggu Persetujuan'"
                    />
                </x-enterprise.stat-grid>
            @else
                {{-- STATISTIK UNTUK ADMIN & PIMPINAN (KLIKABLE UNTUK FILTER LANGSUNG) --}}
                @php
                    $kpiBaseParams = request()->except(['status', 'hari_ini', 'cuti_khusus', 'page', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page', 'non_asn_page']);
                @endphp
                <x-enterprise.stat-grid :cols="5">
                    <x-enterprise.stat-card
                        title="Total Pengajuan"
                        :value="$statistics['total'] ?? 0"
                        icon="clipboard-list"
                        color="slate"
                        :href="route('pengajuan-cuti.index', $kpiBaseParams)"
                        :active="!request('status') && !($hariIni ?? false)"
                    />

                    <x-enterprise.stat-card
                        title="Menunggu"
                        :value="$statistics['menunggu'] ?? 0"
                        icon="hourglass"
                        color="amber"
                        :href="route('pengajuan-cuti.index', array_merge($kpiBaseParams, ['status' => request('status') === 'Menunggu Persetujuan' ? '' : 'Menunggu Persetujuan']))"
                        :active="request('status') === 'Menunggu Persetujuan'"
                    />

                    <x-enterprise.stat-card
                        title="Disetujui"
                        :value="$statistics['disetujui'] ?? 0"
                        icon="check-circle"
                        color="emerald"
                        :href="route('pengajuan-cuti.index', array_merge($kpiBaseParams, ['status' => request('status') === 'Disetujui' ? '' : 'Disetujui']))"
                        :active="request('status') === 'Disetujui'"
                    />

                    <x-enterprise.stat-card
                        title="Ditolak"
                        :value="$statistics['ditolak'] ?? 0"
                        icon="x-circle"
                        color="rose"
                        :href="route('pengajuan-cuti.index', array_merge($kpiBaseParams, ['status' => request('status') === 'Ditolak' ? '' : 'Ditolak']))"
                        :active="request('status') === 'Ditolak'"
                    />

                    <x-enterprise.stat-card
                        title="Cuti Hari Ini"
                        :value="$statistics['hari_ini'] ?? 0"
                        icon="calendar-off"
                        color="blue"
                        :href="route('pengajuan-cuti.index', array_merge($kpiBaseParams, ['hari_ini' => ($hariIni ?? false) ? '' : '1']))"
                        :active="$hariIni ?? false"
                    />
                </x-enterprise.stat-grid>
            @endif

            {{-- PANEL RINGKASAN SYARAT, KETENTUAN & PEMISAHAN HAK CUTI PNS vs PPPK --}}
            @include('pengajuan-cuti._ringkasan_regulasi_bkn', ['defaultOpen' => false])

            {{-- RINGKASAN KATEGORI INTERAKTIF GAYA DUK (KHUSUS MONITORING SELURUH CUTI) --}}
            @if($isMonitoringMode ?? false)
                <x-enterprise.stat-grid :cols="4">
                    <x-enterprise.stat-card
                        title="PENGAJUAN DOSEN PNS"
                        :value="$dukCounts['dosen_pns'] ?? 0"
                        color="purple"
                        icon="academic"
                        :href="route('pengajuan-cuti.index', array_merge(request()->except(['filter', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']), ['filter' => ($filter ?? '') === 'dosen_pns' ? '' : 'dosen_pns']))"
                        :active="($filter ?? '') === 'dosen_pns'"
                    />

                    <x-enterprise.stat-card
                        title="PENGAJUAN DOSEN PPPK"
                        :value="$dukCounts['dosen_pppk'] ?? 0"
                        color="purple"
                        icon="academic"
                        :href="route('pengajuan-cuti.index', array_merge(request()->except(['filter', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']), ['filter' => ($filter ?? '') === 'dosen_pppk' ? '' : 'dosen_pppk']))"
                        :active="($filter ?? '') === 'dosen_pppk'"
                    />

                    <x-enterprise.stat-card
                        title="PENGAJUAN TENDIK PNS"
                        :value="$dukCounts['tendik_pns'] ?? 0"
                        color="green"
                        icon="briefcase"
                        :href="route('pengajuan-cuti.index', array_merge(request()->except(['filter', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']), ['filter' => ($filter ?? '') === 'tendik_pns' ? '' : 'tendik_pns']))"
                        :active="($filter ?? '') === 'tendik_pns'"
                    />

                    <x-enterprise.stat-card
                        title="PENGAJUAN TENDIK PPPK"
                        :value="$dukCounts['tendik_pppk'] ?? 0"
                        color="amber"
                        icon="user-group"
                        :href="route('pengajuan-cuti.index', array_merge(request()->except(['filter', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']), ['filter' => ($filter ?? '') === 'tendik_pppk' ? '' : 'tendik_pppk']))"
                        :active="($filter ?? '') === 'tendik_pppk'"
                    />
                </x-enterprise.stat-grid>

                {{-- PILL RINGKASAN CEPAT JALUR PENGESAHAN (TTE vs MANUAL & KELENGKAPAN ARSIP) --}}
                @php
                    $metodeBaseParams = request()->except(['metode_ttd', 'status_arsip', 'page', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page', 'non_asn_page']);
                @endphp
                <div class="flex flex-wrap items-center gap-2 bg-white border border-slate-200 rounded-xl px-4 py-2.5 shadow-2xs text-xs">
                    <span class="font-bold text-slate-600 uppercase tracking-wider text-[11px] mr-1">Jalur Pengesahan:</span>
                    <a href="{{ route('pengajuan-cuti.index', array_merge($metodeBaseParams, ['metode_ttd' => ($metodeTtd ?? '') === 'elektronik' ? '' : 'elektronik'])) }}"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold border transition {{ ($metodeTtd ?? '') === 'elektronik' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' }}">
                        <span>⚡ TTE Elektronik</span>
                        <span class="font-mono">({{ $metodeSummary['elektronik'] ?? 0 }})</span>
                    </a>
                    <a href="{{ route('pengajuan-cuti.index', array_merge($metodeBaseParams, ['metode_ttd' => ($metodeTtd ?? '') === 'manual' ? '' : 'manual'])) }}"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold border transition {{ ($metodeTtd ?? '') === 'manual' ? 'bg-amber-600 text-white border-amber-600' : 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100' }}">
                        <span>✍️ TTD Manual</span>
                        <span class="font-mono">({{ $metodeSummary['manual'] ?? 0 }})</span>
                    </a>
                    <a href="{{ route('pengajuan-cuti.index', array_merge($metodeBaseParams, ['status_arsip' => ($statusArsip ?? '') === 'terarsip' ? '' : 'terarsip'])) }}"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold border transition {{ ($statusArsip ?? '') === 'terarsip' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-indigo-50 text-indigo-800 border-indigo-200 hover:bg-indigo-100' }}">
                        <span>✓ Arsip Final Lengkap</span>
                        <span class="font-mono">({{ $metodeSummary['terarsip'] ?? 0 }})</span>
                    </a>
                    <a href="{{ route('pengajuan-cuti.index', array_merge($metodeBaseParams, ['status_arsip' => ($statusArsip ?? '') === 'belum_scan' ? '' : 'belum_scan'])) }}"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold border transition {{ ($statusArsip ?? '') === 'belum_scan' ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100' }}">
                        <span>📎 Manual Perlu Scan</span>
                        <span class="font-mono">({{ $metodeSummary['belum_scan'] ?? 0 }})</span>
                    </a>
                </div>
            @endif

            {{-- FILTER & PENCARIAN --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="p-5 border-b border-gray-100 space-y-3">
                    <form method="GET" action="{{ route('pengajuan-cuti.index') }}">
                        @if($showMine ?? false)
                            <input type="hidden" name="mine" value="1">
                        @endif
                        @if($hariIni ?? false)
                            <input type="hidden" name="hari_ini" value="1">
                        @endif
                        @if($cutiKhusus ?? false)
                            <input type="hidden" name="cuti_khusus" value="1">
                        @endif
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                            <div class="{{ ($isMonitoringMode ?? false) ? 'md:col-span-2' : 'md:col-span-5' }}">
                                <input type="text" name="search" value="{{ request('search') }}"
                                       placeholder="Cari Alasan / Nomor Surat / Nama / NIP..."
                                       class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">
                            </div>

                            @if($isMonitoringMode ?? false)
                                <div class="md:col-span-2">
                                    <select name="filter" class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">
                                        <option value="">Semua Kelompok ({{ $dukCounts['total'] ?? 0 }})</option>
                                        <option value="dosen_pns" @selected(($filter ?? '') === 'dosen_pns')>I. Dosen PNS ({{ $dukCounts['dosen_pns'] ?? 0 }})</option>
                                        <option value="dosen_pppk" @selected(($filter ?? '') === 'dosen_pppk')>II. Dosen PPPK ({{ $dukCounts['dosen_pppk'] ?? 0 }})</option>
                                        <option value="tendik_pns" @selected(($filter ?? '') === 'tendik_pns')>III. Tendik PNS ({{ $dukCounts['tendik_pns'] ?? 0 }})</option>
                                        <option value="tendik_pppk" @selected(($filter ?? '') === 'tendik_pppk')>IV. Tendik PPPK ({{ $dukCounts['tendik_pppk'] ?? 0 }})</option>
                                    </select>
                                </div>

                                <div class="md:col-span-2">
                                    <select name="unit_kerja_id" class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">
                                        <option value="">Semua Unit Kerja</option>
                                        @foreach($unitKerjaList ?? [] as $uk)
                                            <option value="{{ $uk->id }}" @selected(($unitKerjaId ?? null) == $uk->id)>{{ $uk->nama_unit }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="{{ ($isMonitoringMode ?? false) ? 'md:col-span-2' : 'md:col-span-3' }}">
                                <select name="jenis" class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">
                                    <option value="">Semua Jenis Cuti</option>
                                    <option value="Cuti Tahunan" @selected(request('jenis') == 'Cuti Tahunan')>Cuti Tahunan</option>
                                    <option value="Cuti Sakit" @selected(request('jenis') == 'Cuti Sakit')>Cuti Sakit</option>
                                    <option value="Cuti Melahirkan" @selected(request('jenis') == 'Cuti Melahirkan')>Cuti Melahirkan</option>
                                    <option value="Cuti Bersama" @selected(request('jenis') == 'Cuti Bersama')>Cuti Bersama</option>
                                    <option value="Cuti Alasan Penting" @selected(in_array(request('jenis'), ['Cuti Alasan Penting', 'Cuti Karena Alasan Penting']))>Cuti Alasan Penting</option>
                                    <option value="Cuti Besar" @selected(request('jenis') == 'Cuti Besar')>Cuti Besar</option>
                                    <option value="Cuti di Luar Tanggungan Negara" @selected(request('jenis') == 'Cuti di Luar Tanggungan Negara')>CLTN</option>
                                </select>
                            </div>

                            <div class="{{ ($isMonitoringMode ?? false) ? 'md:col-span-1' : 'md:col-span-2' }}">
                                <select name="status" class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">
                                    <option value="">Semua Status</option>
                                    <option value="Menunggu Persetujuan" @selected(request('status') == 'Menunggu Persetujuan')>Menunggu</option>
                                    <option value="Disetujui" @selected(request('status') == 'Disetujui')>Disetujui</option>
                                    <option value="Ditolak" @selected(request('status') == 'Ditolak')>Ditolak</option>
                                    <option value="Dibatalkan" @selected(request('status') == 'Dibatalkan')>Dibatalkan</option>
                                </select>
                            </div>

                            @if($isMonitoringMode ?? false)
                                <div class="md:col-span-1">
                                    <select name="tahun" class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">
                                        <option value="">Thn</option>
                                        @for($y = now()->year + 1; $y >= 2024; $y--)
                                            <option value="{{ $y }}" @selected(($tahun ?? null) == $y)>{{ $y }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <select name="metode_ttd" class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">
                                        <option value="">Semua Metode</option>
                                        <option value="elektronik" @selected(($metodeTtd ?? '') === 'elektronik')>⚡ TTE Elektronik</option>
                                        <option value="manual" @selected(($metodeTtd ?? '') === 'manual')>✍️ TTD Manual</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <select name="status_arsip" class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">
                                        <option value="">Semua Arsip</option>
                                        <option value="terarsip" @selected(($statusArsip ?? '') === 'terarsip')>✓ Terarsip Final</option>
                                        <option value="belum_scan" @selected(($statusArsip ?? '') === 'belum_scan')>📎 Manual Belum Scan</option>
                                    </select>
                                </div>
                            @endif

                            <div class="md:col-span-2 flex gap-2">
                                <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-sm font-semibold py-2 px-3 transition">
                                    Filter
                                </button>
                                @if(request()->hasAny(['search', 'jenis', 'status', 'filter', 'tahun', 'unit_kerja_id', 'hari_ini', 'cuti_khusus', 'metode_ttd', 'status_arsip']))
                                    <a href="{{ route('pengajuan-cuti.index', ($showMine ?? false) ? ['mine' => 1] : []) }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-lg text-sm transition">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>

                    @if(($isMonitoringMode ?? false) && (!empty($filter) || !empty($tahun) || !empty($unitKerjaId) || ($hariIni ?? false) || ($cutiKhusus ?? false) || !empty($metodeTtd) || !empty($statusArsip)))
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-blue-50 border border-blue-200 px-4 py-2 rounded-lg text-xs text-blue-800 font-medium">
                            <div class="flex flex-wrap items-center gap-2">
                                <span>Filter Aktif:</span>
                                @if(!empty($filter))
                                    <span class="px-2 py-0.5 rounded bg-white border border-blue-200 font-bold">{{ strtoupper(str_replace('_', ' ', $filter)) }}</span>
                                @endif
                                @if(!empty($tahun))
                                    <span class="px-2 py-0.5 rounded bg-white border border-blue-200 font-bold">Tahun: {{ $tahun }}</span>
                                @endif
                                @if(!empty($unitKerjaId))
                                    @php $activeUnit = ($unitKerjaList ?? collect())->firstWhere('id', $unitKerjaId); @endphp
                                    <span class="px-2 py-0.5 rounded bg-white border border-blue-200 font-bold">Unit: {{ $activeUnit?->nama_unit ?? '#' . $unitKerjaId }}</span>
                                @endif
                                @if(!empty($metodeTtd))
                                    <span class="px-2 py-0.5 rounded bg-white border border-blue-200 font-bold">Metode: {{ $metodeTtd === 'manual' ? 'TTD Manual' : 'TTE Elektronik' }}</span>
                                @endif
                                @if(!empty($statusArsip))
                                    <span class="px-2 py-0.5 rounded bg-white border border-blue-200 font-bold">Arsip: {{ $statusArsip === 'belum_scan' ? 'Manual Belum Scan' : 'Terarsip Final' }}</span>
                                @endif
                                @if($hariIni ?? false)
                                    <span class="px-2 py-0.5 rounded bg-white border border-blue-200 font-bold">Sedang Cuti Hari Ini</span>
                                @endif
                                @if($cutiKhusus ?? false)
                                    <span class="px-2 py-0.5 rounded bg-white border border-blue-200 font-bold">Cuti Khusus &amp; Durasi Panjang</span>
                                @endif
                            </div>
                            <a href="{{ route('pengajuan-cuti.index') }}" class="text-blue-700 underline font-bold hover:text-blue-900">
                                Tampilkan Semua Data
                            </a>
                        </div>
                    @endif
                </div>

                @if(!($isMonitoringMode ?? false))
                {{-- TABEL DATA PENGAJUAN CUTI (MODE PERMOHONAN SAYA / PEGAWAI) --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-600">
                        <thead class="text-xs uppercase bg-gray-50 text-gray-600 border-b border-gray-200">
                            <tr>
                                <th class="py-3.5 px-4 text-center w-12">No</th>
                                @if(!$isPegawaiOnly)
                                    <th class="py-3.5 px-4">Pegawai</th>
                                @endif
                                <th class="py-3.5 px-4">Jenis Cuti</th>
                                <th class="py-3.5 px-4 min-w-[180px]">Tgl Pengajuan &amp; Pelaksanaan</th>
                                <th class="py-3.5 px-4 text-center">Durasi</th>
                                <th class="py-3.5 px-4">Alasan</th>
                                <th class="py-3.5 px-4 text-center min-w-[205px]">Status, Metode &amp; Dokumen</th>
                                <th class="py-3.5 px-4 text-center w-36">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($data as $row)
                                @php
                                    $metaSelf = $multiLeaveMeta[$row->id] ?? null;
                                    $dokSelf  = $row->dokumen_status_info;
                                @endphp
                                <tr class="hover:bg-gray-50/70 transition">
                                    <td class="py-3 px-4 text-center text-gray-400 font-mono">
                                        {{ ($data->currentPage() - 1) * $data->perPage() + $loop->iteration }}
                                    </td>
                                    @if(!$isPegawaiOnly)
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-1.5 font-bold text-gray-900">
                                                <a href="{{ $row->pegawai_id ? route('pegawai.show', $row->pegawai_id) : '#' }}" class="hover:text-emerald-600">
                                                    {{ $row->pegawai?->nama_lengkap ?? $row->pegawai?->nama ?? '-' }}
                                                </a>
                                                @if($row->pegawai)
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase {{ $row->pegawai->isPppk() ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                                        {{ $row->pegawai->status_asn_cuti }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-gray-500 font-mono">NIP. {{ $row->pegawai?->nip ?? '-' }}</div>
                                            @if($row->pegawai)
                                                <div class="text-[11px] text-gray-600 mt-0.5">{{ $row->pegawai->unit_kerja_tampil }} — {{ $row->pegawai->jabatan_tampil }}</div>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="py-3 px-4 font-semibold text-gray-800">
                                        <div>{{ $row->jenis_cuti }}</div>
                                        @if($row->nomor_surat)
                                            <div class="text-[11px] text-gray-500 font-mono mt-0.5">No: {{ $row->nomor_surat }}</div>
                                        @endif
                                        @if($metaSelf && $metaSelf['total'] > 1)
                                            <span class="mt-1 inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                                Ke-{{ $metaSelf['seq'] }}/{{ $metaSelf['total'] }} di {{ $metaSelf['tahun'] }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="text-[11px] text-slate-500">
                                            <span class="font-semibold text-slate-600">Ajuan:</span>
                                            <span class="font-mono">{{ $row->created_at ? $row->created_at->translatedFormat('d M Y') : '-' }}</span>
                                        </div>
                                        <div class="text-xs font-semibold text-gray-900 mt-0.5">
                                            {{ $row->tanggal_mulai ? $row->tanggal_mulai->translatedFormat('d M Y') : '-' }} s.d.
                                            {{ $row->tanggal_selesai ? $row->tanggal_selesai->translatedFormat('d M Y') : '-' }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="inline-block px-2 py-1 rounded bg-gray-100 text-gray-800 text-xs font-bold font-mono">
                                            {{ $row->jumlah_hari }} Hari
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 max-w-xs truncate" title="{{ $row->alasan }}">
                                        {{ $row->alasan }}
                                    </td>
                                    <td class="py-3 px-4">
                                        @php
                                            $isApprSelf = $row->is_approved;
                                            $isManSelf  = $row->is_manual_metode;
                                            $s1 = !empty($row->created_at);
                                            $s2 = !empty($row->verifikasi_admin_at) || $isApprSelf;
                                            $s3 = !empty($row->paraf_kapokja_at) || $isApprSelf;
                                            $s4 = !empty($row->pertimbangan_atasan_at) || (!empty($row->pertimbangan_atasan) && $row->pertimbangan_atasan !== 'Menunggu Persetujuan') || $isApprSelf;
                                            $s5 = $isApprSelf || strtolower($row->status) === 'ditolak' || !empty($row->approved_at);
                                            $isDitolakCuti = strtolower($row->status) === 'ditolak';
                                            $isBatalSelf   = strtolower($row->status) === 'dibatalkan';
                                            $totalCompletedCuti = (int)$s1 + (int)$s2 + (int)$s3 + (int)$s4 + (int)$s5;
                                            $pctCuti = round(($totalCompletedCuti / 5) * 100);
                                        @endphp
                                        <div class="space-y-1.5 min-w-[185px]">
                                            <div class="flex flex-wrap items-center justify-between gap-1">
                                                <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $row->status_badge_class }}">
                                                    {{ $row->status_label ?? $row->status }}
                                                </span>
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $isManSelf ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                                    {{ $isManSelf ? '✍️ Manual' : '⚡ TTE' }}
                                                </span>
                                            </div>

                                            <div class="flex items-center justify-between gap-1">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $dokSelf['class'] }}" title="{{ $dokSelf['label'] }}">
                                                    {{ $dokSelf['short'] }}
                                                </span>
                                                @if(!$isManSelf || !$isApprSelf)
                                                    <span class="text-[10px] font-mono font-bold {{ $isDitolakCuti ? 'text-rose-600' : ($isApprSelf ? 'text-emerald-700' : 'text-teal-700') }}">
                                                        {{ $isApprSelf ? '100%' : $pctCuti . '%' }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if($isApprSelf && $isManSelf)
                                                <div class="h-1.5 w-full rounded-full {{ $row->has_scan_final ? 'bg-emerald-500' : 'bg-amber-400' }}"></div>
                                                <div class="text-[10px] {{ $row->has_scan_final ? 'text-emerald-700 font-semibold' : 'text-amber-800 font-semibold' }}">
                                                    {{ $row->has_scan_final ? '✓ Scan TTD Basah Terarsip' : '⚠️ Menunggu Upload Scan Admin' }}
                                                </div>
                                            @elseif($isManSelf && !$isDitolakCuti && !$isBatalSelf)
                                                <div class="text-[10px] text-amber-800">
                                                    Cetak PDF → TTD basah → Serahkan ke Admin
                                                </div>
                                            @elseif(!$isBatalSelf)
                                                {{-- Segmented 5-Step Visual Progress Bar --}}
                                                <div class="flex items-center gap-1">
                                                    <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s1 ? 'bg-emerald-500' : 'bg-slate-200') }}" title="1. Diajukan Pegawai"></div>
                                                    <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s2 ? 'bg-emerald-500' : ($s1 ? 'bg-teal-500 animate-pulse' : 'bg-slate-200')) }}" title="2. Admin Screening"></div>
                                                    <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s3 ? 'bg-emerald-500' : ($s2 ? 'bg-teal-500 animate-pulse' : 'bg-slate-200')) }}" title="3. Paraf Pokja"></div>
                                                    <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s4 ? 'bg-emerald-500' : ($s3 ? 'bg-teal-500 animate-pulse' : 'bg-slate-200')) }}" title="4. Atasan Langsung"></div>
                                                    <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s5 ? 'bg-emerald-500' : ($s4 ? 'bg-teal-500 animate-pulse' : 'bg-slate-200')) }}" title="5. TTE PYBMC"></div>
                                                </div>

                                                {{-- Step Labels --}}
                                                <div class="flex items-center gap-1 text-[10px] text-slate-500">
                                                    <span class="{{ $s2 ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">Admin {{ $s2 ? '✓' : '⏳' }}</span>
                                                    <span class="text-slate-300">›</span>
                                                    <span class="{{ $s3 ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">Pokja {{ $s3 ? '✓' : '⏳' }}</span>
                                                    <span class="text-slate-300">›</span>
                                                    <span class="{{ $s4 ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">Atasan {{ $s4 ? '✓' : '⏳' }}</span>
                                                    <span class="text-slate-300">›</span>
                                                    <span class="{{ $s5 ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">PYBMC {{ $s5 ? '✓' : '⏳' }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1">
                                            <a href="{{ route('pengajuan-cuti.show', $row->id) }}"
                                               class="p-1.5 text-blue-600 hover:bg-blue-50 rounded transition" title="Lihat Detail & Persetujuan">
                                                🔍
                                            </a>
                                            @if($row->has_scan_final)
                                                <a href="{{ route('pengajuan-cuti.arsip-final', $row->id) }}" target="_blank"
                                                   class="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded transition" title="Lihat Scan TTD Basah Final">
                                                    📎
                                                </a>
                                            @endif
                                            <a href="{{ route('pengajuan-cuti.cetak-pdf', $row->id) }}" target="_blank"
                                               class="p-1.5 text-emerald-600 hover:bg-emerald-50 rounded transition" title="Cetak Formulir Cuti BKN">
                                                📄
                                            </a>
                                            @if(Auth::user()->hasRole('admin'))
                                                <form action="{{ route('pengajuan-cuti.destroy', $row->id) }}" method="POST"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus data cuti ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-1.5 text-red-600 hover:bg-red-50 rounded transition" title="Hapus">
                                                        🗑️
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isPegawaiOnly ? 7 : 8 }}" class="py-8 text-center text-gray-500 italic">
                                        Belum ada riwayat permohonan cuti.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($data->total() > 0)
                    <div class="p-4 border-t border-gray-100">
                        {{ $data->links() }}
                    </div>
                @endif
                @endif
            </div>

            {{-- TABEL TERKELOMPOK GAYA DUK (MODE MONITORING SELURUH CUTI) --}}
            @if($isMonitoringMode ?? false)
                <div class="space-y-6">
                    @if((empty($filter) && ($dukCounts['dosen_pns'] ?? 0) > 0) || ($filter ?? '') === 'dosen_pns')
                        @include('pengajuan-cuti._cuti_monitoring_table', [
                            'items'           => $dosenPnsCuti,
                            'multiLeaveMeta'  => $multiLeaveMeta ?? [],
                            'sectionTitle'    => 'I. PENGAJUAN CUTI DOSEN PNS',
                            'sectionSubtitle' => 'Tenaga Pendidik PNS (7 Hak Cuti — PerBKN 24/2017 jo. 7/2021)',
                            'icon'            => '👨‍🏫',
                            'accent'          => 'blue',
                            'emptyText'       => 'Belum ada riwayat pengajuan cuti Dosen PNS yang sesuai filter.',
                        ])
                    @endif

                    @if((empty($filter) && ($dukCounts['dosen_pppk'] ?? 0) > 0) || ($filter ?? '') === 'dosen_pppk')
                        @include('pengajuan-cuti._cuti_monitoring_table', [
                            'items'           => $dosenPppkCuti,
                            'multiLeaveMeta'  => $multiLeaveMeta ?? [],
                            'sectionTitle'    => 'II. PENGAJUAN CUTI DOSEN PPPK',
                            'sectionSubtitle' => 'Tenaga Pendidik PPPK (4 Hak Cuti — PerBKN 7/2022)',
                            'icon'            => '🎓',
                            'accent'          => 'purple',
                            'emptyText'       => 'Belum ada riwayat pengajuan cuti Dosen PPPK yang sesuai filter.',
                        ])
                    @endif

                    @if((empty($filter) && ($dukCounts['tendik_pns'] ?? 0) > 0) || ($filter ?? '') === 'tendik_pns')
                        @include('pengajuan-cuti._cuti_monitoring_table', [
                            'items'           => $tendikPnsCuti,
                            'multiLeaveMeta'  => $multiLeaveMeta ?? [],
                            'sectionTitle'    => 'III. PENGAJUAN CUTI TENDIK PNS',
                            'sectionSubtitle' => 'Tenaga Kependidikan PNS (7 Hak Cuti — PerBKN 24/2017 jo. 7/2021)',
                            'icon'            => '💼',
                            'accent'          => 'emerald',
                            'emptyText'       => 'Belum ada riwayat pengajuan cuti Tendik PNS yang sesuai filter.',
                        ])
                    @endif

                    @if((empty($filter) && ($dukCounts['tendik_pppk'] ?? 0) > 0) || ($filter ?? '') === 'tendik_pppk')
                        @include('pengajuan-cuti._cuti_monitoring_table', [
                            'items'           => $tendikPppkCuti,
                            'multiLeaveMeta'  => $multiLeaveMeta ?? [],
                            'sectionTitle'    => 'IV. PENGAJUAN CUTI TENDIK PPPK',
                            'sectionSubtitle' => 'Tenaga Kependidikan PPPK (4 Hak Cuti — PerBKN 7/2022)',
                            'icon'            => '🏢',
                            'accent'          => 'amber',
                            'emptyText'       => 'Belum ada riwayat pengajuan cuti Tendik PPPK yang sesuai filter.',
                        ])
                    @endif

                    @if((empty($filter) && ($dukCounts['non_asn'] ?? 0) > 0) || ($filter ?? '') === 'non_asn')
                        @include('pengajuan-cuti._cuti_monitoring_table', [
                            'items'           => $nonAsnCuti,
                            'multiLeaveMeta'  => $multiLeaveMeta ?? [],
                            'sectionTitle'    => 'V. PENGAJUAN IZIN / CUTI NON-ASN (PHL / ULP)',
                            'sectionSubtitle' => 'Pegawai Kontrak / Harian Lepas Unit Kerja',
                            'icon'            => '📋',
                            'accent'          => 'slate',
                            'emptyText'       => 'Belum ada riwayat pengajuan cuti/izin Non-ASN yang sesuai filter.',
                        ])
                    @endif

                    @if(empty($filter) && ($dukCounts['total'] ?? 0) === 0)
                        <div class="bg-white rounded-xl border border-gray-200 p-8 text-center text-gray-500 italic text-sm">
                            Belum ada riwayat permohonan cuti yang sesuai filter.
                        </div>
                    @endif
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
