<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AssemblyWiseEnquiryExport implements WithMultipleSheets
{
    protected $records;
    protected $districtName;
    protected $blockName;
    protected $gpWardName;
    protected $assemblyName;

    /**
     * @param iterable $records       Accepts Collection or LazyCollection (DB::cursor)
     * @param string   $districtName  Resolved district name
     * @param string   $blockName     Resolved block/municipality name
     * @param string   $gpWardName    Resolved GP/ward name
     * @param string   $assemblyName  Resolved assembly name
     */
    public function __construct(
        iterable $records,
        string $districtName  = 'ALL',
        string $blockName     = 'ALL',
        string $gpWardName    = 'ALL',
        string $assemblyName  = 'ALL'
    ) {
        $this->records      = $records;
        $this->districtName = $districtName;
        $this->blockName    = $blockName;
        $this->gpWardName   = $gpWardName;
        $this->assemblyName = $assemblyName;
    }

    public function sheets(): array
    {
        return [
            new AssemblyWiseEnquiryDataSheet(
                $this->records,
                $this->districtName,
                $this->blockName,
                $this->gpWardName,
                $this->assemblyName
            ),
        ];
    }
}
