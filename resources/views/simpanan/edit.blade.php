@extends('layouts.koperasi')

@section('title', 'Edit Simpanan')

@section('content')
<div class="container py-4" style="max-width: 720px">
    <h3 class="mb-1">Edit Simpanan</h3>
    <p class="text-muted">Perbarui data simpanan {{ $simpanan->anggota?->nama }}.</p>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('simpanan.update', $simpanan->id) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label" for="anggota_id">Anggota</label>
                    <select name="anggota_id" id="anggota_id" class="form-select @error('anggota_id') is-invalid @enderror" required>
                        @foreach($anggota as $a)
                            <option value="{{ $a->id }}" @selected(old('anggota_id', $simpanan->anggota_id) == $a->id)>
                                {{ $a->no_anggota }} - {{ $a->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('anggota_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="jenis">Jenis</label>
                        <select name="jenis" id="jenis" class="form-select @error('jenis') is-invalid @enderror" required>
                            @foreach(['pokok' => 'Pokok', 'wajib' => 'Wajib', 'sukarela' => 'Sukarela'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('jenis', $simpanan->jenis) === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                        @error('jenis')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="status">Status</label>
                        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach(['menunggu' => 'Menunggu', 'diverifikasi' => 'Diverifikasi'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('status', $simpanan->status) === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="nominal">Nominal (Rp)</label>
                        <input type="number" name="nominal" id="nominal" min="1" step="1"
                               value="{{ old('nominal', (int) $simpanan->nominal) }}"
                               class="form-control @error('nominal') is-invalid @enderror" required>
                        @error('nominal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="tanggal_transaksi">Tanggal Transaksi</label>
                        <input type="datetime-local" name="tanggal_transaksi" id="tanggal_transaksi"
                               value="{{ old('tanggal_transaksi', $simpanan->tanggal_transaksi?->format('Y-m-d\TH:i')) }}"
                               class="form-control @error('tanggal_transaksi') is-invalid @enderror" required>
                        @error('tanggal_transaksi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="{{ route('simpanan.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
