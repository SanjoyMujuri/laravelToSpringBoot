<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

class DynamicGeneratorExport implements FromGenerator, WithHeadings, WithStrictNullComparison
{
    protected $generator;
    protected $headings;

    public function __construct(\Generator $generator, array $headings)
    {
        $this->generator = $generator;
        $this->headings = $headings;
    }

    public function generator(): \Generator
    {
        return $this->generator;
    }

    public function headings(): array
    {
        return $this->headings;
    }
}
