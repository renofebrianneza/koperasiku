@extends('layouts.koperasi')

@section('title', 'Manajemen Pinjaman')

@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $labelStatus = ['diajukan' => 'Diajukan', 'disetujui' => 'Disetujui', 'dicairkan' => 'Dicairkan', 'lunas' => 'Lunas', 'ditolak' => 'Ditolak'];
    $bolehTambah = in_array(auth()->user()->role, ['admin', 'pengurus'], true);
    $bolehKelola = in_array(auth()->user()->role, ['admin', 'pengurus'], true);
@endphp

@section('content')
<div class="container-fluid py-4 px-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h3 class="mb-0">Manajemen Pinjaman</h3>
            <div class="text-muted small">Pengelolaan pengajuan pinjaman anggota koperasi</div>
        </div>
        @if($bolehTambah)
            <a href="{{ route('pinjaman.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Pinjaman</a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- Kartu statistik (klik untuk memfilter) --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <a href="{{ route('pinjaman.index') }}" class="stat-card bg-stat-blue {{ ! $status ? 'active' : '' }}">
                <div class="num">{{ $stat['total'] }}</div>
                <div class="label">Total Pengajuan</div>
                <i class="bi bi-file-earmark-text stat-icon"></i>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('pinjaman.index', ['status' => 'diajukan']) }}" class="stat-card bg-stat-orange {{ $status === 'diajukan' ? 'active' : '' }}">
                <div class="num">{{ $stat['menunggu'] }}</div>
                <div class="label">Menunggu Persetujuan</div>
                <i class="bi bi-clock-history stat-icon"></i>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('pinjaman.index', ['status' => 'disetujui']) }}" class="stat-card bg-stat-green {{ $status === 'disetujui' ? 'active' : '' }}">
                <div class="num">{{ $stat['disetujui'] }}</div>
                <div class="label">Disetujui</div>
                <i class="bi bi-check-circle stat-icon"></i>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('pinjaman.index', ['status' => 'sudah_dicairkan']) }}" class="stat-card bg-stat-indigo {{ $status === 'sudah_dicairkan' ? 'active' : '' }}">
                <div class="num">{{ $stat['dicairkan'] }}</div>
                <div class="label">Sudah Dicairkan</div>
                <i class="bi bi-cash-stack stat-icon"></i>
            </a>
        </div>
    </div>

    <div class="card shadow-sm card-outline">
        <div class="card-header bg-white fw-semibold">Daftar Pengajuan Pinjaman</div>
        <div class="card-body">
            <form method="GET" id="filter-form" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif

                <div class="d-flex align-items-center gap-2">
                    <span>Tampilkan</span>
                    <select name="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        @foreach([10, 25, 50, 100] as $n)
                            <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                        @endforeach
                    </select>
                    <span>entri</span>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label for="q" class="mb-0">Cari:</label>
                    <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Nama anggota"
                           class="form-control form-control-sm" autocomplete="off">
                </div>
            </form>

            @if($status)
                <div class="mb-2">
                    <span class="badge text-bg-secondary">
                        Filter: {{ $status === 'sudah_dicairkan' ? 'Sudah dicairkan' : $labelStatus[$status] }}
                    </span>
                    <a href="{{ route('pinjaman.index') }}" class="small ms-1">Hapus filter</a>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Anggota</th>
                            <th class="text-end">Jumlah Pengajuan</th>
                            <th class="text-end">Jumlah Disetujui</th>
                            <th>Tenor</th>
                            <th>Bunga</th>
                            <th>Status</th>
                            <th style="width:{{ $bolehKelola ? '150' : '80' }}px" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pinjaman as $item)
                            <tr>
                                <td>{{ $pinjaman->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $item->anggota?->nama ?? '-' }}</td>
                                <td class="text-end">{{ $rp($item->jumlah_pengajuan) }}</td>
                                <td class="text-end">{{ $item->jumlah_disetujui !== null ? $rp($item->jumlah_disetujui) : '-' }}</td>
                                <td>{{ $item->tenor_bulan }} Bulan</td>
                                <td>{{ number_format((float) $item->bunga_persen, 2, ',', '.') }}% <small class="text-muted">/bln</small></td>
                                <td><span class="badge {{ $item->badgeClass() }}">{{ $labelStatus[$item->status] ?? ucfirst($item->status) }}</span></td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('pinjaman.show', $item) }}" class="btn btn-sm btn-info text-white" title="Lihat detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        @if($bolehKelola)
                                            @if(in_array($item->status, ['diajukan', 'disetujui'], true))
                                                <a href="{{ route('pinjaman.edit', $item) }}" class="btn btn-sm btn-warning" title="Edit">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                            @endif
                                            <form action="{{ route('pinjaman.destroy', $item) }}" method="POST"
                                                  onsubmit="return confirm('Yakin ingin menghapus pinjaman {{ e($item->anggota?->nama ?? '') }}?{{ $item->status === 'dicairkan' || $item->status === 'lunas' ? ' Seluruh jadwal angsurannya juga akan ikut terhapus.' : '' }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data pinjaman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <div class="small">
                    @if($pinjaman->total() > 0)
                        Menampilkan {{ $pinjaman->firstItem() }} sampai {{ $pinjaman->lastItem() }} dari {{ $pinjaman->total() }} entri
                    @else
                        Menampilkan 0 entri
                    @endif
                </div>

                @if($pinjaman->hasPages())
                    {{ $pinjaman->links('vendor.pagination.koperasi') }}
                @else
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item disabled"><span class="page-link">Sebelumnya</span></li>
                        <li class="page-item active"><span class="page-link">1</span></li>
                        <li class="page-item disabled"><span class="page-link">Selanjutnya</span></li>
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const form = document.getElementById('filter-form');
        const q = document.getElementById('q');
        let timer;
        q.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(() => form.submit(), 600);
        });
        // Kembalikan fokus ke kolom cari setelah halaman dimuat ulang.
        if (q.value !== '') { q.focus(); q.setSelectionRange(q.value.length, q.value.length); }
    })();
</script>
@endsection
