<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
                    <span>📊</span> Rekapitulasi Kuota Cuti Pegawai (N, N-1, N-2)
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Pengelolaan Saldo &amp; Monitoring Kuota Cuti ASN — Mengacu UU No. 20/2023, PerBKN No. 24/2017 jo. 7/2021 (PNS) &amp; PerBKN No. 7/2022 (PPPK)
                </p>
            </div>

            @php $canEdit = $canEditKuota ?? Auth::user()->hasRole('admin'); @endphp
            <div class="flex items-center gap-2" x-data="{ openBulkInitModal: false, openExportMenu: false }">
                @if($canEdit)
                    <button type="button" @click="openBulkInitModal = true"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-semibold shadow-xs transition">
                        <span>⚡</span> Inisialisasi Kuota Massal ({{ $tahun }})
                    </button>
                @endif

                {{-- Dropdown Sub-Menu Ekspor Rekap PDF (Gabungan & Per Tabel I-IV) --}}
                <div class="relative" @click.outside="openExportMenu = false" @keydown.escape.window="openExportMenu = false">
                    <button type="button" @click="openExportMenu = !openExportMenu"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-xs transition">
                        <span>📄</span>
                        <span>Ekspor Rekap PDF</span>
                        <svg class="w-3.5 h-3.5 transition-transform" :class="openExportMenu ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    @php
                        $pdfBaseParams = request()->except(['filter', 'jenis_pegawai', 'status_asn', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']);
                        $pdfBaseParams['tahun'] = $tahun;
                    @endphp
                    <div x-show="openExportMenu" x-cloak
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         class="absolute right-0 mt-2 w-80 rounded-xl bg-white shadow-xl border border-slate-200 py-1.5 z-40 text-xs">
                        <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100">
                            Pilih Ekspor PDF (Tahun {{ $tahun }})
                        </div>
                        <a href="{{ route('pengajuan-cuti.rekap-kuota.export-pdf', $pdfBaseParams) }}" target="_blank"
                           @click="openExportMenu = false"
                           class="flex items-center justify-between px-3 py-2 text-slate-800 hover:bg-emerald-50 hover:text-emerald-800 font-semibold transition">
                            <span>📑 Semua Kelompok ASN (Gabungan I–IV)</span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px]">{{ $statistics['total_asn'] }}</span>
                        </a>
                        <div class="my-1 border-t border-slate-100"></div>
                        <a href="{{ route('pengajuan-cuti.rekap-kuota.export-pdf', array_merge($pdfBaseParams, ['filter' => 'dosen_pns'])) }}" target="_blank"
                           @click="openExportMenu = false"
                           class="flex items-center justify-between px-3 py-2 text-slate-700 hover:bg-blue-50 hover:text-blue-800 transition">
                            <span>👨‍🏫 I. Rekapitulasi Kuota Cuti Dosen PNS</span>
                            <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 font-mono text-[10px] font-bold">{{ $statistics['dosen_pns'] }}</span>
                        </a>
                        <a href="{{ route('pengajuan-cuti.rekap-kuota.export-pdf', array_merge($pdfBaseParams, ['filter' => 'dosen_pppk'])) }}" target="_blank"
                           @click="openExportMenu = false"
                           class="flex items-center justify-between px-3 py-2 text-slate-700 hover:bg-purple-50 hover:text-purple-800 transition">
                            <span>🎓 II. Rekapitulasi Kuota Cuti Dosen PPPK</span>
                            <span class="px-1.5 py-0.5 rounded bg-purple-100 text-purple-800 font-mono text-[10px] font-bold">{{ $statistics['dosen_pppk'] }}</span>
                        </a>
                        <a href="{{ route('pengajuan-cuti.rekap-kuota.export-pdf', array_merge($pdfBaseParams, ['filter' => 'tendik_pns'])) }}" target="_blank"
                           @click="openExportMenu = false"
                           class="flex items-center justify-between px-3 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 transition">
                            <span>💼 III. Rekapitulasi Kuota Cuti Tendik PNS</span>
                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono text-[10px] font-bold">{{ $statistics['tendik_pns'] }}</span>
                        </a>
                        <a href="{{ route('pengajuan-cuti.rekap-kuota.export-pdf', array_merge($pdfBaseParams, ['filter' => 'tendik_pppk'])) }}" target="_blank"
                           @click="openExportMenu = false"
                           class="flex items-center justify-between px-3 py-2 text-slate-700 hover:bg-amber-50 hover:text-amber-900 transition">
                            <span>🏢 IV. Rekapitulasi Kuota Cuti Tendik PPPK</span>
                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-mono text-[10px] font-bold">{{ $statistics['tendik_pppk'] }}</span>
                        </a>
                    </div>
                </div>

                <a href="{{ route('pengajuan-cuti.index') }}"
                   class="inline-flex items-center px-3.5 py-2 border border-gray-300 shadow-xs text-xs font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 transition">
                    ← Kembali ke E-Cuti
                </a>

                {{-- Modal Bulk Init (Khusus Admin) --}}
                @if($canEdit)
                <div x-show="openBulkInitModal" x-cloak
                     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
                     @keydown.escape.window="openBulkInitModal = false">
                    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 text-left border border-slate-200"
                         @click.away="openBulkInitModal = false">
                        <h3 class="text-base font-bold text-slate-800 mb-2 flex items-center gap-2">
                            <span>⚡</span> Inisialisasi Saldo Kuota Awal Otomatis
                        </h3>
                        <p class="text-xs text-slate-600 mb-4 leading-relaxed">
                            Fitur ini akan membuat record kuota cuti tahunan (default 12 hari kerja) untuk seluruh pegawai ASN (PNS &amp; PPPK) berstatus Aktif yang belum memiliki record kuota pada tahun anggaran terpilih.
                        </p>
                        <form action="{{ route('pengajuan-cuti.rekap-kuota.bulk-init') }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Tahun Anggaran</label>
                                <input type="number" name="tahun" value="{{ $tahun }}" required min="2020" max="2035"
                                       class="w-full rounded-lg border-slate-300 text-sm focus:ring-amber-500 focus:border-amber-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Hak Kuota Awal (Hari Kerja)</label>
                                <input type="number" name="kuota_awal" value="12" required min="1" max="30"
                                       class="w-full rounded-lg border-slate-300 text-sm focus:ring-amber-500 focus:border-amber-500">
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                                <button type="button" @click="openBulkInitModal = false"
                                        class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="px-4 py-1.5 text-xs font-bold rounded-lg bg-amber-600 hover:bg-amber-700 text-white shadow-xs transition">
                                    Proses Inisialisasi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6" x-data="{
        editModal: false,
        pegawaiId: '',
        pegawaiNama: '',
        tahunEdit: {{ $tahun }},
        kuotaAwal: 12,
        kuotaTerpakai: 0,
        catatan: '',
        openEdit(id, nama, thn, awal, terpakai, cat) {
            this.pegawaiId = id;
            this.pegawaiNama = nama;
            this.tahunEdit = thn;
            this.kuotaAwal = awal;
            this.kuotaTerpakai = terpakai;
            this.catatan = cat || '';
            this.editModal = true;
        },
        jenisModal: false,
        jPegawaiId: '',
        jPegawaiNama: '',
        jTahun: {{ $tahun }},
        jJenisCuti: 'Cuti Sakit',
        jPengajuanId: '',
        jTglMulai: '{{ $tahun }}-01-01',
        jTglSelesai: '{{ $tahun }}-01-01',
        jJumlahHari: 1,
        jNomorSurat: '',
        jAlasan: '',
        jIsPppk: false,
        jAllowChangeJenis: false,
        openJenisEdit(id, nama, thn, jenis, pengajuanId, tglMulai, tglSelesai, hari, nomor, alasan, isPppk, allowChangeJenis) {
            this.jPegawaiId = id;
            this.jPegawaiNama = nama;
            this.jTahun = thn;
            this.jJenisCuti = jenis;
            this.jPengajuanId = pengajuanId || '';
            this.jTglMulai = tglMulai;
            this.jTglSelesai = tglSelesai;
            this.jJumlahHari = hari;
            this.jNomorSurat = nomor || '';
            this.jAlasan = alasan || '';
            this.jIsPppk = !!isPppk;
            this.jAllowChangeJenis = !!allowChangeJenis;
            this.jenisModal = true;
        }
    }">
        <div class="w-full max-w-[1920px] mx-auto px-3 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="rounded-lg border border-green-300 bg-green-50 px-5 py-3 text-green-700 flex items-center justify-between shadow-xs text-sm">
                    <span>✓ {{ session('success') }}</span>
                    <button type="button" class="font-bold hover:text-green-900" onclick="this.parentElement.remove()">×</button>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-lg border border-rose-300 bg-rose-50 px-5 py-3 text-rose-700 shadow-xs text-sm">
                    <div class="font-bold mb-1">Terdapat kesalahan input penyesuaian kuota:</div>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- PANEL RINGKASAN SYARAT, KETENTUAN & PEMISAHAN HAK CUTI PNS vs PPPK --}}
            @include('pengajuan-cuti._ringkasan_regulasi_bkn', ['defaultOpen' => false])

            {{-- RINGKASAN STATISTIK INTERAKTIF GAYA DUK (KLIK KARTU UNTUK FILTER KATEGORI) --}}
            <x-enterprise.stat-grid :cols="4">
                <x-enterprise.stat-card
                    title="DOSEN PNS"
                    :value="$statistics['dosen_pns']"
                    color="purple"
                    icon="academic"
                    :href="route('pengajuan-cuti.rekap-kuota', array_merge(request()->except(['filter', 'jenis_pegawai', 'status_asn', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']), ['filter' => $filter === 'dosen_pns' ? '' : 'dosen_pns']))"
                    :active="$filter === 'dosen_pns'"
                />

                <x-enterprise.stat-card
                    title="DOSEN PPPK"
                    :value="$statistics['dosen_pppk']"
                    color="purple"
                    icon="academic"
                    :href="route('pengajuan-cuti.rekap-kuota', array_merge(request()->except(['filter', 'jenis_pegawai', 'status_asn', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']), ['filter' => $filter === 'dosen_pppk' ? '' : 'dosen_pppk']))"
                    :active="$filter === 'dosen_pppk'"
                />

                <x-enterprise.stat-card
                    title="TENDIK PNS"
                    :value="$statistics['tendik_pns']"
                    color="green"
                    icon="briefcase"
                    :href="route('pengajuan-cuti.rekap-kuota', array_merge(request()->except(['filter', 'jenis_pegawai', 'status_asn', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']), ['filter' => $filter === 'tendik_pns' ? '' : 'tendik_pns']))"
                    :active="$filter === 'tendik_pns'"
                />

                <x-enterprise.stat-card
                    title="TENDIK PPPK"
                    :value="$statistics['tendik_pppk']"
                    color="amber"
                    icon="user-group"
                    :href="route('pengajuan-cuti.rekap-kuota', array_merge(request()->except(['filter', 'jenis_pegawai', 'status_asn', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']), ['filter' => $filter === 'tendik_pppk' ? '' : 'tendik_pppk']))"
                    :active="$filter === 'tendik_pppk'"
                />
            </x-enterprise.stat-grid>

            {{-- FILTER & PENCARIAN (GAYA DUK) --}}
            <div class="bg-white rounded-xl shadow-xs border border-gray-200 p-4 space-y-3">
                <form method="GET" action="{{ route('pengajuan-cuti.rekap-kuota') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Cari Nama / NIP / NIDN Pegawai</label>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Ketik nama, NIP, atau NIDN..."
                               class="w-full rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Tahun Anggaran (N)</label>
                        <select name="tahun" class="w-full rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                            @for($y = now()->year + 1; $y >= 2024; $y--)
                                <option value="{{ $y }}" @selected($tahun == $y)>Tahun {{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Unit Kerja</label>
                        <select name="unit_kerja_id" class="w-full rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="">Semua Unit Kerja</option>
                            @foreach($unitKerjaList as $u)
                                <option value="{{ $u->id }}" @selected($unitKerjaId == $u->id)>{{ $u->nama_unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Kelompok ASN (DUK)</label>
                        <select name="filter" class="w-full rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="">Semua Kelompok ({{ $statistics['total_asn'] }})</option>
                            <option value="dosen_pns" @selected($filter === 'dosen_pns')>I. Dosen PNS ({{ $statistics['dosen_pns'] }})</option>
                            <option value="dosen_pppk" @selected($filter === 'dosen_pppk')>II. Dosen PPPK ({{ $statistics['dosen_pppk'] }})</option>
                            <option value="tendik_pns" @selected($filter === 'tendik_pns')>III. Tendik PNS ({{ $statistics['tendik_pns'] }})</option>
                            <option value="tendik_pppk" @selected($filter === 'tendik_pppk')>IV. Tendik PPPK ({{ $statistics['tendik_pppk'] }})</option>
                        </select>
                    </div>
                    <div class="md:col-span-2 flex gap-2">
                        <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold py-2 transition shadow-xs">
                            Cari / Filter
                        </button>
                        @if(request()->hasAny(['search', 'unit_kerja_id', 'filter', 'jenis_pegawai', 'status_asn']) || $tahun != now()->year)
                            <a href="{{ route('pengajuan-cuti.rekap-kuota') }}" class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold rounded-lg text-xs transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                {{-- Indikator Filter Aktif (Gaya DUK) --}}
                @if($filter)
                    <div class="flex items-center justify-between bg-blue-50 border border-blue-200 px-4 py-2 rounded-lg text-xs text-blue-800 font-medium">
                        <div>
                            Menampilkan Rekapitulasi Kuota Cuti untuk kategori: <strong>{{ strtoupper(str_replace('_', ' ', $filter)) }}</strong>
                        </div>
                        <a href="{{ route('pengajuan-cuti.rekap-kuota', request()->except(['filter', 'jenis_pegawai', 'status_asn'])) }}" class="text-blue-600 underline font-bold hover:text-blue-800">
                            Tampilkan Semua Kategori
                        </a>
                    </div>
                @endif
            </div>

            {{-- TABEL TERKELOMPOK GAYA DUK (I. DOSEN PNS, II. DOSEN PPPK, III. TENDIK PNS, IV. TENDIK PPPK) --}}
            <div class="space-y-6">
                @if(!$filter || $filter === 'dosen_pns')
                    @include('pengajuan-cuti._rekap_kuota_table', [
                        'items'           => $dosenPnsList,
                        'tahun'           => $tahun,
                        'filterKey'       => 'dosen_pns',
                        'sectionTitle'    => 'I. REKAPITULASI KUOTA CUTI DOSEN PNS',
                        'sectionSubtitle' => 'Tenaga Pendidik PNS (7 Hak Cuti — PerBKN 24/2017 jo. 7/2021)',
                        'icon'            => '👨‍🏫',
                        'accent'          => 'blue',
                        'emptyText'       => 'Tidak ada data Dosen PNS yang sesuai filter.',
                    ])
                @endif

                @if((!$filter && $statistics['dosen_pppk'] > 0) || $filter === 'dosen_pppk')
                    @include('pengajuan-cuti._rekap_kuota_table', [
                        'items'           => $dosenPppkList,
                        'tahun'           => $tahun,
                        'filterKey'       => 'dosen_pppk',
                        'sectionTitle'    => 'II. REKAPITULASI KUOTA CUTI DOSEN PPPK',
                        'sectionSubtitle' => 'Tenaga Pendidik PPPK (4 Hak Cuti — PerBKN 7/2022)',
                        'icon'            => '🎓',
                        'accent'          => 'purple',
                        'emptyText'       => 'Tidak ada data Dosen PPPK yang sesuai filter.',
                    ])
                @endif

                @if(!$filter || $filter === 'tendik_pns')
                    @include('pengajuan-cuti._rekap_kuota_table', [
                        'items'           => $tendikPnsList,
                        'tahun'           => $tahun,
                        'filterKey'       => 'tendik_pns',
                        'sectionTitle'    => 'III. REKAPITULASI KUOTA CUTI TENDIK PNS',
                        'sectionSubtitle' => 'Tenaga Kependidikan PNS (7 Hak Cuti — PerBKN 24/2017 jo. 7/2021)',
                        'icon'            => '💼',
                        'accent'          => 'emerald',
                        'emptyText'       => 'Tidak ada data Tendik PNS yang sesuai filter.',
                    ])
                @endif

                @if(!$filter || $filter === 'tendik_pppk')
                    @include('pengajuan-cuti._rekap_kuota_table', [
                        'items'           => $tendikPppkList,
                        'tahun'           => $tahun,
                        'filterKey'       => 'tendik_pppk',
                        'sectionTitle'    => 'IV. REKAPITULASI KUOTA CUTI TENDIK PPPK',
                        'sectionSubtitle' => 'Tenaga Kependidikan PPPK (4 Hak Cuti — PerBKN 7/2022)',
                        'icon'            => '🏢',
                        'accent'          => 'amber',
                        'emptyText'       => 'Tidak ada data Tendik PPPK yang sesuai filter.',
                    ])
                @endif

                {{-- Keterangan Legenda Pemisahan Hak Cuti PNS vs PPPK --}}
                <div class="px-4 py-3 bg-white rounded-xl border border-gray-200 shadow-2xs flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-blue-100 text-blue-800 border border-blue-200">PNS</span>
                            <span>Berhak atas seluruh jenis cuti (Tahunan, Besar, Sakit, Melahirkan, CAP, CLTN, Bersama)</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300">PPPK</span>
                            <span>Hanya berhak Cuti Tahunan, Sakit, Melahirkan &amp; Bersama (Pasal 4 PerBKN No. 7/2022)</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="text-[9px] font-semibold text-slate-400 bg-slate-200/70 px-1.5 py-0.5 rounded">Tdk Berlaku</span>
                            <span>Jenis cuti tidak berlaku bagi skema PPPK (Pasal 4 PerBKN No. 7/2022)</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Penyesuaian Saldo Kuota (Khusus Admin) --}}
        @if($canEdit)
        <div x-show="editModal" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
             @keydown.escape.window="editModal = false">
            <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 text-left border border-slate-200"
                 @click.away="editModal = false">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100 mb-3">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span>✏️</span> Penyesuaian Saldo Kuota Cuti
                    </h3>
                    <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 mb-4 text-xs">
                    <div class="text-slate-500 uppercase font-semibold">Pegawai</div>
                    <div class="font-bold text-slate-900" x-text="pegawaiNama"></div>
                    <div class="text-slate-600 mt-0.5">Tahun Anggaran: <strong class="font-mono" x-text="tahunEdit"></strong></div>
                </div>
                <form action="{{ route('pengajuan-cuti.rekap-kuota.simpan') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="pegawai_id" :value="pegawaiId">
                    <input type="hidden" name="tahun" :value="tahunEdit">

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Hak Kuota Awal</label>
                            <input type="number" name="kuota_awal" x-model="kuotaAwal" required min="0" max="30"
                                   class="w-full rounded-lg border-slate-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Cuti Terpakai</label>
                            <input type="number" name="kuota_terpakai" x-model="kuotaTerpakai" required min="0" max="30"
                                   class="w-full rounded-lg border-slate-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                    </div>

                    <div class="p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 font-semibold flex items-center justify-between">
                        <span>Estimasi Sisa Kuota Definitif:</span>
                        <span class="font-mono font-bold text-sm" x-text="Math.max(0, (kuotaAwal - kuotaTerpakai)) + ' Hari'"></span>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Catatan Penyesuaian / Dasar SK</label>
                        <input type="text" name="catatan_penyesuaian" x-model="catatan" placeholder="Contoh: Sisa cuti tahun 2025 sesuai kartu kendali fisik..."
                               class="w-full rounded-lg border-slate-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="editModal = false"
                                class="px-3.5 py-1.5 font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-1.5 font-bold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Koreksi Jenis Cuti (Besar, Sakit, Melahirkan, CAP, CLTN) & Tanggal Pengajuan (Khusus Admin) --}}
        <div x-show="jenisModal" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
             @keydown.escape.window="jenisModal = false">
            <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 text-left border border-slate-200"
                 @click.away="jenisModal = false">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100 mb-3">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span>✏️</span>
                        <span x-text="jAllowChangeJenis ? 'Koreksi Tanggal Pengajuan / Transaksi Cuti' : ('Koreksi ' + jJenisCuti)"></span>
                    </h3>
                    <button type="button" @click="jenisModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                </div>

                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 mb-4 text-xs">
                    <div class="text-slate-500 uppercase font-semibold">Pegawai</div>
                    <div class="font-bold text-slate-900" x-text="jPegawaiNama"></div>
                    <div class="text-slate-600 mt-0.5">
                        Tahun Anggaran: <strong class="font-mono" x-text="jTahun"></strong>
                        <span class="mx-1">•</span>
                        Status: <strong x-text="jIsPppk ? 'PPPK' : 'PNS'"></strong>
                    </div>
                </div>

                <form action="{{ route('pengajuan-cuti.rekap-kuota.koreksi-jenis') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="pegawai_id" :value="jPegawaiId">
                    <input type="hidden" name="tahun" :value="jTahun">
                    <input type="hidden" name="pengajuan_id" :value="jPengajuanId">

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jenis Cuti</label>
                        <template x-if="jAllowChangeJenis">
                            <select name="jenis_cuti" x-model="jJenisCuti" required
                                    class="w-full rounded-lg border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="Cuti Tahunan">Cuti Tahunan</option>
                                <option value="Cuti Sakit">Cuti Sakit</option>
                                <option value="Cuti Melahirkan">Cuti Melahirkan</option>
                                <option value="Cuti Bersama">Cuti Bersama</option>
                                <option value="Cuti Besar" :disabled="jIsPppk">Cuti Besar (Khusus PNS)</option>
                                <option value="Cuti Alasan Penting" :disabled="jIsPppk">Cuti Alasan Penting / CAP (Khusus PNS)</option>
                                <option value="Cuti di Luar Tanggungan Negara" :disabled="jIsPppk">CLTN (Khusus PNS)</option>
                            </select>
                        </template>
                        <template x-if="!jAllowChangeJenis">
                            <div>
                                <input type="hidden" name="jenis_cuti" :value="jJenisCuti">
                                <input type="text" :value="jJenisCuti" disabled
                                       class="w-full rounded-lg border-slate-200 bg-slate-100 text-slate-700 font-bold text-xs cursor-not-allowed">
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                            <input type="date" name="tanggal_mulai" x-model="jTglMulai" required
                                   class="w-full rounded-lg border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tanggal Selesai</label>
                            <input type="date" name="tanggal_selesai" x-model="jTglSelesai" required
                                   class="w-full rounded-lg border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Jumlah Hari</label>
                            <input type="number" name="jumlah_hari" x-model="jJumlahHari" required min="0" max="1095"
                                   class="w-full rounded-lg border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                            <span class="text-[10px] text-slate-500 block mt-0.5">Isi <strong>0</strong> untuk menghapus/reset ke "-".</span>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nomor Surat (Opsional)</label>
                            <input type="text" name="nomor_surat" x-model="jNomorSurat" placeholder="Contoh: 045/UN19.../2026"
                                   class="w-full rounded-lg border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Keterangan / Dasar Koreksi</label>
                        <input type="text" name="alasan" x-model="jAlasan" placeholder="Contoh: Sesuai SK/Rekap Fisik Cuti 2026..."
                               class="w-full rounded-lg border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <div class="p-2.5 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-900 text-[11px]">
                        🔄 Perubahan otomatis tersinkron ke <strong>Rekap Kuota</strong>, <strong>Buku Kendali Cuti</strong>, <strong>E-Cuti Monitoring</strong>, <strong>Monitoring Pimpinan</strong>, <strong>Arsip Persuratan</strong>, dan <strong>Dashboard</strong>.
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="jenisModal = false"
                                class="px-3.5 py-1.5 font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-1.5 font-bold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition">
                            Simpan &amp; Sinkronkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
</x-app-layout>
