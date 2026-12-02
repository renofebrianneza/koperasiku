@extends('layouts.koperasi')

@section('title', 'Transaksi Saya')

@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
@endphp

@section('content')
<div class="container-fluid py-4 px-4">
    <div class="mb-3">
        <h3 class="mb-0">Transaksi Saya</h3>
        <div class="text-muted small">Simpanan, pinjaman, dan angsuran milik Anda</div>
    </div>

    @if(! $anggota)
        <div class="alert alert-warning">
            Akun Anda belum terhubung dengan data anggota koperasi. Hubungi pengurus agar email akun
            ({{ auth()->user()->email }}) didaftarkan pada data anggota.
        </div>
    @else
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card bg-stat-green h-100">
                    <div class="num num-sm">{{ $rp($totalSimpanan) }}</div>
                    <div class="label">Total Simpanan (terverifikasi)</div>
                    <i class="bi bi-wallet2 stat-icon"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card bg-stat-indigo h-100">
                    <div class="num">{{ $pinjaman->count() }}</div>
                    <div class="label">Jumlah Pinjaman</div>
                    <i class="bi bi-cash-coin stat-icon"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card bg-stat-orange h-100">
                    <div class="num">{{ $angsuran->where('status', '!=', 'lunas')->count() }}</div>
                    <div class="label">Angsuran Belum Lunas</div>
                    <i class="bi bi-receipt stat-icon"></i>
                </div>
            </div>
        </div>

        {{-- Simpanan --}}
        <div class="card shadow-sm card-outline mb-4">
            <div class="card-header bg-white fw-semibold">Simpanan Saya</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr><th style="width:50px">No</th><th>Tanggal</th><th>Jenis</th><th class="text-end">Nominal</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse($simpanan as $s)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $s->tanggal_transaksi?->format('d-m-Y') }}</td>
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
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada simpanan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Pinjaman --}}
        <div class="card shadow-sm card-outline mb-4">
            <div class="card-header bg-white fw-semibold">Pinjaman Saya</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:50px">No</th><th>Tanggal</th>
                                <th class="text-end">Pengajuan</th><th class="text-end">Disetujui</th>
                                <th>Tenor</th><th>Status</th>
                                <th class="text-end">Sisa Tagihan</th><th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pinjaman as $p)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $p->created_at?->format('d-m-Y') }}</td>
                                    <td class="text-end">{{ $rp($p->jumlah_pengajuan) }}</td>
                                    <td class="text-end">{{ $p->jumlah_disetujui !== null ? $rp($p->jumlah_disetujui) : '-' }}</td>
                                    <td>{{ $p->tenor_bulan }} Bulan</td>
                                    <td><span class="badge {{ $p->badgeClass() }}">{{ ucfirst($p->status) }}</span></td>
                                    <td class="text-end">{{ $p->total_tagihan ? $rp(max(0, $p->total_tagihan - $p->total_dibayar)) : '-' }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('pinjaman.show', $p) }}" class="btn btn-sm btn-info text-white" title="Detail"><i class="bi bi-eye"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pinjaman.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Angsuran --}}
        <div class="card shadow-sm card-outline">
            <div class="card-header bg-white fw-semibold">Angsuran Saya</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:50px">No</th><th>Pinjaman</th><th>Ke</th><th>Jatuh Tempo</th>
                                <th class="text-end">Tagihan</th><th class="text-end">Dibayar</th><th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($angsuran as $a)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><a href="{{ route('pinjaman.show', $a->pinjaman_id) }}">#{{ $a->pinjaman_id }}</a></td>
                                    <td>{{ $a->angsuran_ke }} / {{ $a->pinjaman?->tenor_bulan }}</td>
                                    <td>{{ $a->jatuh_tempo?->format('d-m-Y') }}</td>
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
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada angsuran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
