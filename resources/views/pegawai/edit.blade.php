<x-app-layout>

    <x-slot name="header">
        @php
            $isOwnProfile = auth()->user()->pegawai_id && (int) auth()->user()->pegawai_id === (int) $pegawai->id && !auth()->user()->hasRole('admin');
            $isPegawaiSelf = !($canManageKepegawaian ?? (auth()->user()?->hasRole('admin') || auth()->user()?->canAccessExecutiveKepegawaianMenus()));

            $backUrl = ($isPegawaiSelf || $isOwnProfile)
                ? route('pegawai.show', $pegawai->id)
                : match($kategori) {
                    'dosen' => route('kepegawaian.dosen.index'),
                    'tendik' => route('kepegawaian.tendik.index'),
                    'phl' => route('kepegawaian.phl.index'),
                    default => route('pegawai.index'),
                };

            $parentLabel = ($isPegawaiSelf || $isOwnProfile)
                ? 'Profil Saya'
                : match($kategori) {
                    'dosen' => 'Data Dosen',
                    'tendik' => 'Data Tendik',
                    'phl' => 'Data PHL',
                    default => 'Data Pegawai',
                };
        @endphp

        <x-enterprise.breadcrumb
            :items="[
                ['label' => $parentLabel, 'url' => $backUrl],
                ['label' => 'Edit Data: ' . ($pegawai->nama_lengkap ?? $pegawai->nama)]
            ]"
        />

        <div class="mt-4">
            <x-enterprise.page-header
                :title="'Edit Data ' . ($pegawai->profil_label ?? ucfirst($kategori)) . ': ' . ($pegawai->nama_lengkap ?? $pegawai->nama)"
                subtitle="Perbarui dan lengkapi data profil kepegawaian sesuai kategori &amp; status pegawai">

                <a href="{{ $backUrl }}"
                   class="inline-flex items-center rounded-lg bg-slate-600 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 transition">
                    ← Kembali
                </a>
            </x-enterprise.page-header>
        </div>
    </x-slot>

    @php
        $canManage = $canManageKepegawaian ?? (auth()->user()?->hasRole('admin') || auth()->user()?->canAccessExecutiveKepegawaianMenus());
        $initHasExistingUser = (bool) (isset($pegawai) && $pegawai->user !== null);
    @endphp

    @include('pegawai.forms._profile_init_state')

    <div class="py-6" x-data="pegawaiProfilFormState(window.__pegawaiProfilFormInit)">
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

            @if($errors->any())
                <x-enterprise.alert type="error" title="Terjadi Kesalahan">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-enterprise.alert>
            @endif

            {{-- SELECTOR PROFIL 2-SUMBU (Admin/Executive) ATAU INFO PROFIL (Self-Service) --}}
            @include('pegawai.forms._profile_mode_selector')

            {{-- Card Formulir Utama --}}
            <x-enterprise.card>
                <div class="p-6">
                    <form action="{{ route('pegawai.update', $pegawai->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_profile_form_submitted" value="1">
                        @if(in_array($kategori ?? '', ['dosen', 'tendik', 'phl'], true))
                            <input type="hidden" name="kategori" id="input_kategori" x-bind:value="isDosen ? 'dosen' : (isTendik ? 'tendik' : 'phl')">
                        @endif
                        @if($canManage)
                            <input type="hidden" name="profil_kategori" x-bind:value="profilKategori">
                            <input type="hidden" name="sub_status" x-bind:value="subStatus">
                            <input type="hidden" name="jenis_pegawai" x-bind:value="resolvedJenisPegawai">
                            <input type="hidden" name="status_asn" x-bind:value="resolvedStatusAsn">
                        @endif

                        {{-- 1. DATA PRIBADI --}}
                        @include('pegawai.forms._pribadi')

                        {{-- 2. INFORMASI KONTAK & DOMISILI --}}
                        @include('pegawai.forms._kontak')

                        {{-- 3. DATA KELUARGA --}}
                        @include('pegawai.forms._keluarga')

                        {{-- 4. DATA KEPEGAWAIAN & JABATAN --}}
                        @include('pegawai.forms._kepegawaian')

                        {{-- 5. ADMINISTRASI KEPEGAWAIAN & LEGALITAS --}}
                        @include('pegawai.forms._administrasi')

                        {{-- 6. DATA FISIK & KESEHATAN (DEPRECATED EMPTY PARTIAL) --}}
                        @include('pegawai.forms._fisik')

                        {{-- 7. RIWAYAT PANGKAT / GOLONGAN (Hanya Admin/Pengelola & PNS) --}}
                        @if($canManage)
                            @include('pegawai.forms._pangkat')
                        @endif

                        {{-- 8. RIWAYAT JABATAN (Admin: editable; lainnya: read-only, perubahan via pengajuan + verifikasi SK) --}}
                        @if(auth()->user()->hasRole('admin'))
                            @include('pegawai.forms._jabatan')
                        @else
                            @include('pegawai.forms._jabatan_readonly')
                        @endif

                        {{-- 8b. PENUGASAN & KEANGGOTAAN UNIT --}}
                        @include('pegawai.forms._penugasan')

                        {{-- 9. RIWAYAT PENDIDIKAN --}}
                        @include('pegawai.forms._pendidikan')

                        {{-- 10. RIWAYAT DIKLAT / PELATIHAN --}}
                        @include('pegawai.forms._diklat')

                        {{-- 11. PENILAIAN KINERJA (SKP 2 TAHUN) & RIWAYAT PENGHARGAAN / SATYALANCANA --}}
                        @include('pegawai.forms._penghargaan_skp')

                        {{-- 12. RIWAYAT KEANGGOTAAN ORGANISASI --}}
                        @include('pegawai.forms._organisasi')

                        {{-- 13. RIWAYAT PUBLIKASI ILMIAH & KARYA --}}
                        @include('pegawai.forms._publikasi')

                        {{-- 14. TUGAS BELAJAR & IZIN BELAJAR (Hanya Admin/Pengelola & ASN) --}}
                        @if($canManage)
                            @include('pegawai.forms._tugas_belajar')
                        @endif

                        <x-enterprise.forms.actions
                            :back="$backUrl"
                            submit="Simpan Perubahan"/>
                    </form>
                </div>
            </x-enterprise.card>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('form[enctype="multipart/form-data"]');
            if (form) {
                form.addEventListener('change', function (e) {
                    const input = e.target;
                    if (input && input.type === 'file' && input.files && input.files[0]) {
                        const file = input.files[0];
                        const maxSize = 10 * 1024 * 1024;
                        if (file.size > maxSize) {
                            alert(`Ukuran berkas "${file.name}" (${(file.size / (1024 * 1024)).toFixed(2)} MB) melebihi batas maksimal 10 MB. Silakan pilih berkas yang lebih kecil.`);
                            input.value = '';
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>
