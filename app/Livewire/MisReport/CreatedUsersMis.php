<?php

namespace App\Livewire\MisReport;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use App\Exports\DynamicTableExport;
use Maatwebsite\Excel\Facades\Excel;

class CreatedUsersMis extends Component
{
    private function getReportData()
    {
        return DB::connection('psql_mis')->select("
            SELECT 
                d.name AS district_name,
                COUNT(CASE WHEN r.name = 'Approver' THEN ur.user_id END) AS approver_count,
                COUNT(CASE WHEN r.name = 'Delegated Approver' THEN ur.user_id END) AS delegated_approver_count,
                COUNT(CASE WHEN r.name = 'Delegated Verifier(Printing)' THEN ur.user_id END) AS delegated_verifier_printing_count,
                COUNT(CASE WHEN r.name = 'Enquiry Officer' THEN ur.user_id END) AS enquiry_officer_count,
                COUNT(CASE WHEN r.name = 'Verifier' THEN ur.user_id END) AS verifier_count,
                COUNT(CASE WHEN r.name = 'Operator' THEN ur.user_id END) AS operator_count
            FROM 
                public.districts d
            LEFT JOIN
                public.office_masters om ON d.id = om.district_id AND om.is_active = 1
            LEFT JOIN
                public.user_role_scheme_office_mappings ur ON om.id = ur.office_id AND ur.is_active = 1
            LEFT JOIN
                public.roles r ON ur.role_id = r.id
            WHERE 
                d.is_active = 1
            GROUP BY 
                d.name
            ORDER BY 
                d.name
        ");
    }

    public function exportExcel()
    {
        $reportData = collect($this->getReportData());
        
        if ($reportData->isEmpty()) {
            return;
        }

        $exportData = $reportData->map(function ($row, $index) {
            return [
                'Sl. No.' => $index + 1,
                'District Name' => $row->district_name,
                'Approver' => (int) $row->approver_count,
                'Delegated Approver' => (int) $row->delegated_approver_count,
                'Delegated Verifier (Printing)' => (int) $row->delegated_verifier_printing_count,
                'Enquiry Officer' => (int) $row->enquiry_officer_count,
                'Verifier' => (int) $row->verifier_count,
                'Operator' => (int) $row->operator_count,
            ];
        });

        // Add Totals row
        $exportData->push([
            'Sl. No.' => '',
            'District Name' => 'Grand Total:',
            'Approver' => (int) $reportData->sum('approver_count'),
            'Delegated Approver' => (int) $reportData->sum('delegated_approver_count'),
            'Delegated Verifier (Printing)' => (int) $reportData->sum('delegated_verifier_printing_count'),
            'Enquiry Officer' => (int) $reportData->sum('enquiry_officer_count'),
            'Verifier' => (int) $reportData->sum('verifier_count'),
            'Operator' => (int) $reportData->sum('operator_count'),
        ]);

        $headings = [
            'Sl. No.',
            'District Name',
            'Approver',
            'Delegated Approver',
            'Delegated Verifier (Printing)',
            'Enquiry Officer',
            'Verifier',
            'Operator',
        ];

        $filename = 'created_users_mis_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new DynamicTableExport($exportData, $headings),
            $filename
        );
    }

    public function render()
    {
        return view('livewire.mis-report.created-users-mis', [
            'reportData' => collect($this->getReportData())
        ]);
    }
}
