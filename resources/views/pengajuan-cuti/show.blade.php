<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
                    <span>🏖️</span> Detail Permohonan Cuti
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Informasi lengkap permohonan cuti dan riwayat persetujuan pimpinan
                </p>
            </div>
            <div class="flex items-center gap-2" x-data="{ openModalCetak: false, nomorInput: '{{ $cuti->nomor_surat ? explode('/UN19', $cuti->nomor_surat)[0] : '' }}', metodeCetak: '{{ $cuti->metode_ttd ?? 'elektronik' }}' }">
                <button type="button" @click="openModalCetak = true"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                    <span>📄</span> Cetak Formulir Cuti (PDF)
                </button>
                <a href="{{ route('pengajuan-cuti.index') }}"
                   class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 transition">
                    ← Kembali
                </a>

                {{-- MODAL CETAK FORMULIR CUTI DENGAN INPUT NOMOR SURAT MANUAL & METODE TTD --}}
                <div x-show="openModalCetak" x-cloak
                     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
                     @keydown.escape.window="openModalCetak = false">
                    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 text-left border border-slate-200"
                         @click.away="openModalCetak = false">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                            <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                                <span>📄</span> Cetak Formulir Permintaan & Pemberian Cuti
                            </h3>
                            <button type="button" @click="openModalCetak = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                        </div>
                        
                        <p class="text-xs text-slate-600 mb-4 leading-relaxed">
                            Pastikan nomor surat dinas dan metode pengesahan tanda tangan sesuai kebutuhan dokumen sebelum mencetak.
                        </p>

                        @php
                            $userIsAdmin = Auth::user()->isScreeningAdmin();
                            $tahunSurat = $cuti->created_at ? $cuti->created_at->format('Y') : date('Y');
                        @endphp
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                    Nomor Surat @if($userIsAdmin) (Diisi Manual oleh Admin) @else (Ditetapkan oleh Admin Kepegawaian) @endif
                                </label>
                                @if($userIsAdmin)
                                    <div class="flex items-center">
                                        <input type="text" x-model="nomorInput"
                                               placeholder="Isi nomor manual..."
                                               class="w-full rounded-l-lg border-slate-300 font-mono text-sm focus:ring-emerald-500 focus:border-emerald-500">
                                        <span class="inline-flex items-center px-3 py-2 rounded-r-lg border border-l-0 border-slate-300 bg-slate-100 text-slate-700 text-xs font-mono font-bold whitespace-nowrap">
                                            /UN19.5.1.1.10/KP/{{ $tahunSurat }}
                                        </span>
                                    </div>
                                    <span class="text-[10px] text-slate-500 mt-1 block">
                                        Format Surat: <span class="font-mono text-emerald-700 font-bold" x-text="(nomorInput ? nomorInput : '......') + '/UN19.5.1.1.10/KP/{{ $tahunSurat }}'"></span>
                                    </span>
                                @else
                                    <div class="flex items-center">
                                        <input type="text" :value="nomorInput ? nomorInput : '[Belum Diterbitkan Admin]'" disabled
                                               class="w-full rounded-l-lg border-slate-300 bg-slate-100 text-slate-500 font-mono text-sm cursor-not-allowed">
                                        <span class="inline-flex items-center px-3 py-2 rounded-r-lg border border-l-0 border-slate-300 bg-slate-100 text-slate-400 text-xs font-mono font-bold whitespace-nowrap">
                                            /UN19.5.1.1.10/KP/{{ $tahunSurat }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-amber-600 mt-1 block font-medium">
                                        ℹ️ Sesuai Tata Naskah Dinas, pengisian dan perubahan nomor surat dinas resmi hanya dilakukan oleh Admin Kepegawaian.
                                    </span>
                                @endif
                            </div>

                            {{-- Opsi Metode Tanda Tangan --}}
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">
                                    Metode Tanda Tangan Cetak
                                </label>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <label class="flex items-center p-2.5 rounded-lg border cursor-pointer transition"
                                           :class="metodeCetak === 'elektronik' ? 'border-emerald-500 bg-emerald-50/70 font-bold text-emerald-900' : 'border-slate-200 bg-white text-slate-700'">
                                        <input type="radio" value="elektronik" x-model="metodeCetak" class="text-emerald-600 focus:ring-emerald-500 mr-2">
                                        <span>Elektronik (QR Code)</span>
                                    </label>
                                    <label class="flex items-center p-2.5 rounded-lg border cursor-pointer transition"
                                           :class="metodeCetak === 'manual' ? 'border-amber-500 bg-amber-50/70 font-bold text-amber-900' : 'border-slate-200 bg-white text-slate-700'">
                                        <input type="radio" value="manual" x-model="metodeCetak" class="text-amber-600 focus:ring-amber-500 mr-2">
                                        <span>Manual (Basah/Kosong)</span>
                                    </label>
                                </div>
                                <span class="text-[10px] text-slate-500 mt-1 block" x-show="metodeCetak === 'manual'">
                                    ℹ️ Area tanda tangan &amp; paraf akan dikosongkan untuk tanda tangan basah dan cap basah.
                                </span>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                                <button type="button" @click="openModalCetak = false"
                                        class="px-3.5 py-2 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                    Batal
                                </button>
                                @if($userIsAdmin)
                                    <a :href="'{{ route('pengajuan-cuti.cetak-pdf', $cuti->id) }}' + '?metode_ttd=' + encodeURIComponent(metodeCetak) + (nomorInput ? '&nomor_surat_input=' + encodeURIComponent(nomorInput) : '')"
                                       target="_blank"
                                       @click="openModalCetak = false"
                                       class="px-4 py-2 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow transition flex items-center gap-1.5">
                                        <span>🖨️</span> Buka & Cetak PDF
                                    </a>
                                @else
                                    <a :href="'{{ route('pengajuan-cuti.cetak-pdf', $cuti->id) }}' + '?metode_ttd=' + encodeURIComponent(metodeCetak)"
                                       target="_blank"
                                       @click="openModalCetak = false"
                                       class="px-4 py-2 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow transition flex items-center gap-1.5">
                                        <span>🖨️</span> Buka & Cetak PDF
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- PANEL RINGKASAN SYARAT, KETENTUAN & PEMISAHAN HAK CUTI PNS vs PPPK --}}
            @include('pengajuan-cuti._ringkasan_regulasi_bkn', ['defaultOpen' => false])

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
                <div class="rounded-lg border border-rose-300 bg-rose-50 px-5 py-4 text-rose-700 flex items-center justify-between shadow-sm">
                    <span>{{ session('error') }}</span>
                    <button type="button" class="text-rose-700 font-bold hover:text-rose-900" onclick="this.parentElement.remove()">×</button>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-lg border border-rose-300 bg-rose-50 px-5 py-4 text-rose-700 shadow-sm text-sm">
                    <div class="font-bold mb-1">Terdapat kesalahan validasi:</div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- KARTU STATUS PERMOHONAN --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-b border-gray-100 pb-4">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Status Permohonan &amp; Dokumen Cuti</span>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-full text-sm font-bold border {{ $cuti->status_badge_class }}">
                                {{ $cuti->status_label ?? $cuti->status }}
                            </span>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $cuti->is_manual_metode ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                {{ $cuti->is_manual_metode ? '✍️ Jalur TTD Manual' : '⚡ Jalur TTE Elektronik' }}
                            </span>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $cuti->dokumen_status_info['class'] }}">
                                {{ $cuti->dokumen_status_info['label'] }}
                            </span>
                            @if($cuti->nomor_surat)
                                <span class="text-xs text-gray-600 font-mono bg-gray-100 px-2 py-1 rounded">
                                    No. Surat: {{ $cuti->nomor_surat }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Tombol Batal untuk Pegawai jika status masih Menunggu Persetujuan --}}
                    @if($cuti->status === 'Menunggu Persetujuan' && Auth::user()->pegawai_id === $cuti->pegawai_id)
                        <form action="{{ route('pengajuan-cuti.cancel', $cuti->id) }}" method="POST"
                              onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan cuti ini?');">
                            @csrf
                            <button type="submit"
                                    class="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition">
                                ❌ Batalkan Permohonan Cuti
                            </button>
                        </form>
                    @endif
                </div>

                {{-- STANDARISASI ALUR VERIFIKASI BERJENJANG (STEPPER PARAF DIGITAL & TRACKING TIMELINE) --}}
                <div class="mt-4">
                    <x-workflow-tracker :model="$cuti" type="cuti" />
                </div>

                @php
                    $isManualMode = ($cuti->metode_ttd ?? 'elektronik') === 'manual';
                    $labelPengesahan = $isManualMode ? 'Pengesahan Manual' : 'TTE';
                    $statusArsipShow = $cuti->status_arsip ?? 'belum_diarsipkan';
                    $canUploadScanShow = $canUploadScanManual ?? (Auth::user()->isScreeningAdmin() || Auth::user()->canAccessExecutiveKepegawaianMenus());
                @endphp

                {{-- PANEL PENGESAHAN & UPLOAD SCAN MANUAL (TTD & PARAF BASAH) --}}
                @if($isManualMode || !empty($cuti->file_arsip_final) || ($canUploadScanShow && $cuti->status === 'Disetujui'))
                    <div class="mt-4 p-4 rounded-xl border {{ $isManualMode ? 'border-amber-200 bg-amber-50/40' : 'border-sky-200 bg-sky-50/30' }} space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b {{ $isManualMode ? 'border-amber-200/70' : 'border-sky-200/70' }}">
                            <div class="flex items-center gap-2">
                                <span class="text-base">{{ $isManualMode ? '✍️' : '⚡' }}</span>
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                        Pengesahan &amp; Arsip Dokumen {{ $isManualMode ? '(TTD & Paraf Manual / Basah)' : '(TTE Elektronik / Upload Scan Manual)' }}
                                    </h4>
                                    <p class="text-[11px] text-slate-600">
                                        @if($isManualMode)
                                            Jalur pengesahan menggunakan formulir cetak bertanda tangan &amp; paraf basah. Setelah disetujui, unggah scan dokumen final agar terarsip terpadu.
                                        @else
                                            Dokumen menggunakan jalur TTE Elektronik (otomatis terarsip). Anda tetap dapat mengunggah scan basah jika diperlukan.
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $isManualMode ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-emerald-100 text-emerald-800 border-emerald-300' }}">
                                    {{ $isManualMode ? 'Metode: Manual (Basah)' : 'Metode: Elektronik (TTE)' }}
                                </span>
                                @if($statusArsipShow === 'terarsip')
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800 border border-sky-300">
                                        ✓ Terarsip {{ $cuti->file_arsip_final ? '(Scan Basah)' : '(TTE)' }}
                                    </span>
                                @elseif($statusArsipShow === 'menunggu_scan_manual')
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                        ⏳ Menunggu Scan Manual
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-300">
                                        Dalam Proses
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('pengajuan-cuti.cetak-pdf', ['id' => $cuti->id, 'metode_ttd' => 'manual']) }}"
                               target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition">
                                <span>🖨️</span> Cetak Draft Manual (PDF)
                            </a>

                            @if(!empty($cuti->file_arsip_final))
                                <a href="{{ route('pengajuan-cuti.arsip-final', $cuti->id) }}"
                                   target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-xs transition">
                                    <span>📄</span> Lihat / Unduh Scan Final (Basah)
                                </a>
                                @if($cuti->diarsipkan_at)
                                    <span class="text-[11px] text-slate-500">
                                        Diarsipkan: {{ $cuti->diarsipkan_at->translatedFormat('d M Y H:i') }}
                                    </span>
                                @endif
                            @endif
                        </div>

                        @if($canUploadScanShow)
                            @if($cuti->status === 'Disetujui')
                                <form action="{{ route('arsip-persuratan.upload-scan', ['modul' => 'cuti', 'id' => $cuti->id]) }}"
                                      method="POST" enctype="multipart/form-data"
                                      class="pt-2 border-t border-slate-200/70 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                    @csrf
                                    <div class="flex-1">
                                        <label for="file_arsip_final_show" class="sr-only">Upload Scan Berkas Final (TTD &amp; Paraf Manual)</label>
                                        <input type="file" name="file_arsip_final" id="file_arsip_final_show" required accept=".pdf,.jpg,.jpeg,.png"
                                               class="w-full text-xs border border-slate-300 rounded-lg p-1.5 bg-white">
                                        <p class="text-[10px] text-slate-500 mt-0.5">Unggah scan berkas yang telah ditandatangani &amp; diparaf basah (PDF / JPG / PNG, maks. 10 MB, disimpan di storage privat terproteksi RBAC).</p>
                                    </div>
                                    <button type="submit"
                                            class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-black text-white text-xs font-bold shadow-xs transition whitespace-nowrap self-start sm:self-center">
                                        📤 {{ $cuti->file_arsip_final ? 'Ganti Scan Final' : 'Upload Scan Final' }}
                                    </button>
                                </form>
                            @elseif($isManualMode && !in_array($cuti->status, ['Ditolak', 'Dibatalkan'], true))
                                <form action="{{ route('pengajuan-cuti.selesaikan-manual', $cuti->id) }}"
                                      method="POST" enctype="multipart/form-data"
                                      class="pt-3 border-t border-amber-300/70 space-y-3 bg-white/80 rounded-lg p-3.5 border border-amber-200">
                                    @csrf
                                    <div>
                                        <h5 class="text-xs font-bold text-amber-950 flex items-center gap-1.5">
                                            <span>✅</span> Selesaikan &amp; Arsipkan Pengajuan TTD Manual (Upload Scan TTD Basah)
                                        </h5>
                                        <p class="text-[11px] text-amber-800 mt-0.5 leading-relaxed">
                                            Jika permohonan cuti ini sudah ditandatangani &amp; diparaf secara <strong>basah di kertas</strong>, unggah hasil scannya di sini agar status otomatis berubah dari <strong>Menunggu Persetujuan</strong> menjadi <strong>Disetujui &amp; Terarsip</strong> tanpa macet di antrean.
                                        </p>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="nomor_surat_manual" class="block text-[11px] font-bold text-slate-700 mb-1">Nomor Surat Izin Cuti (Opsional)</label>
                                            <div class="flex rounded-lg">
                                                <input type="text" name="nomor_surat_input" id="nomor_surat_manual"
                                                       value="{{ old('nomor_surat_input', $cuti->nomor_surat ? explode('/UN19', $cuti->nomor_surat)[0] : '') }}"
                                                       placeholder="Misal: 123"
                                                       class="flex-1 min-w-0 px-2.5 py-1.5 rounded-l-lg border border-slate-300 text-xs font-mono">
                                                <span class="inline-flex items-center px-2 rounded-r-lg border border-l-0 border-slate-300 bg-slate-100 text-[10px] font-mono text-slate-600">
                                                    /UN19.5.1.1.10/KP/{{ $cuti->created_at ? $cuti->created_at->format('Y') : date('Y') }}
                                                </span>
                                            </div>
                                        </div>
                                        <div>
                                            <label for="file_arsip_manual_finalize" class="block text-[11px] font-bold text-slate-700 mb-1">Scan Dokumen TTD Basah <span class="text-rose-600">*</span></label>
                                            <input type="file" name="file_arsip_final" id="file_arsip_manual_finalize" required accept=".pdf,.jpg,.jpeg,.png"
                                                   class="w-full text-xs border border-amber-300 rounded-lg p-1 bg-white">
                                        </div>
                                    </div>
                                    <div>
                                        <label for="catatan_manual" class="block text-[11px] font-bold text-slate-700 mb-1">Catatan Pengesahan Manual (Opsional)</label>
                                        <input type="text" name="catatan_manual" id="catatan_manual" value="{{ old('catatan_manual') }}"
                                               placeholder="Misal: Ditandatangani basah oleh Wadek II pada 20 Des 2026"
                                               class="w-full rounded-lg border-slate-300 text-xs py-1.5 px-2.5">
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                        <span class="text-[10px] text-slate-500">PDF/JPG/PNG, maks. 10 MB • Tersimpan di storage privat &amp; tercatat di Pusat Arsip + activity log.</span>
                                        <button type="submit"
                                                class="px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs transition whitespace-nowrap">
                                            ✓ Sahkan Disetujui &amp; Arsipkan Scan
                                        </button>
                                    </div>
                                </form>
                            @else
                                <p class="text-[11px] text-amber-800 bg-amber-100/60 border border-amber-200 rounded-lg px-3 py-2">
                                    ℹ️ Unggah scan arsip final (TTD &amp; Paraf Manual) akan otomatis terbuka setelah permohonan cuti berstatus <strong>Disetujui</strong> oleh PYBMC.
                                </p>
                            @endif
                        @endif
                    </div>
                @endif

                {{-- Pintasan Switch ke Jalur Manual bila pengajuan masih pending di jalur TTE namun ternyata diproses basah --}}
                @if($canUploadScanShow && !$isManualMode && !in_array($cuti->status, ['Disetujui', 'Selesai', 'Ditolak', 'Dibatalkan'], true))
                    <div class="mt-4 p-3.5 rounded-xl border border-amber-200 bg-amber-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-amber-950 leading-relaxed">
                            <strong>Diproses secara TTD Manual (Basah) di kertas?</strong>
                            Alihkan pengajuan ini ke <strong>Jalur TTD Manual</strong> agar Anda dapat langsung mengunggah scan bertanda tangan basah dan menandainya <strong>Disetujui &amp; Terarsip</strong> (tidak tertahan di status Menunggu Persetujuan).
                        </div>
                        <form action="{{ route('arsip-persuratan.update-metode', ['modul' => 'cuti', 'id' => $cuti->id]) }}" method="POST" class="shrink-0">
                            @csrf
                            <input type="hidden" name="metode_ttd" value="manual">
                            <button type="submit"
                                    class="px-3.5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition whitespace-nowrap">
                                ✍️ Alihkan ke Jalur Manual
                            </button>
                        </form>
                    </div>
                @endif

                @if(Auth::user()->isScreeningAdmin() && (!empty($cuti->verifikasi_admin_at) || in_array($cuti->status, ['Disetujui', 'Ditolak', 'Dibatalkan'])))
                    {{-- PANEL KHUSUS ADMIN: REVISI / UPDATE NOMOR SURAT RESMI INSTANSI (Tampil setelah Screening Admin selesai agar tidak duplikat dengan Tahap 1) --}}
                    <div class="mt-4 p-4 rounded-xl border border-emerald-200 bg-emerald-50/40">
                        <div class="flex items-center justify-between pb-2 border-b border-emerald-200/60 mb-2.5">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-950 flex items-center gap-1.5">
                                <span>🏛️</span> Penomoran Surat Izin Cuti (Khusus Admin Kepegawaian)
                            </h4>
                            @if($cuti->nomor_surat)
                                <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    {{ $cuti->nomor_surat }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                    Belum Bernomor Resmi
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-emerald-900/80 mb-3 leading-relaxed">
                            Berdasarkan SOP Tata Naskah Dinas, penetapan dan pencatatan nomor agenda surat izin cuti dilakukan oleh Admin Kepegawaian.
                        </p>
                        <form action="{{ route('pengajuan-cuti.update-nomor', $cuti->id) }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            @csrf
                            <div class="flex flex-1 rounded-lg shadow-xs">
                                <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-emerald-300 bg-emerald-100/70 text-emerald-800 font-mono text-xs font-semibold">
                                    Nomor:
                                </span>
                                <input type="text" name="nomor_surat_input" 
                                       value="{{ $cuti->nomor_surat ? explode('/UN19', $cuti->nomor_surat)[0] : '' }}"
                                       placeholder="Ketik nomor urut (contoh: 045)..."
                                       class="flex-1 min-w-0 block w-full px-3 py-1.5 border border-emerald-300 text-sm font-mono font-bold text-gray-900 focus:ring-emerald-500 focus:border-emerald-500 bg-white">
                                <span class="inline-flex items-center px-3 rounded-r-lg border border-l-0 border-emerald-300 bg-emerald-100/70 text-emerald-800 font-mono text-xs font-semibold">
                                    /UN19.5.1.1.10/KP/{{ $cuti->created_at ? $cuti->created_at->format('Y') : date('Y') }}
                                </span>
                            </div>
                            <button type="submit" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-lg shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                                <span>💾</span> Simpan Nomor Surat
                            </button>
                        </form>
                    </div>
                @elseif($cuti->nomor_surat)
                    <div class="mt-4 p-3 rounded-xl border border-emerald-200 bg-emerald-50/30 flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-900 flex items-center gap-1.5">
                            <span>🏛️</span> Nomor Surat Izin Cuti Resmi:
                        </span>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            {{ $cuti->nomor_surat }}
                        </span>
                    </div>
                @endif

                {{-- RINCIAN DATA PERMOHONAN --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-5 text-sm">
                    <div class="space-y-4">
                        <div>
                            <div class="text-xs text-gray-500 font-semibold uppercase">Nama Pegawai / Pemohon</div>
                            <div class="flex flex-wrap items-center gap-2 font-bold text-gray-900 text-base mt-0.5">
                                <a href="{{ $cuti->pegawai_id ? route('pegawai.show', $cuti->pegawai_id) : '#' }}" class="hover:text-emerald-600">
                                    {{ $cuti->pegawai?->nama_lengkap ?? $cuti->pegawai?->nama ?? '-' }}
                                </a>
                                @if($cuti->pegawai)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase {{ $cuti->pegawai->isPppk() ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                        {{ $cuti->pegawai->status_asn_cuti }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs text-gray-500 font-mono">NIP. {{ $cuti->pegawai?->nip ?? '-' }}</div>
                            <div class="text-xs text-gray-600 mt-0.5">
                                {{ $cuti->pegawai?->jabatan_tampil ?? '-' }} — {{ $cuti->pegawai?->unit_kerja_tampil ?? '-' }}
                            </div>
                        </div>

                        <div>
                            <div class="text-xs text-gray-500 font-semibold uppercase">Jenis Cuti yang Diajukan</div>
                            <div class="font-bold text-gray-900 mt-0.5">{{ $cuti->jenis_cuti }}</div>
                        </div>

                        <div>
                            <div class="text-xs text-gray-500 font-semibold uppercase">Tanggal Pengajuan &amp; Pelaksanaan</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-1.5">
                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                                    <div class="text-[10px] font-bold uppercase text-slate-500">Tgl Pengajuan</div>
                                    <div class="text-xs font-bold text-slate-900 mt-0.5">
                                        {{ $cuti->created_at ? $cuti->created_at->translatedFormat('d F Y') : '-' }}
                                    </div>
                                    @if($cuti->created_at)
                                        <div class="text-[10px] text-slate-500 font-mono">Pukul {{ $cuti->created_at->format('H:i') }} WIB</div>
                                    @endif
                                </div>
                                <div class="p-2.5 rounded-lg bg-emerald-50/70 border border-emerald-200">
                                    <div class="text-[10px] font-bold uppercase text-emerald-700">Tanggal Pelaksanaan</div>
                                    <div class="text-xs font-bold text-emerald-950 mt-0.5">
                                        {{ $cuti->tanggal_mulai ? $cuti->tanggal_mulai->translatedFormat('d M Y') : '-' }} s.d.
                                        {{ $cuti->tanggal_selesai ? $cuti->tanggal_selesai->translatedFormat('d M Y') : '-' }}
                                    </div>
                                    <div class="text-[10px] font-bold text-emerald-800">{{ $cuti->jumlah_hari }} Hari Kerja</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <div class="text-xs text-gray-500 font-semibold uppercase">Alasan Permohonan Cuti</div>
                            <div class="text-gray-800 bg-gray-50 p-3 rounded-lg border border-gray-200 mt-0.5 whitespace-pre-line">
                                {{ $cuti->alasan }}
                            </div>
                        </div>

                        <div>
                            <div class="text-xs text-gray-500 font-semibold uppercase">Alamat Selama Cuti & Kontak</div>
                            <div class="text-gray-800 mt-0.5">{{ $cuti->alamat_selama_cuti ?: '-' }}</div>
                            <div class="text-xs text-gray-600 font-mono mt-0.5">Telp/WA: {{ $cuti->nomor_telepon ?: '-' }}</div>
                        </div>

                        <div>
                            <div class="text-xs text-gray-500 font-semibold uppercase">Berkas Lampiran Pendukung</div>
                            @if($cuti->file_lampiran_url)
                                <a href="{{ $cuti->file_lampiran_url }}" target="_blank"
                                   class="inline-flex items-center text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 font-semibold px-3 py-1.5 rounded-lg mt-1 gap-1.5 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    Buka Berkas Lampiran
                                </a>
                            @else
                                <span class="text-xs text-gray-400 italic">Tidak ada lampiran.</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- V. CATATAN CUTI TAHUNAN (N, N-1, N-2 sesuai Peraturan BKN Nomor 7 Tahun 2022) --}}
                @php
                    $tahunCutiShow = $cuti->tanggal_mulai ? (int) $cuti->tanggal_mulai->format('Y') : ($cuti->created_at ? (int) $cuti->created_at->format('Y') : (int) now()->year);
                    $catatanCutiShow = $cuti->pegawai
                        ? $cuti->pegawai->getCatatanCutiTahunan($tahunCutiShow)
                        : [
                            'N'   => ['kode' => 'N',   'tahun' => $tahunCutiShow,     'label_tahun' => "{$tahunCutiShow} (N)",         'sisa' => 12,   'sisa_formatted' => '12 Hari', 'keterangan' => 'Hak Cuti Tahun Berjalan (N)'],
                            'N-1' => ['kode' => 'N-1', 'tahun' => $tahunCutiShow - 1, 'label_tahun' => ($tahunCutiShow - 1) . ' (N-1)', 'sisa' => null, 'sisa_formatted' => '-',       'keterangan' => 'Sisa Cuti 1 Tahun Sebelumnya (N-1)'],
                            'N-2' => ['kode' => 'N-2', 'tahun' => $tahunCutiShow - 2, 'label_tahun' => ($tahunCutiShow - 2) . ' (N-2)', 'sisa' => null, 'sisa_formatted' => '-',       'keterangan' => 'Sisa Cuti 2 Tahun Lalu (N-2)'],
                        ];
                @endphp
                <div class="mt-5 pt-4 border-t border-gray-100">
                    <div class="rounded-lg border border-gray-200 overflow-hidden bg-white">
                        <div class="bg-gray-50 px-4 py-2 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-700">
                                V. Catatan Cuti Tahunan (Peraturan BKN Nomor 7 Tahun 2022)
                            </span>
                            <span class="text-[11px] text-gray-500">N = Tahun Berjalan | N-1 = 1 Tahun Sebelumnya | N-2 = 2 Tahun Lalu</span>
                        </div>
                        <table class="w-full text-xs text-left text-gray-700">
                            <thead class="bg-gray-50/60 text-gray-600 uppercase border-b border-gray-200">
                                <tr>
                                    <th class="py-2 px-4 text-center w-28">Tahun</th>
                                    <th class="py-2 px-4 text-center w-32">Sisa Kuota</th>
                                    <th class="py-2 px-4">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr>
                                    <td class="py-2 px-4 text-center font-semibold">{{ $catatanCutiShow['N']['label_tahun'] }}</td>
                                    <td class="py-2 px-4 text-center font-bold text-emerald-700">{{ $catatanCutiShow['N']['sisa_formatted'] }}</td>
                                    <td class="py-2 px-4">{{ $catatanCutiShow['N']['keterangan'] }}</td>
                                </tr>
                                <tr>
                                    <td class="py-2 px-4 text-center font-medium text-gray-600">{{ $catatanCutiShow['N-1']['label_tahun'] }}</td>
                                    <td class="py-2 px-4 text-center font-semibold text-gray-600">{{ $catatanCutiShow['N-1']['sisa_formatted'] }}</td>
                                    <td class="py-2 px-4 text-gray-600">{{ $catatanCutiShow['N-1']['keterangan'] }}</td>
                                </tr>
                                <tr>
                                    <td class="py-2 px-4 text-center font-medium text-gray-600">{{ $catatanCutiShow['N-2']['label_tahun'] }}</td>
                                    <td class="py-2 px-4 text-center font-semibold text-gray-600">{{ $catatanCutiShow['N-2']['sisa_formatted'] }}</td>
                                    <td class="py-2 px-4 text-gray-600">{{ $catatanCutiShow['N-2']['keterangan'] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ===== ALUR PERSETUJUAN 2-TAHAP (PerBKN No. 7 Tahun 2022) ===== --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wider mb-1 flex items-center gap-2">
                    <span>📋</span> Alur Persetujuan 2 Tahap (PerBKN No. 7/2022)
                </h3>

                {{-- Kategori Pegawai Badge --}}
                @if(isset($pejabatInfo))
                    @php
                        $kategori = $pejabatInfo['kategori'] ?? ($pejabatInfo['is_dosen'] ? 'dosen' : 'tendik');
                        $kategoriBadge = match($kategori) {
                            'dosen'               => ['icon' => '👨‍🏫', 'label' => 'Kategori Dosen', 'color' => 'bg-blue-100 text-blue-700 border-blue-200'],
                            'tendik'              => ['icon' => '🏢', 'label' => 'Kategori Tendik / Staff / Laboran', 'color' => 'bg-purple-100 text-purple-700 border-purple-200'],
                            'pimpinan_struktural' => ['icon' => '🏛️', 'label' => 'Pimpinan Struktural (Wadek / Kajur / Kabag)', 'color' => 'bg-orange-100 text-orange-700 border-orange-200'],
                            'wadek2'              => ['icon' => '⚖️', 'label' => 'Wakil Dekan II', 'color' => 'bg-teal-100 text-teal-700 border-teal-200'],
                            'dekan'               => ['icon' => '🎓', 'label' => 'Dekan (via Rektor)', 'color' => 'bg-rose-100 text-rose-700 border-rose-200'],
                            default               => ['icon' => '👤', 'label' => 'Pegawai', 'color' => 'bg-gray-100 text-gray-700 border-gray-200'],
                        };
                    @endphp
                    <div class="mb-4 flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $kategoriBadge['color'] }}">
                            {{ $kategoriBadge['icon'] }} {{ $kategoriBadge['label'] }}
                        </span>
                        <span class="text-xs text-gray-400">Pejabat penandatangan disesuaikan dengan kategori pegawai.</span>
                    </div>
                @endif

                <div class="flex flex-col md:flex-row gap-4">
                    {{-- TAHAP 1: VI. Pertimbangan Atasan Langsung --}}
                    @php
                        $tahap1Color = $cuti->pertimbangan_atasan === 'Disetujui'
                            ? 'border-emerald-300 bg-emerald-50'
                            : ($cuti->pertimbangan_atasan === 'Ditolak' ? 'border-rose-300 bg-rose-50' : 'border-amber-200 bg-amber-50');
                        $tahap1Badge = $cuti->pertimbangan_atasan === 'Disetujui'
                            ? 'bg-emerald-600 text-white'
                            : ($cuti->pertimbangan_atasan === 'Ditolak' ? 'bg-rose-600 text-white' : 'bg-amber-400 text-white');
                    @endphp
                    <div class="flex-1 rounded-lg border {{ $tahap1Color }} p-4">
                        <div class="flex items-center gap-2 mb-3">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-sm font-bold {{ $tahap1Badge }}">1</div>
                            <span class="text-xs font-bold uppercase tracking-wide text-gray-600">VI. Pertimbangan Atasan Langsung</span>
                        </div>
                        <div class="text-sm">
                            {{-- Jabatan yang seharusnya (dari hierarchy service) --}}
                            @if(isset($pejabatInfo))
                                <div class="font-bold text-gray-900">{{ $pejabatInfo['atasan_jabatan'] }}</div>
                                @if($pejabatInfo['atasan_nama'])
                                    <div class="font-semibold text-gray-700 mt-0.5">{{ $pejabatInfo['atasan_nama'] }}</div>
                                @endif
                                @if($pejabatInfo['atasan_nip'])
                                    <div class="text-xs text-gray-400 font-mono">NIP. {{ $pejabatInfo['atasan_nip'] }}</div>
                                @endif
                            @elseif($cuti->atasanLangsung)
                                <div class="font-semibold text-gray-800">{{ $cuti->atasanLangsung->name ?? '-' }}</div>
                            @else
                                <div class="text-gray-400 italic text-xs">Atasan belum terdeteksi di sistem</div>
                            @endif

                            @if($cuti->pertimbangan_atasan)
                                <div class="mt-2 pt-2 border-t border-gray-200">
                                    <span class="px-2 py-0.5 rounded text-xs font-bold {{ $cuti->pertimbangan_atasan === 'Disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $cuti->pertimbangan_atasan }}
                                    </span>
                                    @if($cuti->pertimbangan_atasan_at)
                                        <div class="text-xs text-gray-500 mt-1">{{ $cuti->pertimbangan_atasan_at->translatedFormat('d F Y H:i') }}</div>
                                    @endif
                                    @if($cuti->catatan_atasan_langsung)
                                        <div class="text-xs text-gray-700 mt-1 italic">"{{ $cuti->catatan_atasan_langsung }}"</div>
                                    @endif
                                </div>
                            @else
                                <div class="mt-2 pt-2 border-t border-amber-200 text-xs text-amber-700 font-semibold">⏳ Menunggu Pertimbangan</div>
                            @endif
                        </div>
                    </div>

                    {{-- Panah --}}
                    <div class="hidden md:flex items-center text-gray-400 text-2xl self-center">→</div>

                    {{-- TAHAP 2: VII. Keputusan Pejabat Yang Berwenang (PYBMC) --}}
                    @php
                        $tahap2Color = $cuti->status === 'Disetujui'
                            ? 'border-emerald-300 bg-emerald-50'
                            : ($cuti->status === 'Ditolak' ? 'border-rose-300 bg-rose-50' : 'border-blue-200 bg-blue-50');
                        $tahap2Badge = $cuti->status === 'Disetujui'
                            ? 'bg-emerald-600 text-white'
                            : ($cuti->status === 'Ditolak' ? 'bg-rose-600 text-white' : 'bg-blue-500 text-white');
                    @endphp
                    <div class="flex-1 rounded-lg border {{ $tahap2Color }} p-4">
                        <div class="flex items-center gap-2 mb-3">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-sm font-bold {{ $tahap2Badge }}">2</div>
                            <span class="text-xs font-bold uppercase tracking-wide text-gray-600">VII. Keputusan Pejabat Yang Berwenang</span>
                        </div>
                        <div class="text-sm">
                            {{-- PYBMC selalu Wadek II (Bid. Keuangan dan Umum) --}}
                            @if(isset($pejabatInfo))
                                <div class="font-bold text-gray-900">{{ $pejabatInfo['pybmc_jabatan'] }}</div>
                                @if($pejabatInfo['pybmc_nama'])
                                    <div class="font-semibold text-gray-700 mt-0.5">{{ $pejabatInfo['pybmc_nama'] }}</div>
                                @endif
                                @if($pejabatInfo['pybmc_nip'])
                                    <div class="text-xs text-gray-400 font-mono">NIP. {{ $pejabatInfo['pybmc_nip'] }}</div>
                                @endif
                            @elseif($cuti->pybmc)
                                <div class="font-semibold text-gray-800">{{ $cuti->pybmc->name ?? '-' }}</div>
                                <div class="text-xs text-gray-500">Pejabat Berwenang Memberikan Cuti</div>
                            @else
                                <div class="text-gray-400 italic text-xs">Pejabat berwenang belum terdeteksi</div>
                            @endif

                            @if($cuti->approved_by && in_array($cuti->status, ['Disetujui', 'Ditolak']))
                                <div class="mt-2 pt-2 border-t border-gray-200">
                                    <span class="px-2 py-0.5 rounded text-xs font-bold {{ $cuti->status === 'Disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $cuti->status }}
                                    </span>
                                    @if($cuti->approved_at)
                                        <div class="text-xs text-gray-500 mt-1">{{ $cuti->approved_at->translatedFormat('d F Y H:i') }}</div>
                                    @endif
                                    @if($cuti->catatan_pimpinan)
                                        <div class="text-xs text-gray-700 mt-1 italic">"{{ $cuti->catatan_pimpinan }}"</div>
                                    @endif
                                </div>
                            @else
                                <div class="mt-2 pt-2 border-t border-blue-200 text-xs text-blue-700 font-semibold">⏳ Menunggu Keputusan Pejabat Berwenang</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===== FORM PERSETUJUAN (ADMIN/PIMPINAN/ATASAN) ===== --}}
            @php
                $authUser         = Auth::user();
                $isKaPokja        = $authUser->isKaPokjaKepeg();
                $isKabag          = $authUser->isKabagUmum();
                $isWd2            = $authUser->isWadek2();
                $isDekan          = $authUser->isDekan();
                $isAdmin          = $authUser->isScreeningAdmin();
                $hierarchyService = app(\App\Services\ApprovalHierarchyService::class);

                // Cek Atasan Langsung yang sah (Pejabat struktural/atasan riil pemohon, BUKAN Admin dan BUKAN Ka Pokja):
                $isAtasanLgs = !$isAdmin && !$isKaPokja && ((
                    $authUser->pegawai && $cuti->pegawai &&
                    $hierarchyService->isAtasanLangsungCuti($authUser->pegawai, $cuti->pegawai)
                ) || (
                    $cuti->atasan_langsung_id && (int)$cuti->atasan_langsung_id === (int)$authUser->id && !$isKaPokja
                ));

                // Cek PYBMC yang sah (Wadek II / Dekan sesuai hierarki cuti, BUKAN Admin, BUKAN Ka Pokja, dan BUKAN Kabag):
                $isPybmc = !$isAdmin && !$isKaPokja && !$isKabag && ((
                    $authUser->pegawai && $cuti->pegawai &&
                    $hierarchyService->isPybmcCuti($authUser->pegawai, $cuti->pegawai)
                ) || ($cuti->pybmc_id && (int)$cuti->pybmc_id === (int)$authUser->id)
                  || ($isWd2 && ($pejabatInfo['kategori'] ?? '') !== 'wadek2' && ($pejabatInfo['kategori'] ?? '') !== 'dekan')
                  || ($isDekan && in_array(($pejabatInfo['kategori'] ?? ''), ['wadek2', 'pimpinan_struktural'])));

                $sudahScreeningAdmin  = !empty($cuti->verifikasi_admin_at);
                $sudahParafPokja      = !empty($cuti->paraf_kapokja_at);
                $pertimbanganSudahAda = !empty($cuti->pertimbangan_atasan) && $cuti->pertimbangan_atasan !== 'Menunggu Persetujuan';
                $isFinalStatus        = in_array($cuti->status, ['Disetujui', 'Ditolak', 'Dibatalkan']);

                // TAHAP 1: Admin Screening (Hanya aktif bagi Admin Kepegawaian saat belum diverifikasi)
                $canDoAdminScreening = !$isFinalStatus && !$sudahScreeningAdmin && $isAdmin;

                // TAHAP 2: Paraf Ka Pokja Keu-Kepeg (Hanya aktif bagi Ka Pokja setelah Admin Screening selesai)
                $canDoParafPokja = !$isFinalStatus && $sudahScreeningAdmin && !$sudahParafPokja && $isKaPokja;

                // TAHAP 3: Atasan Langsung memberikan Pertimbangan & TTE (Hanya aktif bagi Atasan Langsung setelah Paraf Ka Pokja selesai)
                $canGivePertimbangan = !$isFinalStatus
                    && $sudahParafPokja
                    && !$pertimbanganSudahAda
                    && $isAtasanLgs;

                // Kondisi di mana Atasan Langsung membuka cuti yang masih menunggu Screening Admin / Paraf Ka Pokja
                $isAtasanWaitingScreeningOrPokja = !$isFinalStatus
                    && !$sudahParafPokja
                    && $isAtasanLgs;

                // TAHAP 4: PYBMC memberikan Keputusan Final & TTE (Hanya aktif bagi PYBMC setelah Pertimbangan Atasan selesai)
                $canGiveKeputusan = !$isFinalStatus
                    && $isPybmc
                    && $pertimbanganSudahAda;

                // Kondisi di mana PYBMC membuka cuti yang masih menunggu tahapan sebelumnya
                $isPybmcWaitingAtasan = !$isFinalStatus
                    && $isPybmc
                    && !$pertimbanganSudahAda;
            @endphp

            {{-- PANEL STANDARISASI: VERIFIKASI BERJENJANG 4 TAHAP SESUAI WEWENANG MASING-MASING --}}
            @if($isAdmin || $isKaPokja || $isKabag || $isAtasanLgs || $isPybmc || $isWd2 || $isDekan)
                <div x-data="{ showFormPybmc: {{ (isset($errors) && $errors->any()) ? 'true' : 'false' }}, showFormAtasan: {{ (isset($errors) && $errors->any()) ? 'true' : 'false' }} }" class="space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-3 border-b border-slate-100 gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                                <span>🛡️</span> Tindakan Verifikasi &amp; Paraf Koordinasi Tata Naskah Berjenjang
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Setiap pejabat hanya dapat mengeksekusi tahapan yang menjadi wewenangnya secara berurutan (1. Admin Screening &rarr; 2. Paraf Ka Pokja &rarr; 3. TTE Pertimbangan Atasan &rarr; 4. TTE Keputusan PYBMC).
                            </p>
                        </div>
                    </div>

                    @if(!$isFinalStatus)
                        <form action="{{ route('pengajuan-cuti.verifikasi', $cuti->id) }}" method="POST">
                            @csrf
                            <div class="space-y-3">
                                @if($canDoAdminScreening)
                                    <div>
                                        <label for="nomor_surat_input" class="block text-xs font-bold text-slate-700 mb-1">
                                            Nomor Surat Izin Cuti (Ditetapkan saat Admin Screening Berkas):
                                        </label>
                                        @php
                                            $curNo = old('nomor_surat_input', $cuti->nomor_surat ?? '');
                                            $prefixVal = $curNo;
                                            if (str_contains($curNo, '/UN19')) {
                                                $prefixVal = explode('/UN19', $curNo)[0];
                                            }
                                            $tahunSurat = $cuti->created_at ? $cuti->created_at->format('Y') : date('Y');
                                        @endphp
                                        <div class="flex rounded-lg shadow-xs max-w-md">
                                            <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-slate-300 bg-slate-50 text-slate-500 font-mono text-xs">
                                                Nomor:
                                            </span>
                                            <input type="text" name="nomor_surat_input" id="nomor_surat_input"
                                                   value="{{ $prefixVal }}"
                                                   placeholder="Contoh: 123"
                                                   class="flex-1 min-w-0 block w-full px-3 py-1.5 border border-slate-300 text-xs font-mono font-bold text-slate-900 focus:ring-amber-500 focus:border-amber-500">
                                            <span class="inline-flex items-center px-3 rounded-r-lg border border-l-0 border-slate-300 bg-slate-100 text-slate-700 font-mono text-xs font-semibold">
                                                /UN19.5.1.1.10/KP/{{ $tahunSurat }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-1">Nomor urut surat izin cuti resmi Fakultas Keperawatan.</p>
                                    </div>
                                    <div>
                                        <label for="metode_ttd_admin" class="block text-xs font-bold text-slate-700 mb-1">
                                            Metode Tanda Tangan &amp; Paraf Pengesahan:
                                        </label>
                                        <select name="metode_ttd" id="metode_ttd_admin"
                                                class="w-full max-w-md rounded-lg border-slate-300 text-xs font-semibold text-slate-800 focus:ring-amber-500 focus:border-amber-500">
                                            <option value="elektronik" @selected(old('metode_ttd', $cuti->metode_ttd ?? 'elektronik') === 'elektronik')>⚡ Elektronik (TTE QR Code &amp; Paraf Digital)</option>
                                            <option value="manual" @selected(old('metode_ttd', $cuti->metode_ttd ?? 'elektronik') === 'manual')>✍️ Manual (Paraf &amp; Tanda Tangan Basah + Stempel)</option>
                                        </select>
                                        <p class="text-[11px] text-slate-500 mt-1">Dapat ditetapkan sejak awal screening dan tetap dapat disesuaikan pada tahap pengesahan akhir.</p>
                                    </div>
                                @endif

                                @if($canDoAdminScreening || $canDoParafPokja)
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">
                                            Catatan / Lembar Telaah Verifikator (Wajib jika menolak):
                                        </label>
                                        <textarea name="catatan" rows="2" placeholder="Tuliskan catatan kelayakan berkas, kepatuhan kuota cuti, atau catatan revisi penolakan..."
                                                  class="w-full text-xs rounded-lg border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">{{ old('catatan', $cuti->catatan_verifikator) }}</textarea>
                                    </div>
                                @endif

                                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                    {{-- 1. Tahap 1: Admin Screening Berkas (Khusus Admin Kepegawaian) --}}
                                    @if($sudahScreeningAdmin)
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1.5" title="Selesai pada {{ $cuti->verifikasi_admin_at->format('d/m/Y H:i') }}">
                                            ✓ 1. Admin Screening: Selesai
                                        </span>
                                    @elseif($canDoAdminScreening)
                                        <button type="submit" name="tahap" value="verifikasi_admin" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white shadow-xs transition flex items-center gap-1.5">
                                            ✓ 1. Admin Screening Berkas
                                        </button>
                                    @else
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-100 text-slate-400 border border-slate-200 select-none">
                                            ⏳ 1. Menunggu Admin Screening Berkas
                                        </span>
                                    @endif

                                    {{-- 2. Tahap 2: Paraf Ka Pokja Keu-Kepeg (Khusus Ka Pokja Keu-Kepeg) --}}
                                    @if($sudahParafPokja)
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1.5" title="Selesai pada {{ $cuti->paraf_kapokja_at->format('d/m/Y H:i') }}">
                                            ✓ 2. Paraf Ka Pokja Keu-Kepeg: Selesai
                                        </span>
                                    @elseif(!$sudahScreeningAdmin)
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-100 text-slate-400 border border-dashed border-slate-300 select-none opacity-60" title="🔒 Terkunci: Menunggu Admin Screening Berkas">
                                            🔒 2. Paraf Ka Pokja Keu-Kepeg (Terkunci)
                                        </span>
                                    @elseif($canDoParafPokja)
                                        <button type="submit" name="tahap" value="paraf_kapokja" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-teal-600 hover:bg-teal-700 text-white shadow-xs transition flex items-center gap-1.5">
                                            ✒ 2. Periksa &amp; Paraf Ka Pokja Keu-Kepeg
                                        </button>
                                    @else
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-100 text-slate-500 border border-slate-200 select-none">
                                            ⏳ 2. Menunggu Paraf Ka Pokja Keu-Kepeg
                                        </span>
                                    @endif

                                    {{-- 3. Tahap 3: VI. Pertimbangan Atasan Langsung --}}
                                    @if($pertimbanganSudahAda)
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1.5">
                                            ✓ 3. {{ $labelPengesahan }} Pertimbangan: {{ $pejabatInfo['atasan_jabatan'] ?? 'Kepala Bagian Umum' }} — Selesai
                                        </span>
                                    @elseif(!$sudahParafPokja)
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-100 text-slate-400 border border-dashed border-slate-300 select-none opacity-60" title="🔒 Terkunci: Menunggu Paraf Ka Pokja Keu-Kepeg">
                                            🔒 3. {{ $labelPengesahan }} Pertimbangan: {{ $pejabatInfo['atasan_jabatan'] ?? 'Kabag Umum' }} (Terkunci)
                                        </span>
                                    @elseif($canGivePertimbangan)
                                        <button type="button"
                                                @click="showFormAtasan = !showFormAtasan; $nextTick(() => { if(showFormAtasan) document.getElementById('form-pertimbangan-atasan')?.scrollIntoView({behavior: 'smooth'}) })"
                                                class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-xs cursor-pointer"
                                                :class="showFormAtasan ? 'bg-indigo-800 text-white ring-2 ring-indigo-300' : 'bg-indigo-600 hover:bg-indigo-700 text-white'">
                                            <span>✍️</span>
                                            <span>3. Isi Pertimbangan &amp; {{ $labelPengesahan }}: {{ $pejabatInfo['atasan_jabatan'] ?? 'Kepala Bagian Umum' }}</span>
                                            <span class="text-[10px] ml-1 font-normal opacity-90" x-text="showFormAtasan ? '▲ (Tutup Form)' : '▼ (Buka Form)'">▼ (Buka Form)</span>
                                        </button>
                                    @else
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-100 text-slate-500 border border-slate-200 select-none">
                                            ⏳ 3. Menunggu {{ $labelPengesahan }} Pertimbangan: {{ $pejabatInfo['atasan_jabatan'] ?? 'Kabag Umum' }}
                                        </span>
                                    @endif

                                    {{-- 4. Tahap 4: VII. Keputusan Pejabat Berwenang / PYBMC --}}
                                    @if(!$pertimbanganSudahAda)
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-100 text-slate-400 border border-dashed border-slate-300 select-none opacity-60" title="🔒 Terkunci: Menunggu Pertimbangan Atasan Langsung">
                                            🔒 4. {{ $labelPengesahan }} Keputusan: {{ $pejabatInfo['pybmc_jabatan'] ?? 'Wakil Dekan II' }} (Terkunci)
                                        </span>
                                    @elseif($canGiveKeputusan)
                                        <button type="button"
                                                @click="showFormPybmc = !showFormPybmc; $nextTick(() => { if(showFormPybmc) { document.getElementById('form-keputusan-pybmc')?.scrollIntoView({behavior: 'smooth'}); document.getElementById('status')?.focus(); } })"
                                                class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-xs cursor-pointer"
                                                :class="showFormPybmc ? 'bg-emerald-800 text-white ring-2 ring-emerald-300' : 'bg-emerald-600 hover:bg-emerald-700 text-white'">
                                            <span>🏛️</span>
                                            <span>4. Isi Keputusan &amp; {{ $labelPengesahan }}: {{ $pejabatInfo['pybmc_jabatan'] ?? 'Wakil Dekan II' }}</span>
                                            <span class="text-[10px] ml-1 font-normal opacity-90" x-text="showFormPybmc ? '▲ (Tutup Form)' : '▼ (Buka Form)'">▼ (Buka Form)</span>
                                        </button>
                                    @else
                                        <span class="px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-100 text-slate-500 border border-slate-200 select-none">
                                            ⏳ 4. Menunggu {{ $labelPengesahan }} Keputusan: {{ $pejabatInfo['pybmc_jabatan'] ?? 'Wakil Dekan II' }}
                                        </span>
                                    @endif

                                    {{-- Tombol Tolak / Kembalikan (Hanya tampil jika sedang giliran aktif Admin atau Ka Pokja) --}}
                                    @if($canDoAdminScreening || $canDoParafPokja)
                                        <button type="submit" name="tahap" value="tolak" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition"
                                                onclick="return confirm('Apakah Anda yakin ingin menolak atau mengembalikan berkas cuti ini? Pastikan kolom catatan telaah telah diisi.');">
                                            ✕ Kembalikan / Tolak
                                        </button>
                                    @endif
                                </div>

                                {{-- Informasi Status Giliran untuk Admin / Ka Pokja / Kabag setelah menyelesaikan tahapannya --}}
                                @if($isAdmin && $sudahScreeningAdmin)
                                    <div class="mt-2 p-3 rounded-lg bg-sky-50 border border-sky-200 text-xs text-sky-900 flex items-center gap-2">
                                        <span>ℹ️</span>
                                        <span><strong>Tahap 1 (Admin Screening) telah selesai.</strong> Selanjutnya berkas hanya dapat diperiksa &amp; diparaf oleh <strong>Ka Pokja Keu-Kepeg ({{ $kaPokjaNama ?? 'Ka Pokja Keu-Kepeg' }})</strong> pada akunnya masing-masing.</span>
                                    </div>
                                @elseif($isKaPokja && $sudahParafPokja)
                                    <div class="mt-2 p-3 rounded-lg bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 flex items-center gap-2">
                                        <span>ℹ️</span>
                                        <span><strong>Tahap 2 (Paraf Koordinasi Ka Pokja Keu-Kepeg) telah selesai.</strong> Selanjutnya berkas hanya dapat diberikan Pertimbangan &amp; {{ $labelPengesahan }} oleh <strong>{{ $pejabatInfo['atasan_jabatan'] ?? 'Kepala Bagian Umum' }} — {{ $pejabatInfo['atasan_nama'] ?? ($kabagNama ?? 'Kepala Bagian Umum') }}</strong> pada akunnya masing-masing.</span>
                                    </div>
                                @elseif($isAtasanLgs && $pertimbanganSudahAda)
                                    <div class="mt-2 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex items-center gap-2">
                                        <span>ℹ️</span>
                                        <span><strong>Tahap 3 (Pertimbangan &amp; {{ $labelPengesahan }} Atasan Langsung) telah selesai.</strong> Selanjutnya berkas hanya dapat ditetapkan Keputusan Akhir &amp; {{ $labelPengesahan }} oleh <strong>{{ $pejabatInfo['pybmc_jabatan'] ?? 'Wakil Dekan II' }} — {{ $pejabatInfo['pybmc_nama'] ?? ($wadek2Nama ?? 'Wakil Dekan II') }}</strong> pada akunnya masing-masing.</span>
                                    </div>
                                @endif
                            </div>
                        </form>
                    @else
                        <div class="text-xs text-slate-600 italic">
                            Permohonan cuti ini telah berstatus final ({{ $cuti->status }}).
                            @if($cuti->catatan_verifikator)
                                <div class="mt-1 font-normal text-slate-700">Catatan telaah: "{{ $cuti->catatan_verifikator }}"</div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            {{-- NOTIFIKASI INFO UNTUK ATASAN LANGSUNG JIKA BELUM MELALUI SCREENING ADMIN & PARAF KA POKJA --}}
            @if($isAtasanWaitingScreeningOrPokja)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-amber-900 flex items-start gap-3 shadow-sm">
                    <span class="text-2xl">🔒</span>
                    <div class="text-sm">
                        <div class="font-bold text-amber-950 mb-0.5">Menunggu Verifikasi Berjenjang (Tahap 1 &amp; Tahap 2)</div>
                        <div class="text-xs leading-relaxed text-amber-800">
                            Anda adalah <strong>{{ $pejabatInfo['atasan_jabatan'] ?? 'Atasan Langsung' }}</strong> untuk permohonan ini.
                            Sesuai SOP Tata Naskah, Form Pertimbangan &amp; {{ $labelPengesahan }} Atasan Langsung akan terbuka secara otomatis setelah berkas selesai melalui
                            <strong>1. Admin Screening Berkas</strong> dan <strong>2. Paraf Koordinasi Ka Pokja Keu-Kepeg ({{ $kaPokjaNama ?? 'Ka Pokja Keu-Kepeg' }})</strong>.
                        </div>
                    </div>
                </div>
            @endif

            {{-- FORM TAHAP 3: Pertimbangan Atasan Langsung --}}
            @if($canGivePertimbangan)
                <div id="form-pertimbangan-atasan" 
                     x-show="showFormAtasan" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 -translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="bg-white rounded-xl shadow-md border-2 border-indigo-400 p-6 scroll-mt-20">
                    <h3 class="text-base font-bold text-gray-900 mb-1 flex items-center gap-2 flex-wrap">
                        <span>✍️</span> VI. Form Pertimbangan &amp; {{ $labelPengesahan }} Atasan Langsung
                        <span class="text-xs font-semibold text-amber-800 bg-amber-100 border border-amber-300 px-2.5 py-0.5 rounded-full">
                            {{ $pejabatInfo['atasan_jabatan'] ?? 'Atasan Langsung' }}
                        </span>
                    </h3>
                    <p class="text-xs text-amber-800 mb-4 bg-amber-50 border border-amber-200 rounded px-3.5 py-2.5 leading-relaxed">
                        Berkas telah diverifikasi oleh Admin Kepegawaian dan diparaf oleh Ka Pokja Keu-Kepeg. Silakan berikan <strong>PERTIMBANGAN &amp; {{ strtoupper($labelPengesahan) }} ATASAN LANGSUNG</strong>. Setelah Anda simpan, permohonan akan diteruskan ke <strong>{{ $pejabatInfo['pybmc_jabatan'] ?? 'Pejabat Berwenang' }}</strong> untuk keputusan akhir.
                    </p>
                    <form action="{{ route('pengajuan-cuti.approve', $cuti->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Pertimbangan Atasan <span class="text-red-500">*</span>
                            </label>
                            <select name="status" required
                                    class="w-full rounded-lg border-gray-300 text-sm focus:ring-amber-500 focus:border-amber-500 font-medium">
                                <option value="Disetujui">✅ Setuju &amp; {{ $isManualMode ? 'Sahkan Pertimbangan Manual' : 'Bubuhkan TTE' }} (Diteruskan ke {{ $pejabatInfo['pybmc_jabatan'] ?? 'Pejabat Berwenang' }})</option>
                                <option value="Ditolak">❌ Tidak Disetujui (Ditolak)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Catatan Pertimbangan Atasan Langsung
                            </label>
                            <textarea name="catatan_atasan_langsung" rows="3" required
                                      placeholder="Tuliskan catatan pertimbangan Anda di sini..."
                                      class="w-full rounded-lg border-gray-300 text-sm focus:ring-amber-500 focus:border-amber-500">{{ old('catatan_atasan_langsung', $cuti->catatan_atasan_langsung) }}</textarea>
                        </div>
                        <div class="flex justify-end pt-1">
                            <button type="submit"
                                    class="px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-lg text-sm shadow transition flex items-center gap-2">
                                <span>💾</span> Simpan &amp; Sahkan Pertimbangan Atasan ({{ $isManualMode ? 'Manual' : 'TTE' }})
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- NOTIFIKASI INFO: Menunggu Pertimbangan Atasan Langsung --}}
            @if($isPybmcWaitingAtasan)
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-5 text-blue-800 flex items-start gap-3 shadow-sm">
                    <span class="text-2xl">⏳</span>
                    <div class="text-sm">
                        <div class="font-bold text-blue-900 mb-0.5">Menunggu Tahapan Verifikasi &amp; Pertimbangan Sebelumnya</div>
                        <div class="text-xs leading-relaxed text-blue-700">
                            Anda adalah <strong>{{ $pejabatInfo['pybmc_jabatan'] ?? 'Pejabat Berwenang' }}</strong> untuk permohonan ini.
                            Form Keputusan Final &amp; {{ $labelPengesahan }} Pejabat Berwenang akan otomatis terbuka setelah berkas selesai melalui Admin Screening, Paraf Ka Pokja Keu-Kepeg, serta Pertimbangan Atasan Langsung: <strong>{{ $pejabatInfo['atasan_jabatan'] ?? 'Atasan Langsung' }} — {{ $pejabatInfo['atasan_nama'] ?? '—' }}</strong>.
                        </div>
                    </div>
                </div>
            @endif

            {{-- FORM TAHAP 4: Keputusan Pejabat Berwenang --}}
            @if($canGiveKeputusan)
                <div id="form-keputusan-pybmc" 
                     x-show="showFormPybmc" 
                     x-cloak
                     x-data="{ metodePybmc: '{{ old('metode_ttd', $cuti->metode_ttd ?? 'elektronik') }}' }"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 -translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="bg-white rounded-xl shadow-md border-2 border-emerald-400 p-6 scroll-mt-20">
                    <h3 class="text-base font-bold text-gray-900 mb-1 flex items-center gap-2 flex-wrap">
                        <span>🏛️</span> VII. Form Keputusan &amp; <span x-text="metodePybmc === 'manual' ? 'Pengesahan Manual' : 'TTE'">{{ $labelPengesahan }}</span> Pejabat Berwenang
                        <span class="text-xs font-semibold text-blue-800 bg-blue-100 border border-blue-300 px-2.5 py-0.5 rounded-full">
                            {{ $pejabatInfo['pybmc_jabatan'] ?? 'Pejabat Berwenang' }}
                        </span>
                    </h3>
                    <p class="text-xs text-blue-800 mb-4 bg-blue-50 border border-blue-200 rounded px-3.5 py-2.5 leading-relaxed">
                        Pertimbangan Atasan Langsung telah diterima: <strong>{{ $cuti->pertimbangan_atasan ?? '-' }}</strong>.
                        @if($cuti->catatan_atasan_langsung)
                            <em>("{{ $cuti->catatan_atasan_langsung }}")</em>.
                        @endif
                        Silakan tentukan Keputusan Final (Disetujui / Ditolak). Keputusan ini akan langsung tercatat resmi dan masuk sebagai arsip ke Dekan serta Admin.
                    </p>
                    <form action="{{ route('pengajuan-cuti.approve', $cuti->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="status" class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                    Keputusan Akhir Pejabat Berwenang <span class="text-red-500">*</span>
                                </label>
                                <select name="status" id="status" required
                                        class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500 font-medium">
                                    <option value="Disetujui" @selected(old('status') == 'Disetujui')>✅ Disetujui — Cuti Diberikan</option>
                                    <option value="Ditolak" @selected(old('status') == 'Ditolak')>❌ Ditolak — Tidak Disetujui</option>
                                </select>
                            </div>
                            <div>
                                <label for="metode_ttd" class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                    Metode Tanda Tangan &amp; Pengesahan
                                </label>
                                <select name="metode_ttd" id="metode_ttd" x-model="metodePybmc"
                                        class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500 font-medium">
                                    <option value="elektronik" @selected(old('metode_ttd', $cuti->metode_ttd ?? 'elektronik') === 'elektronik')>Elektronik (TTE QR Code &amp; Paraf Digital)</option>
                                    <option value="manual" @selected(old('metode_ttd', $cuti->metode_ttd ?? 'elektronik') === 'manual')>Manual (Ruang Tanda Tangan Basah &amp; Stempel)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                    Nomor Surat Izin Cuti Resmi
                                </label>
                                @if($cuti->nomor_surat)
                                    <div class="flex items-center h-[42px] px-3 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-900 font-mono text-xs font-bold shadow-xs">
                                        <span class="mr-1.5">🏛️</span> {{ $cuti->nomor_surat }}
                                    </div>
                                    <p class="text-[11px] text-emerald-700 mt-1 font-medium">✓ Nomor naskah dinas resmi telah diterbitkan oleh Admin Kepegawaian.</p>
                                @else
                                    <div class="flex items-center h-[42px] px-3 rounded-lg border border-slate-200 bg-slate-50 text-slate-500 font-mono text-xs shadow-xs">
                                        [Ditetapkan oleh Admin Kepegawaian]
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-1">ℹ️ Berdasarkan SOP Tata Naskah Dinas, pengisian nomor surat dinas resmi dilakukan oleh Admin Subbag Kepegawaian.</p>
                                @endif
                            </div>
                            <div x-show="metodePybmc === 'manual'" x-cloak>
                                <label for="file_arsip_final_pybmc" class="block text-xs font-semibold text-amber-800 uppercase mb-1">
                                    Upload Scan TTD &amp; Paraf Basah (Opsional)
                                </label>
                                <input type="file" name="file_arsip_final" id="file_arsip_final_pybmc" accept=".pdf,.jpg,.jpeg,.png"
                                       class="w-full text-xs border border-amber-300 rounded-lg p-2 bg-amber-50/40">
                                <p class="text-[10px] text-amber-700 mt-1">Bila berkas fisik sudah ditandatangani basah, dapat langsung diunggah di sini (PDF/JPG/PNG, maks 10 MB) atau menyusul melalui panel arsip.</p>
                            </div>
                        </div>
                        <div>
                            <label for="catatan_pimpinan" class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Catatan Keputusan Pejabat Berwenang
                            </label>
                            <textarea name="catatan_pimpinan" id="catatan_pimpinan" rows="2"
                                      placeholder="Tambahkan catatan keputusan jika diperlukan..."
                                      class="w-full rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">{{ old('catatan_pimpinan', $cuti->catatan_pimpinan) }}</textarea>
                        </div>
                        <div class="flex justify-end pt-2">
                            <button type="submit"
                                    class="px-6 py-2.5 bg-slate-900 hover:bg-black text-white font-semibold rounded-lg text-sm shadow transition flex items-center gap-2">
                                <span>💾</span> Simpan Keputusan Final
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        </div>
    </div>
</x-app-layout>
