<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnggotaController extends Controller
{
    public function index(Request $request)
    {
        $anggota = Anggota::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $keyword = $request->search;
                $query->where(function ($q) use ($keyword) {
                    $q->where('no_anggota', 'like', "%{$keyword}%")
                      ->orWhere('nama', 'like', "%{$keyword}%")
                      ->orWhere('no_hp', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('no_anggota')
            ->paginate(10)
            ->withQueryString();

        return view('anggota.index', compact('anggota'));
    }

    public function create()
    {
        return view('anggota.create', [
            'nomorBaru' => $this->nomorAnggotaBerikutnya(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        Anggota::create($data);

        return redirect()
            ->route('anggota.index')
            ->with('success', 'Data anggota berhasil ditambahkan.');
    }

    public function edit(Anggota $anggota)
    {
        return view('anggota.edit', compact('anggota'));
    }

    public function update(Request $request, Anggota $anggota)
    {
        $data = $request->validate($this->rules($anggota));

        $anggota->update($data);

        return redirect()
            ->route('anggota.index')
            ->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Anggota $anggota)
    {
        // FK simpanan & pinjaman bersifat restrict, jadi cek dulu agar tidak error.
        if ($anggota->simpanan()->exists() || $anggota->pinjaman()->exists()) {
            return back()->with(
                'error',
                'Anggota "' . $anggota->nama . '" memiliki riwayat simpanan/pinjaman. '
                . 'Ubah statusnya menjadi Nonaktif, jangan dihapus.'
            );
        }

        $anggota->delete();

        return redirect()
            ->route('anggota.index')
            ->with('success', 'Data anggota berhasil dihapus.');
    }

    private function rules(?Anggota $anggota = null): array
    {
        $id = $anggota?->id;

        return [
            'no_anggota' => ['required', 'string', 'max:30', Rule::unique('anggota', 'no_anggota')->ignore($id)],
            'nik' => ['required', 'digits:16', Rule::unique('anggota', 'nik')->ignore($id)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'alamat' => ['required', 'string'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('anggota', 'email')->ignore($id)],
            'tanggal_bergabung' => ['required', 'date'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }

    private function nomorAnggotaBerikutnya(): string
    {
        $terakhir = Anggota::where('no_anggota', 'like', 'A-%')
            ->orderByDesc('no_anggota')
            ->value('no_anggota');

        $angka = $terakhir ? ((int) substr($terakhir, 2)) + 1 : 1;

        return 'A-' . str_pad((string) $angka, 3, '0', STR_PAD_LEFT);
    }
}
