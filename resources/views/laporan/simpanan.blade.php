@extends('layouts.koperasi')

@section('title', 'Laporan Simpanan')

@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $statusOpsi = ['menunggu' => 'Menunggu', 'diverifikasi' => 'Diverifikasi'];
    $jenisOpsi = ['pokok' => 'Pokok', 'wajib' => 'Wajib', 'sukarela' => 'Sukarela'];
@endphp

@section('content')
<div class="container-fluid py-4 px-4">
    <div class="mb-3">
        <h3 class="mb-0">Laporan Simpanan</h3>
        <div class="text-muted small">Rekap simpanan pokok, wajib, dan sukarela anggota</div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg">
            <div class="stat-card bg-stat-blue h-100">
                <div class="num">{{ number_format($rekap->jumlah_transaksi ?? 0) }}</div>
                <div class="label">Jumlah Transaksi Terverifikasi</div>
                <i class="bi bi-wallet2 stat-icon"></i>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="stat-card bg-stat-green h-100">
                <div class="num num-sm">{{ $rp($rekap->total_simpanan ?? 0) }}</div>
                <div class="label">Total Penerimaan Simpanan</div>
                <i class="bi bi-cash-coin stat-icon"></i>
            </div>
        </div>
        <div class="col-4 col-lg">
            <div class="stat-card bg-stat-indigo h-100">
                <div class="num num-sm">{{ $rp($rekap->total_pokok ?? 0) }}</div>
                <div class="label">Pokok</div>
                <i class="bi bi-piggy-bank stat-icon"></i>
            </div>
        </div>
        <div class="col-4 col-lg">
            <div class="stat-card bg-stat-orange h-100">
                <div class="num num-sm">{{ $rp($rekap->total_wajib ?? 0) }}</div>
                <div class="label">Wajib</div>
                <i class="bi bi-calendar-check stat-icon"></i>
            </div>
        </div>
        <div class="col-4 col-lg">
            <div class="stat-card bg-stat-teal h-100">
                <div class="num num-sm">{{ $rp($rekap->total_sukarela ?? 0) }}</div>
                <div class="label">Sukarela</div>
                <i class="bi bi-heart stat-icon"></i>
            </div>
        </div>
    </div>

    <div class="card shadow-sm card-outline">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-bar-chart-line me-1"></i> Laporan Simpanan</div>
        <div class="card-body">
            @include('laporan._filter', ['rute' => 'laporan.simpanan', 'labelPeriode' => 'tanggal transaksi'])

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Tanggal</th>
                            <th>No Anggota</th>
                            <th>Anggota</th>
                            <th>Jenis</th>
                            <th class="text-end">Nominal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $s)
                            <tr>
                                <td>{{ $data->firstItem() + $loop->index }}</td>
                                <td>{{ $s->tanggal_transaksi?->format('d-m-Y') }}</td>
                                <td>{{ $s->anggota?->no_anggota ?? '-' }}</td>
                                <td class="fw-semibold">{{ $s->anggota?->nama ?? '-' }}</td>
                                <td>{{ ucfirst($s->jenis) }}</td>
                                <td class="text-end">{{ $rp($s->nominal) }}</td>
                                <td>
                                    @if($s->status === 'diverifikasi')
                                        <span class="badge bg-success">Diverifikasi</span>
                                    @else
                                        <span class="badge bg-warning text-dark">{{ ucfirst($s->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Data simpanan tidak ditemukan.</td></tr>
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
