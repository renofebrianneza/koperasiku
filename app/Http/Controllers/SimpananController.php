<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Simpanan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SimpananController extends Controller
{
    public function index()
    {
        $simpanan = Simpanan::with('anggota')
            ->latest('tanggal_transaksi')
            ->paginate(10);

        return view('simpanan.index', compact('simpanan'));
    }

    public function edit(Simpanan $simpanan)
    {
        $anggota = Anggota::orderBy('nama')->get();

        return view('simpanan.edit', compact('simpanan', 'anggota'));
    }

    public function update(Request $request, Simpanan $simpanan)
    {
        $data = $request->validate([
            'anggota_id' => ['required', 'exists:anggota,id'],
            'jenis' => ['required', Rule::in(['pokok', 'wajib', 'sukarela'])],
            'nominal' => ['required', 'numeric', 'min:1', 'max:1000000000000'],
            'tanggal_transaksi' => ['required', 'date'],
            'status' => ['required', Rule::in(['menunggu', 'diverifikasi'])],
        ]);

        $baruDiverifikasi = $data['status'] === 'diverifikasi' && $simpanan->status !== 'diverifikasi';

        $simpanan->fill($data);

        // Catat siapa yang memverifikasi.
        if ($data['status'] === 'diverifikasi') {
            if (! $simpanan->diverifikasi_oleh) {
                $simpanan->diverifikasi_oleh = $request->user()->id;
            }
        } else {
            $simpanan->diverifikasi_oleh = null;
        }

        $simpanan->save();

        if ($baruDiverifikasi) {
            $this->notifikasi(fn ($n) => $n->simpananDiverifikasi($simpanan));
        }

        return redirect()
            ->route('simpanan.index')
            ->with('success', 'Data simpanan berhasil diperbarui.');
    }

    public function destroy(Simpanan $simpanan)
    {
        $simpanan->delete();

        return redirect()
            ->route('simpanan.index')
            ->with('success', 'Data simpanan berhasil dihapus.');
    }
}
