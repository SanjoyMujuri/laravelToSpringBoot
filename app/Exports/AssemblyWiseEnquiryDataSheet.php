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
    protected $districtName;
    protected $blockName;
    protected $gpWardName;

    const HEADER_BG    = '8B1A1A';  // dark red matching PDF
    const HEADER_FONT  = 'FFFFFF';
    const BORDER_COLOR = 'CCCCCC';

    /**
     * @param iterable $records  Accepts Collection or LazyCollection (DB::cursor)
     */
    public function __construct(
        iterable $records,
        string $assemblyName,
        string $districtName = '',
        string $blockName = 'ALL',
        string $gpWardName = 'ALL'
    ) {
        $this->records      = $records;
        $this->assemblyName = $assemblyName;
        $this->districtName = $districtName;
        $this->blockName    = $blockName;
        $this->gpWardName   = $gpWardName;
    }

    public function title(): string
    {
        return 'Beneficiary Data';
    }

    public function headings(): array
    {
        $reportTitle  = 'Enquiry Queue Report For Annapurna Yojana';
        $districtLine = 'District: ' . ($this->districtName ?: 'ALL');
        $blockGpLine  = 'Block/Municipality: ' . ($this->blockName ?: 'ALL') . ' | GP/Ward: ' . ($this->gpWardName ?: 'ALL');

        return [
            // Row 1: Title
            [$reportTitle, '', '', '', '', '', '', '', '', '', ''],
            // Row 2: District
            [$districtLine, '', '', '', '', '', '', '', '', '', ''],
            // Row 3: Block/GP Info
            [$blockGpLine, '', '', '', '', '', '', '', '', '', ''],
            // Row 4: Column headers matching user image
            [
                'Sl. No.',
                'ApplicationNo.',
                'Applicant Name',
                'Mobile',
                'EPIC No.',
                'Assembly Constituency No.',
                'June Paid',
                'July Paid',
                'Beneficiary Status',
                'Applicatation Status',
                'Address',
            ],
        ];
    }

    /**
     * Transform each DB row to a flat array.
     */
    public function collection(): Collection
    {
        $index = 0;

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
                        (string) ($row->app_serial                 ?? 'N/A'),
                        (string) ($row->member_name                ?? 'N/A'),
                        (string) ($row->mobile_no                  ?? 'N/A'),
                        (string) ($row->epic_no                    ?? 'N/A'),
                        (string) ($row->assembly_constituency_no   ?? 'N/A'),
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
            'E' => 16,  // EPIC No.
            'F' => 22,  // Assembly Constituency No.
            'G' => 11,  // June Paid
            'H' => 11,  // July Paid
            'I' => 20,  // Beneficiary Status
            'J' => 24,  // Applicatation Status
            'K' => 40,  // Address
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
                $lastCol   = 'K';
                $highestRow = $sheet->getHighestRow();

                // ── Row 1: Merged Title ──
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 12,
                        'name'  => 'Arial',
                        'color' => ['argb' => 'FF000000'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(20);

                // ── Row 2: Merged District ──
                $sheet->mergeCells("A2:{$lastCol}2");
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 11,
                        'name'  => 'Arial',
                        'color' => ['argb' => 'FF000000'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(18);

                // ── Row 3: Merged Block & GP ──
                $sheet->mergeCells("A3:{$lastCol}3");
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 11,
                        'name'  => 'Arial',
                        'color' => ['argb' => 'FF000000'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(3)->setRowHeight(18);

                // ── Row 4: Column Headers ──
                $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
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
                $sheet->getRowDimension(4)->setRowHeight(30);

                // ── Data rows starting from Row 5 ──
                if ($highestRow >= 5) {
                    $sheet->getStyle("A5:{$lastCol}{$highestRow}")->applyFromArray([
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
                    $sheet->getStyle("A5:A{$highestRow}")
                          ->getAlignment()
                          ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // ── June/July Paid (G, H): center ──
                    $sheet->getStyle("G5:H{$highestRow}")
                          ->getAlignment()
                          ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // ── Address (K): wrap text ──
                    $sheet->getStyle("K5:K{$highestRow}")
                          ->getAlignment()
                          ->setWrapText(true);
                }

                // ── Freeze panes: keep header rows fixed while scrolling ──
                $sheet->freezePane('A5');
            },
        ];
    }
}
