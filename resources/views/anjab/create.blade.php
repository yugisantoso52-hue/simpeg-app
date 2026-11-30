<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('anjab.index') }}" class="text-sm text-blue-600 hover:underline">← Kembali ke Daftar Anjab</a>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">Tambah Analisis Jabatan Baru</h1>
                <p class="text-sm text-gray-600">Penyusunan instrumen 17 butir standar PermenPAN-RB No. 1 Tahun 2020</p>
            </div>
        </div>
    </x-slot>

    @php
        $jabatanMeta = $jabatans->mapWithKeys(fn ($j) => [
            $j->id => [
                'unit_kerja_id'          => $j->unit_kerja_id,
                'kelas_jabatan'          => $j->kelas_jabatan ?? 7,
                'kode_anjab_suggest'     => $j->kode_jabatan ? preg_replace('/^JAB-?|^JB-?/i', 'ANJAB-', $j->kode_jabatan) : ('ANJAB-' . str_pad((string) $j->id, 3, '0', STR_PAD_LEFT)),
                'ikhtisar_jabatan'       => $j->ikhtisar_jabatan ?? '',
                'kualifikasi_pendidikan' => $j->standarKompetensi?->min_pendidikan ?? '',
            ],
        ])->all();
        $initialJabatanId = old('jabatan_id', $selectedJabatanId ?? '');
        $initialMeta = $initialJabatanId && isset($jabatanMeta[$initialJabatanId]) ? $jabatanMeta[$initialJabatanId] : null;
    @endphp

    <div class="py-6" x-data="{
        jabatanMeta: {{ Js::from($jabatanMeta) }},
        selectedJabatan: '{{ $initialJabatanId }}',
        unitKerjaId: '{{ old('unit_kerja_id', $initialMeta['unit_kerja_id'] ?? '') }}',
        kodeAnjab: '{{ old('kode_anjab', $initialMeta['kode_anjab_suggest'] ?? '') }}',
        kelasJabatan: '{{ old('kelas_jabatan', $initialMeta['kelas_jabatan'] ?? 7) }}',
        ikhtisarJabatan: {{ Js::from(old('ikhtisar_jabatan', $initialMeta['ikhtisar_jabatan'] ?? '')) }},
        kualifikasiPendidikan: {{ Js::from(old('kualifikasi_pendidikan', $initialMeta['kualifikasi_pendidikan'] ?? '')) }},
        applyJabatanMeta() {
            const meta = this.jabatanMeta[this.selectedJabatan];
            if (!meta) return;
            if (meta.unit_kerja_id) this.unitKerjaId = String(meta.unit_kerja_id);
            if (meta.kelas_jabatan) this.kelasJabatan = String(meta.kelas_jabatan);
            if (!this.kodeAnjab || this.kodeAnjab.startsWith('ANJAB-')) {
                this.kodeAnjab = meta.kode_anjab_suggest || this.kodeAnjab;
            }
            if (!this.ikhtisarJabatan && meta.ikhtisar_jabatan) {
                this.ikhtisarJabatan = meta.ikhtisar_jabatan;
            }
            if (!this.kualifikasiPendidikan && meta.kualifikasi_pendidikan) {
                this.kualifikasiPendidikan = meta.kualifikasi_pendidikan;
            }
        }
    }">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <form method="POST" action="{{ route('anjab.store') }}" class="space-y-6">
                    @csrf

                    {{-- Bagian 1: Identitas --}}
                    <div class="border-b border-gray-200 pb-4">
                        <h2 class="text-base font-bold text-gray-900 mb-3">1. Identitas Jabatan & Unit Kerja</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Pilih Jabatan <span class="text-red-500">*</span></label>
                                <select name="jabatan_id" x-model="selectedJabatan" @change="applyJabatanMeta()" required class="w-full text-sm rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">-- Pilih Jabatan --</option>
                                    @foreach($jabatans as $j)
                                        <option value="{{ $j->id }}" {{ (string) $initialJabatanId === (string) $j->id ? 'selected' : '' }}>
                                            {{ $j->nama_jabatan }} ({{ $j->kode_jabatan }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Unit Kerja Penempatan</label>
                                <select name="unit_kerja_id" x-model="unitKerjaId" class="w-full text-sm rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">-- Pilih Unit Kerja --</option>
                                    @foreach($unitKerjas as $u)
                                        <option value="{{ $u->id }}" {{ old('unit_kerja_id', $initialMeta['unit_kerja_id'] ?? '') == $u->id ? 'selected' : '' }}>
                                            {{ $u->kode_unit }} - {{ $u->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Kode Anjab</label>
                                <input type="text" name="kode_anjab" x-model="kodeAnjab" placeholder="Contoh: ANJAB-PLP-001" class="w-full text-sm rounded-lg border-gray-300">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Kelas Jabatan (Grade)</label>
                                <input type="number" name="kelas_jabatan" min="1" max="17" x-model="kelasJabatan" class="w-full text-sm rounded-lg border-gray-300">
                            </div>
                        </div>
                    </div>

                    {{-- Bagian 2: Ikhtisar & Kualifikasi --}}
                    <div class="border-b border-gray-200 pb-4">
                        <h2 class="text-base font-bold text-gray-900 mb-3">2. Ikhtisar & Kualifikasi Jabatan</h2>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Ikhtisar Jabatan (Ringkasan Tugas Pokok)</label>
                                <textarea name="ikhtisar_jabatan" rows="3" x-model="ikhtisarJabatan" class="w-full text-sm rounded-lg border-gray-300" placeholder="Ringkasan tugas pokok jabatan..."></textarea>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Kualifikasi Pendidikan</label>
                                    <input type="text" name="kualifikasi_pendidikan" x-model="kualifikasiPendidikan" placeholder="Contoh: S1 Keperawatan / Ners" class="w-full text-sm rounded-lg border-gray-300">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Kualifikasi Pelatihan/Diklat</label>
                                    <input type="text" name="kualifikasi_pelatihan" value="{{ old('kualifikasi_pelatihan') }}" placeholder="Pelatihan teknis..." class="w-full text-sm rounded-lg border-gray-300">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Pengalaman Kerja</label>
                                    <input type="text" name="kualifikasi_pengalaman" value="{{ old('kualifikasi_pengalaman') }}" placeholder="Minimal 1 tahun..." class="w-full text-sm rounded-lg border-gray-300">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Bagian 3: Bahan, Perangkat & Hasil Kerja --}}
                    <div class="border-b border-gray-200 pb-4">
                        <h2 class="text-base font-bold text-gray-900 mb-3">3. Bahan, Perangkat & Hasil Kerja</h2>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Bahan Kerja (Data, Peraturan, SOP)</label>
                                <textarea name="bahan_kerja" rows="4" class="w-full text-sm rounded-lg border-gray-300" placeholder="1. SOP ...&#10;2. Data Pegawai ...">{{ old('bahan_kerja') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Perangkat Kerja (Komputer, Alat Medis, ATK)</label>
                                <textarea name="perangkat_kerja" rows="4" class="w-full text-sm rounded-lg border-gray-300" placeholder="1. Komputer ...&#10;2. SIMPEG ...">{{ old('perangkat_kerja') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Hasil Kerja (Output Jabatan)</label>
                                <textarea name="hasil_kerja" rows="4" class="w-full text-sm rounded-lg border-gray-300" placeholder="1. Dokumen Laporan ...&#10;2. Rekapitulasi ...">{{ old('hasil_kerja') }}</textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Bagian 4: Tanggung Jawab & Wewenang --}}
                    <div class="border-b border-gray-200 pb-4">
                        <h2 class="text-base font-bold text-gray-900 mb-3">4. Tanggung Jawab & Wewenang</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Tanggung Jawab</label>
                                <textarea name="tanggung_jawab" rows="4" class="w-full text-sm rounded-lg border-gray-300" placeholder="Tanggung jawab jabatan...">{{ old('tanggung_jawab') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Wewenang</label>
                                <textarea name="wewenang" rows="4" class="w-full text-sm rounded-lg border-gray-300" placeholder="Wewenang pemangku jabatan...">{{ old('wewenang') }}</textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Bagian 5: Korelasi, Lingkungan & Resiko --}}
                    <div class="border-b border-gray-200 pb-4">
                        <h2 class="text-base font-bold text-gray-900 mb-3">5. Korelasi, Kondisi Lingkungan & Resiko</h2>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Korelasi Jabatan</label>
                                <textarea name="korelasi_jabatan" rows="3" class="w-full text-sm rounded-lg border-gray-300">{{ old('korelasi_jabatan') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Kondisi Lingkungan</label>
                                <textarea name="kondisi_lingkungan" rows="3" class="w-full text-sm rounded-lg border-gray-300">{{ old('kondisi_lingkungan') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Resiko Bahaya</label>
                                <textarea name="resiko_bahaya" rows="3" class="w-full text-sm rounded-lg border-gray-300">{{ old('resiko_bahaya') }}</textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Bagian 6: Syarat Jabatan & Status --}}
                    <div class="space-y-4">
                        <h2 class="text-base font-bold text-gray-900">6. Syarat Jabatan (Psikologis & Fisik)</h2>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Bakat Kerja</label>
                                <input type="text" name="syarat_bakat" value="{{ old('syarat_bakat', 'G, V, Q') }}" class="w-full text-sm rounded-lg border-gray-300">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Temperamen Kerja</label>
                                <input type="text" name="syarat_temperamen" value="{{ old('syarat_temperamen', 'R, T') }}" class="w-full text-sm rounded-lg border-gray-300">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Minat Kerja</label>
                                <input type="text" name="syarat_minat" value="{{ old('syarat_minat', 'Sosial, Konvensional') }}" class="w-full text-sm rounded-lg border-gray-300">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Prestasi yang Diharapkan</label>
                                <input type="text" name="prestasi_diharapkan" value="{{ old('prestasi_diharapkan') }}" class="w-full text-sm rounded-lg border-gray-300">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Status Dokumen</label>
                                <select name="status" class="w-full text-sm rounded-lg border-gray-300">
                                    <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="disetujui" {{ old('status') == 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200">
                        <a href="{{ route('anjab.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                            Batal
                        </a>
                        <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg shadow hover:bg-blue-700 transition">
                            💾 Simpan Dokumen Anjab
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
