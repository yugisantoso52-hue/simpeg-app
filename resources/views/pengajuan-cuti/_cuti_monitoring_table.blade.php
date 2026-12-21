@props([
    'items',
    'sectionTitle',
    'sectionSubtitle' => '',
    'icon' => '📋',
    'accent' => 'blue',
    'emptyText' => 'Belum ada riwayat permohonan cuti pada kategori ini.',
    'multiLeaveMeta' => [],
])

@php
    $theme = match ($accent) {
        'purple'  => ['bar' => 'bg-purple-50 border-purple-600', 'title' => 'text-purple-900', 'badge' => 'bg-purple-600 text-white', 'sub' => 'text-purple-700'],
        'emerald' => ['bar' => 'bg-emerald-50 border-emerald-600', 'title' => 'text-emerald-900', 'badge' => 'bg-emerald-600 text-white', 'sub' => 'text-emerald-700'],
        'amber'   => ['bar' => 'bg-amber-50 border-amber-600', 'title' => 'text-amber-900', 'badge' => 'bg-amber-600 text-white', 'sub' => 'text-amber-800'],
        'slate'   => ['bar' => 'bg-slate-50 border-slate-600', 'title' => 'text-slate-900', 'badge' => 'bg-slate-700 text-white', 'sub' => 'text-slate-700'],
        default   => ['bar' => 'bg-blue-50 border-blue-600', 'title' => 'text-blue-900', 'badge' => 'bg-blue-600 text-white', 'sub' => 'text-blue-700'],
    };
    $totalCount = method_exists($items, 'total') ? $items->total() : count($items);
@endphp

