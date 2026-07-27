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
    const BORDER_COLOR = 'CCCCCC';

    /**
     * @param iterable $records  Accepts Collection or LazyCollection (DB::cursor)
     */
    public function __construct(iterable $records, string $assemblyName)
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

    /**
     * Transform each DB row to a flat array.
     * Uses LazyCollection::map() so rows are transformed one at a time,
     * then collect() materialises into a Collection for Maatwebsite.
     * This avoids holding both the raw DB rows AND the mapped rows in memory
     * simultaneously — only one copy at a time.
     */
    public function collection(): Collection
    {
        $index = 0;

        // Works for both Collection and LazyCollection (returned by DB::cursor)
        return collect(
            (function ($records) use (&$index) {
                foreach ($records as $row) {
                    $index++;
                    $cleanAddress = 'N/A';
                    if (!empty($row->address)) {
                        $cleanAddress = str_replace(["\r\n", "\r", "\n", "\t"], ', ', (string) $row->address);
                        $cleanAddress = preg_replace('/\s+/', ' ', $cleanAddress);
                        $cleanAddress = preg_replace('/\s*,\s*/', ', ', $cleanAddress);
                        $cleanAddress = trim($cleanAddress, " \t\n\r\0\x0B,");
                        if (empty($cleanAddress)) {
                            $cleanAddress = 'N/A';
                        }
                    }

                    yield [
                        $index,
                        (string) ($row->app_serial    ?? 'N/A'),
                        (string) ($row->member_name    ?? 'N/A'),
                        (string) ($row->mobile_no      ?? 'N/A'),
                        (string) ($row->district_name  ?? 'N/A'),
                        (string) ($row->block_name     ?? 'N/A'),
                        (string) ($row->panchayat_name ?? 'N/A'),
                        $row->lb_data_paid_apy ? 'Yes' : 'No',   // June Paid
                        $row->july_payment      ? 'Yes' : 'No',   // July Paid
                        (string) ($row->beneficiary_status  ?? ''),
                        (string) ($row->applicatation_status ?? ''),
                        $cleanAddress,
                    ];
                }
            })($this->records)
        );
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
                $sheet     = $event->sheet->getDelegate();
                $lastCol   = 'L';
                $highestRow = $sheet->getHighestRow();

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

                // ── Data rows: ONE range-level style call instead of a per-row loop ──
                // Applying styles row-by-row (for $r = 3; ...) on 1-1.5 lakh rows
                // makes ~150,000 separate applyFromArray() calls — the primary cause
                // of slow generation. A single range call replaces all of them.
                if ($highestRow >= 3) {
                    $sheet->getStyle("A3:{$lastCol}{$highestRow}")->applyFromArray([
                        'font'      => ['size' => 9],
                        'borders'   => [
                            'horizontal' => [
                                'borderStyle' => Border::BORDER_HAIR,
                                'color'       => ['argb' => 'FF' . self::BORDER_COLOR],
                            ],
                        ],
                        'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
                    ]);

                    // ── Sl No (A): center ──
                    $sheet->getStyle("A3:A{$highestRow}")
                          ->getAlignment()
                          ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // ── June/July Paid (H, I): center ──
                    $sheet->getStyle("H3:I{$highestRow}")
                          ->getAlignment()
                          ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // ── Address (L): wrap text ──
                    $sheet->getStyle("L3:L{$highestRow}")
                          ->getAlignment()
                          ->setWrapText(true);
                }

                // ── Freeze panes: keep header rows fixed while scrolling ──
                $sheet->freezePane('A3');
            },
        ];
    }
}
