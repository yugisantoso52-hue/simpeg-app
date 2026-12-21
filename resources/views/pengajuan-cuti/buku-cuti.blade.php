<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
                    <span>📖</span> Buku Kendali Cuti Pegawai
                    <span class="text-sm font-semibold px-2.5 py-0.5 rounded-full {{ ($viewMode ?? 'perorangan') === 'semua' ? 'bg-indigo-100 text-indigo-800 border border-indigo-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                        @if(($viewMode ?? 'perorangan') === 'semua')
                            {{ ($roleMode ?? 'admin') === 'admin' ? 'Mode Admin — Semua Pegawai' : 'Mode Pimpinan — Cakupan Unit' }}
                        @else
                            {{ ($canSelectPegawai ?? false) ? 'Mode Perorangan' : 'Self-Service' }}
                        @endif
                    </span>
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    @if(($viewMode ?? 'perorangan') === 'semua')
                        {{ $scopeLabel ?? 'Rekapitulasi Riwayat Transaksi Cuti Seluruh Pegawai ASN' }} (Tahun {{ $tahun }})
                    @else
                        Catatan Saldo Kuota (N, N-1, N-2) &amp; Riwayat Transaksi Cuti Mandiri Tahun {{ $tahun }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if(($viewMode ?? 'perorangan') === 'semua')
                    <a href="{{ route('pengajuan-cuti.buku-cuti.pdf', array_merge(request()->only(['search', 'jenis', 'status', 'unit_kerja_id', 'metode_ttd', 'status_arsip']), ['pegawai_id' => 'all', 'tahun' => $tahun])) }}"
                       target="_blank"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-xs transition">
                        <span>📄</span> Unduh Buku Kendali Kolektif (PDF)
                    </a>
                @else
                    <a href="{{ route('pengajuan-cuti.buku-cuti.pdf', ['pegawai_id' => $pegawai->id, 'tahun' => $tahun]) }}"
                       target="_blank"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-xs transition">
                        <span>📄</span> Unduh Buku Cuti (PDF)
                    </a>
                @endif
                <a href="{{ route('pengajuan-cuti.index') }}"
                   class="inline-flex items-center px-3.5 py-2 border border-gray-300 shadow-xs text-xs font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 transition">
                    ← Kembali ke E-Cuti
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full max-w-[1920px] mx-auto px-3 sm:px-6 lg:px-8 space-y-6">

            {{-- BAR KONTROL PERAN & PILIH MODE (ADMIN / PIMPINAN) vs HEADER PEGAWAI --}}
            @if(($canSelectPegawai ?? false))
                <div class="bg-white rounded-xl shadow-xs border border-gray-200 p-4 sm:p-5 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        {{-- Quick Mode Switcher --}}
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => 'all']) }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold border transition {{ ($viewMode ?? 'perorangan') === 'semua' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-300 hover:bg-slate-100' }}">
                                <span>📋</span> Semua Pegawai ({{ $roleMode === 'admin' ? 'Seluruh ASN' : 'Cakupan Pimpinan' }})
                            </a>
                            @if($selfPegawai ?? null)
                                <a href="{{ route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => $selfPegawai->id]) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold border transition {{ ($viewMode ?? '') === 'perorangan' && $pegawai && (int)$pegawai->id === (int)$selfPegawai->id ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-300 hover:bg-slate-100' }}">
                                    <span>👤</span> Buku Cuti Saya ({{ $selfPegawai->nama }})
                                </a>
                            @endif
                            <span class="px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700">
                                🔐 {{ $scopeLabel ?? '' }}
                            </span>
                        </div>

                        {{-- Dropdown Selector Pegawai & Tahun --}}
                        <form method="GET" action="{{ route('pengajuan-cuti.buku-cuti') }}" class="flex flex-wrap items-center gap-2">
                            <label class="text-xs font-bold text-gray-700 uppercase">Kartu Kendali:</label>
                            <select name="pegawai_id" onchange="this.form.submit()"
                                    class="rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500 font-semibold py-1.5 max-w-xs">
                                <option value="all" @selected(($viewMode ?? 'perorangan') === 'semua')>
                                    -- Semua Pegawai ({{ $pegawaiList->count() }} ASN dalam Cakupan) --
                                </option>
                                @foreach($pegawaiList as $pItem)
                                    <option value="{{ $pItem->id }}" @selected(($viewMode ?? '') === 'perorangan' && $pegawai && (int)$pegawai->id === (int)$pItem->id)>
                                        [{{ $pItem->status_asn_cuti }}] {{ $pItem->nama_lengkap ?? $pItem->nama }}
                                    </option>
                                @endforeach
                            </select>
                            <label class="text-xs font-bold text-gray-700 uppercase">Tahun:</label>
                            <select name="tahun" onchange="this.form.submit()"
                                    class="rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500 font-semibold py-1.5">
                                @for($y = now()->year + 1; $y >= 2024; $y--)
                                    <option value="{{ $y }}" @selected($tahun == $y)>Tahun {{ $y }}</option>
                                @endfor
                            </select>
                        </form>
                    </div>
                </div>
            @endif

            {{-- PANEL RINGKASAN SYARAT, KETENTUAN & PEMISAHAN HAK CUTI PNS vs PPPK --}}
            @include('pengajuan-cuti._ringkasan_regulasi_bkn', ['defaultOpen' => false])

            @if(($viewMode ?? 'perorangan') === 'semua')
                {{-- ======================================================================= --}}
                {{-- MODE SEMUA PEGAWAI (ADMIN / PIMPINAN) --}}
                {{-- ======================================================================= --}}
                @php
                    $bukuBaseParams = ['tahun' => $tahun, 'pegawai_id' => 'all'];
                    if (!empty($search)) $bukuBaseParams['search'] = $search;
                    if (!empty($jenis)) $bukuBaseParams['jenis'] = $jenis;
                    if (!empty($unitKerjaId)) $bukuBaseParams['unit_kerja_id'] = $unitKerjaId;
                @endphp

                <x-enterprise.stat-grid :cols="4">
                    <x-enterprise.stat-card
                        title="Pegawai Bertransaksi"
                        :value="$summarySemua['total_pegawai_bertransaksi'] ?? 0"
                        suffix="Pegawai"
                        icon="users"
                        color="indigo"
                        subtitle="Pegawai unik dengan riwayat cuti tahun {{ $tahun }}"
                        :href="route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => 'all'])"
                        :active="empty($status) && empty($search) && empty($jenis) && empty($unitKerjaId)"
                    />

                    <x-enterprise.stat-card
                        title="Total Transaksi Cuti"
                        :value="$summarySemua['total_transaksi'] ?? 0"
                        suffix="Pengajuan"
                        icon="clipboard-list"
                        color="slate"
                        subtitle="Klik untuk tampilkan seluruh transaksi tahun {{ $tahun }}"
                        :href="route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => 'all'])"
                        :active="empty($status)"
                    />

                    <x-enterprise.stat-card
                        title="Disetujui ({{ $summarySemua['total_hari_disetujui'] ?? 0 }} Hari)"
                        :value="$summarySemua['total_disetujui'] ?? 0"
                        suffix="Transaksi"
                        icon="check-circle"
                        color="emerald"
                        subtitle="Klik untuk filter transaksi berstatus Disetujui"
                        :href="route('pengajuan-cuti.buku-cuti', array_merge($bukuBaseParams, ['status' => ($status ?? '') === 'Disetujui' ? '' : 'Disetujui']))"
                        :active="($status ?? '') === 'Disetujui'"
                    />

                    <x-enterprise.stat-card
                        title="Menunggu Persetujuan"
                        :value="$summarySemua['total_menunggu'] ?? 0"
                        suffix="Transaksi"
                        icon="hourglass"
                        color="amber"
                        subtitle="Klik untuk filter transaksi dalam proses verifikasi"
                        :href="route('pengajuan-cuti.buku-cuti', array_merge($bukuBaseParams, ['status' => ($status ?? '') === 'Menunggu Persetujuan' ? '' : 'Menunggu Persetujuan']))"
                        :active="($status ?? '') === 'Menunggu Persetujuan'"
                    />
                </x-enterprise.stat-grid>

                <div class="bg-white rounded-xl shadow-xs border border-gray-200 overflow-hidden">
                    <div class="p-4 border-b border-gray-100 bg-gray-50/70 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
                                <span>📋</span> Riwayat Transaksi Cuti Tahun {{ $tahun }} — {{ ($roleMode ?? 'admin') === 'admin' ? 'Seluruh Pegawai' : 'Cakupan Pimpinan' }}
                            </h3>
                            <span class="text-xs text-gray-500">
                                Menampilkan <strong>{{ $riwayatCuti->total() }}</strong> Transaksi
                                · Klik nama pegawai atau tombol <strong>Kartu Kendali</strong> untuk melihat rincian kuota N, N-1, N-2
                            </span>
                        </div>

                        <form method="GET" action="{{ route('pengajuan-cuti.buku-cuti') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                            <input type="hidden" name="pegawai_id" value="all">

                            <div class="lg:col-span-2">
                                <input type="text" name="search" value="{{ $search ?? '' }}"
                                       placeholder="Cari Nama, NIP, No. Surat..."
                                       class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <div class="lg:col-span-2">
                                <select name="unit_kerja_id" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Semua Unit Kerja</option>
                                    @foreach($unitKerjaList ?? [] as $uk)
                                        <option value="{{ $uk->id }}" @selected(($unitKerjaId ?? null) == $uk->id)>{{ $uk->nama_unit }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:col-span-2">
                                <select name="jenis" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Semua Jenis Cuti</option>
                                    <option value="Cuti Tahunan" @selected(($jenis ?? '') === 'Cuti Tahunan')>Cuti Tahunan</option>
                                    <option value="Cuti Sakit" @selected(($jenis ?? '') === 'Cuti Sakit')>Cuti Sakit</option>
                                    <option value="Cuti Melahirkan" @selected(($jenis ?? '') === 'Cuti Melahirkan')>Cuti Melahirkan</option>
                                    <option value="Cuti Bersama" @selected(($jenis ?? '') === 'Cuti Bersama')>Cuti Bersama</option>
                                    <option value="Cuti Alasan Penting" @selected(in_array($jenis ?? '', ['Cuti Alasan Penting', 'Cuti Karena Alasan Penting']))>Cuti Alasan Penting</option>
                                    <option value="Cuti Besar" @selected(($jenis ?? '') === 'Cuti Besar')>Cuti Besar</option>
                                    <option value="Cuti di Luar Tanggungan Negara" @selected(($jenis ?? '') === 'Cuti di Luar Tanggungan Negara')>CLTN</option>
                                </select>
                            </div>

                            <div class="lg:col-span-1">
                                <select name="status" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Status</option>
                                    <option value="Disetujui" @selected(($status ?? '') === 'Disetujui')>Disetujui</option>
                                    <option value="Menunggu Persetujuan" @selected(($status ?? '') === 'Menunggu Persetujuan')>Menunggu</option>
                                    <option value="Ditolak" @selected(($status ?? '') === 'Ditolak')>Ditolak</option>
                                    <option value="Dibatalkan" @selected(($status ?? '') === 'Dibatalkan')>Dibatalkan</option>
                                </select>
                            </div>

                            <div class="lg:col-span-2">
                                <select name="metode_ttd" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Metode (Semua)</option>
                                    <option value="elektronik" @selected(($metodeTtd ?? '') === 'elektronik')>⚡ TTE ({{ $summarySemua['total_tte'] ?? 0 }})</option>
                                    <option value="manual" @selected(($metodeTtd ?? '') === 'manual')>✍️ Manual ({{ $summarySemua['total_manual'] ?? 0 }})</option>
                                </select>
                            </div>

                            <div class="lg:col-span-2">
                                <select name="status_arsip" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Arsip (Semua)</option>
                                    <option value="terarsip" @selected(($statusArsip ?? '') === 'terarsip')>✓ Terarsip ({{ $summarySemua['total_terarsip'] ?? 0 }})</option>
                                    <option value="belum_scan" @selected(($statusArsip ?? '') === 'belum_scan')>📎 Perlu Scan ({{ $summarySemua['total_belum_scan'] ?? 0 }})</option>
                                </select>
                            </div>

                            <div class="lg:col-span-1 flex gap-1.5">
                                <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-bold py-2 px-3 transition">
                                    Filter
                                </button>
                                @if(!empty($search) || !empty($jenis) || !empty($status) || !empty($unitKerjaId) || !empty($metodeTtd) || !empty($statusArsip))
                                    <a href="{{ route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => 'all']) }}"
                                       class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-semibold transition">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left text-gray-600">
                            <thead class="text-[11px] uppercase bg-gray-50 text-gray-700 border-b border-gray-200 font-bold">
                                <tr>
                                    <th class="py-3 px-3 text-center w-10">No</th>
                                    <th class="py-3 px-3 min-w-[220px]">Pegawai &amp; Unit Kerja</th>
                                    <th class="py-3 px-3">Jenis Cuti &amp; No. Surat</th>
                                    <th class="py-3 px-3 min-w-[175px]">Tgl Pengajuan &amp; Pelaksanaan</th>
                                    <th class="py-3 px-3 text-center">Durasi</th>
                                    <th class="py-3 px-3">Alasan Cuti</th>
                                    <th class="py-3 px-3 text-center min-w-[175px]">Status, Metode &amp; Dokumen</th>
                                    <th class="py-3 px-3 text-center w-44">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($riwayatCuti as $row)
                                    @php
                                        $trxPeg = $pegawaiTrxCounts[$row->pegawai_id ?? 0] ?? null;
                                        $seqPeg = $trxPeg['order'][$row->id] ?? null;
                                        $dokBuku = $row->dokumen_status_info;
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="py-2.5 px-3 text-center font-mono text-gray-400">
                                            {{ ($riwayatCuti->currentPage() - 1) * $riwayatCuti->perPage() + $loop->iteration }}
                                        </td>
                                        <td class="py-2.5 px-3">
                                            @if($row->pegawai)
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <a href="{{ route('pengajuan-cuti.buku-cuti', ['pegawai_id' => $row->pegawai_id, 'tahun' => $tahun]) }}"
                                                       class="font-bold text-slate-900 hover:text-indigo-700 underline-offset-2 hover:underline"
                                                       title="Buka Buku Kendali Perorangan (N, N-1, N-2)">
                                                        {{ $row->pegawai->nama_lengkap ?? $row->pegawai->nama }}
                                                    </a>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase {{ $row->pegawai->isPppk() ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                                        {{ $row->pegawai->status_asn_cuti }}
                                                    </span>
                                                    @if($trxPeg && $trxPeg['total'] > 1)
                                                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[9px] font-bold">
                                                            {{ $trxPeg['total'] }}x di {{ $tahun }} • {{ $trxPeg['hari_disetujui'] }} hk
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="text-[10px] text-gray-500 font-mono">NIP. {{ $row->pegawai->nip ?? '-' }}</div>
                                                <div class="text-[10px] text-slate-500">{{ $row->pegawai->unit_kerja_tampil }}</div>
                                            @else
                                                <span class="text-gray-400 italic">[Pegawai Dihapus]</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-bold text-gray-900">{{ $row->jenis_cuti }}</div>
                                            <div class="text-[10px] text-gray-500 font-mono">{{ $row->nomor_surat ?: '[Belum Terbit]' }}</div>
                                            @if($trxPeg && $trxPeg['total'] > 1 && $seqPeg)
                                                <span class="mt-0.5 inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 text-[9px] font-bold">
                                                    Cuti ke-{{ $seqPeg }} dari {{ $trxPeg['total'] }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <div class="text-[10px] text-slate-500">
                                                Ajuan: <span class="font-mono font-semibold text-slate-700">{{ $row->created_at ? $row->created_at->format('d/m/Y') : '-' }}</span>
                                            </div>
                                            <div class="font-semibold text-slate-900 mt-0.5">
                                                {{ $row->tanggal_mulai ? $row->tanggal_mulai->format('d/m/Y') : '-' }} s.d.
                                                {{ $row->tanggal_selesai ? $row->tanggal_selesai->format('d/m/Y') : '-' }}
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-mono font-bold text-gray-900">
                                            {{ $row->jumlah_hari }} Hari
                                        </td>
                                        <td class="py-2.5 px-3 max-w-xs truncate" title="{{ $row->alasan }}">
                                            {{ $row->alasan }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <div class="space-y-1 flex flex-col items-center">
                                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $row->status_badge_class }}">
                                                    {{ $row->status_label ?? $row->status }}
                                                </span>
                                                <div class="flex flex-wrap justify-center gap-1">
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $row->is_manual_metode ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                                        {{ $row->is_manual_metode ? '✍️ Manual' : '⚡ TTE' }}
                                                    </span>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $dokBuku['class'] }}" title="{{ $dokBuku['label'] }}">
                                                        {{ $dokBuku['short'] }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <div class="flex items-center justify-center gap-1">
                                                <a href="{{ route('pengajuan-cuti.show', $row->id) }}"
                                                   class="inline-flex items-center px-2 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold text-[11px] transition"
                                                   title="Lihat Detail Permohonan Cuti">
                                                    🔍 Detail
                                                </a>
                                                @if($row->has_scan_final)
                                                    <a href="{{ route('pengajuan-cuti.arsip-final', $row->id) }}" target="_blank"
                                                       class="inline-flex items-center px-2 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold text-[11px] transition"
                                                       title="Lihat Scan TTD Basah Final">
                                                        📎
                                                    </a>
                                                @endif
                                                @if($row->pegawai_id)
                                                    <a href="{{ route('pengajuan-cuti.buku-cuti', ['pegawai_id' => $row->pegawai_id, 'tahun' => $tahun]) }}"
                                                       class="inline-flex items-center px-2 py-1 rounded bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-semibold text-[11px] transition"
                                                       title="Lihat Kartu Kendali Kuota N/N-1/N-2 Pegawai Ini">
                                                        📖 Kartu
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-10 text-center text-gray-400 italic">
                                            Tidak ada catatan transaksi cuti pada tahun {{ $tahun }} yang sesuai filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($riwayatCuti->total() > 0)
                        <div class="p-4 border-t border-gray-100">
                            {{ $riwayatCuti->links() }}
                        </div>
                    @endif
                </div>
            @else
                {{-- ======================================================================= --}}
                {{-- MODE PERORANGAN (PEGAWAI BIASA, ATAU ADMIN/PIMPINAN MEMILIH 1 PEGAWAI) --}}
                {{-- ======================================================================= --}}
                @php
                    $isBukuPppk = $pegawai->isPppk();
                @endphp
                <div class="bg-white rounded-xl shadow-xs border border-gray-200 p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <img class="h-14 w-14 rounded-full object-cover border-2 border-emerald-500 shadow-xs"
                             src="{{ $pegawai->foto_url }}" alt="{{ $pegawai->nama }}">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-gray-900">{{ $pegawai->nama_lengkap ?? $pegawai->nama }}</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase {{ $isBukuPppk ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                    {{ $pegawai->status_asn_cuti }} — {{ $isBukuPppk ? '4 Jenis Hak Cuti (Perbkn No. 7 Tahun 2022)' : '7 Jenis Hak Cuti ASN' }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 font-mono">NIP. {{ $pegawai->nip ?? '-' }}</p>
                            <p class="text-xs text-gray-600 mt-0.5">{{ $pegawai->jabatan_tampil }} — {{ $pegawai->unit_kerja_tampil }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if(!($canSelectPegawai ?? false))
                            <form method="GET" action="{{ route('pengajuan-cuti.buku-cuti') }}" class="flex items-center gap-2">
                                @if(request()->filled('pegawai_id'))
                                    <input type="hidden" name="pegawai_id" value="{{ $pegawai->id }}">
                                @endif
                                <label class="text-xs font-bold text-gray-700 uppercase">Tahun:</label>
                                <select name="tahun" onchange="this.form.submit()"
                                        class="rounded-lg border-gray-300 text-xs focus:ring-emerald-500 focus:border-emerald-500 font-semibold py-1.5">
                                    @for($y = now()->year + 1; $y >= 2024; $y--)
                                        <option value="{{ $y }}" @selected($tahun == $y)>Tahun {{ $y }}</option>
                                    @endfor
                                </select>
                            </form>
                        @else
                            <a href="{{ route('pengajuan-cuti.buku-cuti', ['tahun' => $tahun, 'pegawai_id' => 'all']) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                ← Kembali ke Semua Pegawai
                            </a>
                            <a href="{{ route('pegawai.show', $pegawai->id) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition">
                                👤 Profil Pegawai
                            </a>
                        @endif
                    </div>
                </div>

                {{-- KARTU SALDO 3 TAHUN (N, N-1, N-2) --}}
                <x-enterprise.stat-grid :cols="3">
                    <x-enterprise.stat-card
                        :title="'Tahun ' . ($tahun - 2) . ' (N-2)'"
                        :value="$catatanCuti['N-2']['sisa_formatted']"
                        icon="calendar"
                        color="blue"
                        trend="2 Tahun Lalu"
                        trendDirection="neutral"
                        :subtitle="'Sisa kuota cuti tahun ' . ($tahun - 2) . ' yang belum digunakan.'"
                    />

                    <x-enterprise.stat-card
                        :title="'Tahun ' . ($tahun - 1) . ' (N-1)'"
                        :value="$catatanCuti['N-1']['sisa_formatted']"
                        icon="calendar-days"
                        color="indigo"
                        trend="1 Tahun Lalu"
                        trendDirection="neutral"
                        :subtitle="'Sisa kuota cuti tahun ' . ($tahun - 1) . ' yang dapat diakumulasikan.'"
                    />

                    <x-enterprise.stat-card
                        :title="'Tahun ' . $tahun . ' (N)'"
                        :value="$catatanCuti['N']['sisa_formatted']"
                        icon="calendar-check"
                        color="emerald"
                        trend="Tahun Berjalan"
                        trendDirection="up"
                        subtitle="Sisa hak kuota cuti tahun berjalan (dari total 12 hari kerja)."
                    />
                </x-enterprise.stat-grid>

                {{-- BUKU KENDALI CUTI (LEAVE LEDGER PERORANGAN) --}}
                <div class="bg-white rounded-xl shadow-xs border border-gray-200 overflow-hidden">
                    <div class="p-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
                            <span>📋</span> Riwayat Transaksi Cuti Tahun {{ $tahun }}
                        </h3>
                        <span class="text-xs text-gray-500">Total Transaksi: <strong>{{ method_exists($riwayatCuti, 'total') ? $riwayatCuti->total() : $riwayatCuti->count() }}</strong></span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left text-gray-600">
                            <thead class="text-[11px] uppercase bg-gray-50 text-gray-700 border-b border-gray-200 font-bold">
                                <tr>
                                    <th class="py-3 px-3 text-center w-10">No</th>
                                    <th class="py-3 px-3">Jenis Cuti &amp; No. Surat</th>
                                    <th class="py-3 px-3 min-w-[175px]">Tgl Pengajuan &amp; Pelaksanaan</th>
                                    <th class="py-3 px-3 text-center">Durasi</th>
                                    <th class="py-3 px-3">Alasan Cuti</th>
                                    <th class="py-3 px-3 text-center min-w-[175px]">Status, Metode &amp; Dokumen</th>
                                    <th class="py-3 px-3 text-center w-32">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($riwayatCuti as $row)
                                    @php
                                        $seqPerorangan = method_exists($riwayatCuti, 'currentPage') ? (($riwayatCuti->currentPage() - 1) * $riwayatCuti->perPage() + $loop->iteration) : $loop->iteration;
                                        $dokPer = $row->dokumen_status_info;
                                        $totalPer = method_exists($riwayatCuti, 'total') ? $riwayatCuti->total() : $riwayatCuti->count();
                                    @endphp
                                    <tr class="hover:bg-gray-50/70 transition">
                                        <td class="py-2.5 px-3 text-center font-mono text-gray-400">{{ $seqPerorangan }}</td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-bold text-gray-900">{{ $row->jenis_cuti }}</div>
                                            <div class="text-[10px] text-gray-500 font-mono">{{ $row->nomor_surat ?: '[Belum Terbit]' }}</div>
                                            @if($totalPer > 1)
                                                <span class="mt-0.5 inline-block px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[9px] font-bold">
                                                    Cuti ke-{{ $seqPerorangan }} dari {{ $totalPer }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <div class="text-[10px] text-slate-500">
                                                Ajuan: <span class="font-mono font-semibold text-slate-700">{{ $row->created_at ? $row->created_at->format('d/m/Y') : '-' }}</span>
                                            </div>
                                            <div class="font-semibold text-slate-900 mt-0.5">
                                                {{ $row->tanggal_mulai ? $row->tanggal_mulai->format('d/m/Y') : '-' }} s.d.
                                                {{ $row->tanggal_selesai ? $row->tanggal_selesai->format('d/m/Y') : '-' }}
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-mono font-bold text-gray-900">
                                            {{ $row->jumlah_hari }} Hari
                                        </td>
                                        <td class="py-2.5 px-3 max-w-xs truncate" title="{{ $row->alasan }}">
                                            {{ $row->alasan }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <div class="space-y-1 flex flex-col items-center">
                                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $row->status_badge_class }}">
                                                    {{ $row->status_label ?? $row->status }}
                                                </span>
                                                <div class="flex flex-wrap justify-center gap-1">
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $row->is_manual_metode ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                                        {{ $row->is_manual_metode ? '✍️ Manual' : '⚡ TTE' }}
                                                    </span>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $dokPer['class'] }}" title="{{ $dokPer['label'] }}">
                                                        {{ $dokPer['short'] }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <div class="flex items-center justify-center gap-1">
                                                <a href="{{ route('pengajuan-cuti.show', $row->id) }}"
                                                   class="inline-flex items-center px-2 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold text-[11px] transition">
                                                    🔍 Detail
                                                </a>
                                                @if($row->has_scan_final)
                                                    <a href="{{ route('pengajuan-cuti.arsip-final', $row->id) }}" target="_blank"
                                                       class="inline-flex items-center px-2 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold text-[11px] transition"
                                                       title="Lihat Scan TTD Basah Final">
                                                        📎
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-8 text-center text-gray-400 italic">
                                            Belum ada catatan transaksi cuti pada tahun {{ $tahun }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if(method_exists($riwayatCuti, 'links') && $riwayatCuti->total() > 0)
                        <div class="p-4 border-t border-gray-100">
                            {{ $riwayatCuti->links() }}
                        </div>
                    @endif
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
