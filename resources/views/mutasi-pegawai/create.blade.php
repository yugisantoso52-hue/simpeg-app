<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ !empty($successionPlan) ? 'Proses Mutasi / Pelantikan Kandidat Suksesi' : 'Tambah Mutasi Pegawai' }}
        </h2>
    </x-slot>

    <div class="py-6">

        <div class="max-w-4xl mx-auto">

            @if(session('error'))
                <div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(!empty($successionPlan))
                <div class="mb-4 p-4 rounded-lg bg-indigo-50 border border-indigo-200 text-sm text-indigo-900">
                    <div class="font-semibold flex items-center gap-2">
                        <span>🏛️ Tindak Lanjut Penetapan PPK (Rencana Suksesi #{{ $successionPlan->id }})</span>
                        <span class="px-2 py-0.5 text-xs font-bold rounded bg-emerald-100 text-emerald-800 border border-emerald-300">
                            {{ $successionPlan->status_nominasi }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-indigo-800">
                        Kandidat <strong>{{ $successionPlan->pegawai->nama_lengkap ?? $successionPlan->pegawai->nama ?? '-' }}</strong>
                        (Match Score: <strong>{{ number_format((float) $successionPlan->match_score, 1) }}%</strong>, Kesiapan: <strong>{{ $successionPlan->status_kesiapan }}</strong>)
                        diisi otomatis untuk jabatan target <strong>{{ $successionPlan->jabatanTarget->nama_jabatan ?? '-' }}</strong>. Silakan lengkapi Nomor SK, file SK, dan TMT Pelantikan.
                    </p>
                </div>
            @endif

            <div class="bg-white shadow rounded p-6">

                <form action="{{ route('mutasi-pegawai.store') }}"
                      method="POST"
                      enctype="multipart/form-data">

                    @csrf
                    <input type="hidden" name="succession_plan_id" value="{{ old('succession_plan_id', $prefill['succession_plan_id'] ?? '') }}">

                    {{-- Pegawai --}}
                    <div class="mb-4">
                        <label>Pegawai</label>

                        <select id="pegawai_id"
                                name="pegawai_id"
                                class="w-full border rounded p-2"
                                required>

                            <option value="">
                                Pilih Pegawai
                            </option>

                            @foreach($pegawai as $p)

                                <option value="{{ $p->id }}" {{ (string) old('pegawai_id', $prefill['pegawai_id'] ?? '') === (string) $p->id ? 'selected' : '' }}>
                                    {{ $p->nip }} - {{ $p->nama_lengkap ?? $p->nama }}
                                </option>

                            @endforeach

                        </select>
                    </div>

                    {{-- Unit Lama --}}
                    <div class="mb-4">

                        <label>Unit Kerja Lama</label>

                        <input type="text"
                               id="unit_lama_nama"
                               name="unit_lama_nama"
                               value="{{ old('unit_lama_nama', $prefill['unit_lama_nama'] ?? '') }}"
                               class="w-full border rounded p-2 bg-gray-100"
                               readonly>

                        <input type="hidden"
                               id="unit_lama_id"
                               name="unit_lama_id"
                               value="{{ old('unit_lama_id', $prefill['unit_lama_id'] ?? '') }}">

                    </div>

                    {{-- Unit Baru --}}
                    <div class="mb-4">

                        <label>Unit Kerja Baru</label>

                        <select name="unit_baru_id"
                                class="w-full border rounded p-2"
                                required>

                            <option value="">
                                Pilih Unit Kerja Baru
                            </option>

                            @foreach($unitKerja as $u)

                                <option value="{{ $u->id }}" {{ (string) old('unit_baru_id', $prefill['unit_baru_id'] ?? '') === (string) $u->id ? 'selected' : '' }}>
                                    {{ $u->nama_unit }}
                                </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- Jabatan Lama --}}
                    <div class="mb-4">

                        <label>Jabatan Lama</label>

                        <input type="text"
                               id="jabatan_lama_nama"
                               name="jabatan_lama_nama"
                               value="{{ old('jabatan_lama_nama', $prefill['jabatan_lama_nama'] ?? '') }}"
                               class="w-full border rounded p-2 bg-gray-100"
                               readonly>

                        <input type="hidden"
                               id="jabatan_lama_id"
                               name="jabatan_lama_id"
                               value="{{ old('jabatan_lama_id', $prefill['jabatan_lama_id'] ?? '') }}">

                    </div>

                    {{-- Jabatan Baru --}}
                    <div class="mb-4">

                        <label>Jabatan Baru</label>

                        <select name="jabatan_baru_id"
                                class="w-full border rounded p-2"
                                required>

                            <option value="">
                                -- Pilih Jabatan Baru --
                            </option>

                            @php
                                $groupedMutasiJabatan = $jabatan->groupBy(fn($j) => $j->kelompok_jabatan ?: 'Jabatan Lainnya');
                                $selectedJabatanBaru = (string) old('jabatan_baru_id', $prefill['jabatan_baru_id'] ?? '');
                            @endphp
                            @foreach($groupedMutasiJabatan as $kelompok => $items)
                                <optgroup label="📂 {{ strtoupper($kelompok) }}">
                                    @foreach($items as $j)
                                        <option value="{{ $j->id }}" {{ $selectedJabatanBaru === (string) $j->id ? 'selected' : '' }}>
                                            {{ $j->nama_jabatan }} @if($j->kelas_jabatan)(Grade {{ $j->kelas_jabatan }})@endif
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach

                        </select>

                    </div>

                    {{-- TMT --}}
                    <div class="mb-4">

                        <label>TMT Mutasi</label>

                        <input type="date"
                               name="tmt"
                               value="{{ old('tmt', $prefill['tmt'] ?? '') }}"
                               class="w-full border rounded p-2"
                               required>

                    </div>

                    {{-- Nomor SK --}}
                    <div class="mb-4">

                        <label>Nomor SK</label>

                        <input type="text"
                               name="nomor_sk"
                               value="{{ old('nomor_sk', $prefill['nomor_sk'] ?? '') }}"
                               class="w-full border rounded p-2">

                    </div>

                    {{-- File SK --}}
                    <div class="mb-4">

                        <label>Upload File SK</label>

                        <input type="file"
                               name="file_sk"
                               class="w-full border rounded p-2">

                    </div>

                    {{-- Keterangan --}}
                    <div class="mb-4">

                        <label>Keterangan</label>

                        <textarea name="keterangan"
                                  rows="3"
                                  maxlength="255"
                                  class="w-full border rounded p-2">{{ old('keterangan', $prefill['keterangan'] ?? '') }}</textarea>

                    </div>

                    <div class="flex gap-2">

                        <button type="submit"
                                class="px-4 py-2 bg-green-600 text-white rounded">
                            Simpan
                        </button>

                        <a href="{{ route('mutasi-pegawai.index') }}"
                           class="px-4 py-2 bg-gray-500 text-white rounded">
                            Kembali
                        </a>

                    </div>

                </form>

            </div>

        </div>

    </div>

<script>

document.addEventListener('DOMContentLoaded', function(){

    const pegawai = document.getElementById('pegawai_id');

    pegawai.addEventListener('change', function(){

        if(!this.value) return;

        fetch('/pegawai-mutasi/' + this.value)

        .then(response => response.json())

        .then(data => {

            document.getElementById('unit_lama_id').value =
                data.unit_id;

            document.getElementById('unit_lama_nama').value =
                data.unit;

            document.getElementById('jabatan_lama_id').value =
                data.jabatan_id || '';

            document.getElementById('jabatan_lama_nama').value =
                data.jabatan || '-';

        });

    });

    if (pegawai.value && !document.getElementById('unit_lama_nama').value) {
        pegawai.dispatchEvent(new Event('change'));
    }

});

</script>

</x-app-layout>