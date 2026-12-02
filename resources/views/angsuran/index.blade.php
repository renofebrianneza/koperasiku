@extends('layouts.koperasi')

@section('title', 'Angsuran')

@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $bisaKelola = in_array(auth()->user()->role, ['admin', 'pengurus'], true);
@endphp

@section('content')
<div class="container-fluid py-4 px-4">
    <div class="mb-3">
        <h3 class="mb-0">Angsuran</h3>
        <div class="text-muted small">Jadwal dan status pembayaran angsuran pinjaman anggota</div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card shadow-sm card-outline">
        <div class="card-header bg-white fw-semibold">Daftar Angsuran</div>
        <div class="card-body">
            <form method="GET" id="filter-form" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span>Tampilkan</span>
                    <select name="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        @foreach([10, 25, 50, 100] as $n)
                            <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                        @endforeach
                    </select>
                    <span>entri</span>
                    <select name="status" class="form-select form-select-sm w-auto ms-2" onchange="this.form.submit()">
                        <option value="">Semua status</option>
                        <option value="belum_bayar" @selected($status === 'belum_bayar')>Belum bayar</option>
                        <option value="terlambat" @selected($status === 'terlambat')>Terlambat</option>
                        <option value="lunas" @selected($status === 'lunas')>Lunas</option>
                    </select>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label for="q" class="mb-0">Cari:</label>
                    <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Nama anggota"
                           class="form-control form-control-sm" autocomplete="off">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Anggota</th>
                            <th>Pinjaman</th>
                            <th>Ke</th>
                            <th>Jatuh Tempo</th>
                            <th class="text-end">Tagihan</th>
                            <th class="text-end">Dibayar</th>
                            <th>Status</th>
                            @if($bisaKelola)
                                <th style="width:150px" class="text-center">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($angsuran as $a)
                            <tr>
                                <td>{{ $angsuran->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $a->pinjaman?->anggota?->nama ?? '-' }}</td>
                                <td><a href="{{ route('pinjaman.show', $a->pinjaman_id) }}">#{{ $a->pinjaman_id }}</a></td>
                                <td>{{ $a->angsuran_ke }} / {{ $a->pinjaman?->tenor_bulan }}</td>
                                <td>{{ $a->jatuh_tempo->format('d-m-Y') }}</td>
                                <td class="text-end">{{ $rp($a->jumlah_tagihan) }}</td>
                                <td class="text-end">{{ $a->jumlah_bayar > 0 ? $rp($a->jumlah_bayar) : '-' }}</td>
                                <td>
                                    @if($a->status === 'lunas')
                                        <span class="badge bg-success">Lunas</span>
                                    @elseif($a->terlambat())
                                        <span class="badge bg-danger">Terlambat</span>
                                    @else
                                        <span class="badge bg-secondary">Belum bayar</span>
                                    @endif
                                </td>
                                @if($bisaKelola)
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <a href="{{ route('angsuran.edit', $a->id) }}" class="btn btn-sm btn-warning" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <form action="{{ route('angsuran.destroy', $a->id) }}" method="POST"
                                                  onsubmit="return confirm('Yakin ingin menghapus angsuran ke-{{ $a->angsuran_ke }} milik {{ e($a->pinjaman?->anggota?->nama ?? '') }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 9 : 8 }}" class="text-center text-muted py-4">Belum ada data angsuran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <div class="small">
                    @if($angsuran->total() > 0)
                        Menampilkan {{ $angsuran->firstItem() }} sampai {{ $angsuran->lastItem() }} dari {{ $angsuran->total() }} entri
                    @else
                        Menampilkan 0 entri
                    @endif
                </div>
                @if($angsuran->hasPages())
                    {{ $angsuran->links('vendor.pagination.koperasi') }}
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
        if (q.value !== '') { q.focus(); q.setSelectionRange(q.value.length, q.value.length); }
    })();
</script>
@endsection
