<?php

namespace App\Http\Controllers;

use App\Models\Golongan;
use Illuminate\Http\Request;

class GolonganController extends Controller
{
    public function index(Request $request)
    {
        $query = Golongan::query();

        if ($request->filled('kategori') && in_array(strtoupper((string) $request->kategori), ['PNS', 'PPPK'], true)) {
            $kat = strtoupper((string) $request->kategori);
            $kat === 'PPPK' ? $query->pppk() : $query->pns();
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_golongan', 'like', '%' . $search . '%')
                  ->orWhere('nama_pangkat', 'like', '%' . $search . '%')
                  ->orWhere('keterangan', 'like', '%' . $search . '%');
            });
        }

        $golongan = $query->orderBy('kategori', 'asc')->ordered()->paginate(15)->withQueryString();

        return view('golongan.index', compact('golongan'));
    }

    public function create()
    {
        return view('golongan.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_golongan' => 'required|unique:golongan,nama_golongan',
            'nama_pangkat'  => 'required',
            'kategori'      => 'nullable|in:PNS,PPPK',
            'urutan'        => 'nullable|integer|min:1|max:999',
            'keterangan'    => 'nullable|max:255',
        ]);

        Golongan::create([
            'nama_golongan' => $request->nama_golongan,
            'nama_pangkat'  => $request->nama_pangkat,
            'kategori'      => $request->kategori ?: null,
            'urutan'        => $request->urutan ?: null,
            'keterangan'    => $request->keterangan,
        ]);

        \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_golongan');
        \Illuminate\Support\Facades\Cache::forget('dashboard_statistics');

        return redirect()
            ->route('golongan.index')
            ->with('success', 'Data berhasil disimpan');
    }

    public function edit($id)
    {
        $golongan = Golongan::findOrFail($id);

        return view('golongan.edit', compact('golongan'));
    }

    public function update(Request $request, $id)
    {
        $golongan = Golongan::findOrFail($id);

        $request->validate([
            'nama_golongan' => 'required|unique:golongan,nama_golongan,' . $id,
            'nama_pangkat'  => 'required',
            'kategori'      => 'nullable|in:PNS,PPPK',
            'urutan'        => 'nullable|integer|min:1|max:999',
            'keterangan'    => 'nullable|max:255',
        ]);

        $golongan->update([
            'nama_golongan' => $request->nama_golongan,
            'nama_pangkat'  => $request->nama_pangkat,
            'kategori'      => $request->kategori ?: $golongan->kategori,
            'urutan'        => $request->urutan ?: $golongan->urutan,
            'keterangan'    => $request->keterangan,
        ]);

        \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_golongan');
        \Illuminate\Support\Facades\Cache::forget('dashboard_statistics');

        return redirect()
            ->route('golongan.index')
            ->with('success', 'Data berhasil diupdate');
    }

    public function destroy($id)
    {
        try {
            $model = Golongan::findOrFail($id);
            $model->delete();

            \Illuminate\Support\Facades\Cache::forget('dashboard_grafik_golongan');
            \Illuminate\Support\Facades\Cache::forget('dashboard_statistics');

            return redirect()
                ->route('golongan.index')
                ->with('success', 'Data Golongan berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()
                ->route('golongan.index')
                ->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }
}