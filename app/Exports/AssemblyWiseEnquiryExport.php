<?php

namespace App\Exports;

use Illuminate\Support\LazyCollection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AssemblyWiseEnquiryExport implements WithMultipleSheets
{
    protected $summaryData;
    protected $records;
    protected $assemblyName;
    protected $districtName;
    protected $assemblyNo;
    protected $generatedAt;
    protected $blockName;
    protected $gpWardName;

    public function __construct(
        object $summaryData,
        iterable $records,  // Accepts Collection or LazyCollection (DB::cursor)
        string $assemblyName,
        string $districtName,
        string $assemblyNo,
        string $generatedAt,
        string $blockName = 'ALL',
        string $gpWardName = 'ALL'
    ) {
        $this->summaryData  = $summaryData;
        $this->records      = $records;
        $this->assemblyName = $assemblyName;
        $this->districtName = $districtName;
        $this->assemblyNo   = $assemblyNo;
        $this->generatedAt  = $generatedAt;
        $this->blockName    = $blockName;
        $this->gpWardName   = $gpWardName;
    }

    public function sheets(): array
    {
        return [
            new AssemblyWiseEnquirySummarySheet(
                $this->summaryData,
                $this->assemblyName,
                $this->districtName,
                $this->assemblyNo,
                $this->generatedAt
            ),
            new AssemblyWiseEnquiryDataSheet(
                $this->records,
                $this->assemblyName,
                $this->districtName,
                $this->blockName,
                $this->gpWardName
            ),
        ];
    }
}
