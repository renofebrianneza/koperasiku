@extends('layouts.koperasi')

@section('title', 'Ajukan Pinjaman')

@section('content')
<div class="container py-4" style="max-width: 720px">
    <h3 class="mb-3">Ajukan Pinjaman</h3>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('pinjaman.store') }}" id="form-pinjaman">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="anggota_id">Anggota</label>
                    <select name="anggota_id" id="anggota_id" class="form-select @error('anggota_id') is-invalid @enderror" required>
                        <option value="">-- Pilih anggota --</option>
                        @foreach($anggota as $a)
                            <option value="{{ $a->id }}" @selected(old('anggota_id') == $a->id)>
                                {{ $a->no_anggota }} - {{ $a->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('anggota_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="jumlah_pengajuan">Jumlah Pinjaman (Rp)</label>
                    <input type="number" name="jumlah_pengajuan" id="jumlah_pengajuan" min="100000" step="1000"
                           value="{{ old('jumlah_pengajuan') }}"
                           class="form-control @error('jumlah_pengajuan') is-invalid @enderror" required>
                    @error('jumlah_pengajuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="bunga_persen">Bunga flat (% per bulan)</label>
                        <input type="number" name="bunga_persen" id="bunga_persen" min="0" max="100" step="0.01"
                               value="{{ old('bunga_persen', '1') }}"
                               class="form-control @error('bunga_persen') is-invalid @enderror" required>
                        @error('bunga_persen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="tenor_bulan">Tenor (bulan)</label>
                        <input type="number" name="tenor_bulan" id="tenor_bulan" min="1" max="120"
                               value="{{ old('tenor_bulan', '12') }}"
                               class="form-control @error('tenor_bulan') is-invalid @enderror" required>
                        @error('tenor_bulan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="keperluan">Keperluan (opsional)</label>
                    <textarea name="keperluan" id="keperluan" rows="2"
                              class="form-control @error('keperluan') is-invalid @enderror">{{ old('keperluan') }}</textarea>
                    @error('keperluan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="alert alert-info" id="simulasi" hidden></div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Ajukan</button>
                    <a href="{{ route('pinjaman.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        const f = (id) => document.getElementById(id);
        const box = f('simulasi');
        const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
        function hitung() {
            const pokok = parseFloat(f('jumlah_pengajuan').value);
            const bunga = parseFloat(f('bunga_persen').value);
            const tenor = parseInt(f('tenor_bulan').value, 10);
            if (!(pokok > 0) || isNaN(bunga) || !(tenor > 0)) { box.hidden = true; return; }
            const total = pokok + pokok * bunga / 100 * tenor;
            box.hidden = false;
            box.textContent = 'Simulasi: angsuran ± ' + rp(total / tenor) + ' x ' + tenor +
                ' bulan, total pengembalian ' + rp(total) + '.';
        }
        ['jumlah_pengajuan', 'bunga_persen', 'tenor_bulan'].forEach((id) => f(id).addEventListener('input', hitung));
        hitung();
    })();
</script>
@endsection
