@extends('layouts.koperasi')

@section('title', 'Laporan Angsuran')

@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $statusOpsi = ['belum_bayar' => 'Belum bayar', 'terlambat' => 'Terlambat', 'lunas' => 'Lunas'];
@endphp

@section('content')
<div class="container-fluid py-4 px-4">
    <div class="mb-3">
        <h3 class="mb-0">Laporan Angsuran</h3>
        <div class="text-muted small">Rekap tagihan dan pembayaran angsuran pinjaman</div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg">
            <div class="stat-card bg-stat-blue h-100">
                <div class="num">{{ number_format($rekap->jumlah_transaksi ?? 0) }}</div>
                <div class="label">Jumlah Angsuran</div>
                <i class="bi bi-receipt stat-icon"></i>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="stat-card bg-stat-indigo h-100">
                <div class="num num-sm">{{ $rp($rekap->total_tagihan ?? 0) }}</div>
                <div class="label">Total Tagihan</div>
                <i class="bi bi-cash-stack stat-icon"></i>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="stat-card bg-stat-green h-100">
                <div class="num num-sm">{{ $rp($rekap->total_bayar ?? 0) }}</div>
                <div class="label">Total Pembayaran</div>
                <i class="bi bi-check-circle stat-icon"></i>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="stat-card bg-stat-orange h-100">
                <div class="num num-sm">{{ $rp($rekap->total_sisa ?? 0) }}</div>
                <div class="label">Sisa Tagihan</div>
                <i class="bi bi-hourglass-split stat-icon"></i>
            </div>
        </div>
        <div class="col-12 col-lg">
            <div class="stat-card bg-stat-red h-100">
                <div class="num">{{ number_format($rekap->jumlah_terlambat ?? 0) }}</div>
                <div class="label">Angsuran Terlambat</div>
                <i class="bi bi-exclamation-triangle stat-icon"></i>
            </div>
        </div>
    </div>

    <div class="card shadow-sm card-outline">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-bar-chart-line me-1"></i> Laporan Angsuran</div>
        <div class="card-body">
            @include('laporan._filter', ['rute' => 'laporan.angsuran', 'labelPeriode' => 'tanggal jatuh tempo'])

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Anggota</th>
                            <th>Pinjaman</th>
                            <th>Ke</th>
                            <th>Jatuh Tempo</th>
                            <th class="text-end">Tagihan</th>
                            <th class="text-end">Dibayar</th>
                            <th>Tgl Bayar</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $a)
                            <tr>
                                <td>{{ $data->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $a->pinjaman?->anggota?->nama ?? '-' }}</td>
                                <td>#{{ $a->pinjaman_id }}</td>
                                <td>{{ $a->angsuran_ke }} / {{ $a->pinjaman?->tenor_bulan }}</td>
                                <td>{{ $a->jatuh_tempo?->format('d-m-Y') }}</td>
                                <td class="text-end">{{ $rp($a->jumlah_tagihan) }}</td>
                                <td class="text-end">{{ $a->jumlah_bayar > 0 ? $rp($a->jumlah_bayar) : '-' }}</td>
                                <td>{{ $a->tanggal_bayar?->format('d-m-Y') ?? '-' }}</td>
                                <td>
                                    @if($a->status === 'lunas')
                                        <span class="badge bg-success">Lunas</span>
                                    @elseif($a->terlambat())
                                        <span class="badge bg-danger">Terlambat</span>
                                    @else
                                        <span class="badge bg-secondary">Belum bayar</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">Data angsuran tidak ditemukan.</td></tr>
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
