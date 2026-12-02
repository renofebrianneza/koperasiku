<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LaporanPinjamanExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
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
            'Tanggal Pengajuan', 'No Anggota', 'Nama Anggota', 'Jumlah Pengajuan', 'Jumlah Disetujui',
            'Bunga (%)', 'Tenor (Bulan)', 'Status', 'Total Tagihan', 'Total Dibayar',
        ];
    }

    public function map($row): array
    {
        return [
            $row->created_at?->format('d-m-Y'),
            $row->anggota->no_anggota ?? '-',
            $row->anggota->nama ?? '-',
            (float) $row->jumlah_pengajuan,
            (float) ($row->jumlah_disetujui ?? 0),
            (float) $row->bunga_persen,
            $row->tenor_bulan,
            ucfirst($row->status),
            (float) ($row->total_tagihan ?? 0),
            (float) ($row->total_dibayar ?? 0),
        ];
    }
}
