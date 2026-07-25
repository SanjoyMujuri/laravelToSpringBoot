<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Maatwebsite\Excel\Events\AfterSheet;

class AssemblyWiseEnquiryDataSheet implements FromCollection, WithTitle, WithHeadings, WithStyles, WithColumnWidths, WithStrictNullComparison, WithEvents
{
    protected $records;
    protected $assemblyName;

    const HEADER_BG    = '8B1A1A';  // dark red matching PDF
    const HEADER_FONT  = 'FFFFFF';
    const ALT_ROW_BG   = 'FDF5F5';  // very light pink alternate row
    const BORDER_COLOR = 'CCCCCC';

    public function __construct(Collection $records, string $assemblyName)
    {
        $this->records      = $records;
        $this->assemblyName = $assemblyName;
    }

    public function title(): string
    {
        return 'Beneficiary Data';
    }

    public function headings(): array
    {
        return [
            // Row 1: Report heading merged across all columns
            ['ANNAPURNA SCHEME - CONSTITUENCY REPORT', '', '', '', '', '', '', '', '', '', ''],
            // Row 2: Column headers matching PDF image 2
            [
                'Sl. No.',
                'ApplicationNo.',
                'Applicant Name',
                'Mobile',
                'District',
                'Block/Mun.',
                'GP/Ward',
                'June Paid',
                'July Paid',
                'Beneficiary Status',
                'Application Status',
                'Address',
            ],
        ];
    }

    public function collection(): Collection
    {
        $index = 0;
        return $this->records->map(function ($row) use (&$index) {
            $index++;

            // Derived: beneficiary_status
            $beneficiaryStatus = $row->beneficiary_status ?? '';

            // Derived: application_status (applicatation_status in query)
            $applicationStatus = $row->applicatation_status ?? '';

            // June Paid = lb_data_paid_apy
            $junePaid = $row->lb_data_paid_apy ? 'Yes' : 'No';
            $julyPaid = $row->july_payment      ? 'Yes' : 'No';

            return [
                $index,
                (string) ($row->app_serial     ?? 'N/A'),
                (string) ($row->member_name     ?? 'N/A'),
                (string) ($row->mobile_no       ?? 'N/A'),
                (string) ($row->district_name   ?? 'N/A'),
                (string) ($row->block_name      ?? 'N/A'),
                (string) ($row->panchayat_name  ?? 'N/A'),
                $junePaid,
                $julyPaid,
                (string) $beneficiaryStatus,
                (string) $applicationStatus,
                (string) ($row->address         ?? 'N/A'),
            ];
        });
    }

    public function columnWidths(): array
    {
        return [
            'A' => 7,   // Sl. No.
            'B' => 16,  // ApplicationNo.
            'C' => 22,  // Applicant Name
            'D' => 14,  // Mobile
            'E' => 20,  // District
            'F' => 18,  // Block/Mun.
            'G' => 18,  // GP/Ward
            'H' => 11,  // June Paid
            'I' => 11,  // July Paid
            'J' => 20,  // Beneficiary Status
            'K' => 24,  // Application Status
            'L' => 40,  // Address
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet      = $event->sheet->getDelegate();
                $lastCol    = 'L';
                $totalCols  = 12;

                // ── Row 1: merged heading ──
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 14,
                        'color' => ['argb' => 'FF' . self::HEADER_BG],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);

                // ── Row 2: column headers ──
                $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 9,
                        'color' => ['argb' => 'FF' . self::HEADER_FONT],
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FF' . self::HEADER_BG],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'wrapText'   => true,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['argb' => 'FFFFFFFF'],
                        ],
                    ],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(30);

                // ── Data rows: alternate row shading + borders ──
                $highestRow = $sheet->getHighestRow();

                for ($r = 3; $r <= $highestRow; $r++) {
                    $bgColor = ($r % 2 === 0) ? self::ALT_ROW_BG : 'FFFFFF';
                    $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                        'fill' => [
                            'fillType'   => Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'FF' . $bgColor],
                        ],
                        'font' => ['size' => 9],
                        'borders' => [
                            'bottom' => [
                                'borderStyle' => Border::BORDER_HAIR,
                                'color'       => ['argb' => 'FF' . self::BORDER_COLOR],
                            ],
                        ],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_TOP,
                        ],
                    ]);
                }

                // ── Address column (L): wrap text ──
                if ($highestRow >= 3) {
                    $sheet->getStyle("L3:L{$highestRow}")->getAlignment()->setWrapText(true);
                }

                // ── Sl No column (A): center aligned ──
                if ($highestRow >= 3) {
                    $sheet->getStyle("A3:A{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // ── June/July Paid columns (H, I): center aligned ──
                if ($highestRow >= 3) {
                    $sheet->getStyle("H3:I{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // ── Freeze panes: keep header rows fixed while scrolling ──
                $sheet->freezePane('A3');
            },
        ];
    }
}
