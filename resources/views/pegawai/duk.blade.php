<x-app-layout>
    <x-slot name="header">
        <x-enterprise.page-header
            title="Daftar Urut Kepangkatan (DUK)"
            :subtitle="'Dasar Hukum: ' . \App\Support\DukOrdering::legalBasisSummary()" />
    </x-slot>

    <div class="py-6">
        <div class="w-full max-w-[1920px] mx-auto space-y-6 px-3 sm:px-6 lg:px-8 xl:px-10">

            {{-- Flash Messages --}}
            @if(session('error'))
                <x-enterprise.alert type="error" title="Terjadi Kesalahan">
                    {{ session('error') }}
                </x-enterprise.alert>
            @endif

            @if(session('success'))
                <x-enterprise.alert type="success" title="Sukses">
                    {{ session('success') }}
                </x-enterprise.alert>
            @endif

            @php
                $isExecutiveView = isset($isExecutive) ? (bool) $isExecutive : Auth::user()->canAccessExecutiveKepegawaianMenus();
                $cntDosenPns   = method_exists($dosenPnsList, 'total') ? $dosenPnsList->total() : count($dosenPnsList);
                $cntDosenPppk  = method_exists($dosenPppkList, 'total') ? $dosenPppkList->total() : count($dosenPppkList);
                $cntTendikPns  = method_exists($tendikPnsList, 'total') ? $tendikPnsList->total() : count($tendikPnsList);
                $cntTendikPppk = method_exists($tendikPppkList, 'total') ? $tendikPppkList->total() : count($tendikPppkList);
                $cntPhl        = method_exists($phlList, 'total') ? $phlList->total() : count($phlList);

                $baseExportQuery = array_filter([
                    'search' => request('search'),
                    'unit_kerja_id' => request('unit_kerja_id'),
                ], fn ($v) => $v !== null && $v !== '');

                $exportUrl = fn (string $routeName, string $scope) => route($routeName, array_merge($baseExportQuery, ['scope' => $scope]));

                $resolveTmtAngkat = function ($row) {
                    $d = $row->tmt_sk_pertama ?? $row->tanggal_masuk ?? $row->tanggal_kontrak_mulai;
                    if ($d) {
                        return $d->format('d/m/Y');
                    }
                    $ext = \App\Support\DukOrdering::extractTmtFromNip($row->nip, true);
                    return $ext ? date('d/m/Y', strtotime($ext)) : '-';
                };
            @endphp

            {{-- Ringkasan Statistik DUK Interaktif (Khusus Admin & Pimpinan / Eksekutif) --}}
            @if($isExecutiveView)
            <x-enterprise.stat-grid :cols="5">
                <x-enterprise.stat-card
                    title="DOSEN PNS"
                    :value="$statistics['dosen_pns']"
                    color="purple"
                    icon="academic"
                    :href="route('duk.index', array_merge(request()->except('filter'), ['filter' => $filter === 'dosen_pns' ? '' : 'dosen_pns']))"
                    :active="$filter === 'dosen_pns'"
                />

                <x-enterprise.stat-card
                    title="DOSEN PPPK"
                    :value="$statistics['dosen_pppk']"
                    color="purple"
                    icon="academic"
                    :href="route('duk.index', array_merge(request()->except('filter'), ['filter' => $filter === 'dosen_pppk' ? '' : 'dosen_pppk']))"
                    :active="$filter === 'dosen_pppk'"
                />

                <x-enterprise.stat-card
                    title="TENDIK PNS"
                    :value="$statistics['tendik_pns']"
                    color="green"
                    icon="briefcase"
                    :href="route('duk.index', array_merge(request()->except('filter'), ['filter' => $filter === 'tendik_pns' ? '' : 'tendik_pns']))"
                    :active="$filter === 'tendik_pns'"
                />

                <x-enterprise.stat-card
                    title="TENDIK PPPK"
                    :value="$statistics['tendik_pppk']"
                    color="amber"
                    icon="user-group"
                    :href="route('duk.index', array_merge(request()->except('filter'), ['filter' => $filter === 'tendik_pppk' ? '' : 'tendik_pppk']))"
                    :active="$filter === 'tendik_pppk'"
                />

                <x-enterprise.stat-card
                    title="PHL & ULP"
                    :value="$statistics['phl']"
                    color="red"
                    icon="clipboard"
                    :href="route('duk.index', array_merge(request()->except('filter'), ['filter' => $filter === 'phl' ? '' : 'phl']))"
                    :active="$filter === 'phl'"
                />
            </x-enterprise.stat-grid>
            @endif

            {{-- Card Utama DUK --}}
            <x-enterprise.card>
                <div class="p-6 space-y-6">

                    @if($isExecutiveView)
                        {{-- Toolbar Pencarian & Dropdown Export Terpisah (PDF & Excel) --}}
                        <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-slate-200">
                            <form method="GET" action="{{ route('duk.index') }}" class="flex-1 min-w-[280px]">
                                @if(request('filter'))
                                    <input type="hidden" name="filter" value="{{ request('filter') }}" />
                                @endif
                                <div class="flex items-center gap-2">
                                    <input type="text" name="search" value="{{ request('search') }}"
                                           placeholder="Cari NIP, NIDN, atau Nama Pegawai..."
                                           class="w-full max-w-md rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500" />

                                    <button type="submit"
                                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 active:bg-blue-800 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                        <span class="text-white font-medium">Cari</span>
                                    </button>

                                    @if(request('search') || request('filter'))
                                        <a href="{{ route('duk.index') }}"
                                           class="inline-flex items-center rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-300 transition">
                                            Reset Filter
                                        </a>
                                    @endif
                                </div>
                            </form>

                            <div class="flex flex-wrap items-center gap-2" x-data="{ openPdf: false, openExcel: false }">
                                {{-- Dropdown Cetak DUK (PDF) --}}
                                <div class="relative">
                                    <button type="button" @click="openPdf = !openPdf; openExcel = false"
                                            class="inline-flex items-center rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-red-700 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        Cetak DUK (PDF)
                                        <svg class="ml-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="openPdf" x-cloak @click.outside="openPdf = false"
                                         class="absolute right-0 z-30 mt-2 w-64 rounded-xl border border-slate-200 bg-white py-1.5 shadow-xl text-sm">
                                        <div class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Pilih Kategori PDF</div>
                                        <a href="{{ $exportUrl('reports.duk.pdf', 'dosen') }}" target="_blank" class="block px-3 py-2 text-slate-700 hover:bg-blue-50 hover:text-blue-800 font-medium">DUK Dosen (PNS &amp; PPPK)</a>
                                        <a href="{{ $exportUrl('reports.duk.pdf', 'dosen_pns') }}" target="_blank" class="block pl-6 pr-3 py-1.5 text-xs text-slate-600 hover:bg-blue-50">• Khusus Dosen PNS</a>
                                        <a href="{{ $exportUrl('reports.duk.pdf', 'dosen_pppk') }}" target="_blank" class="block pl-6 pr-3 py-1.5 text-xs text-slate-600 hover:bg-blue-50">• Khusus Dosen PPPK</a>
                                        <div class="my-1 border-t border-slate-100"></div>
                                        <a href="{{ $exportUrl('reports.duk.pdf', 'tendik') }}" target="_blank" class="block px-3 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 font-medium">DUK Tendik (PNS &amp; PPPK)</a>
                                        <a href="{{ $exportUrl('reports.duk.pdf', 'tendik_pns') }}" target="_blank" class="block pl-6 pr-3 py-1.5 text-xs text-slate-600 hover:bg-emerald-50">• Khusus Tendik PNS</a>
                                        <a href="{{ $exportUrl('reports.duk.pdf', 'tendik_pppk') }}" target="_blank" class="block pl-6 pr-3 py-1.5 text-xs text-slate-600 hover:bg-emerald-50">• Khusus Tendik PPPK</a>
                                        <div class="my-1 border-t border-slate-100"></div>
                                        <a href="{{ $exportUrl('reports.duk.pdf', 'phl') }}" target="_blank" class="block px-3 py-2 text-slate-700 hover:bg-amber-50 hover:text-amber-800 font-medium">Daftar PHL &amp; Kontrak (ULP)</a>
                                        <div class="my-1 border-t border-slate-100"></div>
                                        <a href="{{ $exportUrl('reports.duk.pdf', 'all') }}" target="_blank" class="block px-3 py-2 text-red-700 hover:bg-red-50 font-semibold">Semua Kategori (Terpisah Halaman)</a>
                                    </div>
                                </div>

                                {{-- Dropdown Export DUK (Excel) --}}
                                <div class="relative">
                                    <button type="button" @click="openExcel = !openExcel; openPdf = false"
                                            class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-emerald-700 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        Export DUK (Excel)
                                        <svg class="ml-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="openExcel" x-cloak @click.outside="openExcel = false"
                                         class="absolute right-0 z-30 mt-2 w-64 rounded-xl border border-slate-200 bg-white py-1.5 shadow-xl text-sm">
                                        <div class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Pilih Kategori Excel (.xlsx)</div>
                                        <a href="{{ $exportUrl('reports.duk.excel', 'dosen') }}" class="block px-3 py-2 text-slate-700 hover:bg-blue-50 hover:text-blue-800 font-medium">DUK Dosen (PNS &amp; PPPK)</a>
                                        <a href="{{ $exportUrl('reports.duk.excel', 'dosen_pns') }}" class="block pl-6 pr-3 py-1.5 text-xs text-slate-600 hover:bg-blue-50">• Khusus Dosen PNS</a>
                                        <a href="{{ $exportUrl('reports.duk.excel', 'dosen_pppk') }}" class="block pl-6 pr-3 py-1.5 text-xs text-slate-600 hover:bg-blue-50">• Khusus Dosen PPPK</a>
                                        <div class="my-1 border-t border-slate-100"></div>
                                        <a href="{{ $exportUrl('reports.duk.excel', 'tendik') }}" class="block px-3 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 font-medium">DUK Tendik (PNS &amp; PPPK)</a>
                                        <a href="{{ $exportUrl('reports.duk.excel', 'tendik_pns') }}" class="block pl-6 pr-3 py-1.5 text-xs text-slate-600 hover:bg-emerald-50">• Khusus Tendik PNS</a>
                                        <a href="{{ $exportUrl('reports.duk.excel', 'tendik_pppk') }}" class="block pl-6 pr-3 py-1.5 text-xs text-slate-600 hover:bg-emerald-50">• Khusus Tendik PPPK</a>
                                        <div class="my-1 border-t border-slate-100"></div>
                                        <a href="{{ $exportUrl('reports.duk.excel', 'phl') }}" class="block px-3 py-2 text-slate-700 hover:bg-amber-50 hover:text-amber-800 font-medium">Daftar PHL &amp; Kontrak (ULP)</a>
                                        <div class="my-1 border-t border-slate-100"></div>
                                        <a href="{{ $exportUrl('reports.duk.excel', 'all') }}" class="block px-3 py-2 text-emerald-700 hover:bg-emerald-50 font-semibold">Semua Kategori (4 Sheet Terpisah)</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Indikator Filter Aktif --}}
                        @if($filter)
                            <div class="flex flex-wrap items-center justify-between gap-2 bg-blue-50 border border-blue-200 px-4 py-2 rounded-lg text-xs text-blue-800 font-medium">
                                <div>
                                    Menampilkan DUK untuk kategori: <strong>{{ strtoupper(str_replace('_', ' ', $filter)) }}</strong>
                                </div>
                                <div class="flex items-center gap-3">
                                    <a href="{{ $exportUrl('reports.duk.pdf', $filter) }}" target="_blank" class="text-red-700 underline font-bold hover:text-red-900">PDF Kategori Ini</a>
                                    <a href="{{ $exportUrl('reports.duk.excel', $filter) }}" class="text-emerald-700 underline font-bold hover:text-emerald-900">Excel Kategori Ini</a>
                                    <a href="{{ route('duk.index', request()->except('filter')) }}" class="text-blue-600 underline font-bold hover:text-blue-800">Tampilkan Semua Kategori</a>
                                </div>
                            </div>
                        @endif
                    @else
                        {{-- Pemberitahuan Privasi Data ASN untuk Akun Pegawai --}}
                        <div class="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50/70 p-4 text-blue-900">
                            <svg class="h-5 w-5 text-blue-600 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="text-xs space-y-1">
                                <p class="font-bold text-sm text-blue-800">Pemberitahuan Privasi Data ASN</p>
                                <p class="text-slate-600">
                                    Sesuai regulasi perlindungan data pribadi ASN, Anda hanya dapat melihat data dan urutan hierarki DUK pada kelompok kepegawaian Anda. Nomor urut yang tertera pada kolom <strong>No</strong> merupakan peringkat resmi Anda di dalam daftar hierarki kepangkatan fakultas.
                                </p>
                            </div>
                        </div>
                    @endif

                    {{-- ========================================================================= --}}
                    {{-- 1. TABEL DUK DOSEN PNS (PP No. 15/1979)                                   --}}
                    {{-- ========================================================================= --}}
                    @if(($isExecutiveView && (!$filter || $filter === 'dosen_pns')) || (!$isExecutiveView && $cntDosenPns > 0))
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-blue-50 border-l-4 border-blue-600 px-4 py-2.5 rounded-r-lg">
                            <div class="flex items-center gap-2">
                                <span class="text-base font-bold text-blue-900">👨‍🏫 {{ $isExecutiveView ? 'I. ' : '' }}DAFTAR URUT KEPANGKATAN DOSEN PNS</span>
                                <span class="px-2 py-0.5 text-xs font-bold bg-blue-600 text-white rounded-full">{{ $cntDosenPns }} Orang</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="hidden sm:inline text-xs text-blue-700 font-medium">Tenaga Pendidik PNS</span>
                                @if($isExecutiveView)
                                    <a href="{{ $exportUrl('reports.duk.pdf', 'dosen_pns') }}" target="_blank" class="rounded bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-red-700 transition">PDF</a>
                                    <a href="{{ $exportUrl('reports.duk.excel', 'dosen_pns') }}" class="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 transition">Excel</a>
                                @endif
                            </div>
                        </div>

                        <x-enterprise.data-table>
                            <x-slot name="head">
                                <tr>
                                    <th class="w-12 px-3 py-3 text-center">No</th>
                                    <th class="px-3 py-3 text-left">Nama / NIP / NIDN</th>
                                    <th class="px-3 py-3 text-center">Gol / Pangkat</th>
                                    <th class="px-3 py-3 text-left">Unit Kerja &amp; Jabatan</th>
                                    <th class="px-3 py-3 text-left">Latihan Jabatan / Diklat</th>
                                    <th class="px-3 py-3 text-center">Pendidikan</th>
                                    <th class="px-3 py-3 text-center">Tgl Lahir / Usia</th>
                                    <th class="px-3 py-3 text-center">TMT Pangkat<br><span class="text-[10px] text-slate-500 font-normal">(Lama / KP Depan)</span></th>
                                    <th class="px-3 py-3 text-center">TMT KGB<br><span class="text-[10px] text-slate-500 font-normal">(Lama / Depan)</span></th>
                                    <th class="px-3 py-3 text-center">Masa Kerja</th>
                                    <th class="px-3 py-3 text-center">Satyalancana / Status</th>
                                </tr>
                            </x-slot>

                            @forelse($dosenPnsList as $row)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-3 text-center font-medium text-slate-600">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                                    <td class="px-3 py-3">
                                        @if(Auth::user()->hasRole(['admin', 'pimpinan']) || (int)Auth::user()->pegawai_id === (int)$row->id)
                                            <a href="{{ route('pegawai.show', $row->id) }}" class="font-semibold text-slate-900 hover:text-blue-600 hover:underline">
                                                {{ $row->nama_lengkap ?? $row->nama }}
                                            </a>
                                        @else
                                            <span class="font-semibold text-slate-900">{{ $row->nama_lengkap ?? $row->nama }}</span>
                                        @endif
                                        <div class="text-xs text-slate-500 font-mono">NIP. {{ $row->nip ?? '-' }}</div>
                                        @if($row->nidn_nuptk)
                                            <div class="text-[11px] font-mono text-blue-600">NIDN: {{ $row->nidn_nuptk }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="font-bold text-slate-800">{{ $row->golongan?->nama_golongan ?? '-' }}</div>
                                        <div class="text-xs text-slate-500">{{ $row->golongan?->nama_pangkat ?? '' }}</div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-slate-800">{{ $row->unit_kerja_tampil }}</div>
                                        <div class="text-xs text-slate-500">{{ $row->jabatan_tampil }}</div>
                                        @if($row->tmt_jabatan_tampil !== '-')
                                            <div class="text-[10px] text-slate-400">TMT Jab: {{ $row->tmt_jabatan_tampil }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-xs text-slate-600 max-w-[180px]">{{ $row->diklat_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700">{{ $row->pendidikan_duk_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-600 whitespace-nowrap">{{ $row->usia_duk_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs whitespace-nowrap">
                                        <span class="text-slate-600">{{ $row->tmt_pangkat_terakhir ? $row->tmt_pangkat_terakhir->format('d/m/Y') : '-' }}</span>
                                        <br>
                                        <strong class="text-blue-700">{{ $row->kp_berikutnya_kalkulasi ? $row->kp_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                                    </td>
                                    <td class="px-3 py-3 text-center text-xs whitespace-nowrap">
                                        <span class="text-slate-600">{{ $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-' }}</span>
                                        <br>
                                        <strong class="text-emerald-700">{{ $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                                    </td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700 whitespace-nowrap">{{ $row->masa_kerja_formatted }}</td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="text-xs font-medium text-slate-700">{{ $row->satyalancana_tampil }}</div>
                                        <div class="mt-1">
                                            <x-enterprise.badge color="{{ $row->status_pegawai == 'Aktif' ? 'green' : 'blue' }}">
                                                {{ $row->status_pegawai ?? 'Aktif' }}
                                            </x-enterprise.badge>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="px-4 py-6 text-center text-slate-400">Tidak ada data Dosen PNS yang ditemukan.</td>
                                </tr>
                            @endforelse
                        </x-enterprise.data-table>

                        @if(method_exists($dosenPnsList, 'links'))
                            <div class="mt-4">{{ $dosenPnsList->links() }}</div>
                        @endif
                    </div>
                    @endif

                    {{-- ========================================================================= --}}
                    {{-- 2. TABEL DUK DOSEN PPPK (PP No. 49/2018 & Perpres No. 11/2024)            --}}
                    {{-- ========================================================================= --}}
                    @if(($isExecutiveView && (!$filter || $filter === 'dosen_pppk')) || (!$isExecutiveView && $cntDosenPppk > 0))
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-indigo-50 border-l-4 border-indigo-600 px-4 py-2.5 rounded-r-lg">
                            <div class="flex items-center gap-2">
                                <span class="text-base font-bold text-indigo-900">🎓 {{ $isExecutiveView ? 'II. ' : '' }}DAFTAR URUT KEPANGKATAN DOSEN PPPK</span>
                                <span class="px-2 py-0.5 text-xs font-bold bg-indigo-600 text-white rounded-full">{{ $cntDosenPppk }} Orang</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="hidden sm:inline text-xs text-indigo-700 font-medium">Tenaga Pendidik PPPK (Perpres 11/2024)</span>
                                @if($isExecutiveView)
                                    <a href="{{ $exportUrl('reports.duk.pdf', 'dosen_pppk') }}" target="_blank" class="rounded bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-red-700 transition">PDF</a>
                                    <a href="{{ $exportUrl('reports.duk.excel', 'dosen_pppk') }}" class="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 transition">Excel</a>
                                @endif
                            </div>
                        </div>

                        <x-enterprise.data-table>
                            <x-slot name="head">
                                <tr>
                                    <th class="w-12 px-3 py-3 text-center">No</th>
                                    <th class="px-3 py-3 text-left">Nama / NI PPPK / NIDN</th>
                                    <th class="px-3 py-3 text-center">Golongan PPPK</th>
                                    <th class="px-3 py-3 text-left">Unit Kerja &amp; Jabatan</th>
                                    <th class="px-3 py-3 text-left">Latihan Jabatan / Diklat</th>
                                    <th class="px-3 py-3 text-center">Pendidikan</th>
                                    <th class="px-3 py-3 text-center">Tgl Lahir / Usia</th>
                                    <th class="px-3 py-3 text-center">TMT Pengangkatan</th>
                                    <th class="px-3 py-3 text-center">Masa Perjanjian Kerja</th>
                                    <th class="px-3 py-3 text-center">TMT KGB<br><span class="text-[10px] text-slate-500 font-normal">(Lama / Depan)</span></th>
                                    <th class="px-3 py-3 text-center">Masa Kerja / Status</th>
                                </tr>
                            </x-slot>

                            @forelse($dosenPppkList as $row)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-3 text-center font-medium text-slate-600">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                                    <td class="px-3 py-3">
                                        @if(Auth::user()->hasRole(['admin', 'pimpinan']) || (int)Auth::user()->pegawai_id === (int)$row->id)
                                            <a href="{{ route('pegawai.show', $row->id) }}" class="font-semibold text-slate-900 hover:text-indigo-600 hover:underline">
                                                {{ $row->nama_lengkap ?? $row->nama }}
                                            </a>
                                        @else
                                            <span class="font-semibold text-slate-900">{{ $row->nama_lengkap ?? $row->nama }}</span>
                                        @endif
                                        <div class="text-xs text-slate-500 font-mono">NI PPPK. {{ $row->nip ?? '-' }}</div>
                                        @if($row->nidn_nuptk)
                                            <div class="text-[11px] font-mono text-indigo-600">NIDN: {{ $row->nidn_nuptk }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="font-bold text-indigo-900">{{ $row->golongan?->nama_golongan ? 'Gol. ' . $row->golongan->nama_golongan : '-' }}</div>
                                        <div class="text-[10px] text-slate-500">PPPK</div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-slate-800">{{ $row->unit_kerja_tampil }}</div>
                                        <div class="text-xs text-slate-500">{{ $row->jabatan_tampil }}</div>
                                        @if($row->tmt_jabatan_tampil !== '-')
                                            <div class="text-[10px] text-slate-400">TMT Jab: {{ $row->tmt_jabatan_tampil }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-xs text-slate-600 max-w-[180px]">{{ $row->diklat_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700">{{ $row->pendidikan_duk_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-600 whitespace-nowrap">{{ $row->usia_duk_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700 whitespace-nowrap">{{ $resolveTmtAngkat($row) }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700 whitespace-nowrap">
                                        @if($row->tanggal_kontrak_mulai || $row->tanggal_kontrak_selesai)
                                            {{ $row->tanggal_kontrak_mulai ? $row->tanggal_kontrak_mulai->format('d/m/Y') : '-' }}
                                            <span class="text-slate-400"> s/d </span>
                                            <strong>{{ $row->tanggal_kontrak_selesai ? $row->tanggal_kontrak_selesai->format('d/m/Y') : 'Aktif' }}</strong>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center text-xs whitespace-nowrap">
                                        <span class="text-slate-600">{{ $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-' }}</span>
                                        <br>
                                        <strong class="text-emerald-700">{{ $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="text-xs text-slate-700 whitespace-nowrap">{{ $row->masa_kerja_formatted }}</div>
                                        <div class="mt-1">
                                            <x-enterprise.badge color="{{ $row->status_pegawai == 'Aktif' ? 'green' : 'blue' }}">
                                                {{ $row->status_pegawai ?? 'Aktif' }}
                                            </x-enterprise.badge>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="px-4 py-6 text-center text-slate-400">Tidak ada data Dosen PPPK yang ditemukan.</td>
                                </tr>
                            @endforelse
                        </x-enterprise.data-table>

                        @if(method_exists($dosenPppkList, 'links'))
                            <div class="mt-4">{{ $dosenPppkList->links() }}</div>
                        @endif
                    </div>
                    @endif

                    {{-- ========================================================================= --}}
                    {{-- 3. TABEL DUK TENAGA KEPENDIDIKAN (TENDIK) PNS (PP No. 15/1979)            --}}
                    {{-- ========================================================================= --}}
                    @if(($isExecutiveView && (!$filter || $filter === 'tendik_pns')) || (!$isExecutiveView && $cntTendikPns > 0))
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-emerald-50 border-l-4 border-emerald-600 px-4 py-2.5 rounded-r-lg">
                            <div class="flex items-center gap-2">
                                <span class="text-base font-bold text-emerald-900">🧑‍💼 {{ $isExecutiveView ? 'III. ' : '' }}DAFTAR URUT KEPANGKATAN TENAGA KEPENDIDIKAN (TENDIK) PNS</span>
                                <span class="px-2 py-0.5 text-xs font-bold bg-emerald-600 text-white rounded-full">{{ $cntTendikPns }} Orang</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="hidden sm:inline text-xs text-emerald-700 font-medium">Staf Administrasi / Laboran PNS</span>
                                @if($isExecutiveView)
                                    <a href="{{ $exportUrl('reports.duk.pdf', 'tendik_pns') }}" target="_blank" class="rounded bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-red-700 transition">PDF</a>
                                    <a href="{{ $exportUrl('reports.duk.excel', 'tendik_pns') }}" class="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 transition">Excel</a>
                                @endif
                            </div>
                        </div>

                        <x-enterprise.data-table>
                            <x-slot name="head">
                                <tr>
                                    <th class="w-12 px-3 py-3 text-center">No</th>
                                    <th class="px-3 py-3 text-left">Nama / NIP</th>
                                    <th class="px-3 py-3 text-center">Gol / Pangkat</th>
                                    <th class="px-3 py-3 text-left">Unit Kerja &amp; Jabatan</th>
                                    <th class="px-3 py-3 text-left">Latihan Jabatan / Diklat</th>
                                    <th class="px-3 py-3 text-center">Pendidikan</th>
                                    <th class="px-3 py-3 text-center">Tgl Lahir / Usia</th>
                                    <th class="px-3 py-3 text-center">TMT Pangkat<br><span class="text-[10px] text-slate-500 font-normal">(Lama / KP Depan)</span></th>
                                    <th class="px-3 py-3 text-center">TMT KGB<br><span class="text-[10px] text-slate-500 font-normal">(Lama / Depan)</span></th>
                                    <th class="px-3 py-3 text-center">Masa Kerja</th>
                                    <th class="px-3 py-3 text-center">Satyalancana / Status</th>
                                </tr>
                            </x-slot>

                            @forelse($tendikPnsList as $row)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-3 text-center font-medium text-slate-600">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                                    <td class="px-3 py-3">
                                        @if(Auth::user()->hasRole(['admin', 'pimpinan']) || (int)Auth::user()->pegawai_id === (int)$row->id)
                                            <a href="{{ route('pegawai.show', $row->id) }}" class="font-semibold text-slate-900 hover:text-emerald-700 hover:underline">
                                                {{ $row->nama_lengkap ?? $row->nama }}
                                            </a>
                                        @else
                                            <span class="font-semibold text-slate-900">{{ $row->nama_lengkap ?? $row->nama }}</span>
                                        @endif
                                        <div class="text-xs text-slate-500 font-mono">NIP. {{ $row->nip ?? '-' }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="font-bold text-slate-800">{{ $row->golongan?->nama_golongan ?? '-' }}</div>
                                        <div class="text-xs text-slate-500">{{ $row->golongan?->nama_pangkat ?? '' }}</div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-slate-800">{{ $row->unit_kerja_tampil }}</div>
                                        <div class="text-xs text-slate-500">{{ $row->jabatan_tampil }}</div>
                                        @if($row->tmt_jabatan_tampil !== '-')
                                            <div class="text-[10px] text-slate-400">TMT Jab: {{ $row->tmt_jabatan_tampil }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-xs text-slate-600 max-w-[180px]">{{ $row->diklat_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700">{{ $row->pendidikan_duk_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-600 whitespace-nowrap">{{ $row->usia_duk_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs whitespace-nowrap">
                                        <span class="text-slate-600">{{ $row->tmt_pangkat_terakhir ? $row->tmt_pangkat_terakhir->format('d/m/Y') : '-' }}</span>
                                        <br>
                                        <strong class="text-blue-700">{{ $row->kp_berikutnya_kalkulasi ? $row->kp_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                                    </td>
                                    <td class="px-3 py-3 text-center text-xs whitespace-nowrap">
                                        <span class="text-slate-600">{{ $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-' }}</span>
                                        <br>
                                        <strong class="text-emerald-700">{{ $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                                    </td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700 whitespace-nowrap">{{ $row->masa_kerja_formatted }}</td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="text-xs font-medium text-slate-700">{{ $row->satyalancana_tampil }}</div>
                                        <div class="mt-1">
                                            <x-enterprise.badge color="{{ $row->status_pegawai == 'Aktif' ? 'green' : 'blue' }}">
                                                {{ $row->status_pegawai ?? 'Aktif' }}
                                            </x-enterprise.badge>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="px-4 py-6 text-center text-slate-400">Tidak ada data Tendik PNS yang ditemukan.</td>
                                </tr>
                            @endforelse
                        </x-enterprise.data-table>

                        @if(method_exists($tendikPnsList, 'links'))
                            <div class="mt-4">{{ $tendikPnsList->links() }}</div>
                        @endif
                    </div>
                    @endif

                    {{-- ========================================================================= --}}
                    {{-- 4. TABEL DUK TENAGA KEPENDIDIKAN (TENDIK) PPPK (PP 49/2018 & Perpres 11)  --}}
                    {{-- ========================================================================= --}}
                    @if(($isExecutiveView && (!$filter || $filter === 'tendik_pppk')) || (!$isExecutiveView && $cntTendikPppk > 0))
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-teal-50 border-l-4 border-teal-600 px-4 py-2.5 rounded-r-lg">
                            <div class="flex items-center gap-2">
                                <span class="text-base font-bold text-teal-900">📑 {{ $isExecutiveView ? 'IV. ' : '' }}DAFTAR URUT KEPANGKATAN TENAGA KEPENDIDIKAN (TENDIK) PPPK</span>
                                <span class="px-2 py-0.5 text-xs font-bold bg-teal-600 text-white rounded-full">{{ $cntTendikPppk }} Orang</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="hidden sm:inline text-xs text-teal-700 font-medium">Staf Administrasi / Laboran PPPK (Perpres 11/2024)</span>
                                @if($isExecutiveView)
                                    <a href="{{ $exportUrl('reports.duk.pdf', 'tendik_pppk') }}" target="_blank" class="rounded bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-red-700 transition">PDF</a>
                                    <a href="{{ $exportUrl('reports.duk.excel', 'tendik_pppk') }}" class="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 transition">Excel</a>
                                @endif
                            </div>
                        </div>

                        <x-enterprise.data-table>
                            <x-slot name="head">
                                <tr>
                                    <th class="w-12 px-3 py-3 text-center">No</th>
                                    <th class="px-3 py-3 text-left">Nama / NI PPPK</th>
                                    <th class="px-3 py-3 text-center">Golongan PPPK</th>
                                    <th class="px-3 py-3 text-left">Unit Kerja &amp; Jabatan</th>
                                    <th class="px-3 py-3 text-left">Latihan Jabatan / Diklat</th>
                                    <th class="px-3 py-3 text-center">Pendidikan</th>
                                    <th class="px-3 py-3 text-center">Tgl Lahir / Usia</th>
                                    <th class="px-3 py-3 text-center">TMT Pengangkatan</th>
                                    <th class="px-3 py-3 text-center">Masa Perjanjian Kerja</th>
                                    <th class="px-3 py-3 text-center">TMT KGB<br><span class="text-[10px] text-slate-500 font-normal">(Lama / Depan)</span></th>
                                    <th class="px-3 py-3 text-center">Masa Kerja / Status</th>
                                </tr>
                            </x-slot>

                            @forelse($tendikPppkList as $row)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-3 text-center font-medium text-slate-600">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                                    <td class="px-3 py-3">
                                        @if(Auth::user()->hasRole(['admin', 'pimpinan']) || (int)Auth::user()->pegawai_id === (int)$row->id)
                                            <a href="{{ route('pegawai.show', $row->id) }}" class="font-semibold text-slate-900 hover:text-teal-700 hover:underline">
                                                {{ $row->nama_lengkap ?? $row->nama }}
                                            </a>
                                        @else
                                            <span class="font-semibold text-slate-900">{{ $row->nama_lengkap ?? $row->nama }}</span>
                                        @endif
                                        <div class="text-xs text-slate-500 font-mono">NI PPPK. {{ $row->nip ?? '-' }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="font-bold text-teal-900">{{ $row->golongan?->nama_golongan ? 'Gol. ' . $row->golongan->nama_golongan : '-' }}</div>
                                        <div class="text-[10px] text-slate-500">PPPK</div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-slate-800">{{ $row->unit_kerja_tampil }}</div>
                                        <div class="text-xs text-slate-500">{{ $row->jabatan_tampil }}</div>
                                        @if($row->tmt_jabatan_tampil !== '-')
                                            <div class="text-[10px] text-slate-400">TMT Jab: {{ $row->tmt_jabatan_tampil }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-xs text-slate-600 max-w-[180px]">{{ $row->diklat_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700">{{ $row->pendidikan_duk_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-600 whitespace-nowrap">{{ $row->usia_duk_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700 whitespace-nowrap">{{ $resolveTmtAngkat($row) }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-700 whitespace-nowrap">
                                        @if($row->tanggal_kontrak_mulai || $row->tanggal_kontrak_selesai)
                                            {{ $row->tanggal_kontrak_mulai ? $row->tanggal_kontrak_mulai->format('d/m/Y') : '-' }}
                                            <span class="text-slate-400"> s/d </span>
                                            <strong>{{ $row->tanggal_kontrak_selesai ? $row->tanggal_kontrak_selesai->format('d/m/Y') : 'Aktif' }}</strong>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center text-xs whitespace-nowrap">
                                        <span class="text-slate-600">{{ $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-' }}</span>
                                        <br>
                                        <strong class="text-emerald-700">{{ $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <div class="text-xs text-slate-700 whitespace-nowrap">{{ $row->masa_kerja_formatted }}</div>
                                        <div class="mt-1">
                                            <x-enterprise.badge color="{{ $row->status_pegawai == 'Aktif' ? 'green' : 'blue' }}">
                                                {{ $row->status_pegawai ?? 'Aktif' }}
                                            </x-enterprise.badge>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="px-4 py-6 text-center text-slate-400">Tidak ada data Tendik PPPK yang ditemukan.</td>
                                </tr>
                            @endforelse
                        </x-enterprise.data-table>

                        @if(method_exists($tendikPppkList, 'links'))
                            <div class="mt-4">{{ $tendikPppkList->links() }}</div>
                        @endif
                    </div>
                    @endif

                    {{-- ========================================================================= --}}
                    {{-- 5. TABEL PHL & TENAGA KONTRAK (ULP)                                       --}}
                    {{-- ========================================================================= --}}
                    @if(($isExecutiveView && (!$filter || $filter === 'phl')) || (!$isExecutiveView && $cntPhl > 0))
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-amber-50 border-l-4 border-amber-600 px-4 py-2.5 rounded-r-lg">
                            <div class="flex items-center gap-2">
                                <span class="text-base font-bold text-amber-900">👷 {{ $isExecutiveView ? 'V. ' : '' }}DAFTAR URUT PEGAWAI HARIAN LEPAS (PHL) &amp; TENAGA KONTRAK (ULP)</span>
                                <span class="px-2 py-0.5 text-xs font-bold bg-amber-600 text-white rounded-full">{{ $cntPhl }} Orang</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="hidden sm:inline text-xs text-amber-700 font-medium">Non-ASN &amp; Kontrak Kerja</span>
                                @if($isExecutiveView)
                                    <a href="{{ $exportUrl('reports.duk.pdf', 'phl') }}" target="_blank" class="rounded bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-red-700 transition">PDF</a>
                                    <a href="{{ $exportUrl('reports.duk.excel', 'phl') }}" class="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 transition">Excel</a>
                                @endif
                            </div>
                        </div>

                        <x-enterprise.data-table>
                            <x-slot name="head">
                                <tr>
                                    <th class="w-12 px-3 py-3 text-center">No</th>
                                    <th class="px-3 py-3 text-left">Nama / ID Pegawai</th>
                                    <th class="px-3 py-3 text-center">Kategori</th>
                                    <th class="px-3 py-3 text-left">Jenis Kontrak / Jabatan</th>
                                    <th class="px-3 py-3 text-left">Unit Kerja</th>
                                    <th class="px-3 py-3 text-center">Pendidikan</th>
                                    <th class="px-3 py-3 text-center">Periode Kontrak</th>
                                    <th class="px-3 py-3 text-center">Masa Kerja</th>
                                    <th class="w-24 px-3 py-3 text-center">Status</th>
                                </tr>
                            </x-slot>

                            @forelse($phlList as $row)
                                @php $isUlp = $row->profil_kategori === 'ulp'; @endphp
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-3 text-center font-medium text-slate-600">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                                    <td class="px-3 py-3">
                                        @if(Auth::user()->hasRole(['admin', 'pimpinan']) || (int)Auth::user()->pegawai_id === (int)$row->id)
                                            <a href="{{ route('pegawai.show', $row->id) }}" class="font-semibold text-slate-900 hover:text-amber-800 hover:underline">
                                                {{ $row->nama_lengkap ?? $row->nama }}
                                            </a>
                                        @else
                                            <span class="font-semibold text-slate-900">{{ $row->nama_lengkap ?? $row->nama }}</span>
                                        @endif
                                        <div class="text-xs text-slate-500 font-mono">ID: {{ $row->nip ?? '-' }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <x-enterprise.badge color="{{ $isUlp ? 'blue' : 'amber' }}">
                                            {{ $isUlp ? 'ULP' : 'PHL' }}
                                        </x-enterprise.badge>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-slate-800">{{ $row->jabatan?->nama_jabatan ?? ($isUlp ? 'Tenaga ULP' : 'Tenaga Penunjang / PHL') }}</div>
                                        <div class="text-xs text-amber-700 font-medium">{{ $row->jenis_kontrak ?? ($isUlp ? 'Kontrak ULP' : 'Kontrak Harian / Tahunan') }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-slate-600">{{ $row->unit_kerja_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-slate-600">{{ $row->pendidikan_tampil }}</td>
                                    <td class="px-3 py-3 text-center text-xs whitespace-nowrap">
                                        <span class="text-slate-700">{{ $row->tanggal_kontrak_mulai ? $row->tanggal_kontrak_mulai->format('d/m/Y') : ($row->tanggal_masuk ? $row->tanggal_masuk->format('d/m/Y') : '-') }}</span>
                                        <span class="text-slate-400"> s/d </span>
                                        <span class="text-slate-700 font-semibold">{{ $row->tanggal_kontrak_selesai ? $row->tanggal_kontrak_selesai->format('d/m/Y') : 'Aktif' }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-600 whitespace-nowrap">{{ $row->masa_kerja_formatted }}</td>
                                    <td class="px-3 py-3 text-center">
                                        <x-enterprise.badge color="{{ $row->status_pegawai == 'Aktif' ? 'green' : 'amber' }}">
                                            {{ $row->status_pegawai ?? 'Aktif' }}
                                        </x-enterprise.badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-6 text-center text-slate-400">Tidak ada data PHL / ULP yang ditemukan.</td>
                                </tr>
                            @endforelse
                        </x-enterprise.data-table>

                        @if(method_exists($phlList, 'links'))
                            <div class="mt-4">{{ $phlList->links() }}</div>
                        @endif
                    </div>
                    @endif

                    @if(!$isExecutiveView && ($cntDosenPns + $cntDosenPppk + $cntTendikPns + $cntTendikPppk + $cntPhl) === 0)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-8 text-center text-slate-500 text-sm">
                            Akun Anda belum terhubung dengan data kepegawaian pada Daftar Urut Kepangkatan (DUK).
                        </div>
                    @endif

                </div>
            </x-enterprise.card>

        </div>
    </div>
</x-app-layout>
