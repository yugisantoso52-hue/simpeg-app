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

            <div class="flex items-center gap-2" x-data="{ openBulkInitModal: false }">
                <button type="button" @click="openBulkInitModal = true"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-semibold shadow-xs transition">
                    <span>⚡</span> Inisialisasi Kuota Massal ({{ $tahun }})
                </button>
                <a href="{{ route('pengajuan-cuti.rekap-kuota.export-pdf', request()->query()) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-xs transition">
                    <span>📄</span> Ekspor Rekap PDF
                </a>
                <a href="{{ route('pengajuan-cuti.index') }}"
                   class="inline-flex items-center px-3.5 py-2 border border-gray-300 shadow-xs text-xs font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 transition">
                    ← Kembali ke E-Cuti
                </a>

                {{-- Modal Bulk Init --}}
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

            {{-- FILTER & PENCARIAN --}}
            <div class="bg-white rounded-xl shadow-xs border border-gray-200 p-4">
                <form method="GET" action="{{ route('pengajuan-cuti.rekap-kuota') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Cari Nama / NIP Pegawai</label>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Ketik nama atau NIP..."
                               class="w-full rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Tahun (N)</label>
                        <select name="tahun" class="w-full rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                            @for($y = now()->year + 1; $y >= 2024; $y--)
                                <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Unit Kerja</label>
                        <select name="unit_kerja_id" class="w-full rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="">Semua Unit Kerja</option>
                            @foreach($unitKerjaList as $u)
                                <option value="{{ $u->id }}" @selected($unitKerjaId == $u->id)>{{ $u->nama_unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Jenis Pegawai</label>
                        <select name="jenis_pegawai" class="w-full rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="">Semua Kategori</option>
                            <option value="Dosen" @selected($jenisPegawai === 'Dosen')>Dosen</option>
                            <option value="Tendik" @selected($jenisPegawai === 'Tendik')>Tenaga Kependidikan</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Skema Hak Cuti (ASN)</label>
                        <select name="status_asn" class="w-full rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="">Semua (PNS &amp; PPPK)</option>
                            <option value="PNS" @selected(($statusAsn ?? '') === 'PNS')>PNS (7 Hak Cuti)</option>
                            <option value="PPPK" @selected(($statusAsn ?? '') === 'PPPK')>PPPK (4 Hak Cuti - Perbkn 7/2022)</option>
                        </select>
                    </div>
                    <div class="md:col-span-2 flex gap-2">
                        <button type="submit" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-semibold py-2 transition">
                            Terapkan Filter
                        </button>
                        @if(request()->hasAny(['search', 'unit_kerja_id', 'jenis_pegawai', 'status_asn']) || $tahun != now()->year)
                            <a href="{{ route('pengajuan-cuti.rekap-kuota') }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-lg text-xs transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- TABEL REKAPITULASI RESMI SESUAI PERATURAN BKN NOMOR 7 TAHUN 2022 (MODEL 10 BARIS PER HALAMAN) --}}
            <div class="bg-white rounded-xl shadow-xs border border-gray-200 overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="font-bold text-slate-800 flex items-center gap-2">
                        <span>📋</span>
                        <span>Daftar Rekapitulasi Kuota &amp; Realisasi Cuti Pegawai (Tahun {{ $tahun }})</span>
                        <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-800 text-[11px] font-extrabold">
                            {{ $pegawaiList->total() }} Pegawai
                        </span>
                    </div>
                    <span class="text-[11px] text-slate-500">
                        Menampilkan 10 baris per halaman
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left text-gray-700 border-collapse">
                        <thead class="text-[11px] uppercase bg-slate-100 text-slate-800 font-bold border-b border-gray-300">
                            <tr>
                                <th rowspan="2" class="py-3 px-2 text-center w-10 border-r border-gray-200 bg-slate-100">No</th>
                                <th rowspan="2" class="py-3 px-3 border-r border-gray-200 min-w-[210px] bg-slate-100">Pegawai, NIP &amp; Status ASN</th>
                                <th rowspan="2" class="py-3 px-3 border-r border-gray-200 min-w-[180px] bg-slate-100">Unit Kerja &amp; Jabatan</th>
                                <th colspan="9" class="py-2 px-3 text-center bg-slate-200/90 border-b border-r border-gray-300 text-slate-900 tracking-wider">
                                    JENIS CUTI (UU No. 20/2023 • PerBKN 7/2021 [PNS] &amp; PerBKN 7/2022 [PPPK])
                                </th>
                                <th rowspan="2" class="py-3 px-3 text-center border-r border-gray-200 min-w-[160px] bg-slate-100">Tgl Pengajuan</th>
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
                            @forelse($pegawaiList as $p)
                                @php
                                    $rekap = $p->getCutiRekapBkn($tahun);
                                    $isPppkRow = $rekap['is_pppk'];

                                    $recN  = $p->kuotaCuti->firstWhere('tahun', $tahun);
                                    $recN1 = $p->kuotaCuti->firstWhere('tahun', $tahun - 1);
                                    $recN2 = $p->kuotaCuti->firstWhere('tahun', $tahun - 2);
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition">
                                    {{-- No --}}
                                    <td class="py-2.5 px-2 text-center font-mono text-gray-400 border-r border-gray-100">
                                        {{ ($pegawaiList->currentPage() - 1) * $pegawaiList->perPage() + $loop->iteration }}
                                    </td>
                                    {{-- Nama, NIP & Badge Status ASN --}}
                                    <td class="py-2.5 px-3 border-r border-gray-100">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span class="font-bold text-gray-900 leading-tight">{{ $p->nama_lengkap ?? $p->nama }}</span>
                                            <span class="shrink-0 px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase {{ $isPppkRow ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200' }}"
                                                  title="{{ $rekap['regulasi_acuan'] }}">
                                                {{ $rekap['status_asn_cuti'] }}
                                            </span>
                                        </div>
                                        <div class="text-[10px] text-gray-500 font-mono mt-0.5">NIP. {{ $p->nip ?? '-' }}</div>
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
                                            <button type="button" title="Koreksi Kuota N-2"
                                                    @click="openEdit({{ $p->id }}, {{ \Illuminate\Support\Js::from($p->nama_lengkap ?? $p->nama) }}, {{ $tahun - 2 }}, {{ $recN2?->kuota_awal ?? 12 }}, {{ $recN2?->kuota_terpakai ?? 0 }}, {{ \Illuminate\Support\Js::from($recN2?->catatan_penyesuaian ?? '') }})"
                                                    class="text-[9px] text-gray-300 hover:text-blue-600">✏️</button>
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
                                            <button type="button" title="Koreksi Kuota N-1"
                                                    @click="openEdit({{ $p->id }}, {{ \Illuminate\Support\Js::from($p->nama_lengkap ?? $p->nama) }}, {{ $tahun - 1 }}, {{ $recN1?->kuota_awal ?? 12 }}, {{ $recN1?->kuota_terpakai ?? 0 }}, {{ \Illuminate\Support\Js::from($recN1?->catatan_penyesuaian ?? '') }})"
                                                    class="text-[9px] text-gray-300 hover:text-amber-600">✏️</button>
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
                                            <button type="button" title="Koreksi Kuota N"
                                                    @click="openEdit({{ $p->id }}, {{ \Illuminate\Support\Js::from($p->nama_lengkap ?? $p->nama) }}, {{ $tahun }}, {{ $recN?->kuota_awal ?? 12 }}, {{ $recN?->kuota_terpakai ?? 0 }}, {{ \Illuminate\Support\Js::from($recN?->catatan_penyesuaian ?? '') }})"
                                                    class="text-[9px] text-gray-300 hover:text-emerald-600">✏️</button>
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
                                        @if($rekap['cuti_besar'] !== null)
                                            <span class="font-semibold text-purple-700">{{ $rekap['cuti_besar'] }}</span>
                                        @elseif($isPppkRow)
                                            <span class="text-[9px] font-semibold text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded cursor-help whitespace-nowrap" title="Tidak berlaku bagi PPPK sesuai Pasal 4 Peraturan BKN No. 7 Tahun 2022">Tdk Berlaku</span>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    {{-- Cuti Sakit --}}
                                    <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono">
                                        @if($rekap['cuti_sakit'] !== null)
                                            <span class="font-semibold text-rose-700">{{ $rekap['cuti_sakit'] }}</span>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    {{-- Cuti Melahirkan --}}
                                    <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono">
                                        @if($rekap['cuti_melahirkan'] !== null)
                                            <span class="font-bold text-pink-700 bg-pink-50 px-2 py-0.5 rounded border border-pink-200">{{ $rekap['cuti_melahirkan'] }}</span>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    {{-- CAP --}}
                                    <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono {{ $isPppkRow ? 'bg-slate-50/80' : '' }}">
                                        @if($rekap['cuti_cap'] !== null)
                                            <span class="font-semibold text-cyan-700">{{ $rekap['cuti_cap'] }}</span>
                                        @elseif($isPppkRow)
                                            <span class="text-[9px] font-semibold text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded cursor-help whitespace-nowrap" title="PPPK tidak memiliki CAP tersendiri; alasan penting mengikuti Cuti Tahunan Pasal 9 (maks. 6 hk)">Tdk Berlaku</span>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    {{-- CLTN --}}
                                    <td class="py-2.5 px-2 text-center border-r border-gray-100 font-mono {{ $isPppkRow ? 'bg-slate-50/80' : '' }}">
                                        @if($rekap['cuti_cltn'] !== null)
                                            <span class="font-semibold text-slate-700">{{ $rekap['cuti_cltn'] }}</span>
                                        @elseif($isPppkRow)
                                            <span class="text-[9px] font-semibold text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded cursor-help whitespace-nowrap" title="Tidak berlaku bagi PPPK sesuai Pasal 4 Peraturan BKN No. 7 Tahun 2022">Tdk Berlaku</span>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    {{-- Tgl Pengajuan --}}
                                    <td class="py-2.5 px-3 border-r border-gray-100 text-[11px] leading-tight">
                                        @if($rekap['tgl_pengajuan'] !== '-')
                                            <span class="font-medium text-slate-800">{{ $rekap['tgl_pengajuan'] }}</span>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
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
                                    <td colspan="14" class="py-8 text-center text-gray-400 italic">
                                        Tidak ada data pegawai yang sesuai dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Keterangan Legenda Pemisahan Hak Cuti PNS vs PPPK --}}
                <div class="px-4 py-2.5 bg-slate-50 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-blue-100 text-blue-800 border border-blue-200">PNS</span>
                            <span>Berhak atas seluruh jenis cuti (Tahunan, Besar, Sakit, Melahirkan, CAP, CLTN, Bersama)</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300">PPPK</span>
                            <span>Hanya berhak Cuti Tahunan, Sakit, Melahirkan &amp; Bersama (Pasal 4 Perbkn No. 7 Tahun 2022)</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="text-[9px] font-semibold text-slate-400 bg-slate-200/70 px-1.5 py-0.5 rounded">Tdk Berlaku</span>
                            <span>Jenis cuti tidak berlaku bagi skema PPPK (Pasal 4 PerBKN No. 7/2022)</span>
                        </span>
                    </div>
                </div>

                @if($pegawaiList->total() > 0)
                    <div class="p-4 border-t border-gray-100">
                        {{ $pegawaiList->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Modal Penyesuaian Saldo Kuota --}}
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
    </div>
</x-app-layout>
