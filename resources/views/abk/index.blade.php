<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <span>🧮</span> Analisis Beban Kerja & Formasi Pegawai
                </h1>
                <p class="text-sm text-gray-600">
                    Kalkulasi Kebutuhan Formasi Pegawai Berdasarkan Standar Waktu Kerja Efektif (WKE: 1.250 Jam / 75.000 Menit/Tahun)
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                {{-- Tombol SOP ABK & Formasi --}}
                <x-sop-modal title="SOP Analisis Beban Kerja (ABK) & Standar WKE" 
                             buttonLabel="SOP ABK" 
                             badge="Standar WKE 1.250 Jam" 
                             color="blue">
                    <div class="space-y-4">
                        <div class="p-3.5 rounded-2xl bg-blue-50 border border-blue-200">
                            <h4 class="font-bold text-blue-950 text-xs mb-1 flex items-center gap-1.5">
                                <x-icon name="chart" class="w-4 h-4 text-blue-700" />
                                Standar Waktu Kerja Efektif (WKE)
                            </h4>
                            <p class="text-blue-900 text-[11px] leading-relaxed">
                                Standar WKE BKN/MenPAN-RB: <strong>1 hari = 300 menit (5 jam efektif)</strong>, <strong>1 tahun = 250 hari kerja (75.000 menit / 1.250 jam efektif)</strong>. Rumus Kebutuhan Pegawai = <code class="bg-blue-100 px-1 py-0.5 rounded font-mono font-bold">Total Waktu Beban (Menit) / 75.000</code>.
                            </p>
                        </div>

                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-2 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-blue-600 text-white flex items-center justify-center text-[10px]">1</span>
                                Langkah Penghitungan Butir Beban Kerja
                            </h4>
                            <div class="space-y-2 ps-2 border-l-2 border-blue-200 text-[11px] text-slate-600">
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">1. Penetapan Norma Waktu &amp; Volume</strong>
                                    Tentukan norma waktu penyelesaian per satuan hasil (dalam menit) dan estimasi volume kegiatan riil dalam 1 tahun kalender.
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">2. Perhitungan Jam Beban</strong>
                                    Sistem secara otomatis mengalikan norma waktu dengan volume untuk menghasilkan waktu beban menit per butir tugas.
                                </div>
                                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                    <strong class="text-slate-800 block text-xs">3. Pembulatan Formasi BKN</strong>
                                    Hasil kebutuhan dikonversi menjadi formasi bulat (minimal 1 personil), dikurangi bezetting untuk melihat surplus/defisit.
                                </div>
                            </div>
                        </div>
                    </div>
                </x-sop-modal>

                <a href="{{ route('abk.simulasi-formasi') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-purple-600 rounded-xl shadow-2xs hover:bg-purple-700 transition">
                    <span>🎯</span> Simulasi CASN &amp; Pensiun
                </a>
                <a href="{{ route('anjab.peta-jabatan') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded-xl shadow-2xs hover:bg-indigo-700 transition">
                    <span>📊</span> Peta Jabatan
                </a>
                <a href="{{ route('abk.print.rekap', request()->query()) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 rounded-xl shadow-2xs hover:bg-emerald-700 transition">
                    <span>🖨️</span> Cetak Rekap
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full max-w-[1920px] mx-auto space-y-6 px-3 sm:px-6 lg:px-8 xl:px-10">

            {{-- 4 Kartu Statistik Agregat Formasi --}}
            <x-enterprise.stat-grid :cols="4">
                <x-enterprise.stat-card
                    title="Kebutuhan Formasi (ABK)"
                    :value="$totalKebutuhan"
                    suffix="Pegawai"
                    icon="clipboard-list"
                    color="blue"
                />

                <x-enterprise.stat-card
                    title="Bezetting (Pegawai Riil)"
                    :value="$totalBezetting"
                    suffix="Pegawai"
                    :subtitle="'ASN Aktif Kepegawaian: ' . ($totalPegawaiAktif ?? $totalBezetting) . ' Org'"
                    icon="users"
                    color="slate"
                />

                <x-enterprise.stat-card
                    title="Defisit Formasi"
                    :value="$totalKurang"
                    suffix="Formasi"
                    trend="CASN/PPPK"
                    trendDirection="down"
                    subtitle="Rekomendasi Pengadaan Riil"
                    icon="alert-triangle"
                    color="rose"
                />

                <x-enterprise.stat-card
                    title="Kelebihan Pegawai"
                    :value="$totalLebih"
                    suffix="Posisi"
                    icon="info"
                    color="amber"
                />
            </x-enterprise.stat-grid>

            {{-- Info Master Jabatan yang Belum Memiliki Dokumen Anjab --}}
            @if(isset($jabatanTanpaAnjab) && $jabatanTanpaAnjab->isNotEmpty())
                <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-amber-900">
                    <div>
                        <span class="font-bold">⚠️ Terdapat {{ $jabatanTanpaAnjab->count() }} Master Jabatan yang belum memiliki Dokumen Analisis Jabatan (Anjab):</span>
                        <span class="text-amber-800 block mt-0.5">
                            {{ $jabatanTanpaAnjab->take(5)->pluck('nama_jabatan')->implode(', ') }}{{ $jabatanTanpaAnjab->count() > 5 ? ', dll.' : '' }}
                        </span>
                    </div>
                    @if(Auth::user()->canManageAnjabAbk())
                        <a href="{{ route('anjab.create', ['jabatan_id' => $jabatanTanpaAnjab->first()?->id]) }}" class="px-3.5 py-2 rounded-xl bg-amber-600 text-white font-bold hover:bg-amber-700 transition shrink-0 text-center">
                            + Buat Dokumen Anjab
                        </a>
                    @endif
                </div>
            @endif

            {{-- Filter Unit Kerja --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
                <form method="GET" action="{{ route('abk.index') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center gap-3 flex-1 max-w-md">
                        <label class="text-xs font-bold text-gray-600 uppercase whitespace-nowrap">Filter Unit Kerja:</label>
                        <select name="unit_kerja_id" onchange="this.form.submit()" class="w-full text-sm rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            <option value="">-- Seluruh Unit Kerja Fakultas --</option>
                            @foreach($unitKerjas as $u)
                                <option value="{{ $u->id }}" {{ request('unit_kerja_id') == $u->id ? 'selected' : '' }}>
                                    {{ $u->kode_unit }} - {{ $u->nama_unit }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if(request('unit_kerja_id'))
                        <a href="{{ route('abk.index') }}" class="text-xs text-blue-600 hover:underline">
                            ✕ Hapus Filter
                        </a>
                    @endif
                </form>
            </div>

            @php
                $canManage = Auth::user()->canManageAnjabAbk();
                $itemsJson = $anjabs->values()->map(function($item, $index) use ($canManage) {
                    $isCalculated = $item->is_abk_calculated;
                    return [
                        'no'              => $index + 1,
                        'id'              => $item->id,
                        'nama_jabatan'    => $item->jabatan?->nama_jabatan ?? '-',
                        'nama_unit'       => $item->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                        'grade'           => $item->kelas_jabatan ?? $item->jabatan?->kelas_jabatan ?? '-',
                        'butir_count'     => $item->uraianTugas->count(),
                        'total_jam'       => number_format($item->total_jam_beban, 1),
                        'kebutuhan_abk'   => $item->kebutuhan_pegawai,
                        'formasi'         => (int) $item->formasi_pembulatan,
                        'bezetting'       => (int) $item->bezetting,
                        'selisih'         => (int) $item->selisih_formasi,
                        'is_calculated'   => $isCalculated,
                        'is_uncalculated' => !$isCalculated,
                        'is_defisit'      => $isCalculated && $item->selisih_formasi < 0,
                        'is_ideal'        => $isCalculated && $item->selisih_formasi == 0,
                        'is_lebih'        => $isCalculated && $item->selisih_formasi > 0,
                        'rekomendasi'     => $item->rekomendasi_pengadaan,
                        'url_edit'        => route('abk.edit', $item),
                        'url_show'        => route('anjab.show', $item),
                        'can_manage'      => $canManage,
                    ];
                })->values()->all();
            @endphp

            {{-- Tabel Matrix Formasi ABK dengan Paginasi & Kontrol Tampilan --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden"
                 x-data="{
                     search: '',
                     statusFilter: 'all',
                     perPage: 10,
                     currentPage: 1,
                     rawItems: {{ Js::from($itemsJson) }},
                     get items() {
                         return Array.isArray(this.rawItems) ? this.rawItems : Object.values(this.rawItems || {});
                     },
                     get filteredItems() {
                         let q = this.search.toLowerCase().trim();
                         let sf = this.statusFilter;
                         let list = this.items;
                         return list.filter(item => {
                             let matchSearch = !q || (
                                 item.nama_jabatan.toLowerCase().includes(q) ||
                                 item.nama_unit.toLowerCase().includes(q) ||
                                 ('grade ' + item.grade).toLowerCase().includes(q) ||
                                 String(item.no).includes(q)
                             );
                             let matchStatus = true;
                             if (sf === 'defisit') matchStatus = item.is_defisit;
                             if (sf === 'ideal') matchStatus = item.is_ideal;
                             if (sf === 'lebih') matchStatus = item.is_lebih;
                             if (sf === 'uncalculated') matchStatus = item.is_uncalculated;
                             return matchSearch && matchStatus;
                         });
                     },
                     get totalPages() {
                         if (this.perPage === 'all') return 1;
                         return Math.max(1, Math.ceil(this.filteredItems.length / parseInt(this.perPage)));
                     },
                     get paginatedItems() {
                         if (this.perPage === 'all') return this.filteredItems;
                         let p = parseInt(this.perPage);
                         let start = (this.currentPage - 1) * p;
                         return this.filteredItems.slice(start, start + p);
                     },
                     get pageStart() {
                         if (this.filteredItems.length === 0) return 0;
                         if (this.perPage === 'all') return 1;
                         return (this.currentPage - 1) * parseInt(this.perPage) + 1;
                     },
                     get pageEnd() {
                         if (this.filteredItems.length === 0) return 0;
                         if (this.perPage === 'all') return this.filteredItems.length;
                         return Math.min(this.filteredItems.length, this.currentPage * parseInt(this.perPage));
                     },
                     setPage(p) {
                         if (p >= 1 && p <= this.totalPages) {
                             this.currentPage = p;
                         }
                     },
                     prevPage() {
                         if (this.currentPage > 1) this.currentPage--;
                     },
                     nextPage() {
                         if (this.currentPage < this.totalPages) this.currentPage++;
                     },
                     resetFilters() {
                         this.search = '';
                         this.statusFilter = 'all';
                         this.currentPage = 1;
                     }
                 }">
                {{-- Header Box --}}
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-bold text-gray-800 text-base">TABEL PERHITUNGAN FORMASI & BEBAN KERJA JABATAN</h2>
                            <span class="text-xs font-bold text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-full" x-text="filteredItems.length + ' Jabatan'"></span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5">Urutan hierarki organisasi (Dekan No. 1) & WKE standar: 1.250 Jam (75.000 Menit/Tahun)</p>
                    </div>

                    {{-- Pilihan Jumlah Tampilan Baris --}}
                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-gray-500 font-medium">Tampilkan per hal:</span>
                        <div class="inline-flex rounded-lg border border-gray-300 bg-white p-0.5 shadow-2xs">
                            <button type="button" @click="perPage = 10; currentPage = 1"
                                    :class="perPage === 10 ? 'bg-blue-600 text-white font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 text-xs rounded-md transition">10</button>
                            <button type="button" @click="perPage = 15; currentPage = 1"
                                    :class="perPage === 15 ? 'bg-blue-600 text-white font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 text-xs rounded-md transition">15</button>
                            <button type="button" @click="perPage = 25; currentPage = 1"
                                    :class="perPage === 25 ? 'bg-blue-600 text-white font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 text-xs rounded-md transition">25</button>
                            <button type="button" @click="perPage = 'all'; currentPage = 1"
                                    :class="perPage === 'all' ? 'bg-blue-600 text-white font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 text-xs rounded-md transition">Semua</button>
                        </div>
                    </div>
                </div>

                {{-- Toolbar Pencarian Cepat & Filter Status --}}
                <div class="p-3.5 bg-slate-50/70 border-b border-gray-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    {{-- Tab Status Cepat --}}
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <button type="button" @click="statusFilter = 'all'; currentPage = 1"
                                :class="statusFilter === 'all' ? 'bg-gray-800 text-white font-bold shadow-2xs' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200'"
                                class="px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                            <span>📋 Semua</span>
                            <span class="opacity-80" x-text="'(' + items.length + ')'"></span>
                        </button>
                        <button type="button" @click="statusFilter = 'defisit'; currentPage = 1"
                                :class="statusFilter === 'defisit' ? 'bg-rose-600 text-white font-bold shadow-2xs' : 'bg-white text-rose-700 hover:bg-rose-50 border border-rose-200'"
                                class="px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                            <span>🔴 Kurang Pegawai</span>
                            <span class="opacity-80" x-text="'(' + items.filter(i => i.is_defisit).length + ')'"></span>
                        </button>
                        <button type="button" @click="statusFilter = 'ideal'; currentPage = 1"
                                :class="statusFilter === 'ideal' ? 'bg-emerald-600 text-white font-bold shadow-2xs' : 'bg-white text-emerald-700 hover:bg-emerald-50 border border-emerald-200'"
                                class="px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                            <span>🟢 Ideal (Cukup)</span>
                            <span class="opacity-80" x-text="'(' + items.filter(i => i.is_ideal).length + ')'"></span>
                        </button>
                        <button type="button" x-show="items.filter(i => i.is_lebih).length > 0"
                                @click="statusFilter = 'lebih'; currentPage = 1"
                                :class="statusFilter === 'lebih' ? 'bg-amber-600 text-white font-bold shadow-2xs' : 'bg-white text-amber-700 hover:bg-amber-50 border border-amber-200'"
                                class="px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                            <span>🟡 Lebih</span>
                            <span class="opacity-80" x-text="'(' + items.filter(i => i.is_lebih).length + ')'"></span>
                        </button>
                        <button type="button" x-show="items.filter(i => i.is_uncalculated).length > 0"
                                @click="statusFilter = 'uncalculated'; currentPage = 1"
                                :class="statusFilter === 'uncalculated' ? 'bg-slate-600 text-white font-bold shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-300'"
                                class="px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                            <span>⚪ Belum Dihitung ABK</span>
                            <span class="opacity-80" x-text="'(' + items.filter(i => i.is_uncalculated).length + ')'"></span>
                        </button>
                    </div>

                    {{-- Input Pencarian Langsung (Live Search) --}}
                    <div class="relative w-full md:w-72">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 text-xs">
                            🔍
                        </span>
                        <input type="text"
                               x-model="search"
                               @input="currentPage = 1"
                               placeholder="Cari jabatan, unit, grade..."
                               class="w-full pl-8 pr-7 py-1.5 text-xs bg-white rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 shadow-2xs">
                        <button type="button"
                                x-show="search.length > 0"
                                @click="search = ''; currentPage = 1"
                                class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600 text-xs">
                            ✕
                        </button>
                    </div>
                </div>

                {{-- Scroll Container yang Terkontrol (Max Height + Sticky Header) --}}
                <div class="overflow-x-auto max-h-[580px] overflow-y-auto">
                    <table class="w-full text-left text-sm text-gray-700">
                        <thead class="bg-gray-100 border-b border-gray-200 text-xs font-bold text-gray-600 uppercase sticky top-0 z-10 shadow-2xs">
                            <tr>
                                <th class="px-4 py-3 text-center w-12">No</th>
                                <th class="px-4 py-3">Nama Jabatan & Unit Kerja</th>
                                <th class="px-4 py-3 text-center">Grade</th>
                                <th class="px-4 py-3 text-center">Butir Tugas</th>
                                <th class="px-4 py-3 text-center">Total JKE (Jam)</th>
                                <th class="px-4 py-3 text-center">Kebutuhan (ABK)</th>
                                <th class="px-4 py-3 text-center bg-blue-50 text-blue-900">Formasi</th>
                                <th class="px-4 py-3 text-center bg-gray-50 text-gray-900">Bezetting</th>
                                <th class="px-4 py-3 text-center">Selisih</th>
                                <th class="px-4 py-3 text-center">Status Formasi</th>
                                <th class="px-4 py-3 text-center bg-indigo-50/70 text-indigo-900">Rekomendasi CASN/PPPK</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <template x-for="item in paginatedItems" :key="item.id">
                                <tr class="hover:bg-blue-50/40 transition">
                                    <td class="px-4 py-2.5 text-center font-bold text-gray-500 text-xs" x-text="item.no"></td>
                                    <td class="px-4 py-2.5">
                                        <div class="font-bold text-gray-900" x-text="item.nama_jabatan"></div>
                                        <div class="text-xs text-gray-500" x-text="item.nama_unit"></div>
                                    </td>
                                    <td class="px-4 py-2.5 text-center">
                                        <span class="px-2 py-0.5 text-xs font-bold rounded bg-amber-50 text-amber-800 border border-amber-200"
                                              x-text="item.grade"></span>
                                    </td>
                                    <td class="px-4 py-2.5 text-center font-semibold text-gray-700" x-text="item.butir_count"></td>
                                    <td class="px-4 py-2.5 text-center font-mono font-medium text-gray-800" x-text="item.total_jam"></td>
                                    <td class="px-4 py-2.5 text-center font-mono font-semibold text-blue-700" x-text="item.kebutuhan_abk"></td>
                                    <td class="px-4 py-2.5 text-center font-mono font-black text-blue-900 bg-blue-50/60 text-base" x-text="item.formasi"></td>
                                    <td class="px-4 py-2.5 text-center font-mono font-black text-gray-900 bg-gray-50 text-base" x-text="item.bezetting"></td>
                                    <td class="px-4 py-2.5 text-center font-mono font-bold"
                                        :class="item.is_uncalculated ? 'text-slate-400' : (item.selisih < 0 ? 'text-rose-600' : (item.selisih > 0 ? 'text-amber-600' : 'text-emerald-600'))"
                                        x-text="item.is_uncalculated ? '-' : ((item.selisih > 0 ? '+' : '') + item.selisih)"></td>
                                    <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                        <template x-if="item.is_uncalculated">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-300">
                                                ⚪ Belum Dihitung ABK
                                            </span>
                                        </template>
                                        <template x-if="item.is_defisit">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800"
                                                  x-text="'🔴 Kurang ' + Math.abs(item.selisih)"></span>
                                        </template>
                                        <template x-if="item.is_lebih">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800"
                                                  x-text="'🟡 Lebih +' + item.selisih"></span>
                                        </template>
                                        <template x-if="item.is_ideal">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                                🟢 Ideal (Cukup)
                                            </span>
                                        </template>
                                    </td>
                                    <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                        <template x-if="item.is_uncalculated">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-slate-50 text-slate-600 border border-slate-200">
                                                <span>⏳</span> <span x-text="item.rekomendasi"></span>
                                            </span>
                                        </template>
                                        <template x-if="item.is_defisit">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs">
                                                <span>📢</span> <span x-text="item.rekomendasi"></span>
                                            </span>
                                        </template>
                                        <template x-if="item.is_lebih">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                <span>🔄</span> <span x-text="item.rekomendasi"></span>
                                            </span>
                                        </template>
                                        <template x-if="item.is_ideal">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                <span>✅</span> <span x-text="item.rekomendasi"></span>
                                            </span>
                                        </template>
                                    </td>
                                    <td class="px-4 py-2.5 text-right space-x-1 whitespace-nowrap">
                                        <template x-if="item.can_manage">
                                            <a :href="item.url_edit" class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition" title="Kelola Butir Tugas ABK">
                                                ✏️ Tugas
                                            </a>
                                        </template>
                                        <template x-if="!item.can_manage">
                                            <a :href="item.url_edit" class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition" title="Lihat Rincian Tugas ABK">
                                                📄 Rincian
                                            </a>
                                        </template>
                                        <a :href="item.url_show" class="inline-flex items-center px-2 py-1 text-xs font-medium rounded bg-white text-gray-700 border border-gray-300 hover:bg-gray-50 transition" title="Detail Anjab">
                                            👁️
                                        </a>
                                    </td>
                                </tr>
                            </template>

                            {{-- Pesan Ketika Tidak Ada Data Sesuai Filter --}}
                            <tr x-show="filteredItems.length === 0">
                                <td colspan="12" class="px-6 py-12 text-center text-gray-500">
                                    <div class="text-3xl mb-2">🔍</div>
                                    <div class="font-bold text-gray-800">Tidak ada jabatan yang sesuai dengan filter atau kata kunci.</div>
                                    <p class="text-xs text-gray-500 mt-1">Coba gunakan kata kunci lain atau reset filter pencarian.</p>
                                    <button type="button" @click="resetFilters()" class="mt-3 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 font-semibold text-xs border border-blue-200 hover:bg-blue-100 transition">
                                        &larr; Tampilkan Semua Data
                                    </button>
                                </td>
                            </tr>
                        </tbody>

                        @if($anjabs->isNotEmpty())
                            <tfoot class="bg-gray-100 border-t-2 border-gray-300 font-bold text-gray-900 text-xs sticky bottom-0 z-10 shadow-2xs">
                                <tr>
                                    <td colspan="6" class="px-4 py-2.5 text-right uppercase">TOTAL KESELURUHAN ({{ $anjabs->count() }} JABATAN):</td>
                                    <td class="px-4 py-2.5 text-center font-mono font-black text-blue-900 text-sm bg-blue-100">{{ $totalKebutuhan }}</td>
                                    <td class="px-4 py-2.5 text-center font-mono font-black text-gray-900 text-sm bg-gray-200">{{ $totalBezetting }}</td>
                                    <td class="px-4 py-2.5 text-center font-mono font-bold {{ ($totalBezetting - $totalKebutuhan) < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                        {{ ($totalBezetting - $totalKebutuhan) > 0 ? '+' : '' }}{{ $totalBezetting - $totalKebutuhan }}
                                    </td>
                                    <td colspan="3" class="px-4 py-2.5 text-center text-[11px] text-gray-600 font-normal">
                                        Defisit: <span class="font-bold text-rose-600">{{ $totalKurang }}</span> | Lebih: <span class="font-bold text-amber-600">{{ $totalLebih }}</span>
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                {{-- Bar Paginasi Interaktif (Bawah Tabel - Model Enterprise Seragam) --}}
                <div class="px-6 py-3.5 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs"
                     x-show="filteredItems.length > 0">
                    <div class="text-xs text-slate-600">
                        Menampilkan
                        <span class="font-semibold text-slate-800" x-text="pageStart"></span>
                        -
                        <span class="font-semibold text-slate-800" x-text="pageEnd"></span>
                        dari
                        <span class="font-semibold text-slate-800" x-text="filteredItems.length"></span>
                        data
                    </div>

                    {{-- Tombol Navigasi Halaman --}}
                    <div class="flex items-center gap-1" x-show="perPage !== 'all'">
                        <button type="button" @click="prevPage()" :disabled="currentPage === 1"
                                :class="currentPage === 1 ? 'text-slate-300 border-slate-200 bg-slate-50 cursor-not-allowed' : 'text-slate-700 border-slate-200 bg-white hover:bg-slate-50'"
                                class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg border transition">
                            ←
                        </button>

                        <template x-for="p in totalPages" :key="p">
                            <button type="button" @click="setPage(p)"
                                    :class="currentPage === p ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 font-medium'"
                                    class="inline-flex items-center px-3 py-1.5 text-xs rounded-lg transition"
                                    x-text="p">
                            </button>
                        </template>

                        <button type="button" @click="nextPage()" :disabled="currentPage === totalPages"
                                :class="currentPage === totalPages ? 'text-slate-300 border-slate-200 bg-slate-50 cursor-not-allowed' : 'text-slate-700 border-slate-200 bg-white hover:bg-slate-50'"
                                class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg border transition">
                            →
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
