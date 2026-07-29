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
    protected $districtName;
    protected $blockName;
    protected $gpWardName;
    protected $assemblyName;

    const HEADER_BG    = '8B1A1A'; // Dark red header
    const HEADER_FONT  = 'FFFFFF';
    const BORDER_COLOR = 'CCCCCC';

    /**
     * @param iterable $records       Accepts Collection or LazyCollection (DB::cursor)
     * @param string   $districtName  Resolved district name
     * @param string   $blockName     Resolved block/municipality name
     * @param string   $gpWardName    Resolved GP/ward name
     * @param string   $assemblyName  Resolved assembly name
     */
    public function __construct(
        iterable $records,
        string $districtName = 'ALL',
        string $blockName    = 'ALL',
        string $gpWardName   = 'ALL',
        string $assemblyName = 'ALL'
    ) {
        $this->records      = $records;
        $this->districtName = $districtName;
        $this->blockName    = $blockName;
        $this->gpWardName   = $gpWardName;
        $this->assemblyName = $assemblyName;
    }

    public function title(): string
    {
        return 'Beneficiary Data';
    }

    /**
     * Returns the top header rows followed by the column header row.
     * Row 1: Report title
     * Row 2: District
     * Row 3: Block/Municipality | GP/Ward
     * Row 4: Column headers
     */
    public function headings(): array
    {
        $blank = array_fill(0, 10, ''); // 10 empty cells to pad to 11 columns

        return [
            // Row 1 – Title
            array_merge(['Applicant List For Annapurna Yojana'], $blank),
            // Row 2 – District
            array_merge(['District: ' . ($this->districtName ?: 'ALL')], $blank),
            // Row 3 – Block & GP/Ward
            array_merge([
                'Block/Municipality: ' . ($this->blockName ?: 'ALL') . ' | GP/Ward: ' . ($this->gpWardName ?: 'ALL'),
            ], $blank),
            // Row 4 – Column headers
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
     * Transform each DB row into a flat array for the spreadsheet.
     */
    public function collection(): Collection
    {
        $index   = 0;
        $records = $this->records;

        return collect(
            (function () use ($records, &$index) {
                foreach ($records as $row) {
                    $index++;

                    // Application serial (prefix district code if not already present)
                    $appSerialDisplay = 'N/A';
                    if (!empty($row->app_serial)) {
                        $appSerialStr = (string) $row->app_serial;
                        $distStr      = isset($row->lgd_district_code) ? (string) $row->lgd_district_code : '';
                        $fullSerial   = ($distStr && !str_starts_with($appSerialStr, $distStr))
                            ? $distStr . $appSerialStr
                            : $appSerialStr;
                        $appSerialDisplay = $fullSerial;
                    }

                    // Clean address
                    $cleanAddress = 'N/A';
                    if (!empty($row->address)) {
                        $cleaned = str_replace(["\r\n", "\r", "\n", "\t"], ', ', (string) $row->address);
                        $cleaned = preg_replace('/\s+/', ' ', $cleaned);
                        $cleaned = preg_replace('/\s*,\s*/', ', ', $cleaned);
                        $cleaned = trim($cleaned, " \t\n\r\0\x0B,");
                        $cleanAddress = $cleaned ?: 'N/A';
                    }

                    // Boolean display
                    $boolVal = fn($v) => in_array($v, [true, 't', 'true', 1, '1'], true) ? 'Yes' : 'No';

                    yield [
                        $index,
                        $appSerialDisplay,
                        (string) ($row->member_name              ?? 'N/A'),
                        (string) ($row->mobile_no                ?? 'N/A'),
                        (string) ($row->epic_no                  ?? 'N/A'),
                        (string) ($row->assembly_constituency_no ?? 'N/A'),
                        $boolVal($row->lb_data_paid_apy ?? false), // June Paid
                        $boolVal($row->july_payment     ?? false), // July Paid
                        (string) ($row->beneficiary_status   ?? ''),
                        (string) ($row->applicatation_status ?? ''),
                        $cleanAddress,
                    ];
                }
            })()
        );
    }

    public function columnWidths(): array
    {
        return [
            'A' => 7,   // Sl. No.
            'B' => 18,  // ApplicationNo.
            'C' => 24,  // Applicant Name
            'D' => 14,  // Mobile
            'E' => 16,  // EPIC No.
            'F' => 26,  // Assembly Constituency No.
            'G' => 11,  // June Paid
            'H' => 11,  // July Paid
            'I' => 22,  // Beneficiary Status
            'J' => 26,  // Applicatation Status
            'K' => 42,  // Address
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
                $lastCol    = 'K';
                $highestRow = $sheet->getHighestRow();

                // Rows 1–3: merge and style heading rows
                $rowStyles = [
                    1 => ['size' => 13, 'height' => 22],
                    2 => ['size' => 11, 'height' => 18],
                    3 => ['size' => 11, 'height' => 18],
                ];
                foreach ($rowStyles as $row => $cfg) {
                    $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
                    $sheet->getStyle("A{$row}")->applyFromArray([
                        'font' => [
                            'bold'  => true,
                            'size'  => $cfg['size'],
                            'name'  => 'Arial',
                            'color' => ['argb' => 'FF000000'],
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                    $sheet->getRowDimension($row)->setRowHeight($cfg['height']);
                }

                // Row 4: column header row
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

                // Rows 5+: data rows
                if ($highestRow >= 5) {
                    $sheet->getStyle("A5:{$lastCol}{$highestRow}")->applyFromArray([
                        'font'    => ['size' => 9],
                        'borders' => [
                            'horizontal' => [
                                'borderStyle' => Border::BORDER_HAIR,
                                'color'       => ['argb' => 'FF' . self::BORDER_COLOR],
                            ],
                        ],
                        'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
                    ]);

                    // Sl. No. — centre
                    $sheet->getStyle("A5:A{$highestRow}")
                          ->getAlignment()
                          ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // June Paid / July Paid — centre
                    $sheet->getStyle("G5:H{$highestRow}")
                          ->getAlignment()
                          ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Address — wrap text
                    $sheet->getStyle("K5:K{$highestRow}")
                          ->getAlignment()
                          ->setWrapText(true);
                }

                // Freeze header rows so they stay visible while scrolling
                $sheet->freezePane('A5');
            },
        ];
    }
}

