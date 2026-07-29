<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use Maatwebsite\Excel\Events\AfterSheet;

class AssemblyWiseEnquirySummarySheet implements FromArray, WithTitle, WithStyles, WithColumnWidths, WithEvents
{
    protected $summaryData;
    protected $assemblyName;
    protected $districtName;
    protected $assemblyNo;
    protected $generatedAt;

    // Dark red brand color matching the PDF: #8B1A1A
    const BRAND_COLOR   = '8B1A1A';
    const BRAND_LIGHT   = 'FDF0F0';
    const HEADER_BG     = 'FFFFFF';
    const BORDER_COLOR  = '8B1A1A';
    const LABEL_COLOR   = '2D2D2D';
    const VALUE_COLOR   = '1A1A1A';

    public function __construct(
        object $summaryData,
        string $assemblyName,
        string $districtName,
        string $assemblyNo,
        string $generatedAt
    ) {
        $this->summaryData  = $summaryData;
        $this->assemblyName = $assemblyName;
        $this->districtName = $districtName;
        $this->assemblyNo   = $assemblyNo;
        $this->generatedAt  = $generatedAt;
    }

    public function title(): string
    {
        return 'Summary';
    }

    public function array(): array
    {
        $sd = $this->summaryData;

        // Map totals from summary query
        $totalRecords      = $sd->total_records       ?? 0;
        $junePaidCount     = $sd->total_lb_paid_apy   ?? 0;
        $julyPaidCount     = $sd->total_july_payment  ?? 0;
        $jksCount          = $sd->total_jks           ?? 0;
        $underEnquiry      = $sd->total_under_enquiry ?? 0;
        $rejectedCount     = $sd->total_rejected      ?? 0;

        return [
            // Row 1 – spacer
            [''],
            // Row 2 – main title (merged across cols A:F)
            ['ANNAPURNA SCHEME BENEFICIARY REPORT', '', '', '', '', ''],
            // Row 3 – assembly sub-title
            ['Assembly Constituency: ' . ($this->assemblyName ?: 'ALL') . (!empty($this->assemblyNo) ? ' (' . $this->assemblyNo . ')' : ''), '', '', '', '', ''],
            // Row 4 – spacer
            [''],
            // Row 5 – section label
            ['Data Summary', '', '', '', '', ''],
            // Row 6 – spacer
            [''],
            // Row 7 – row 1 of data
            ['Total Annapurna Applied / Beneficiaries', '', number_format($totalRecords), '', '', ''],
            // Row 8
            ['June Paid Count', '', number_format($junePaidCount), '', '', ''],
            // Row 9
            ['July Paid Count', '', number_format($julyPaidCount), '', '', ''],
            // Row 10
            ['JKS Count', '', number_format($jksCount), '', '', ''],
            // Row 11
            ['Under Enquiry Count', '', number_format($underEnquiry), '', '', ''],
            // Row 12
            ['Rejected Count', '', number_format($rejectedCount), '', '', ''],
            // Row 13 – spacer
            [''],
            // Row 14 – spacer
            [''],
            // Row 15 – confidential note
            ['This document contains confidential beneficiary listings categorized by constituency. Detailed records follow on subsequent pages.', '', '', '', '', ''],
            // Row 16 – spacer
            [''],
            // Row 17 – generated at footer
            ['Generated On: ' . $this->generatedAt, '', '', '', '', ''],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 45,
            'B' => 5,
            'C' => 20,
            'D' => 5,
            'E' => 5,
            'F' => 5,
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
                $sheet = $event->sheet->getDelegate();

                // ── Outer box border around the whole summary (rows 1-17, cols A-F) ──
                $outerRange = 'A1:F17';
                $sheet->getStyle($outerRange)->applyFromArray([
                    'borders' => [
                        'outline' => [
                            'borderStyle' => Border::BORDER_MEDIUM,
                            'color'       => ['argb' => 'FF' . self::BORDER_COLOR],
                        ],
                    ],
                ]);

                // ── TITLE row 2 ──
                $sheet->mergeCells('A2:F2');
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 18,
                        'color' => ['argb' => 'FF' . self::BRAND_COLOR],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(30);

                // ── Assembly sub-title row 3 ──
                $sheet->mergeCells('A3:F3');
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 13,
                        'color' => ['argb' => 'FF' . self::BRAND_COLOR],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(3)->setRowHeight(22);

                // ── "Data Summary" label row 5 ──
                $sheet->mergeCells('A5:F5');
                $sheet->getStyle('A5')->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 11,
                        'color' => ['argb' => 'FF' . self::BRAND_COLOR],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // ── Data rows 7-12: label in A, value in C ──
                foreach (range(7, 12) as $row) {
                    // Label (col A)
                    $sheet->getStyle("A{$row}")->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'size' => 11,
                            'color' => ['argb' => 'FF' . self::LABEL_COLOR],
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_LEFT,
                            'vertical'   => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                    // Value (col C)
                    $sheet->getStyle("C{$row}")->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'size' => 11,
                            'color' => ['argb' => 'FF' . self::VALUE_COLOR],
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_RIGHT,
                            'vertical'   => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                    $sheet->getRowDimension($row)->setRowHeight(20);
                }

                // ── Confidential note row 15 ──
                $sheet->mergeCells('A15:F15');
                $sheet->getStyle('A15')->applyFromArray([
                    'font' => [
                        'italic' => true,
                        'size'   => 9,
                        'color'  => ['argb' => 'FF' . self::BRAND_COLOR],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'wrapText'   => true,
                    ],
                ]);
                $sheet->getRowDimension(15)->setRowHeight(30);

                // ── Generated at row 17 ──
                $sheet->mergeCells('A17:F17');
                $sheet->getStyle('A17')->applyFromArray([
                    'font' => [
                        'italic' => true,
                        'size'   => 9,
                        'color'  => ['argb' => 'FF888888'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_RIGHT,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // ── Thin inner border for each data row across A:F ──
                foreach (range(7, 12) as $row) {
                    $sheet->getStyle("A{$row}:F{$row}")->applyFromArray([
                        'borders' => [
                            'bottom' => [
                                'borderStyle' => Border::BORDER_HAIR,
                                'color'       => ['argb' => 'FFCCCCCC'],
                            ],
                        ],
                    ]);
                }

                // ── Light background fill on summary rows ──
                $sheet->getStyle('A2:F17')->applyFromArray([
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFFFFFFF'],
                    ],
                ]);

                // ── Row heights for spacers ──
                $sheet->getRowDimension(1)->setRowHeight(10);
                $sheet->getRowDimension(4)->setRowHeight(10);
                $sheet->getRowDimension(6)->setRowHeight(8);
                $sheet->getRowDimension(13)->setRowHeight(10);
                $sheet->getRowDimension(14)->setRowHeight(10);
                $sheet->getRowDimension(16)->setRowHeight(8);
                $sheet->getRowDimension(17)->setRowHeight(18);
            },
        ];
    }
}
