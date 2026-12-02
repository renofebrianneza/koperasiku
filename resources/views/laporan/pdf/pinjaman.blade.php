<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pinjaman</title>
    <style>
        body { font-family: sans-serif; font-size: 10px; }
        h2, p { text-align: center; margin: 0; }
        .sub { margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #444; padding: 5px; }
        th { background: #ddd; }
        .text-right { text-align: right; }
        .rekap td { border: 0; padding: 2px 4px; }
        .rekap { width: auto; margin-top: 10px; }
    </style>
</head>
<body>
    <h2>KOPERASIKU</h2>
    <p><strong>LAPORAN PINJAMAN</strong></p>
    <p class="sub">
        Periode (tanggal pengajuan):
        @if($mulai || $akhir)
            {{ $mulai ? \Carbon\Carbon::parse($mulai)->format('d-m-Y') : 'awal' }}
            s/d {{ $akhir ? \Carbon\Carbon::parse($akhir)->format('d-m-Y') : 'sekarang' }}
        @else
            Semua waktu
        @endif
    </p>

    <table class="rekap">
        <tr><td>Jumlah transaksi</td><td>: {{ number_format($rekap->jumlah_transaksi ?? 0) }}</td></tr>
        <tr><td>Total pengajuan</td><td>: Rp {{ number_format($rekap->total_pengajuan ?? 0, 0, ',', '.') }}</td></tr>
        <tr><td>Total disetujui</td><td>: Rp {{ number_format($rekap->total_disetujui ?? 0, 0, ',', '.') }}</td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Anggota</th>
                <th>Jumlah Pengajuan</th>
                <th>Jumlah Disetujui</th>
                <th>Tenor</th>
                <th>Bunga</th>
                <th>Total Tagihan</th>
                <th>Dibayar</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->created_at?->format('d-m-Y') }}</td>
                <td>{{ $item->anggota->nama ?? '-' }}</td>
                <td class="text-right">Rp {{ number_format($item->jumlah_pengajuan, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($item->jumlah_disetujui ?? 0, 0, ',', '.') }}</td>
                <td>{{ $item->tenor_bulan }} bln</td>
                <td>{{ (float) $item->bunga_persen }}%</td>
                <td class="text-right">Rp {{ number_format($item->total_tagihan ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($item->total_dibayar ?? 0, 0, ',', '.') }}</td>
                <td>{{ ucfirst($item->status) }}</td>
            </tr>
            @empty
            <tr><td colspan="10" style="text-align:center">Data tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p style="text-align:right; margin-top:24px;">Dicetak pada: {{ now()->format('d-m-Y H:i') }}</p>
</body>
</html>
