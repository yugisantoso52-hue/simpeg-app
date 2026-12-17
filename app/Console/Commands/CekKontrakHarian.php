<?php

namespace App\Console\Commands;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CekKontrakHarian extends Command
{
    protected $signature = 'simpeg:cek-kontrak';
    protected $description = 'Memeriksa masa perjanjian kerja PPPK dan kontrak PHL / ULP yang akan berakhir dalam 30 hari ke depan';

    public function handle()
    {
        $hariIni = Carbon::today();
        $batasH30Hari = Carbon::today()->addDays(30);

        $this->info("Memulai pengecekan masa kontrak PPPK & Non-ASN (PHL/ULP) per tanggal: " . $hariIni->toDateString());

        $pegawaiKontrak = Pegawai::where('status_pegawai', 'Aktif')
            ->where(function ($q) {
                $q->nonAsn()->orWhere(function ($q2) {
                    $q2->pppk();
                });
            })
            ->whereNotNull('tanggal_kontrak_selesai')
            ->get();

        $kontrakMendekati = collect();

        foreach ($pegawaiKontrak as $pegawai) {
            $tglSelesai = Carbon::parse($pegawai->tanggal_kontrak_selesai);

            if ($tglSelesai->between($hariIni, $batasH30Hari)) {
                $sisaHari = $hariIni->diffInDays($tglSelesai, false);
                $pegawai->sisa_hari_kontrak = $sisaHari;
                $kontrakMendekati->push($pegawai);

                $nama = $pegawai->nama_lengkap ?? $pegawai->nama;
                $jenisLabel = $pegawai->profil_label ?? ($pegawai->jenis_pegawai ?? 'Kontrak');
                $this->line("⚠️ [{$pegawai->nip}] {$nama} ({$jenisLabel}) - Kontrak berakhir pada {$tglSelesai->format('d-m-Y')} (Sisa {$sisaHari} hari)");
            }
        }

        if ($kontrakMendekati->isNotEmpty()) {
            $this->info("✅ Ditemukan " . $kontrakMendekati->count() . " pegawai (PPPK/PHL/ULP) dengan masa kontrak mendekati berakhir.");
            Log::info("SIMPEG: Pengecekan kontrak harian menemukan {$kontrakMendekati->count()} pegawai (PPPK/PHL/ULP) mendekati masa berakhir.");
        } else {
            $this->info("Tidak ada pegawai PPPK/PHL/ULP yang kontraknya berakhir dalam 30 hari ke depan.");
        }

        return Command::SUCCESS;
    }
}
