@extends('layouts.koperasi')

@section('title', 'Edit Angsuran')

@section('content')
<div class="container py-4" style="max-width: 720px">
    <h3 class="mb-1">Edit Angsuran</h3>
    <p class="text-muted">
        {{ $angsuran->pinjaman?->anggota?->nama ?? '-' }} &middot;
        Pinjaman #{{ $angsuran->pinjaman_id }} &middot;
        Angsuran ke-{{ $angsuran->angsuran_ke }} dari {{ $angsuran->pinjaman?->tenor_bulan }}
    </p>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('angsuran.update', $angsuran->id) }}">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="jatuh_tempo">Jatuh Tempo</label>
                        <input type="date" name="jatuh_tempo" id="jatuh_tempo"
                               value="{{ old('jatuh_tempo', $angsuran->jatuh_tempo?->format('Y-m-d')) }}"
                               class="form-control @error('jatuh_tempo') is-invalid @enderror" required>
                        @error('jatuh_tempo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="jumlah_tagihan">Tagihan (Rp)</label>
                        <input type="number" name="jumlah_tagihan" id="jumlah_tagihan" min="1" step="1"
                               value="{{ old('jumlah_tagihan', (int) $angsuran->jumlah_tagihan) }}"
                               class="form-control @error('jumlah_tagihan') is-invalid @enderror" required>
                        @error('jumlah_tagihan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="status">Status</label>
                    <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                        <option value="belum_bayar" @selected(old('status', $angsuran->status) !== 'lunas')>Belum bayar</option>
                        <option value="lunas" @selected(old('status', $angsuran->status) === 'lunas')>Lunas</option>
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="jumlah_bayar">Jumlah Dibayar (Rp)</label>
                        <input type="number" name="jumlah_bayar" id="jumlah_bayar" min="0" step="1"
                               value="{{ old('jumlah_bayar', $angsuran->jumlah_bayar > 0 ? (int) $angsuran->jumlah_bayar : '') }}"
                               class="form-control @error('jumlah_bayar') is-invalid @enderror">
                        <div class="form-text">Kosongkan untuk otomatis sama dengan tagihan (hanya jika status Lunas).</div>
                        @error('jumlah_bayar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="tanggal_bayar">Tanggal Bayar</label>
                        <input type="datetime-local" name="tanggal_bayar" id="tanggal_bayar"
                               value="{{ old('tanggal_bayar', $angsuran->tanggal_bayar?->format('Y-m-d\TH:i')) }}"
                               class="form-control @error('tanggal_bayar') is-invalid @enderror">
                        <div class="form-text">Kosongkan untuk otomatis memakai waktu sekarang (hanya jika status Lunas).</div>
                        @error('tanggal_bayar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="{{ route('angsuran.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
