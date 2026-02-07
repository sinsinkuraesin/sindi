<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class IkmExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithCustomStartCell, WithEvents
{
    protected $rows;
    private $rowNumber = 0;

    public function __construct($rows)
    {
        $this->rows = $rows;
    }

    public function collection()
    {
        return $this->rows;
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function headings(): array
    {
        return [
            'No.',
            'Tanggal Input',
            'Nama Pemilik',
            'Alamat Domisili',
            'Badan Usaha',
            'Nama Perusahaan',
            'Alamat Usaha',
            'Kecamatan',
            'No. Telpon',
            'Email',
            'Produk',
            'Jenis Industri',
            'Skala',
            'Jumlah Tenaga Kerja',
            'NIB',
            'NPWP',
            'KBLI',
            'Merk',
            'Halal',
            'SNI',
            'SPP-IRT'
        ];
    }

    public function map($ikm): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $ikm->tgl_input ? Carbon::parse($ikm->tgl_input)->format('d/m/Y') : '-',
            $ikm->nm_pemilik ?? '-',
            $ikm->alamatpm ?? '-',
            $ikm->nama_usaha ?? '-',
            $ikm->nm_perusahaan ?? '-',
            $ikm->alamatpr ?? '-',
            $ikm->nama_kec ?? '-',
            $ikm->telp ?? '-',
            $ikm->email ?? '-',
            $ikm->produk ?? '-',
            $ikm->industri?->nama_industri ?? '-',
            $ikm->skala ?? '-',
            ($ikm->jml_tk ?? 0) . ' Orang',
            $ikm->nib ?? '-',
            $ikm->npwp ?? '-',
            $ikm->kbli ?? '-',
            $ikm->merk ?? '-',
            $ikm->halal ?? '-',
            $ikm->sni ?? '-',
            $ikm->sppirt ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Mengatur agar seluruh area data (A6 sampai U1000) rapi
        return [
            // Baris Judul Tabel (Baris 6) Tebal & Center
            6 => [
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            // Area Isi Data
            'A7:U1000' => [
                'alignment' => [
                    'wrapText' => true, // Teks panjang otomatis ke bawah
                    'vertical' => Alignment::VERTICAL_TOP, // Teks mulai dari atas sel
                ],
            ],
            // Khusus Kolom No (A) dan Tanggal (B) agar rata tengah
            'A7:B1000' => [
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = 'U';

                // Setting KOP Surat
                foreach (['A1', 'A2', 'A3', 'A4'] as $cell) {
                    $range = "{$cell}:{$lastColumn}" . substr($cell, 1);
                    $sheet->mergeCells($range);
                    $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->setCellValue('A1', 'DINAS KOPERASI, USAHA KECIL, MENEGAH, PERDAGANGAN DAN PERINDUSTRIAN');
                $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true);

                $sheet->setCellValue('A2', 'KOTA CIREBON');
                $sheet->getStyle('A2')->getFont()->setSize(14)->setBold(true);

                $sheet->setCellValue('A3', 'DATA IKM - SISTEM SINDI (Sistem Informasi Data Industri)');
                $sheet->getStyle('A3')->getFont()->setSize(12)->setBold(true);

                $sheet->setCellValue('A4', 'Tanggal Unduh: ' . now()->format('d/m/Y'));

                // Garis Bawah KOP
                $sheet->getStyle("A5:{$lastColumn}5")->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                // Opsi tambahan: Mengunci Baris Header (Freeze Pane) agar saat scroll data, header tetap kelihatan
                $sheet->freezePane('A7');
            },
        ];
    }

    public function columnFormats(): array
    {
        return [
            // Kolom N (NIB) dan O (NPWP) dipaksa jadi TEXT
            'N' => NumberFormat::FORMAT_TEXT,
            'O' => NumberFormat::FORMAT_TEXT,
            'P' => NumberFormat::FORMAT_TEXT, // KBLI juga
        ];
    }
}
