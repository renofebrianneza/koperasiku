@extends('layouts.koperasi')

@section('title', 'Detail Pinjaman')

@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $role = auth()->user()->role;
    $bolehSetujui = in_array($role, ['admin', 'pengurus']);
    $bolehBayar = in_array($role, ['admin', 'pengurus']);
    $bolehCairkan = in_array($role, ['admin', 'pengurus']);
    $labelStatus = ['diajukan' => 'Diajukan', 'disetujui' => 'Disetujui', 'dicairkan' => 'Dicairkan', 'lunas' => 'Lunas', 'ditolak' => 'Ditolak'];
    $angsuranBerikut = $pinjaman->angsuran->firstWhere('status', '!=', 'lunas');
@endphp

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Detail Pinjaman #{{ $pinjaman->id }}</h3>
        <a href="{{ $role === 'user' ? route('transaksi.saya') : route('pinjaman.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="text-muted small">Anggota</div>
                    <div class="fw-semibold">{{ $pinjaman->anggota?->nama ?? '-' }}
                        <span class="text-muted">({{ $pinjaman->anggota?->no_anggota }})</span></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Status</div>
                    <span class="badge {{ $pinjaman->badgeClass() }}">{{ $labelStatus[$pinjaman->status] ?? ucfirst($pinjaman->status) }}</span>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Tanggal pengajuan</div>
                    <div>{{ $pinjaman->created_at->format('d-m-Y') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Jumlah diajukan</div>
                    <div>{{ $rp($pinjaman->jumlah_pengajuan) }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Jumlah disetujui</div>
                    <div>{{ $pinjaman->jumlah_disetujui !== null ? $rp($pinjaman->jumlah_disetujui) : '-' }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Bunga flat / bulan</div>
                    <div>{{ rtrim(rtrim(number_format((float) $pinjaman->bunga_persen, 2, ',', '.'), '0'), ',') }}%</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">Tenor</div>
                    <div>{{ $pinjaman->tenor_bulan }} bulan</div>
                </div>
                @if($pinjaman->keperluan)
                    <div class="col-12">
                        <div class="text-muted small">Keperluan</div>
                        <div>{{ $pinjaman->keperluan }}</div>
                    </div>
                @endif
                @if($pinjaman->catatan)
                    <div class="col-12">
                        <div class="text-muted small">Catatan</div>
                        <div>{{ $pinjaman->catatan }}</div>
                    </div>
                @endif
                @if($pinjaman->penyetuju)
                    <div class="col-12 text-muted small">
                        Diproses oleh {{ $pinjaman->penyetuju->name }}
                        @if($pinjaman->tanggal_disetujui) pada {{ $pinjaman->tanggal_disetujui->format('d-m-Y') }} @endif
                    </div>
                @endif
                @if($pinjaman->tanggal_pencairan)
                    <div class="col-12 text-muted small">
                        Dicairkan {{ $pinjaman->pencair ? 'oleh '.$pinjaman->pencair->name : '' }}
                        pada {{ $pinjaman->tanggal_pencairan->format('d-m-Y') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Persetujuan & pencairan --}}
    @if(in_array($pinjaman->status, ['diajukan', 'disetujui'], true))
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5>Simulasi {{ $pinjaman->status === 'disetujui' ? 'pinjaman' : 'pengajuan' }}</h5>
                <p class="mb-3">
                    Angsuran &plusmn; {{ $rp($simulasi['jadwal'][0]) }} x {{ $pinjaman->tenor_bulan }} bulan;
                    total bunga {{ $rp($simulasi['total_bunga']) }}; total pengembalian {{ $rp($simulasi['total_tagihan']) }}.
                </p>

                @if($pinjaman->status === 'diajukan')
                    @if($bolehSetujui)
                        <div class="row g-3">
                            <div class="col-md-6">
                                <form method="POST" action="{{ route('pinjaman.approve', $pinjaman) }}">
                                    @csrf
                                    <label class="form-label">Jumlah disetujui (Rp)</label>
                                    <input type="number" name="jumlah_disetujui" min="100000" step="1000"
                                           max="{{ (int) $pinjaman->jumlah_pengajuan }}"
                                           value="{{ old('jumlah_disetujui', (int) $pinjaman->jumlah_pengajuan) }}"
                                           class="form-control mb-2" required>
                                    <input type="text" name="catatan" class="form-control mb-2" placeholder="Catatan (opsional)" maxlength="500">
                                    <button class="btn btn-success">Setujui</button>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <form method="POST" action="{{ route('pinjaman.reject', $pinjaman) }}"
                                      onsubmit="return confirm('Tolak pengajuan ini?')">
                                    @csrf
                                    <label class="form-label">Alasan penolakan</label>
                                    <input type="text" name="catatan" class="form-control mb-2" maxlength="500" required>
                                    <button class="btn btn-outline-danger">Tolak</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="text-muted">Menunggu persetujuan pengurus.</div>
                    @endif
                @else
                    @if($bolehCairkan)
                        <form method="POST" action="{{ route('pinjaman.cairkan', $pinjaman) }}"
                              onsubmit="return confirm('Cairkan dana {{ $rp($pinjaman->jumlah_disetujui) }} sekarang? Jadwal angsuran akan dibuat.')">
                            @csrf
                            <button class="btn btn-primary"><i class="bi bi-cash-stack"></i> Cairkan Dana</button>
                        </form>
                    @else
                        <div class="text-muted">Disetujui, menunggu pencairan dana oleh pengurus.</div>
                    @endif
                @endif
            </div>
        </div>
    @endif

    {{-- Jadwal angsuran --}}
    @if($pinjaman->angsuran->isNotEmpty())
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0">Jadwal Angsuran</h5>
                    <div class="small text-muted">
                        Dibayar {{ $rp($pinjaman->totalDibayar()) }} dari {{ $rp($pinjaman->totalTagihan()) }}
                        &middot; sisa {{ $rp($pinjaman->sisaTagihan()) }}
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>Ke</th>
                                <th>Jatuh tempo</th>
                                <th>Pokok</th>
                                <th>Bunga</th>
                                <th>Tagihan</th>
                                <th>Dibayar</th>
                                <th>Tgl bayar</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pinjaman->angsuran as $a)
                                <tr>
                                    <td>{{ $a->angsuran_ke }}</td>
                                    <td>{{ $a->jatuh_tempo->format('d-m-Y') }}</td>
                                    <td>{{ $rp($a->pokok) }}</td>
                                    <td>{{ $rp($a->bunga) }}</td>
                                    <td>{{ $rp($a->jumlah_tagihan) }}</td>
                                    <td>{{ $a->jumlah_bayar > 0 ? $rp($a->jumlah_bayar) : '-' }}</td>
                                    <td>{{ $a->tanggal_bayar?->format('d-m-Y H:i') ?? '-' }}</td>
                                    <td>
                                        @if($a->status === 'lunas')
                                            <span class="badge bg-success">Lunas</span>
                                        @elseif($a->terlambat())
                                            <span class="badge bg-danger">Terlambat</span>
                                        @else
                                            <span class="badge bg-secondary">Belum bayar</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($bolehBayar && $pinjaman->status === 'dicairkan' && $angsuranBerikut?->id === $a->id)
                                            <form method="POST" action="{{ route('pinjaman.bayar', [$pinjaman, $a]) }}"
                                                  onsubmit="return confirm('Catat pembayaran angsuran ke-{{ $a->angsuran_ke }}?')">
                                                @csrf
                                                <button class="btn btn-sm btn-primary">Catat bayar</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Riwayat pembayaran tersimpan (rincian pokok & bunga per transaksi) --}}
    @php($riwayat = $pinjaman->angsuran->flatMap(fn ($a) => $a->pembayaran->map(fn ($p) => [$a, $p]))->sortBy(fn ($x) => $x[1]->tanggal_bayar))
    @if($pinjaman->angsuran->isNotEmpty())
        <div class="card shadow-sm mt-4">
            <div class="card-body">
                <h5 class="mb-3">Riwayat Pembayaran</h5>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th>Angsuran ke</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Pokok</th>
                                <th class="text-end">Bunga</th>
                                <th>Petugas</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($riwayat as [$a, $p])
                                <tr>
                                    <td class="small">{{ $p->kode_pembayaran }}</td>
                                    <td>{{ $p->tanggal_bayar->format('d-m-Y H:i') }}</td>
                                    <td>{{ $a->angsuran_ke }}</td>
                                    <td class="text-end">{{ $rp($p->jumlah_bayar) }}</td>
                                    <td class="text-end">{{ $rp($p->pokok_dibayar) }}</td>
                                    <td class="text-end">{{ $rp($p->bunga_dibayar) }}</td>
                                    <td>{{ $p->petugas?->name ?? '-' }}</td>
                                    <td>{{ $p->keterangan ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted">Belum ada pembayaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
