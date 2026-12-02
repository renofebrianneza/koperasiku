<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Angsuran</title>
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
    <p><strong>LAPORAN ANGSURAN</strong></p>
    <p class="sub">
        Periode (tanggal jatuh tempo):
        @if($mulai || $akhir)
            {{ $mulai ? \Carbon\Carbon::parse($mulai)->format('d-m-Y') : 'awal' }}
            s/d {{ $akhir ? \Carbon\Carbon::parse($akhir)->format('d-m-Y') : 'sekarang' }}
        @else
            Semua waktu
        @endif
    </p>

    <table class="rekap">
        <tr><td>Jumlah angsuran</td><td>: {{ number_format($rekap->jumlah_transaksi ?? 0) }}</td></tr>
        <tr><td>Total tagihan</td><td>: Rp {{ number_format($rekap->total_tagihan ?? 0, 0, ',', '.') }}</td></tr>
        <tr><td>Total pembayaran</td><td>: Rp {{ number_format($rekap->total_bayar ?? 0, 0, ',', '.') }}</td></tr>
        <tr><td>Sisa tagihan</td><td>: Rp {{ number_format($rekap->total_sisa ?? 0, 0, ',', '.') }}</td></tr>
        <tr><td>Angsuran terlambat</td><td>: {{ number_format($rekap->jumlah_terlambat ?? 0) }}</td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Anggota</th>
                <th>Pinjaman</th>
                <th>Ke</th>
                <th>Jatuh Tempo</th>
                <th>Tagihan</th>
                <th>Dibayar</th>
                <th>Tgl Bayar</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->pinjaman->anggota->nama ?? '-' }}</td>
                <td>#{{ $item->pinjaman_id }}</td>
                <td>{{ $item->angsuran_ke }} / {{ $item->pinjaman->tenor_bulan ?? '-' }}</td>
                <td>{{ $item->jatuh_tempo?->format('d-m-Y') }}</td>
                <td class="text-right">Rp {{ number_format($item->jumlah_tagihan, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($item->jumlah_bayar, 0, ',', '.') }}</td>
                <td>{{ $item->tanggal_bayar?->format('d-m-Y') ?? '-' }}</td>
                <td>{{ $item->status === 'lunas' ? 'Lunas' : ($item->terlambat() ? 'Terlambat' : 'Belum bayar') }}</td>
            </tr>
            @empty
            <tr><td colspan="9" style="text-align:center">Data tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p style="text-align:right; margin-top:24px;">Dicetak pada: {{ now()->format('d-m-Y H:i') }}</p>
</body>
</html>
