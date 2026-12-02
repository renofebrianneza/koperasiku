{{-- Kop laporan: hanya tampil saat dicetak. Variabel: $judul, $dari, $sampai, $labelPeriode (mis. "Tanggal pengajuan") --}}
<div class="print-only text-center mb-3">
    <h4 class="mb-0 fw-bold">KOPERASIKU</h4>
    <h5 class="mb-1">{{ $judul }}</h5>
    <div class="small">
        Periode ({{ $labelPeriode }}):
        @if($dari || $sampai)
            {{ $dari ? \Carbon\Carbon::parse($dari)->format('d-m-Y') : 'awal' }}
            s/d
            {{ $sampai ? \Carbon\Carbon::parse($sampai)->format('d-m-Y') : 'sekarang' }}
        @else
            Semua waktu
        @endif
    </div>
    <div class="small text-muted">Dicetak {{ now()->format('d-m-Y H:i') }} oleh {{ auth()->user()->name }}</div>
    <hr>
</div>
