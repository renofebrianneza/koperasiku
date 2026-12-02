@extends('layouts.koperasi')

@section('title', 'Simpanan')

@section('content')
@php
    $bisaKelola = in_array(auth()->user()->role, ['admin', 'pengurus'], true);
@endphp
<div class="container py-4">
    <h3 class="mb-3">Simpanan</h3>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>Tanggal</th>
                            <th>Anggota</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            @if($bisaKelola)
                                <th style="min-width: 150px">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($simpanan as $item)
                            <tr>
                                <td>{{ $item->tanggal_transaksi?->format('d-m-Y') }}</td>
                                <td>{{ $item->anggota?->nama ?? '-' }}</td>
                                <td>{{ ucfirst($item->jenis) }}</td>
                                <td>Rp {{ number_format((float) $item->nominal, 0, ',', '.') }}</td>
                                <td>{{ ucfirst($item->status) }}</td>
                                @if($bisaKelola)
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <a href="{{ route('simpanan.edit', $item->id) }}" class="btn btn-sm btn-warning">Edit</a>
                                            <form action="{{ route('simpanan.destroy', $item->id) }}" method="POST"
                                                  onsubmit="return confirm('Yakin ingin menghapus simpanan {{ e($item->anggota?->nama ?? '') }} sebesar Rp {{ number_format((float) $item->nominal, 0, ',', '.') }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bisaKelola ? 6 : 5 }}" class="text-center py-4">Belum ada data simpanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $simpanan->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection