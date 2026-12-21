<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
                    <span>🏛️</span> Monitoring Eksekutif E-Cuti (Pimpinan)
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Laporan Pengawasan &amp; Pengambilan Keputusan Cuti Pegawai — <span class="font-semibold text-indigo-700">{{ $scopeLabel ?? 'Fakultas Keperawatan' }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('pengajuan-cuti.monitoring-pimpinan') }}" class="flex items-center gap-2">
                    <label class="text-xs font-bold text-gray-700 uppercase">Tahun:</label>
                    <select name="tahun" onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500 font-semibold py-1.5">
                        @for($y = now()->year + 1; $y >= 2024; $y--)
                            <option value="{{ $y }}" @selected($tahun == $y)>Tahun {{ $y }}</option>
                        @endfor
                    </select>
                </form>
                <a href="{{ route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-teal-200 bg-teal-50 hover:bg-teal-100 text-teal-800 shadow-xs text-xs font-bold rounded-lg transition">
                    <span>📖</span> Buku Kendali Cuti
                </a>
                @if($canOpenRekapKuota ?? true)
                    <a href="{{ route('pengajuan-cuti.rekap-kuota', ['tahun' => $tahun]) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 shadow-xs text-xs font-bold rounded-lg transition">
                        <span>📊</span> Rekap Kuota Pegawai
                    </a>
                @endif
                <a href="{{ route('pengajuan-cuti.index') }}"
                   class="inline-flex items-center px-3.5 py-2 border border-gray-300 shadow-xs text-xs font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 transition">
                    ← Kembali ke E-Cuti
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6"
         x-data="{
             detailOpen: false,
             detailTitle: '',
             detailSubtitle: '',
             detailItems: [],
             detailFilterUrl: '',
             detailRekapUrl: '',
             showEmptyUnits: false,
             openDetail(title, subtitle, items, filterUrl, rekapUrl = '') {
                 this.detailTitle = title;
                 this.detailSubtitle = subtitle;
                 this.detailItems = items || [];
                 this.detailFilterUrl = filterUrl || '';
                 this.detailRekapUrl = rekapUrl || '';
                 this.detailOpen = true;
             }
         }">
        <div class="w-full max-w-[1920px] mx-auto px-3 sm:px-6 lg:px-8 space-y-6">

            {{-- PANEL RINGKASAN SYARAT, KETENTUAN & PEMISAHAN HAK CUTI PNS vs PPPK --}}
            @include('pengajuan-cuti._ringkasan_regulasi_bkn', ['defaultOpen' => false])

            {{-- INDIKATOR KUNCI (SELURUH KARTU KLIKABLE & TERSINKRON) --}}
            <x-enterprise.stat-grid :cols="5">
                <x-enterprise.stat-card
                    title="Total Pegawai ASN Aktif"
                    :value="$totalPegawaiAktif"
                    icon="users"
                    color="slate"
                    :subtitle="($canOpenRekapKuota ?? true) ? 'Klik untuk buka Rekap Kuota ASN →' : 'Klik untuk buka Buku Kendali Cuti →'"
                    :href="($canOpenRekapKuota ?? true) ? route('pengajuan-cuti.rekap-kuota', ['tahun' => $tahun]) : route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun])"
                />

                <x-enterprise.stat-card
                    title="Total Cuti Diajukan"
                    :value="$totalCutiTahunIni"
                    icon="clipboard-list"
                    color="indigo"
                    :subtitle="'Ditolak: ' . ($cutiDitolak ?? 0) . ' • Klik lihat seluruh daftar →'"
                    :href="route('pengajuan-cuti.index', ['tahun' => $tahun])"
                />

                <x-enterprise.stat-card
                    title="Menunggu Persetujuan"
                    :value="$cutiMenunggu"
                    icon="hourglass"
                    color="amber"
                    subtitle="Klik untuk proses antrean persetujuan →"
                    :href="route('pengajuan-cuti.index', ['tahun' => $tahun, 'status' => 'Menunggu Persetujuan'])"
                />

                <x-enterprise.stat-card
                    title="Cuti Disetujui"
                    :value="$cutiDisetujui"
                    :suffix="'(' . ($totalHariDisetujui ?? 0) . ' Hari)'"
                    icon="check-circle"
                    color="emerald"
                    subtitle="Klik untuk lihat riwayat disetujui →"
                    :href="route('pengajuan-cuti.index', ['tahun' => $tahun, 'status' => 'Disetujui'])"
                />

                <x-enterprise.stat-card
                    title="Sedang Cuti Hari Ini"
                    :value="$cutiHariIni ?? 0"
                    icon="calendar-off"
                    color="blue"
                    subtitle="Cuti disetujui aktif per hari ini →"
                    :href="route('pengajuan-cuti.index', ['hari_ini' => 1])"
                />
            </x-enterprise.stat-grid>

            {{-- RINGKASAN JALUR PENGESAHAN & ARSIP DOKUMEN (TTE ELEKTRONIK vs TTD MANUAL) --}}
            @if(isset($metodeStats))
                <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                                <span>🔏</span> Monitoring Jalur Pengesahan &amp; Arsip Dokumen (Tahun {{ $tahun }})
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pemisahan transparan antara pengajuan <strong>TTE Elektronik</strong> dan <strong>TTD Manual (Basah)</strong> beserta kelengkapan scan arsip finalnya.
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <a href="{{ $metodeStats['url_tte'] }}"
                           class="p-3.5 rounded-xl bg-emerald-50/70 hover:bg-emerald-50 border border-emerald-200 hover:border-emerald-400 transition group">
                            <div class="text-[11px] font-bold text-emerald-900">⚡ TTE Elektronik</div>
                            <div class="mt-1 text-2xl font-black text-emerald-700 font-mono">{{ $metodeStats['total_tte'] }}</div>
                            <div class="text-[10px] text-emerald-700 font-semibold mt-0.5">Filter daftar TTE →</div>
                        </a>
                        <a href="{{ $metodeStats['url_manual'] }}"
                           class="p-3.5 rounded-xl bg-amber-50/70 hover:bg-amber-50 border border-amber-200 hover:border-amber-400 transition group">
                            <div class="text-[11px] font-bold text-amber-900">✍️ TTD Manual (Basah)</div>
                            <div class="mt-1 text-2xl font-black text-amber-700 font-mono">{{ $metodeStats['total_manual'] }}</div>
                            <div class="text-[10px] text-amber-800 font-semibold mt-0.5">Filter daftar Manual →</div>
                        </a>
                        <a href="{{ $metodeStats['url_terarsip'] }}"
                           class="p-3.5 rounded-xl bg-indigo-50/70 hover:bg-indigo-50 border border-indigo-200 hover:border-indigo-400 transition group">
                            <div class="text-[11px] font-bold text-indigo-900">✓ Arsip Final Lengkap</div>
                            <div class="mt-1 text-2xl font-black text-indigo-700 font-mono">{{ $metodeStats['total_terarsip'] }}</div>
                            <div class="text-[10px] text-indigo-700 font-semibold mt-0.5">Lihat arsip lengkap →</div>
                        </a>
                        <a href="{{ $metodeStats['url_belum_scan'] }}"
                           class="p-3.5 rounded-xl bg-rose-50/70 hover:bg-rose-50 border border-rose-200 hover:border-rose-400 transition group">
                            <div class="text-[11px] font-bold text-rose-900">📎 Manual Belum Upload Scan</div>
                            <div class="mt-1 text-2xl font-black text-rose-700 font-mono">{{ $metodeStats['total_belum_scan'] }}</div>
                            <div class="text-[10px] text-rose-700 font-semibold mt-0.5">Tindak lanjuti scan →</div>
                        </a>
                    </div>
                </div>
            @endif

            {{-- DISTRIBUSI PENGAJUAN PER JENIS CUTI (KLIKABLE UNTUK MODAL & FILTER) --}}
            <div class="bg-white rounded-xl shadow-xs border border-gray-200 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
                            <span>📊</span> Rekapitulasi per Jenis Cuti (Tahun {{ $tahun }})
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Klik kartu jenis cuti yang memiliki data untuk melihat rincian pegawai &amp; langsung membuka daftar terfilter di E-Cuti.
                        </p>
                    </div>
                    <a href="{{ route('pengajuan-cuti.index', ['tahun' => $tahun]) }}"
                       class="text-xs font-bold text-indigo-600 hover:text-indigo-800 hover:underline">
                        Buka Seluruh Transaksi ({{ $totalCutiTahunIni }}) →
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                    @php
                        $jenisThemes = [
                            'emerald' => ['box' => 'bg-emerald-50/60 hover:bg-emerald-50 border-emerald-200 hover:border-emerald-400', 'num' => 'text-emerald-700'],
                            'rose'    => ['box' => 'bg-rose-50/60 hover:bg-rose-50 border-rose-200 hover:border-rose-400', 'num' => 'text-rose-700'],
                            'pink'    => ['box' => 'bg-pink-50/60 hover:bg-pink-50 border-pink-200 hover:border-pink-400', 'num' => 'text-pink-700'],
                            'cyan'    => ['box' => 'bg-cyan-50/60 hover:bg-cyan-50 border-cyan-200 hover:border-cyan-400', 'num' => 'text-cyan-700'],
                            'purple'  => ['box' => 'bg-purple-50/60 hover:bg-purple-50 border-purple-200 hover:border-purple-400', 'num' => 'text-purple-700'],
                            'slate'   => ['box' => 'bg-slate-50/80 hover:bg-slate-100 border-slate-300 hover:border-slate-400', 'num' => 'text-slate-700'],
                            'indigo'  => ['box' => 'bg-indigo-50/60 hover:bg-indigo-50 border-indigo-200 hover:border-indigo-400', 'num' => 'text-indigo-700'],
                        ];
                    @endphp
                    @foreach($jenisCutiStats as $jc)
                        @php
                            $hasData = $jc->total > 0;
                            $jcTheme = $jenisThemes[$jc->color] ?? $jenisThemes['indigo'];
                            $jcJson = \Illuminate\Support\Js::from($jc->transaksi_list);
                            $jcSubtitle = $jc->total . ' pengajuan • ' . $jc->total_hari . ' hari kerja disetujui';
                        @endphp
                        @if($hasData)
                            <button type="button"
                                    @click="openDetail({{ \Illuminate\Support\Js::from($jc->label . ' — Tahun ' . $tahun) }}, {{ \Illuminate\Support\Js::from($jcSubtitle) }}, {{ $jcJson }}, {{ \Illuminate\Support\Js::from($jc->filter_url) }})"
                                    class="p-3 rounded-xl {{ $jcTheme['box'] }} border text-left transition shadow-2xs hover:-translate-y-0.5 cursor-pointer group">
                                <div class="text-[11px] font-bold text-slate-800 truncate" title="{{ $jc->label }}">{{ $jc->label }}</div>
                                <div class="mt-1.5 flex items-baseline justify-between">
                                    <span class="text-xl font-black {{ $jcTheme['num'] }} font-mono">{{ $jc->total }}</span>
                                    <span class="text-[10px] font-semibold text-slate-500">{{ $jc->total_hari }} hk</span>
                                </div>
                                <div class="mt-1 flex items-center justify-between text-[10px]">
                                    <span class="text-emerald-700 font-semibold">✓ {{ $jc->disetujui }}</span>
                                    @if($jc->menunggu > 0)
                                        <span class="text-amber-700 font-bold">⏳ {{ $jc->menunggu }}</span>
                                    @endif
                                    <span class="text-indigo-600 font-bold opacity-80 group-hover:opacity-100">Lihat →</span>
                                </div>
                            </button>
                        @else
                            <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/80 text-left opacity-70">
                                <div class="text-[11px] font-semibold text-slate-500 truncate" title="{{ $jc->label }}">{{ $jc->label }}</div>
                                <div class="mt-1.5 text-xl font-bold text-slate-400 font-mono">0</div>
                                <div class="mt-1 text-[10px] text-slate-400">Belum ada data</div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                {{-- WIDGET 1: PERINGATAN KUOTA RAWAN HANGUS (TAHUN N-2) --}}
                <div class="bg-white rounded-xl shadow-xs border border-rose-200 overflow-hidden">
                    <div class="bg-rose-50/80 px-4 py-3 border-b border-rose-200 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-rose-950 flex items-center gap-1.5">
                            <span>⚠️</span> Peringatan Kuota Rawan Hangus (Tahun {{ $tahun - 2 }} / N-2)
                        </h3>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] text-rose-700 bg-rose-100 border border-rose-300 px-2 py-0.5 rounded-full font-semibold">
                                Batas: 31 Des {{ $tahun }}
                            </span>
                            <a href="{{ ($canOpenRekapKuota ?? true) ? route('pengajuan-cuti.rekap-kuota', ['tahun' => $tahun]) : route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun]) }}"
                               class="text-[11px] font-bold text-rose-800 hover:text-rose-950 underline">
                                Lihat Semua ({{ $rawanHangusTotal ?? $rawanHangusList->count() }}) →
                            </a>
                        </div>
                    </div>
                    <div class="p-4">
                        <p class="text-xs text-slate-600 mb-3 leading-relaxed">
                            Berdasarkan <strong>Peraturan BKN Nomor 7 Tahun 2022</strong>, sisa cuti tahunan <strong>N-2 ({{ $tahun - 2 }})</strong> hangus pada akhir tahun berjalan jika tidak dipakai. Klik nama pegawai untuk membuka Buku Kendali Cuti terkait:
                        </p>
                        <div class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                            @forelse($rawanHangusList as $item)
                                <a href="{{ route('pengajuan-cuti.buku-cuti', ['pegawai_id' => $item->pegawai_id, 'tahun' => $tahun]) }}"
                                   class="py-2.5 px-2 -mx-2 rounded-lg flex items-center justify-between text-xs hover:bg-rose-50/70 transition group">
                                    <div>
                                        <div class="flex items-center gap-1.5 font-bold text-slate-900 group-hover:text-rose-800">
                                            <span>{{ $item->pegawai->nama_lengkap ?? $item->pegawai->nama }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase {{ $item->pegawai->isPppk() ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                                {{ $item->pegawai->status_asn_cuti }}
                                            </span>
                                        </div>
                                        <div class="text-[10px] text-slate-500">{{ $item->pegawai->unit_kerja_tampil }} — {{ $item->pegawai->jabatan_tampil }}</div>
                                    </div>
                                    <div class="flex items-center gap-2 text-right shrink-0">
                                        <span class="px-2.5 py-1 rounded-lg bg-rose-100 text-rose-800 font-mono font-bold text-xs">
                                            {{ $item->sisa_kuota }} Hari
                                        </span>
                                        <span class="text-rose-500 font-bold opacity-60 group-hover:opacity-100">→</span>
                                    </div>
                                </a>
                            @empty
                                <div class="py-6 text-center text-xs text-gray-400 italic">
                                    Tidak ada sisa kuota N-2 yang berisiko hangus pada tahun {{ $tahun }}.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- WIDGET 2: REKAP PENGAJUAN CUTI KHUSUS / DURASI PANJANG --}}
                <div class="bg-white rounded-xl shadow-xs border border-purple-200 overflow-hidden">
                    <div class="bg-purple-50/80 px-4 py-3 border-b border-purple-200 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-purple-950 flex items-center gap-1.5">
                            <span>🏥</span> Pengawasan Cuti Khusus &amp; Durasi Panjang
                        </h3>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] text-purple-700 bg-purple-100 border border-purple-300 px-2 py-0.5 rounded-full font-semibold">
                                Tahun {{ $tahun }}
                            </span>
                            <a href="{{ route('pengajuan-cuti.index', ['tahun' => $tahun, 'cuti_khusus' => 1]) }}"
                               class="text-[11px] font-bold text-purple-800 hover:text-purple-950 underline">
                                Lihat Semua ({{ $cutiKhususTotal ?? $cutiKhusus->count() }}) →
                            </a>
                        </div>
                    </div>
                    <div class="p-4">
                        <p class="text-xs text-slate-600 mb-3 leading-relaxed">
                            Monitoring cuti berdurasi signifikan (Cuti Melahirkan, Cuti Besar, CLTN, Cuti Sakit &gt; 3 hari). Klik baris untuk membuka detail &amp; riwayat persetujuan:
                        </p>
                        <div class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                            @forelse($cutiKhusus as $ck)
                                <a href="{{ route('pengajuan-cuti.show', $ck->id) }}"
                                   class="py-2.5 px-2 -mx-2 rounded-lg flex items-center justify-between text-xs hover:bg-purple-50/70 transition group">
                                    <div>
                                        <div class="flex items-center gap-1.5 font-bold text-slate-900 group-hover:text-purple-800">
                                            <span>{{ $ck->pegawai?->nama_lengkap ?? $ck->pegawai?->nama }}</span>
                                            @if($ck->pegawai)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase {{ $ck->pegawai->isPppk() ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                                    {{ $ck->pegawai->status_asn_cuti }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] font-semibold text-purple-800 flex flex-wrap items-center gap-1.5">
                                            <span>{{ $ck->jenis_cuti }} ({{ $ck->jumlah_hari }} Hari)</span>
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold border {{ $ck->is_manual_metode ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                                {{ $ck->is_manual_metode ? 'Manual' : 'TTE' }}
                                            </span>
                                        </div>
                                        <div class="text-[10px] text-slate-500 mt-0.5">
                                            Ajuan: <span class="font-mono">{{ $ck->created_at ? $ck->created_at->format('d/m/Y') : '-' }}</span>
                                            · Pelaks: <span class="font-mono font-semibold text-slate-700">{{ $ck->tanggal_mulai ? $ck->tanggal_mulai->format('d/m/Y') : '-' }} s.d. {{ $ck->tanggal_selesai ? $ck->tanggal_selesai->format('d/m/Y') : '-' }}</span>
                                        </div>
                                    </div>
                                    <div class="flex flex-col items-end gap-1 text-right shrink-0">
                                        <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $ck->status_badge_class }}">
                                            {{ $ck->status_label ?? $ck->status }}
                                        </span>
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $ck->dokumen_status_info['class'] }}">
                                            {{ $ck->dokumen_status_info['short'] }}
                                        </span>
                                    </div>
                                </a>
                            @empty
                                <div class="py-6 text-center text-xs text-gray-400 italic">
                                    Belum ada pengajuan cuti khusus pada tahun {{ $tahun }}.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

            {{-- WIDGET PEGAWAI DENGAN PENGAJUAN CUTI BERULANG (> 1x DALAM TAHUN) --}}
            @if(isset($multiCutiPegawai) && $multiCutiPegawai->isNotEmpty())
                <div class="bg-white rounded-xl shadow-xs border border-indigo-200 overflow-hidden">
                    <div class="bg-indigo-50/80 px-4 py-3 border-b border-indigo-200 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-950 flex items-center gap-1.5">
                            <span>🔁</span> Pegawai dengan Pengajuan Cuti Berulang (&gt;1x di Tahun {{ $tahun }})
                        </h3>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 border border-indigo-300">
                            {{ $multiCutiPegawai->count() }} Pegawai
                        </span>
                    </div>
                    <div class="p-4">
                        <p class="text-xs text-slate-600 mb-3">
                            Klik kartu pegawai untuk membuka rincian seluruh pengajuan cutinya pada tahun {{ $tahun }} (termasuk tanggal pengajuan, pelaksanaan, metode TTE/Manual, dan status dokumen).
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($multiCutiPegawai as $mp)
                                @php
                                    $mpJson = \Illuminate\Support\Js::from($mp->transaksi_list);
                                    $mpSub  = "{$mp->jumlah_pengajuan} pengajuan ({$mp->jumlah_disetujui} disetujui • {$mp->total_hari_disetujui} hari kerja) pada tahun {$tahun}";
                                @endphp
                                <button type="button"
                                        @click="openDetail({{ \Illuminate\Support\Js::from('Riwayat Cuti: ' . $mp->nama) }}, {{ \Illuminate\Support\Js::from($mpSub) }}, {{ $mpJson }}, {{ \Illuminate\Support\Js::from($mp->filter_url) }}, {{ \Illuminate\Support\Js::from($mp->buku_url) }})"
                                        class="p-3 rounded-xl bg-indigo-50/40 hover:bg-indigo-50 border border-indigo-200 hover:border-indigo-400 text-left transition cursor-pointer group">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 font-bold text-xs text-slate-900 group-hover:text-indigo-800 truncate">
                                                <span class="truncate">{{ $mp->nama }}</span>
                                                <span class="shrink-0 px-1 py-0.5 rounded text-[8.5px] font-extrabold uppercase {{ $mp->is_pppk ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                                    {{ $mp->status_asn }}
                                                </span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 font-mono mt-0.5">NIP. {{ $mp->nip }}</div>
                                            <div class="text-[10px] text-slate-500 truncate">{{ $mp->unit_kerja }}</div>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <span class="inline-block px-2 py-0.5 rounded-lg bg-indigo-600 text-white font-mono font-bold text-xs">
                                                {{ $mp->jumlah_pengajuan }}x
                                            </span>
                                            <div class="text-[10px] font-bold text-indigo-800 mt-0.5">{{ $mp->total_hari_disetujui }} hk</div>
                                        </div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            {{-- SEBARAN CUTI PER UNIT KERJA (SELURUH KARTU BERDATA KLIKABLE!) --}}
            @php
                $activeUnits = $unitCutiStats->filter(fn($u) => ($u->jumlah_asn ?? 0) > 0 || ($u->jumlah_total ?? 0) > 0)->values();
                $emptyUnits  = $unitCutiStats->filter(fn($u) => ($u->jumlah_asn ?? 0) === 0 && ($u->jumlah_total ?? 0) === 0)->values();
            @endphp
            <div class="bg-white rounded-xl shadow-xs border border-gray-200 p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
                            <span>🏢</span> Sebaran Pegawai Mengambil Cuti per Unit Kerja (Tahun {{ $tahun }})
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Klik kartu unit kerja untuk melihat daftar pegawai yang mengambil cuti beserta tautan ke Detail Permohonan, Buku Kendali, &amp; Rekap Kuota Unit.
                        </p>
                    </div>
                    @if($emptyUnits->isNotEmpty())
                        <button type="button" @click="showEmptyUnits = !showEmptyUnits"
                                class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                            <span x-text="showEmptyUnits ? 'Sembunyikan Unit Tanpa ASN (' + {{ $emptyUnits->count() }} + ')' : 'Tampilkan Semua Unit (' + {{ $unitCutiStats->count() }} + ')'"></span>
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5">
                    @foreach($activeUnits as $u)
                        @php
                            $uHasLeave = ($u->jumlah_total ?? 0) > 0;
                            $uJson = \Illuminate\Support\Js::from($u->transaksi_list);
                            $uSub = "{$u->jumlah_cuti} pegawai cuti disetujui ({$u->jumlah_transaksi} transaksi, {$u->jumlah_hari} hari) • {$u->jumlah_asn} ASN aktif";
                        @endphp
                        @if($uHasLeave)
                            <button type="button"
                                    @click="openDetail({{ \Illuminate\Support\Js::from('Unit Kerja: ' . $u->nama_unit) }}, {{ \Illuminate\Support\Js::from($uSub) }}, {{ $uJson }}, {{ \Illuminate\Support\Js::from($u->filter_url) }}, {{ \Illuminate\Support\Js::from($u->rekap_url) }})"
                                    class="p-3.5 rounded-xl bg-indigo-50/50 hover:bg-indigo-50 border border-indigo-200 hover:border-indigo-400 text-left transition shadow-2xs hover:-translate-y-0.5 cursor-pointer group">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="text-xs text-slate-800 font-bold leading-snug line-clamp-2" title="{{ $u->nama_unit }}">{{ $u->nama_unit }}</div>
                                    <span class="shrink-0 px-1.5 py-0.5 rounded bg-white border border-indigo-200 text-[10px] font-bold text-indigo-700">
                                        {{ $u->jumlah_asn }} ASN
                                    </span>
                                </div>
                                <div class="mt-2 flex items-baseline justify-between">
                                    <div>
                                        <span class="text-2xl font-black text-indigo-700 font-mono">{{ $u->jumlah_cuti }}</span>
                                        <span class="text-[11px] text-slate-600 font-medium">Pegawai Cuti</span>
                                    </div>
                                    <div class="text-right text-[10px] font-semibold text-slate-600">
                                        <div>{{ $u->jumlah_transaksi }} trx • {{ $u->jumlah_hari }} hk</div>
                                        @if($u->jumlah_menunggu > 0)
                                            <div class="text-amber-700 font-bold">⏳ {{ $u->jumlah_menunggu }} menunggu</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="mt-2 pt-1.5 border-t border-indigo-100 flex items-center justify-between text-[11px] font-bold text-indigo-700">
                                    <span>Lihat Daftar Pegawai</span>
                                    <span class="group-hover:translate-x-0.5 transition-transform">→</span>
                                </div>
                            </button>
                        @else
                            <a href="{{ ($canOpenRekapKuota ?? true) ? $u->rekap_url : route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'unit_kerja_id' => $u->id]) }}"
                               class="p-3.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 hover:border-slate-300 text-left transition block group">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="text-xs text-slate-700 font-bold leading-snug line-clamp-2" title="{{ $u->nama_unit }}">{{ $u->nama_unit }}</div>
                                    <span class="shrink-0 px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-600">
                                        {{ $u->jumlah_asn }} ASN
                                    </span>
                                </div>
                                <div class="mt-2 flex items-baseline justify-between">
                                    <div>
                                        <span class="text-2xl font-black text-slate-400 font-mono">0</span>
                                        <span class="text-[11px] text-slate-500">Pegawai Cuti</span>
                                    </div>
                                    <span class="text-[10px] text-slate-500 group-hover:text-indigo-700 font-semibold">Cek Rekap Kuota →</span>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>

                @if($emptyUnits->isNotEmpty())
                    <div x-show="showEmptyUnits" x-cloak class="pt-3 border-t border-slate-100">
                        <div class="text-[11px] font-bold uppercase text-slate-500 mb-2">Unit Kerja / Bagian Tanpa Pegawai Terpetakan Langsung</div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2.5">
                            @foreach($emptyUnits as $eu)
                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/70 text-center">
                                    <div class="text-[11px] text-slate-600 font-semibold truncate" title="{{ $eu->nama_unit }}">{{ $eu->nama_unit }}</div>
                                    <div class="mt-0.5 text-base font-bold text-slate-400 font-mono">0</div>
                                    <div class="text-[9px] text-slate-400">0 ASN / 0 Cuti</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

        </div>

        {{-- MODAL DETAIL INTERAKTIF (SAAT MENGKLIK UNIT KERJA ATAU JENIS CUTI) --}}
        <div x-show="detailOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
             @keydown.escape.window="detailOpen = false">
            <div class="bg-white rounded-2xl shadow-xl max-w-4xl w-full max-h-[85vh] flex flex-col border border-slate-200 overflow-hidden"
                 @click.away="detailOpen = false">
                <div class="px-5 py-4 bg-indigo-50/70 border-b border-indigo-100 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900" x-text="detailTitle"></h3>
                        <p class="text-xs text-slate-600 mt-0.5" x-text="detailSubtitle"></p>
                    </div>
                    <button type="button" @click="detailOpen = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold leading-none">&times;</button>
                </div>

                <div class="p-5 overflow-y-auto flex-1">
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-xs text-left text-slate-700">
                            <thead class="bg-slate-50 text-[11px] uppercase font-bold text-slate-700 border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">Pegawai &amp; Unit</th>
                                    <th class="py-2.5 px-3">Jenis Cuti</th>
                                    <th class="py-2.5 px-3">Tgl Pengajuan &amp; Pelaksanaan</th>
                                    <th class="py-2.5 px-3 text-center">Durasi</th>
                                    <th class="py-2.5 px-3 text-center">Status, Metode &amp; Dokumen</th>
                                    <th class="py-2.5 px-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="row in detailItems" :key="row.id">
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-2.5 px-3">
                                            <div class="flex items-center gap-1.5 font-bold text-slate-900">
                                                <span x-text="row.nama"></span>
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-slate-100 text-slate-700" x-text="row.status_asn"></span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 font-mono" x-text="'NIP. ' + row.nip"></div>
                                            <div class="text-[10px] text-slate-500" x-text="row.unit_kerja"></div>
                                        </td>
                                        <td class="py-2.5 px-3 font-semibold text-slate-800" x-text="row.jenis_cuti"></td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <div class="text-[10px] text-slate-500">
                                                Ajuan: <span class="font-mono font-semibold text-slate-700" x-text="row.tgl_pengajuan || '-'"></span>
                                            </div>
                                            <div class="font-mono font-semibold text-slate-900" x-text="row.tanggal"></div>
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-mono font-bold" x-text="row.jumlah_hari + ' Hari'"></td>
                                        <td class="py-2.5 px-3 text-center">
                                            <div class="space-y-1 flex flex-col items-center">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800" x-text="row.status"></span>
                                                <div class="flex flex-wrap justify-center gap-1">
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold border"
                                                          :class="row.metode_ttd === 'manual' ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
                                                          x-text="row.metode_ttd === 'manual' ? '✍️ Manual' : '⚡ TTE'"></span>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold border"
                                                          :class="row.dokumen_class || 'bg-slate-100 text-slate-700 border-slate-300'"
                                                          x-text="row.dokumen_label || '-'"></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <a :href="row.show_url"
                                               class="inline-flex items-center px-2 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px] mr-1">
                                                🔍 Detail
                                            </a>
                                            <template x-if="row.has_scan_final && row.scan_url">
                                                <a :href="row.scan_url" target="_blank"
                                                   class="inline-flex items-center px-2 py-1 rounded bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-[11px] mr-1"
                                                   title="Lihat Scan TTD Basah Final">
                                                    📎 Scan
                                                </a>
                                            </template>
                                            <a :href="row.buku_url"
                                               class="inline-flex items-center px-2 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px]">
                                                📖 Buku
                                            </a>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="detailItems.length === 0">
                                    <td colspan="6" class="py-6 text-center text-slate-400 italic">Tidak ada data transaksi.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <button type="button" @click="detailOpen = false"
                            class="px-3.5 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold transition">
                        Tutup
                    </button>
                    <div class="flex flex-wrap items-center gap-2">
                        <template x-if="detailRekapUrl">
                            <a :href="detailRekapUrl"
                               class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition">
                                📊 Buka Rekap Kuota Unit →
                            </a>
                        </template>
                        <template x-if="detailFilterUrl">
                            <a :href="detailFilterUrl"
                               class="inline-flex items-center gap-1 px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                                🔍 Filter di E-Cuti Monitoring →
                            </a>
                        </template>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
