<?php

namespace App\Exports;

use App\Models\Angsuran;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LaporanAngsuranExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(private Collection $data)
    {
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'Jatuh Tempo', 'No Anggota', 'Nama Anggota', 'Pinjaman', 'Angsuran Ke',
            'Jumlah Tagihan', 'Pokok', 'Bunga', 'Jumlah Bayar', 'Tanggal Bayar', 'Status',
        ];
    }

    public function map($row): array
    {
        $status = $row->status === Angsuran::STATUS_LUNAS
            ? 'Lunas'
            : ($row->terlambat() ? 'Terlambat' : 'Belum bayar');

        return [
            $row->jatuh_tempo?->format('d-m-Y'),
            $row->pinjaman->anggota->no_anggota ?? '-',
            $row->pinjaman->anggota->nama ?? '-',
            '#'.$row->pinjaman_id,
            $row->angsuran_ke,
            (float) $row->jumlah_tagihan,
            (float) $row->pokok,
            (float) $row->bunga,
            (float) $row->jumlah_bayar,
            $row->tanggal_bayar?->format('d-m-Y'),
            $status,
        ];
    }
}