<div class="bg-white rounded-xl shadow-xs border border-gray-200 overflow-hidden">
    {{-- Header Kelompok Gaya DUK --}}
    <div class="flex flex-wrap items-center justify-between gap-2 {{ $theme['bar'] }} border-l-4 px-4 py-2.5 border-b border-gray-200">
        <div class="flex items-center gap-2">
            <span class="text-sm sm:text-base font-bold {{ $theme['title'] }}">{{ $icon }} {{ $sectionTitle }}</span>
            <span class="px-2 py-0.5 text-[11px] font-bold {{ $theme['badge'] }} rounded-full">{{ $totalCount }} Pengajuan</span>
        </div>
        @if($sectionSubtitle)
            <span class="text-xs {{ $theme['sub'] }} font-medium">{{ $sectionSubtitle }}</span>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left text-gray-600">
            <thead class="text-xs uppercase bg-gray-50 text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="py-3.5 px-4 text-center w-12">No</th>
                    <th class="py-3.5 px-4">Pegawai</th>
                    <th class="py-3.5 px-4">Jenis Cuti</th>
                    <th class="py-3.5 px-4 min-w-[185px]">Tgl Pengajuan &amp; Pelaksanaan</th>
                    <th class="py-3.5 px-4 text-center">Durasi</th>
                    <th class="py-3.5 px-4">Alasan</th>
                    <th class="py-3.5 px-4 text-center min-w-[215px]">Status, Metode &amp; Dokumen</th>
                    <th class="py-3.5 px-4 text-center w-36">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($items as $row)
                    @php
                        $rowNumber = method_exists($items, 'currentPage')
                            ? ($items->currentPage() - 1) * $items->perPage() + $loop->iteration
                            : $loop->iteration;
                        $metaRow = $multiLeaveMeta[$row->pegawai_id ?? 0][$row->id] ?? $multiLeaveMeta[$row->id] ?? null;
                        $dokInfo = $row->dokumen_status_info;
                    @endphp
                    <tr class="hover:bg-gray-50/70 transition">
                        <td class="py-3 px-4 text-center text-gray-400 font-mono">{{ $rowNumber }}</td>
                        <td class="py-3 px-4">
                            <div class="flex flex-wrap items-center gap-1.5 font-bold text-gray-900">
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
                        <td class="py-3 px-4 font-semibold text-gray-800">
                            <div>{{ $row->jenis_cuti }}</div>
                            @if($row->nomor_surat)
                                <div class="text-[11px] text-gray-500 font-mono mt-0.5">No: {{ $row->nomor_surat }}</div>
                            @endif
                            @if($metaRow && $metaRow['total'] > 1)
                                <span class="mt-1 inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                    Ke-{{ $metaRow['seq'] }}/{{ $metaRow['total'] }} di {{ $metaRow['tahun'] }}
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
                                $isApprovedRow = $row->is_approved;
                                $isManualRow   = $row->is_manual_metode;
                                $isDitolakCuti = strtolower($row->status) === 'ditolak';
                                $isBatalCuti   = strtolower($row->status) === 'dibatalkan';
                                $s1 = !empty($row->created_at);
                                $s2 = !empty($row->verifikasi_admin_at) || $isApprovedRow;
                                $s3 = !empty($row->paraf_kapokja_at) || $isApprovedRow;
                                $s4 = !empty($row->pertimbangan_atasan_at) || (!empty($row->pertimbangan_atasan) && $row->pertimbangan_atasan !== 'Menunggu Persetujuan') || $isApprovedRow;
                                $s5 = $isApprovedRow || $isDitolakCuti || !empty($row->approved_at);
                                $totalCompletedCuti = (int)$s1 + (int)$s2 + (int)$s3 + (int)$s4 + (int)$s5;
                                $pctCuti = round(($totalCompletedCuti / 5) * 100);
                            @endphp
                            <div class="space-y-1.5 min-w-[195px]">
                                <div class="flex flex-wrap items-center justify-between gap-1">
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $row->status_badge_class }}">
                                        {{ $row->status_label ?? $row->status }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $isManualRow ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                        {{ $isManualRow ? '✍️ Manual' : '⚡ TTE' }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-1">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold border {{ $dokInfo['class'] }}" title="{{ $dokInfo['label'] }}">
                                        {{ $dokInfo['short'] }}
                                    </span>
                                    @if(!$isManualRow || !$isApprovedRow)
                                        <span class="text-[10px] font-mono font-bold {{ $isDitolakCuti ? 'text-rose-600' : ($isApprovedRow ? 'text-emerald-700' : 'text-teal-700') }}">
                                            {{ $isApprovedRow ? '100%' : $pctCuti . '%' }}
                                        </span>
                                    @endif
                                </div>

                                @if($isApprovedRow && $isManualRow)
                                    <div class="h-1.5 w-full rounded-full {{ $row->has_scan_final ? 'bg-emerald-500' : 'bg-amber-400' }}" title="{{ $dokInfo['label'] }}"></div>
                                    <div class="text-[10px] {{ $row->has_scan_final ? 'text-emerald-700 font-semibold' : 'text-amber-800 font-semibold' }}">
                                        {{ $row->has_scan_final ? '✓ Disahkan TTD Basah & Scan Terarsip' : '⚠️ Disetujui — Segera Upload Scan Final' }}
                                    </div>
                                @elseif($isManualRow && !$isDitolakCuti && !$isBatalCuti)
                                    <div class="text-[10px] text-amber-800">
                                        Cetak draft → TTD basah → Upload scan final di Detail
                                    </div>
                                @elseif(!$isBatalCuti)
                                    <div class="flex items-center gap-1">
                                        <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s1 ? 'bg-emerald-500' : 'bg-slate-200') }}" title="1. Diajukan Pegawai"></div>
                                        <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s2 ? 'bg-emerald-500' : ($s1 ? 'bg-teal-500 animate-pulse' : 'bg-slate-200')) }}" title="2. Admin Screening"></div>
                                        <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s3 ? 'bg-emerald-500' : ($s2 ? 'bg-teal-500 animate-pulse' : 'bg-slate-200')) }}" title="3. Paraf Pokja"></div>
                                        <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s4 ? 'bg-emerald-500' : ($s3 ? 'bg-teal-500 animate-pulse' : 'bg-slate-200')) }}" title="4. Atasan Langsung"></div>
                                        <div class="h-1.5 flex-1 rounded-full {{ $isDitolakCuti ? 'bg-rose-500' : ($s5 ? 'bg-emerald-500' : ($s4 ? 'bg-teal-500 animate-pulse' : 'bg-slate-200')) }}" title="5. Keputusan PYBMC"></div>
                                    </div>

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
                                   class="p-1.5 text-blue-600 hover:bg-blue-50 rounded transition" title="Lihat Detail, Persetujuan & Upload Scan">
                                    🔍
                                </a>
                                @if($row->has_scan_final)
                                    <a href="{{ route('pengajuan-cuti.arsip-final', $row->id) }}" target="_blank"
                                       class="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded transition" title="Lihat Scan TTD Basah Final">
                                        📎
                                    </a>
                                @endif
                                <a href="{{ route('pengajuan-cuti.cetak-pdf', $row->id) }}" target="_blank"
                                   class="p-1.5 text-emerald-600 hover:bg-emerald-50 rounded transition" title="Cetak Formulir Cuti BKN (PDF)">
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
                        <td colspan="8" class="py-6 text-center text-gray-400 italic">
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
