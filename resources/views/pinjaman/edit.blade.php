@extends('layouts.koperasi')

@section('title', 'Edit Pinjaman')

@section('content')
<div class="container py-4" style="max-width: 720px">
    <h3 class="mb-1">Edit Pinjaman #{{ $pinjaman->id }}</h3>
    <p class="text-muted">Anggota: {{ $pinjaman->anggota?->nama ?? '-' }} ({{ $pinjaman->anggota?->no_anggota }})</p>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('pinjaman.update', $pinjaman) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label" for="jumlah_pengajuan">Jumlah Pengajuan (Rp)</label>
                    <input type="number" name="jumlah_pengajuan" id="jumlah_pengajuan" min="100000" step="1000"
                           value="{{ old('jumlah_pengajuan', (int) $pinjaman->jumlah_pengajuan) }}"
                           class="form-control @error('jumlah_pengajuan') is-invalid @enderror" required>
                    @error('jumlah_pengajuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                @if($pinjaman->status === 'disetujui')
                    <div class="mb-3">
                        <label class="form-label" for="jumlah_disetujui">Jumlah Disetujui (Rp)</label>
                        <input type="number" name="jumlah_disetujui" id="jumlah_disetujui" min="100000" step="1000"
                               value="{{ old('jumlah_disetujui', (int) $pinjaman->jumlah_disetujui) }}"
                               class="form-control @error('jumlah_disetujui') is-invalid @enderror" required>
                        @error('jumlah_disetujui')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="bunga_persen">Bunga flat (% per bulan)</label>
                        <input type="number" name="bunga_persen" id="bunga_persen" min="0" max="100" step="0.01"
                               value="{{ old('bunga_persen', (float) $pinjaman->bunga_persen) }}"
                               class="form-control @error('bunga_persen') is-invalid @enderror" required>
                        @error('bunga_persen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="tenor_bulan">Tenor (bulan)</label>
                        <input type="number" name="tenor_bulan" id="tenor_bulan" min="1" max="120"
                               value="{{ old('tenor_bulan', $pinjaman->tenor_bulan) }}"
                               class="form-control @error('tenor_bulan') is-invalid @enderror" required>
                        @error('tenor_bulan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="keperluan">Keperluan (opsional)</label>
                    <textarea name="keperluan" id="keperluan" rows="2"
                              class="form-control @error('keperluan') is-invalid @enderror">{{ old('keperluan', $pinjaman->keperluan) }}</textarea>
                    @error('keperluan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                @if($pinjaman->status === 'disetujui')
                    <div class="mb-3">
                        <label class="form-label" for="catatan">Catatan (opsional)</label>
                        <textarea name="catatan" id="catatan" rows="2"
                                  class="form-control @error('catatan') is-invalid @enderror">{{ old('catatan', $pinjaman->catatan) }}</textarea>
                        @error('catatan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endif

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="{{ route('pinjaman.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
