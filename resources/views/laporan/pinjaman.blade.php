@extends('layouts.koperasi')

@section('title', 'Laporan Pinjaman')

@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $statusOpsi = ['diajukan' => 'Diajukan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dicairkan' => 'Dicairkan', 'lunas' => 'Lunas'];
@endphp

@section('content')
<div class="container-fluid py-4 px-4">
    <div class="mb-3">
        <h3 class="mb-0">Laporan Pinjaman</h3>
        <div class="text-muted small">Rekap pengajuan dan pinjaman anggota koperasi</div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card bg-stat-blue h-100">
                <div class="num">{{ number_format($rekap->jumlah_transaksi ?? 0) }}</div>
                <div class="label">Jumlah Transaksi Pinjaman</div>
                <i class="bi bi-file-earmark-text stat-icon"></i>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-stat-indigo h-100">
                <div class="num num-sm">{{ $rp($rekap->total_pengajuan ?? 0) }}</div>
                <div class="label">Total Pengajuan</div>
                <i class="bi bi-cash-stack stat-icon"></i>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-stat-green h-100">
                <div class="num num-sm">{{ $rp($rekap->total_disetujui ?? 0) }}</div>
                <div class="label">Total Disetujui</div>
                <i class="bi bi-check-circle stat-icon"></i>
            </div>
        </div>
    </div>

    <div class="card shadow-sm card-outline">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-bar-chart-line me-1"></i> Laporan Pinjaman</div>
        <div class="card-body">
            @include('laporan._filter', ['rute' => 'laporan.pinjaman', 'labelPeriode' => 'tanggal pengajuan'])

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Tanggal</th>
                            <th>Anggota</th>
                            <th class="text-end">Jumlah Pengajuan</th>
                            <th class="text-end">Jumlah Disetujui</th>
                            <th>Tenor</th>
                            <th class="text-end">Total Tagihan</th>
                            <th class="text-end">Dibayar</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $p)
                            <tr>
                                <td>{{ $data->firstItem() + $loop->index }}</td>
                                <td>{{ $p->created_at?->format('d-m-Y') }}</td>
                                <td class="fw-semibold">{{ $p->anggota?->nama ?? '-' }}</td>
                                <td class="text-end">{{ $rp($p->jumlah_pengajuan) }}</td>
                                <td class="text-end">{{ $rp($p->jumlah_disetujui ?? 0) }}</td>
                                <td>{{ $p->tenor_bulan }} bulan</td>
                                <td class="text-end">{{ $p->total_tagihan ? $rp($p->total_tagihan) : '-' }}</td>
                                <td class="text-end">{{ $p->total_dibayar > 0 ? $rp($p->total_dibayar) : '-' }}</td>
                                <td><span class="badge {{ $p->badgeClass() }}">{{ ucfirst($p->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">Data pinjaman tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <div class="small text-muted">
                    @if($data->total() > 0)
                        Menampilkan {{ $data->firstItem() }} sampai {{ $data->lastItem() }} dari {{ $data->total() }} data
                    @else
                        Menampilkan 0 data
                    @endif
                </div>
                {{ $data->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>
@endsection
