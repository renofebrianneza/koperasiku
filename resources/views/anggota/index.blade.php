@extends('layouts.koperasi')

@section('title', 'Data Anggota')

@section('content')
@php
    $bisaKelola = in_array(auth()->user()->role, ['admin', 'pengurus'], true);
@endphp
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h3 class="mb-0">Data Anggota</h3>
        @if($bisaKelola)
            <a href="{{ route('anggota.create') }}" class="btn btn-primary">+ Tambah Anggota</a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="GET" action="{{ route('anggota.index') }}" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control"
                        placeholder="Cari no. anggota, nama, atau no. HP"
                        value="{{ request('search') }}">
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary">Cari</button>
                    <a href="{{ route('anggota.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>No. Anggota</th>
                            <th>Nama</th>
                            <th>No. HP</th>
                            <th>Status</th>
                            @if($bisaKelola)
                                <th style="min-width: 150px">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($anggota as $item)
                            <tr>
                                <td>{{ $item->no_anggota }}</td>
                                <td>{{ $item->nama }}</td>
                                <td>{{ $item->no_hp }}</td>
                                <td>{{ ucfirst($item->status) }}</td>
                                @if($bisaKelola)
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <a href="{{ route('anggota.edit', $item) }}"
                                                class="btn btn-sm btn-warning">Edit</a>
                                            <form action="{{ route('anggota.destroy', $item) }}" method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus anggota {{ e($item->nama) }}?')">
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
                                <td colspan="{{ $bisaKelola ? 5 : 4 }}" class="text-center py-4">Belum ada data anggota.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $anggota->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
