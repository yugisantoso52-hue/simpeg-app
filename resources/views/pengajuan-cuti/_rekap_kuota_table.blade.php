@props([
    'items',
    'tahun',
    'filterKey' => null,
    'canEditKuota' => null,
    'sectionTitle',
    'sectionSubtitle' => '',
    'icon' => '👥',
    'accent' => 'blue', // blue | purple | emerald | amber
    'emptyText' => 'Tidak ada data pegawai pada kategori ini.',
])

@php
    $canEditRow = $canEditKuota ?? Auth::user()->hasRole('admin');
    $theme = match ($accent) {
        'purple'  => ['bar' => 'bg-purple-50 border-purple-600', 'title' => 'text-purple-900', 'badge' => 'bg-purple-600 text-white', 'sub' => 'text-purple-700'],
        'emerald' => ['bar' => 'bg-emerald-50 border-emerald-600', 'title' => 'text-emerald-900', 'badge' => 'bg-emerald-600 text-white', 'sub' => 'text-emerald-700'],
        'amber'   => ['bar' => 'bg-amber-50 border-amber-600', 'title' => 'text-amber-900', 'badge' => 'bg-amber-600 text-white', 'sub' => 'text-amber-800'],
        default   => ['bar' => 'bg-blue-50 border-blue-600', 'title' => 'text-blue-900', 'badge' => 'bg-blue-600 text-white', 'sub' => 'text-blue-700'],
    };
    $totalCount = method_exists($items, 'total') ? $items->total() : count($items);
    $tablePdfParams = array_merge(
        request()->except(['filter', 'jenis_pegawai', 'status_asn', 'dosen_pns_page', 'dosen_pppk_page', 'tendik_pns_page', 'tendik_pppk_page']),
        ['tahun' => $tahun] + ($filterKey ? ['filter' => $filterKey] : [])
    );
@endphp

