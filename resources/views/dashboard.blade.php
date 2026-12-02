@extends('layouts.koperasi')

@section('title', 'Dashboard')

@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $tanggal = now()->locale('id')->translatedFormat('l, d F Y');
@endphp

@section('content')
<style>
    .dash-banner { background: linear-gradient(120deg, #0d6efd 0%, #4f46e5 100%); color: #fff; border-radius: 10px;
                   position: relative; overflow: hidden; }
    .dash-banner .bi-bank2 { position: absolute; right: 24px; top: 50%; transform: translateY(-50%); font-size: 6rem; opacity: .15; }
    .progress { height: 10px; border-radius: 6px; }
</style>

<div class="container-fluid py-4 px-4">

    {{-- Banner sambutan --}}
    <div class="dash-banner shadow-sm p-4 mb-4">
        <div class="small opacity-75">{{ $tanggal }}</div>
        <h3 class="mb-1">Selamat datang, {{ auth()->user()->name }}!</h3>
        <div class="opacity-75">
            @if($mode === 'pengelola')
                Berikut ringkasan kondisi koperasi hari ini.
            @else
                Berikut ringkasan simpanan dan pinjaman Anda.
            @endif
        </div>
        <i class="bi bi-bank2"></i>
    </div>

@if($mode === 'pengelola')

    {{-- Kartu utama --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <a href="{{ route('anggota.index') }}" class="stat-card bg-stat-blue h-100">
                <div class="num">{{ $stat['anggota_aktif'] }}</div>
                <div class="label">Anggota Aktif</div>
                <div class="sub">dari {{ $stat['anggota_total'] }} anggota terdaftar</div>
                <i class="bi bi-people-fill stat-icon"></i>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('simpanan.index') }}" class="stat-card bg-stat-green h-100">
                <div class="num num-sm">{{ $rp($stat['total_simpanan']) }}</div>
                <div class="label">Total Simpanan</div>
                <div class="sub">sudah terverifikasi</div>
                <i class="bi bi-wallet2 stat-icon"></i>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('pinjaman.index', ['status' => 'dicairkan']) }}" class="stat-card bg-stat-indigo h-100">
                <div class="num">{{ $stat['pinjaman_berjalan'] }}</div>
                <div class="label">Pinjaman Berjalan</div>
                <div class="sub">sisa tagihan {{ $rp($stat['sisa_pinjaman']) }}</div>
                <i class="bi bi-cash-stack stat-icon"></i>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('angsuran.index', ['status' => 'terlambat']) }}"
               class="stat-card {{ $stat['angsuran_terlambat'] > 0 ? 'bg-stat-red' : 'bg-stat-teal' }} h-100">
                <div class="num">{{ $stat['angsuran_terlambat'] }}</div>
                <div class="label">Angsuran Terlambat</div>
                <div class="sub">
                    {{ $stat['angsuran_terlambat'] > 0 ? $rp($stat['nominal_terlambat']).' belum dibayar' : 'Semua angsuran lancar' }}
                </div>
                <i class="bi {{ $stat['angsuran_terlambat'] > 0 ? 'bi-exclamation-triangle' : 'bi-patch-check' }} stat-icon"></i>
            </a>
        </div>
    </div>

    {{-- Perlu tindakan --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <a href="{{ route('pinjaman.index', ['status' => 'diajukan']) }}" class="stat-card bg-stat-orange h-100">
                <div class="num">{{ $stat['pinjaman_diajukan'] }}</div>
                <div class="label">Menunggu Persetujuan</div>
                <div class="sub">pengajuan pinjaman baru</div>
                <i class="bi bi-clock-history stat-icon"></i>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('pinjaman.index', ['status' => 'disetujui']) }}" class="stat-card bg-stat-teal h-100">
                <div class="num">{{ $stat['pinjaman_disetujui'] }}</div>
                <div class="label">Menunggu Pencairan</div>
                <div class="sub">sudah disetujui, dana belum cair</div>
                <i class="bi bi-check-circle stat-icon"></i>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('simpanan.index') }}" class="stat-card bg-stat-gray h-100">
                <div class="num">{{ $stat['simpanan_menunggu'] }}</div>
                <div class="label">Simpanan Menunggu Verifikasi</div>
                <div class="sub">perlu dicek pengurus</div>
                <i class="bi bi-hourglass-split stat-icon"></i>
            </a>
        </div>
    </div>

    {{-- Grafik --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm card-outline h-100">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-bar-chart-line me-1"></i> Simpanan Terverifikasi (6 Bulan Terakhir)</div>
                <div class="card-body">
                    <div style="position: relative; height: 280px"><canvas id="grafikSimpanan"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm card-outline h-100">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-pie-chart me-1"></i> Pinjaman per Status</div>
                <div class="card-body">
                    @if(collect($pinjamanPerStatus)->sum() > 0)
                        <div style="position: relative; height: 280px"><canvas id="grafikStatus"></canvas></div>
                    @else
                        <div class="text-center text-muted py-5">Belum ada data pinjaman.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- Simpanan per jenis --}}
        <div class="col-lg-4">
            @php
                $totalJenis = max(1, collect($simpananPerJenis)->sum());
                $warnaJenis = ['pokok' => 'bg-primary', 'wajib' => 'bg-success', 'sukarela' => 'bg-warning'];
            @endphp
            <div class="card shadow-sm card-outline h-100">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-wallet2 me-1"></i> Komposisi Simpanan</div>
                <div class="card-body">
                    @foreach(['pokok', 'wajib', 'sukarela'] as $j)
                        @php($nilai = (float) ($simpananPerJenis[$j] ?? 0))
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ ucfirst($j) }}</span>
                                <span>{{ $rp($nilai) }} <span class="text-muted">({{ round($nilai / $totalJenis * 100) }}%)</span></span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar {{ $warnaJenis[$j] }}" style="width: {{ round($nilai / $totalJenis * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Jatuh tempo --}}
        <div class="col-lg-8">
            <div class="card shadow-sm card-outline h-100">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                    <span><i class="bi bi-calendar-event me-1"></i> Angsuran Jatuh Tempo (&le; 7 hari) &amp; Terlambat</span>
                    <a href="{{ route('angsuran.index') }}" class="small fw-normal">Lihat semua</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Anggota</th><th>Ke</th><th>Jatuh tempo</th><th class="text-end">Tagihan</th></tr></thead>
                            <tbody>
                                @forelse($jatuhTempo as $a)
                                    <tr>
                                        <td><a href="{{ route('pinjaman.show', $a->pinjaman) }}">{{ $a->pinjaman->anggota?->nama ?? '-' }}</a></td>
                                        <td>{{ $a->angsuran_ke }}</td>
                                        <td>
                                            {{ $a->jatuh_tempo->format('d-m-Y') }}
                                            @if($a->terlambat())<span class="badge bg-danger ms-1">Terlambat</span>@endif
                                        </td>
                                        <td class="text-end">{{ $rp($a->jumlah_tagihan) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4"><i class="bi bi-emoji-smile"></i> Tidak ada angsuran yang mendesak.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Pinjaman terbaru --}}
    <div class="card shadow-sm card-outline">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between">
            <span><i class="bi bi-cash-coin me-1"></i> Pinjaman Terbaru</span>
            <a href="{{ route('pinjaman.index') }}" class="small fw-normal">Lihat semua</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Tanggal</th><th>Anggota</th><th class="text-end">Jumlah</th><th>Tenor</th><th>Status</th><th class="text-center">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($pinjamanTerbaru as $p)
                            <tr>
                                <td>{{ $p->created_at->format('d-m-Y') }}</td>
                                <td class="fw-semibold">{{ $p->anggota?->nama ?? '-' }}</td>
                                <td class="text-end">{{ $rp($p->jumlah_disetujui ?? $p->jumlah_pengajuan) }}</td>
                                <td>{{ $p->tenor_bulan }} Bulan</td>
                                <td><span class="badge {{ $p->badgeClass() }}">{{ ucfirst($p->status) }}</span></td>
                                <td class="text-center">
                                    <a href="{{ route('pinjaman.show', $p) }}" class="btn btn-sm btn-info text-white"><i class="bi bi-eye"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pinjaman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            if (typeof Chart === 'undefined') return;

            const bar = document.getElementById('grafikSimpanan');
            if (bar) {
                new Chart(bar, {
                    type: 'bar',
                    data: {
                        labels: @json($grafik['label']),
                        datasets: [{
                            label: 'Simpanan (Rp)',
                            data: @json($grafik['nilai']),
                            backgroundColor: '#0d6efd',
                            borderRadius: 6,
                            maxBarThickness: 48,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID') } } },
                    },
                });
            }

            const donut = document.getElementById('grafikStatus');
            if (donut) {
                const status = @json($pinjamanPerStatus);
                const urutan = ['diajukan', 'disetujui', 'dicairkan', 'lunas', 'ditolak'];
                const warna = { diajukan: '#ffc107', disetujui: '#0dcaf0', dicairkan: '#0d6efd', lunas: '#198754', ditolak: '#dc3545' };
                new Chart(donut, {
                    type: 'doughnut',
                    data: {
                        labels: urutan.map((s) => s.charAt(0).toUpperCase() + s.slice(1)),
                        datasets: [{ data: urutan.map((s) => Number(status[s] || 0)), backgroundColor: urutan.map((s) => warna[s]), borderWidth: 2 }],
                    },
                    options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
                });
            }
        })();
    </script>

@else
    {{-- Dashboard anggota --}}
    @if(! $anggota)
        <div class="alert alert-info">
            Akun Anda belum terhubung dengan data anggota. Hubungi pengurus dan pastikan email Anda
            ({{ auth()->user()->email }}) terdaftar di data anggota.
        </div>
    @else
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card bg-stat-blue h-100">
                    <div class="num num-sm">{{ $anggota->nama }}</div>
                    <div class="label">Anggota {{ $anggota->no_anggota }}</div>
                    <div class="sub">bergabung {{ $anggota->tanggal_bergabung->format('d-m-Y') }}</div>
                    <i class="bi bi-person-badge stat-icon"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card bg-stat-green h-100">
                    <div class="num num-sm">{{ $rp(collect($simpananPerJenis)->sum()) }}</div>
                    <div class="label">Total Simpanan Saya</div>
                    <div class="sub">
                        Pokok {{ $rp($simpananPerJenis['pokok'] ?? 0) }} &middot; Wajib {{ $rp($simpananPerJenis['wajib'] ?? 0) }}
                        &middot; Sukarela {{ $rp($simpananPerJenis['sukarela'] ?? 0) }}
                    </div>
                    <i class="bi bi-wallet2 stat-icon"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card {{ $angsuranBerikut?->terlambat() ? 'bg-stat-red' : 'bg-stat-indigo' }} h-100">
                    <div class="num num-sm">{{ $rp($sisaPinjaman) }}</div>
                    <div class="label">Sisa Pinjaman</div>
                    <div class="sub">
                        @if($angsuranBerikut)
                            Angsuran berikut {{ $rp($angsuranBerikut->jumlah_tagihan) }}, jatuh tempo {{ $angsuranBerikut->jatuh_tempo->format('d-m-Y') }}
                            @if($angsuranBerikut->terlambat()) (terlambat) @endif
                        @else
                            Tidak ada angsuran berjalan
                        @endif
                    </div>
                    <i class="bi bi-cash-stack stat-icon"></i>
                </div>
            </div>
        </div>

        <div class="card shadow-sm card-outline">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span><i class="bi bi-cash-coin me-1"></i> Riwayat Pinjaman Saya</span>
                <a href="{{ route('transaksi.saya') }}" class="small fw-normal">Lihat semua</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Tanggal</th><th class="text-end">Jumlah</th><th>Tenor</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody>
                            @forelse($riwayatPinjaman as $p)
                                <tr>
                                    <td>{{ $p->created_at->format('d-m-Y') }}</td>
                                    <td class="text-end">{{ $rp($p->jumlah_disetujui ?? $p->jumlah_pengajuan) }}</td>
                                    <td>{{ $p->tenor_bulan }} Bulan</td>
                                    <td><span class="badge {{ $p->badgeClass() }}">{{ ucfirst($p->status) }}</span></td>
                                    <td class="text-center"><a href="{{ route('pinjaman.show', $p) }}" class="btn btn-sm btn-info text-white"><i class="bi bi-eye"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pinjaman.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endif
</div>
@endsection
