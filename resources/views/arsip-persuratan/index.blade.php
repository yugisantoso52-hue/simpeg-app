<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6" x-data="{ uploadModal: false, uploadAction: '', uploadTitle: '', uploadNomor: '' }">

        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Pusat Arsip & Rekapitulasi Persuratan Terpadu</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Penyatuan buku agenda & arsip final lintas modul (E-Surat Aktif, Usulan KP & KGB, Satyalancana, E-Cuti) untuk jalur <strong>TTE & Paraf Elektronik</strong> maupun <strong>TTD & Paraf Manual (Basah)</strong>.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('arsip-persuratan.export.pdf', request()->query()) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white hover:bg-rose-700 transition shadow-xs">
                    Export Rekap PDF
                </a>
                <a href="{{ route('arsip-persuratan.export.excel', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition shadow-xs">
                    Export Excel (CSV)
                </a>
            </div>
        </div>

        {{-- Flash Message --}}
        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-400">Total Surat</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Tahun {{ $filters['tahun'] ?: 'Semua' }}</div>
            </div>
            <div class="bg-emerald-50/70 p-4 rounded-2xl border border-emerald-200 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-emerald-700">TTE & Paraf Elektronik</div>
                <div class="text-2xl font-extrabold text-emerald-800 mt-1">{{ $stats['elektronik'] }}</div>
                <div class="text-[11px] text-emerald-700 mt-0.5">{{ $stats['persen_elektronik'] }}% dari total</div>
            </div>
            <div class="bg-amber-50/70 p-4 rounded-2xl border border-amber-200 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-amber-700">TTD & Paraf Manual</div>
                <div class="text-2xl font-extrabold text-amber-800 mt-1">{{ $stats['manual'] }}</div>
                <div class="text-[11px] text-amber-700 mt-0.5">{{ $stats['persen_manual'] }}% dari total</div>
            </div>
            <div class="bg-sky-50/70 p-4 rounded-2xl border border-sky-200 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-sky-700">Sudah Terarsip</div>
                <div class="text-2xl font-extrabold text-sky-800 mt-1">{{ $stats['terarsip'] }}</div>
                <div class="text-[11px] text-sky-700 mt-0.5">Arsip TTE & Scan Basah</div>
            </div>
            <div class="bg-rose-50/70 p-4 rounded-2xl border border-rose-200 shadow-xs col-span-2 lg:col-span-1">
                <div class="text-[11px] font-bold uppercase text-rose-700">Menunggu Scan Manual</div>
                <div class="text-2xl font-extrabold text-rose-800 mt-1">{{ $stats['menunggu_scan'] }}</div>
                <div class="text-[11px] text-rose-700 mt-0.5">Perlu upload scan basah</div>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('arsip-persuratan.index') }}" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tahun</label>
                <select name="tahun" class="w-full rounded-xl border-slate-300 text-xs">
                    <option value="">Semua Tahun</option>
                    @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" @selected((string)$filters['tahun'] === (string)$yr)>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Modul</label>
                <select name="modul" class="w-full rounded-xl border-slate-300 text-xs">
                    <option value="semua" @selected($filters['modul'] === 'semua')>Semua Modul</option>
                    <option value="surat" @selected($filters['modul'] === 'surat')>E-Surat Aktif</option>
                    <option value="karir" @selected($filters['modul'] === 'karir')>Usulan KP & KGB</option>
                    <option value="satya" @selected($filters['modul'] === 'satya')>Satyalancana</option>
                    <option value="cuti" @selected($filters['modul'] === 'cuti')>E-Cuti Pegawai</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Metode Pengesahan</label>
                <select name="metode_ttd" class="w-full rounded-xl border-slate-300 text-xs">
                    <option value="semua" @selected($filters['metode_ttd'] === 'semua')>Semua Metode</option>
                    <option value="elektronik" @selected($filters['metode_ttd'] === 'elektronik')>TTE & Paraf Elektronik</option>
                    <option value="manual" @selected($filters['metode_ttd'] === 'manual')>TTD & Paraf Manual</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Status Arsip</label>
                <select name="status_arsip" class="w-full rounded-xl border-slate-300 text-xs">
                    <option value="semua" @selected($filters['status_arsip'] === 'semua')>Semua Status</option>
                    <option value="terarsip" @selected($filters['status_arsip'] === 'terarsip')>Terarsip</option>
                    <option value="menunggu_scan_manual" @selected($filters['status_arsip'] === 'menunggu_scan_manual')>Menunggu Scan Manual</option>
                    <option value="belum_diarsipkan" @selected($filters['status_arsip'] === 'belum_diarsipkan')>Belum Diarsipkan</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Cakupan Data</label>
                <select name="scope" class="w-full rounded-xl border-slate-300 text-xs">
                    <option value="final" @selected($filters['scope'] === 'final')>Sudah Disahkan / Final</option>
                    <option value="semua" @selected($filters['scope'] === 'semua')>Termasuk Sedang Proses</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Cari Nomor / Nama / NIP</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Ketik kata kunci..." class="w-full rounded-xl border-slate-300 text-xs">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition">Filter</button>
                <a href="{{ route('arsip-persuratan.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200 transition">Reset</a>
            </div>
        </form>

        {{-- Tabel Buku Agenda & Arsip Terpadu --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-bold">
                        <tr>
                            <th class="px-4 py-3 text-left">No</th>
                            <th class="px-4 py-3 text-left">Modul & Jenis Surat</th>
                            <th class="px-4 py-3 text-left">Nomor Surat & Tanggal</th>
                            <th class="px-4 py-3 text-left">Pegawai</th>
                            <th class="px-4 py-3 text-left">Metode TTD & Paraf</th>
                            <th class="px-4 py-3 text-left">Status Arsip</th>
                            <th class="px-4 py-3 text-right">Aksi Arsip & Cetak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($records as $idx => $r)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-semibold text-slate-500">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-800">{{ $r['modul_label'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $r['judul'] }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-mono text-[11px] font-semibold text-slate-800">{{ $r['nomor_surat'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $r['tanggal_label'] }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-800">{{ $r['pegawai_nama'] }}</div>
                                    <div class="text-[11px] text-slate-500">NIP. {{ $r['pegawai_nip'] }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($r['metode_ttd'] === 'manual')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                            Manual (Basah)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            Elektronik (TTE)
                                        </span>
                                    @endif
                                    <form method="POST" action="{{ route('arsip-persuratan.update-metode', ['modul' => $r['modul'], 'id' => $r['id']]) }}" class="mt-1">
                                        @csrf
                                        <input type="hidden" name="metode_ttd" value="{{ $r['metode_ttd'] === 'manual' ? 'elektronik' : 'manual' }}">
                                        <button type="submit" class="text-[10px] text-indigo-600 hover:underline font-semibold">
                                            Ubah ke {{ $r['metode_ttd'] === 'manual' ? 'Elektronik' : 'Manual' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3">
                                    @if($r['status_arsip'] === 'terarsip')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-200">
                                            Terarsip {{ $r['file_arsip_final'] ? '(Scan Basah)' : '(TTE)' }}
                                        </span>
                                        @if($r['diarsipkan_at'])
                                            <div class="text-[10px] text-slate-400 mt-0.5">{{ $r['diarsipkan_at'] }}</div>
                                        @endif
                                    @elseif($r['status_arsip'] === 'menunggu_scan_manual')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                            Menunggu Scan Manual
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                            Dalam Proses
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        @if($r['metode_ttd'] === 'elektronik')
                                            <a href="{{ $r['url_cetak_tte'] }}" target="_blank"
                                               class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700">
                                                PDF TTE
                                            </a>
                                        @else
                                            <a href="{{ $r['url_cetak_manual'] }}" target="_blank"
                                               class="px-2.5 py-1 rounded-lg bg-amber-600 text-white text-[11px] font-bold hover:bg-amber-700">
                                                Draft Manual
                                            </a>
                                        @endif

                                        @if($r['url_scan_final'])
                                            <a href="{{ $r['url_scan_final'] }}" target="_blank"
                                               class="px-2.5 py-1 rounded-lg bg-sky-600 text-white text-[11px] font-bold hover:bg-sky-700">
                                                Lihat Scan
                                            </a>
                                        @endif

                                        <button type="button"
                                                @click="uploadModal = true; uploadAction = '{{ route('arsip-persuratan.upload-scan', ['modul' => $r['modul'], 'id' => $r['id']]) }}'; uploadTitle = '{{ addslashes($r['modul_label'] . ' - ' . $r['pegawai_nama']) }}'; uploadNomor = '{{ addslashes($r['nomor_surat']) }}';"
                                                class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[11px] font-bold hover:bg-slate-700">
                                            {{ $r['url_scan_final'] ? 'Ganti Scan' : 'Upload Scan' }}
                                        </button>

                                        <a href="{{ $r['url_detail'] }}"
                                           class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold hover:bg-slate-200">
                                            Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-slate-400">
                                    Belum ada data surat/arsip yang sesuai filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Upload Scan Manual Final --}}
        <div x-show="uploadModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="uploadModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl border border-slate-200 space-y-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Upload Scan Berkas Final (TTD & Paraf Manual)</h3>
                    <p class="text-xs text-slate-500 mt-1" x-text="uploadTitle"></p>
                    <p class="text-[11px] font-mono text-slate-600 mt-0.5" x-text="'Nomor: ' + uploadNomor"></p>
                </div>
                <form :action="uploadAction" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">File Scan Berkas Bertanda Tangan & Stempel (PDF / JPG / PNG, maks 10 MB)</label>
                        <input type="file" name="file_arsip_final" required accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full text-xs border border-slate-300 rounded-xl p-2 bg-slate-50">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="uploadModal = false" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">Simpan ke Arsip Terpadu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
