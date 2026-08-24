<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

use Maatwebsite\Excel\Concerns\WithProperties;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class DynamicTableExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithStrictNullComparison, WithStyles, WithProperties, WithCustomValueBinder
{
    protected $data;
    protected $headings;
    protected $wrapColumns;
    protected $properties;

    public function __construct(Collection $data, array $headings, array $wrapColumns = [], array $properties = [])
    {
        $this->data = $data;
        $this->headings = $headings;
        $this->wrapColumns = $wrapColumns;
        $this->properties = $properties;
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

    public function properties(): array
    {
        return $this->properties ?: [
            'creator' => 'Annapurna Yojana App'
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value) && is_numeric($value) && strlen($value) > 8) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }
        return parent::bindValue($cell, $value);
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
