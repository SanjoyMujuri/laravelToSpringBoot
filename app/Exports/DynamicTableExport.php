<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class DynamicTableExport implements FromCollection, WithHeadings, WithStrictNullComparison, WithStyles
{
    protected $data;
    protected $headings;
    protected $wrapColumns;

    public function __construct(Collection $data, array $headings, array $wrapColumns = [])
    {
        $this->data = $data;
        $this->headings = $headings;
        $this->wrapColumns = $wrapColumns;
    }

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function styles(Worksheet $sheet)
    {
        if (empty($this->headings)) {
            return;
        }

        // Check if the headings array is multi-dimensional (2D array)
        $isMultiDimensional = is_array(reset($this->headings));

        if ($isMultiDimensional) {
            $headerRowIndex = count($this->headings);
            $colCount = count(end($this->headings));
            $colLetter = $this->getColumnLetter($colCount);

            // Apply alignment style (Center and Middle)
            $styleArray = [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'font' => [
                    'bold' => true,
                ]
            ];

            for ($r = 1; $r < $headerRowIndex; $r++) {
                $rowContent = $this->headings[$r - 1];
                if (!empty($rowContent) && is_array($rowContent) && !empty(reset($rowContent))) {
                    $sheet->mergeCells("A{$r}:{$colLetter}{$r}");
                    $sheet->getStyle("A{$r}:{$colLetter}{$r}")->applyFromArray($styleArray);
                }
            }

            // Bold the table headers (the last row of headings)
            $sheet->getStyle("A{$headerRowIndex}:{$colLetter}{$headerRowIndex}")->getFont()->setBold(true);
        } else {
            // Flat headings (1D array) - only bold the first row (the headers row)
            $colCount = count($this->headings);
            $colLetter = $this->getColumnLetter($colCount);
            $sheet->getStyle("A1:{$colLetter}1")->getFont()->setBold(true);
        }

        // Enable WrapText only for specified columns
        if (!empty($this->wrapColumns)) {
            $highestRow = $sheet->getHighestRow();
            foreach ($this->wrapColumns as $col) {
                $sheet->getStyle("{$col}1:{$col}{$highestRow}")
                    ->getAlignment()
                    ->setWrapText(true);
            }
        }

        // Align all data cells vertically to the TOP & format numbers as TEXT
        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();
        $startRow = $isMultiDimensional ? count($this->headings) + 1 : 2;
        $sheet->getStyle("A{$startRow}:{$highestColumn}{$highestRow}")
            ->getAlignment()
            ->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle("A{$startRow}:{$highestColumn}{$highestRow}")
            ->getNumberFormat()
            ->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);
    }

    private function getColumnLetter($index)
    {
        $letters = '';
        while ($index > 0) {
            $code = ($index - 1) % 26;
            $letters = chr(65 + $code) . $letters;
            $index = intval(($index - $code) / 26);
        }
        return $letters;
    }
}