<div class="bg-white rounded-xl shadow-xs border border-gray-200 overflow-hidden">
    {{-- Header Kelompok Gaya DUK + Tombol Ekspor PDF Per Tabel --}}
    <div class="flex flex-wrap items-center justify-between gap-2 {{ $theme['bar'] }} border-l-4 px-4 py-2.5 border-b border-gray-200">
        <div class="flex items-center gap-2">
            <span class="text-sm sm:text-base font-bold {{ $theme['title'] }}">{{ $icon }} {{ $sectionTitle }}</span>
            <span class="px-2 py-0.5 text-[11px] font-bold {{ $theme['badge'] }} rounded-full">{{ $totalCount }} Orang</span>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            @if($sectionSubtitle)
                <span class="text-xs {{ $theme['sub'] }} font-medium">{{ $sectionSubtitle }}</span>
            @endif
            @if($filterKey)
                <a href="{{ route('pengajuan-cuti.rekap-kuota.export-pdf', $tablePdfParams) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold shadow-2xs transition whitespace-nowrap"
                   title="Ekspor PDF khusus {{ $sectionTitle }}">
                    <span>📄</span> Ekspor PDF
                </a>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left text-gray-700 border-collapse">
            <thead class="text-[11px] uppercase bg-slate-100 text-slate-800 font-bold border-b border-gray-300">
                <tr>
                    <th rowspan="2" class="py-3 px-2 text-center w-10 border-r border-gray-200 bg-slate-100">No</th>
                    <th rowspan="2" class="py-3 px-3 border-r border-gray-200 min-w-[210px] bg-slate-100">Pegawai &amp; NIP</th>
                    <th rowspan="2" class="py-3 px-3 border-r border-gray-200 min-w-[180px] bg-slate-100">Unit Kerja &amp; Jabatan</th>
                    <th colspan="9" class="py-2 px-3 text-center bg-slate-200/90 border-b border-r border-gray-300 text-slate-900 tracking-wider">
                        JENIS CUTI (UU No. 20/2023 • PerBKN 7/2021 [PNS] &amp; PerBKN 7/2022 [PPPK])
                    </th>
                    <th rowspan="2" class="py-3 px-3 text-center border-r border-gray-200 min-w-[235px] bg-slate-100">Tgl Pengajuan &amp; Pelaksanaan</th>
                    <th rowspan="2" class="py-3 px-2 text-center w-24 bg-slate-100">Aksi</th>
                </tr>
                <tr class="bg-slate-50 text-[10px] text-slate-700 border-b border-gray-200">
                    <th class="py-2 px-2 text-center border-r border-gray-200 bg-red-50 text-red-900" title="Sisa Cuti Tahun {{ $tahun - 2 }}">{{ $tahun - 2 }} (N-2) <span class="block text-[8px] font-normal text-red-700">(Sisa)</span></th>
                    <th class="py-2 px-2 text-center border-r border-gray-200 bg-amber-50 text-amber-900" title="Sisa Cuti Tahun {{ $tahun - 1 }}">{{ $tahun - 1 }} (N-1) <span class="block text-[8px] font-normal text-amber-700">(Sisa)</span></th>
                    <th class="py-2 px-2 text-center border-r border-gray-200 bg-emerald-50 text-emerald-900 font-bold" title="Cuti Tahunan Terpakai Tahun {{ $tahun }}">{{ $tahun }} (N) <span class="block text-[8px] font-normal text-emerald-700">(Terpakai)</span></th>
                    <th class="py-2 px-2 text-center border-r border-gray-200 bg-teal-100 text-teal-950 font-black">Sisa</th>
                    <th class="py-2 px-2 text-center border-r border-gray-200 bg-slate-50" title="Khusus PNS (Masa Kerja ≥ 5 Tahun)">Cuti Besar <span class="block text-[8px] font-normal text-blue-700">(PNS)</span></th>
                    <th class="py-2 px-2 text-center border-r border-gray-200 bg-slate-50">Cuti Sakit</th>
                    <th class="py-2 px-2 text-center border-r border-gray-200 bg-slate-50">Cuti Melahirkan</th>
                    <th class="py-2 px-2 text-center border-r border-gray-200 bg-slate-50" title="Khusus PNS (PPPK menggunakan Cuti Tahunan Pasal 9)">CAP <span class="block text-[8px] font-normal text-blue-700">(PNS)</span></th>
                    <th class="py-2 px-2 text-center border-r border-gray-200 bg-slate-50" title="Khusus PNS (Masa Kerja ≥ 5 Tahun)">CLTN <span class="block text-[8px] font-normal text-blue-700">(PNS)</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($items as $p)
                    @php
                        $rekap = $p->getCutiRekapBkn($tahun);
                        $isPppkRow = $rekap['is_pppk'];

                        $recN  = $p->kuotaCuti->firstWhere('tahun', $tahun);
                        $recN1 = $p->kuotaCuti->firstWhere('tahun', $tahun - 1);
                        $recN2 = $p->kuotaCuti->firstWhere('tahun', $tahun - 2);
                        $rowNumber = method_exists($items, 'currentPage')
                            ? ($items->currentPage() - 1) * $items->perPage() + $loop->iteration
                            : $loop->iteration;

                        // Ambil transaksi approved tahun N dari relasi eager-loaded (tanpa N+1 query)
                        $approvedYearN = $p->pengajuanCuti->filter(function ($c) use ($tahun) {
                            $st = strtolower((string) $c->status);
                            if (!in_array($st, ['disetujui', 'selesai'], true)) return false;
                            $yStart = $c->tanggal_mulai ? (int) $c->tanggal_mulai->format('Y') : 0;
                            $yEnd   = $c->tanggal_selesai ? (int) $c->tanggal_selesai->format('Y') : 0;
                            return $yStart === (int) $tahun || $yEnd === (int) $tahun;
                        })->sortByDesc('id');

                        $findByKeyword = fn(string $kw) => $approvedYearN->first(fn($c) => str_contains(strtolower((string) $c->jenis_cuti), $kw));
                        $txBesar      = $findByKeyword('besar');
                        $txSakit      = $findByKeyword('sakit');
                        $txMelahirkan = $findByKeyword('melahirkan');
                        $txCap        = $findByKeyword('penting');
                        $txCltn       = $findByKeyword('tanggungan');
                        $txLatest     = $approvedYearN->first();
                        $defaultDate  = "{$tahun}-" . now()->format('m-d');
                        $pNamaJs      = \Illuminate\Support\Js::from($p->nama_lengkap ?? $p->nama);
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition">
                        {{-- No --}}
                        <td class="py-2.5 px-2 text-center font-mono text-gray-400 border-r border-gray-100">
                            {{ $rowNumber }}
                        </td>
                        {{-- Nama & NIP --}}
                        <td class="py-2.5 px-3 border-r border-gray-100">
                            <div>
                                <a href="{{ route('pengajuan-cuti.buku-cuti', ['pegawai_id' => $p->id, 'tahun' => $tahun]) }}"
                                   class="font-bold text-gray-900 hover:text-emerald-700 hover:underline leading-tight"
                                   title="Buka Buku Kendali Cuti Pegawai — {{ $rekap['regulasi_acuan'] }}">
                                    {{ $p->nama_lengkap ?? $p->nama }}
                                </a>
                            </div>
                            <div class="text-[10px] text-gray-500 font-mono mt-0.5">NIP. {{ $p->nip ?? '-' }}</div>
                            @if($p->nidn_nuptk)
                                <div class="text-[10px] text-blue-600 font-mono">NIDN: {{ $p->nidn_nuptk }}</div>
                            @endif
                        </td>
                        {{-- Unit Kerja & Jabatan --}}
                        <td class="py-2.5 px-3 border-r border-gray-100">
                            <div class="text-gray-900 font-medium leading-tight">{{ $p->unit_kerja_tampil }}</div>
                            <div class="text-[10px] text-gray-500 mt-0.5">{{ $p->jabatan_tampil }}</div>
                        </td>
                        {{-- N-2 --}}
                        <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono">
                            <div class="flex items-center justify-center gap-1">
                                @if($rekap['n2'] !== null)
                                    <span class="font-bold text-slate-800">{{ $rekap['n2'] }}</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                                @if($canEditRow)
                                    <button type="button" title="Koreksi Kuota N-2"
                                            @click="openEdit({{ $p->id }}, {{ \Illuminate\Support\Js::from($p->nama_lengkap ?? $p->nama) }}, {{ $tahun - 2 }}, {{ $recN2?->kuota_awal ?? 12 }}, {{ $recN2?->kuota_terpakai ?? 0 }}, {{ \Illuminate\Support\Js::from($recN2?->catatan_penyesuaian ?? '') }})"
                                            class="text-[9px] text-gray-300 hover:text-blue-600">✏️</button>
                                @endif
                            </div>
                        </td>
                        {{-- N-1 --}}
                        <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono">
                            <div class="flex items-center justify-center gap-1">
                                @if($rekap['n1'] !== null)
                                    <span class="font-bold text-amber-700">{{ $rekap['n1'] }}</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                                @if($canEditRow)
                                    <button type="button" title="Koreksi Kuota N-1"
                                            @click="openEdit({{ $p->id }}, {{ \Illuminate\Support\Js::from($p->nama_lengkap ?? $p->nama) }}, {{ $tahun - 1 }}, {{ $recN1?->kuota_awal ?? 12 }}, {{ $recN1?->kuota_terpakai ?? 0 }}, {{ \Illuminate\Support\Js::from($recN1?->catatan_penyesuaian ?? '') }})"
                                            class="text-[9px] text-gray-300 hover:text-amber-600">✏️</button>
                                @endif
                            </div>
                        </td>
                        {{-- N (Terpakai) --}}
                        <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono">
                            <div class="flex items-center justify-center gap-1">
                                @if($rekap['n_terpakai'] !== null)
                                    <span class="font-bold text-emerald-700">{{ $rekap['n_terpakai'] }}</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                                @if($canEditRow)
                                    <button type="button" title="Koreksi Kuota N"
                                            @click="openEdit({{ $p->id }}, {{ \Illuminate\Support\Js::from($p->nama_lengkap ?? $p->nama) }}, {{ $tahun }}, {{ $recN?->kuota_awal ?? 12 }}, {{ $recN?->kuota_terpakai ?? 0 }}, {{ \Illuminate\Support\Js::from($recN?->catatan_penyesuaian ?? '') }})"
                                            class="text-[9px] text-gray-300 hover:text-emerald-600">✏️</button>
                                @endif
                            </div>
                        </td>
                        {{-- Sisa N --}}
                        <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono font-bold bg-teal-50/20">
                            <span class="inline-flex items-center justify-center min-w-[24px] px-1.5 py-0.5 rounded text-xs font-bold {{ $rekap['sisa'] > 0 ? 'text-teal-800' : 'text-rose-600 font-black' }}">
                                {{ $rekap['sisa'] }}
                            </span>
                        </td>
                        {{-- Cuti Besar --}}
                        <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono {{ $isPppkRow ? 'bg-slate-50/80' : '' }}">
                            <div class="flex items-center justify-center gap-1">
                                @if($rekap['cuti_besar'] !== null)
                                    <span class="font-semibold text-purple-700">{{ $rekap['cuti_besar'] }}</span>
                                @elseif($isPppkRow)
                                    <span class="text-[9px] font-semibold text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded cursor-help whitespace-nowrap" title="Tidak berlaku bagi PPPK sesuai Pasal 4 Peraturan BKN No. 7 Tahun 2022">Tdk Berlaku</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                                @if($canEditRow && !$isPppkRow)
                                    <button type="button" title="Koreksi Cuti Besar"
                                            @click="openJenisEdit({{ $p->id }}, {{ $pNamaJs }}, {{ $tahun }}, 'Cuti Besar', {{ $txBesar?->id ?? 'null' }}, {{ \Illuminate\Support\Js::from($txBesar?->tanggal_mulai?->format('Y-m-d') ?? $defaultDate) }}, {{ \Illuminate\Support\Js::from($txBesar?->tanggal_selesai?->format('Y-m-d') ?? $defaultDate) }}, {{ $txBesar?->jumlah_hari ?? 90 }}, {{ \Illuminate\Support\Js::from($txBesar?->nomor_surat ?? '') }}, {{ \Illuminate\Support\Js::from($txBesar?->alasan ?? '') }}, false, false)"
                                            class="text-[9px] text-gray-300 hover:text-purple-600">✏️</button>
                                @endif
                            </div>
                        </td>
                        {{-- Cuti Sakit --}}
                        <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono">
                            <div class="flex items-center justify-center gap-1">
                                @if($rekap['cuti_sakit'] !== null)
                                    <span class="font-semibold text-rose-700">{{ $rekap['cuti_sakit'] }}</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                                @if($canEditRow)
                                    <button type="button" title="Koreksi Cuti Sakit"
                                            @click="openJenisEdit({{ $p->id }}, {{ $pNamaJs }}, {{ $tahun }}, 'Cuti Sakit', {{ $txSakit?->id ?? 'null' }}, {{ \Illuminate\Support\Js::from($txSakit?->tanggal_mulai?->format('Y-m-d') ?? $defaultDate) }}, {{ \Illuminate\Support\Js::from($txSakit?->tanggal_selesai?->format('Y-m-d') ?? $defaultDate) }}, {{ $txSakit?->jumlah_hari ?? 1 }}, {{ \Illuminate\Support\Js::from($txSakit?->nomor_surat ?? '') }}, {{ \Illuminate\Support\Js::from($txSakit?->alasan ?? '') }}, {{ $isPppkRow ? 'true' : 'false' }}, false)"
                                            class="text-[9px] text-gray-300 hover:text-rose-600">✏️</button>
                                @endif
                            </div>
                        </td>
                        {{-- Cuti Melahirkan --}}
                        <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono">
                            <div class="flex items-center justify-center gap-1">
                                @if($rekap['cuti_melahirkan'] !== null)
                                    <span class="font-bold text-pink-700 bg-pink-50 px-2 py-0.5 rounded border border-pink-200">{{ $rekap['cuti_melahirkan'] }}</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                                @if($canEditRow)
                                    <button type="button" title="Koreksi Cuti Melahirkan"
                                            @click="openJenisEdit({{ $p->id }}, {{ $pNamaJs }}, {{ $tahun }}, 'Cuti Melahirkan', {{ $txMelahirkan?->id ?? 'null' }}, {{ \Illuminate\Support\Js::from($txMelahirkan?->tanggal_mulai?->format('Y-m-d') ?? $defaultDate) }}, {{ \Illuminate\Support\Js::from($txMelahirkan?->tanggal_selesai?->format('Y-m-d') ?? $defaultDate) }}, {{ $txMelahirkan?->jumlah_hari ?? 90 }}, {{ \Illuminate\Support\Js::from($txMelahirkan?->nomor_surat ?? '') }}, {{ \Illuminate\Support\Js::from($txMelahirkan?->alasan ?? '') }}, {{ $isPppkRow ? 'true' : 'false' }}, false)"
                                            class="text-[9px] text-gray-300 hover:text-pink-600">✏️</button>
                                @endif
                            </div>
                        </td>
                        {{-- CAP --}}
                        <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono {{ $isPppkRow ? 'bg-slate-50/80' : '' }}">
                            <div class="flex items-center justify-center gap-1">
                                @if($rekap['cuti_cap'] !== null)
                                    <span class="font-semibold text-cyan-700">{{ $rekap['cuti_cap'] }}</span>
                                @elseif($isPppkRow)
                                    <span class="text-[9px] font-semibold text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded cursor-help whitespace-nowrap" title="PPPK tidak memiliki CAP tersendiri; alasan penting mengikuti Cuti Tahunan Pasal 9 (maks. 6 hk)">Tdk Berlaku</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                                @if($canEditRow && !$isPppkRow)
                                    <button type="button" title="Koreksi CAP (Cuti Alasan Penting)"
                                            @click="openJenisEdit({{ $p->id }}, {{ $pNamaJs }}, {{ $tahun }}, 'Cuti Alasan Penting', {{ $txCap?->id ?? 'null' }}, {{ \Illuminate\Support\Js::from($txCap?->tanggal_mulai?->format('Y-m-d') ?? $defaultDate) }}, {{ \Illuminate\Support\Js::from($txCap?->tanggal_selesai?->format('Y-m-d') ?? $defaultDate) }}, {{ $txCap?->jumlah_hari ?? 3 }}, {{ \Illuminate\Support\Js::from($txCap?->nomor_surat ?? '') }}, {{ \Illuminate\Support\Js::from($txCap?->alasan ?? '') }}, false, false)"
                                            class="text-[9px] text-gray-300 hover:text-cyan-600">✏️</button>
                                @endif
                            </div>
                        </td>
                        {{-- CLTN --}}
                        <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono {{ $isPppkRow ? 'bg-slate-50/80' : '' }}">
                            <div class="flex items-center justify-center gap-1">
                                @if($rekap['cuti_cltn'] !== null)
                                    <span class="font-semibold text-slate-700">{{ $rekap['cuti_cltn'] }}</span>
                                @elseif($isPppkRow)
                                    <span class="text-[9px] font-semibold text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded cursor-help whitespace-nowrap" title="Tidak berlaku bagi PPPK sesuai Pasal 4 Peraturan BKN No. 7 Tahun 2022">Tdk Berlaku</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                                @if($canEditRow && !$isPppkRow)
                                    <button type="button" title="Koreksi CLTN"
                                            @click="openJenisEdit({{ $p->id }}, {{ $pNamaJs }}, {{ $tahun }}, 'Cuti di Luar Tanggungan Negara', {{ $txCltn?->id ?? 'null' }}, {{ \Illuminate\Support\Js::from($txCltn?->tanggal_mulai?->format('Y-m-d') ?? $defaultDate) }}, {{ \Illuminate\Support\Js::from($txCltn?->tanggal_selesai?->format('Y-m-d') ?? $defaultDate) }}, {{ $txCltn?->jumlah_hari ?? 30 }}, {{ \Illuminate\Support\Js::from($txCltn?->nomor_surat ?? '') }}, {{ \Illuminate\Support\Js::from($txCltn?->alasan ?? '') }}, false, false)"
                                            class="text-[9px] text-gray-300 hover:text-slate-700">✏️</button>
                                @endif
                            </div>
                        </td>
                        {{-- Tgl Pengajuan & Pelaksanaan (Multi-Cuti Stacked List) --}}
                        <td class="py-2 px-3 border-r border-gray-100 text-[10px] leading-snug">
                            @php
                                $txList = $rekap['daftar_transaksi'] ?? [];
                                $txTotal = count($txList);
                            @endphp
                            <div class="flex items-start justify-between gap-1.5" x-data="{ expandTx: false }">
                                <div class="flex-1 min-w-0 space-y-1">
                                    @if($txTotal > 0)
                                        @if($txTotal > 1)
                                            <div class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-800 border border-indigo-200 text-[9px] font-bold">
                                                {{ $txTotal }}x Cuti di {{ $tahun }}
                                            </div>
                                        @endif
                                        @foreach($txList as $tx)
                                            <div @if($loop->index >= 2) x-show="expandTx" x-cloak @endif
                                                 class="p-1.5 rounded bg-slate-50 border border-slate-200/80 hover:border-indigo-300 transition">
                                                <a href="{{ route('pengajuan-cuti.show', $tx['id']) }}" class="block group">
                                                    <div class="flex items-center justify-between gap-1">
                                                        <span class="font-bold text-slate-800 group-hover:text-indigo-700">
                                                            @if($txTotal > 1){{ $tx['urutan'] }}. @endif{{ $tx['jenis_cuti_label'] ?? $tx['jenis_cuti'] }}
                                                        </span>
                                                        <span class="px-1 rounded text-[8.5px] font-bold border {{ $tx['metode_ttd'] === 'manual' ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                                            {{ $tx['metode_ttd'] === 'manual' ? 'Manual' : 'TTE' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-slate-500">
                                                        Ajuan: <span class="font-mono text-slate-700">{{ $tx['tgl_pengajuan_singkat'] }}</span>
                                                    </div>
                                                    <div class="text-indigo-700 font-semibold group-hover:underline">
                                                        Pelaks: {{ $tx['tgl_pelaksanaan_label'] }} ({{ $tx['jumlah_hari'] }} hk)
                                                    </div>
                                                </a>
                                            </div>
                                        @endforeach
                                        @if($txTotal > 2)
                                            <button type="button" @click="expandTx = !expandTx"
                                                    class="text-[10px] font-bold text-indigo-700 hover:text-indigo-900 underline cursor-pointer">
                                                <span x-text="expandTx ? 'Sembunyikan' : '+{{ $txTotal - 2 }} pengajuan lainnya'">+{{ $txTotal - 2 }} pengajuan lainnya</span>
                                            </button>
                                        @endif
                                    @elseif(!empty($rekap['catatan_penyesuaian']) && ($rekap['n_terpakai'] ?? 0) > 0)
                                        <div class="p-1.5 rounded bg-amber-50/80 border border-amber-200 text-amber-900 leading-snug">
                                            <div class="font-bold text-[9.5px] text-amber-800">Penyesuaian Kuota</div>
                                            <div class="text-[9.5px] text-amber-900/90 mt-0.5">{{ $rekap['catatan_penyesuaian'] }}</div>
                                        </div>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </div>
                                @if($canEditRow)
                                    @php
                                        $latestJenisNorm = $txLatest?->jenis_cuti === 'Cuti Karena Alasan Penting'
                                            ? 'Cuti Alasan Penting'
                                            : ($txLatest?->jenis_cuti ?? 'Cuti Tahunan');
                                    @endphp
                                    <button type="button" title="Koreksi Tanggal Pengajuan / Transaksi Cuti"
                                            @click="openJenisEdit({{ $p->id }}, {{ $pNamaJs }}, {{ $tahun }}, {{ \Illuminate\Support\Js::from($latestJenisNorm) }}, {{ $txLatest?->id ?? 'null' }}, {{ \Illuminate\Support\Js::from($txLatest?->tanggal_mulai?->format('Y-m-d') ?? $defaultDate) }}, {{ \Illuminate\Support\Js::from($txLatest?->tanggal_selesai?->format('Y-m-d') ?? $defaultDate) }}, {{ $txLatest?->jumlah_hari ?? 1 }}, {{ \Illuminate\Support\Js::from($txLatest?->nomor_surat ?? '') }}, {{ \Illuminate\Support\Js::from($txLatest?->alasan ?? '') }}, {{ $isPppkRow ? 'true' : 'false' }}, true)"
                                            class="text-[9px] text-gray-300 hover:text-indigo-600 shrink-0 mt-0.5">✏️</button>
                                @endif
                            </div>
                        </td>
                        {{-- Aksi --}}
                        <td class="py-2.5 px-2 text-center">
                            <a href="{{ route('pengajuan-cuti.buku-cuti', ['pegawai_id' => $p->id, 'tahun' => $tahun]) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition shadow-2xs" title="Lihat Buku Cuti Pegawai">
                                📖 Buku Cuti
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="py-6 text-center text-gray-400 italic">
                            {{ $emptyText }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($items, 'total') && $items->total() > $items->perPage())
        <div class="p-3.5 border-t border-gray-100 bg-slate-50/40">
            {{ $items->links() }}
        </div>
    @endif
</div>
