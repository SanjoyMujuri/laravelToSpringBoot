<?php

namespace App\Livewire\MisReport;

use Illuminate\Support\Facades\DB;
use Livewire\Component;
use DateTime;

class LotWiseApproveTrackPayment extends Component
{
    public $aadhaar_no = '';
    public $trackResult = null;
    public $errorCauses = [];

    // ── DB connection ────────────────────────────────────────────────────
    public string $connRead = 'psql_conRead';

    protected $rules = [
        'aadhaar_no' => 'required|numeric|digits:12',
    ];

    public function track()
    {
        $this->validate();
        $this->trackResult = null;
        $this->errorCauses = [];

        // DB connection matching other Lot components
        $connection = $this->connRead;
        $foundInJuly = null;

        // 1. Check in cross_check.family_members_apy_july
        try {
            $foundInJuly = DB::connection($connection)->table('cross_check.family_members_apy_july')
                ->where('aadhaar_no', $this->aadhaar_no)
                ->first();
        } catch (\Exception $e) {
            // Connection failed or table doesn't exist
        }

        if (!$foundInJuly) {
            $this->trackResult = [
                'status' => 'Not Applied',
                'message' => 'Aadhaar not found in applied list (cross_check.family_members_apy_july).',
                'applied' => false,
                'eligible' => false,
                'lot_created' => false,
                'approved' => false,
                'zone' => null,
                'master_details' => null,
                'lot_no' => null,
                'applicant_details' => null
            ];
            return;
        }

        $trackData = [
            'status' => 'Applied',
            'applied' => true,
            'eligible' => false,
            'lot_created' => false,
            'approved' => false,
            'zone' => 'Consolidated DB',
            'master_details' => null,
            'lot_no' => null,
            'applicant_details' => [
                'member_name' => $foundInJuly->member_name ?? 'N/A',
                'mobile_no' => $foundInJuly->mobile_no ?? 'N/A',
                'gender' => $foundInJuly->gender ?? 'N/A',
                'dob' => $foundInJuly->date_of_birth ?? 'N/A',
                'epic_no' => $foundInJuly->epic_no ?? 'N/A',
                'family_id' => $foundInJuly->family_id ?? 'N/A',
                'ekyc_status' => $foundInJuly->ekyc_status ?? 'N/A',
                'created_by_dist_code' => $foundInJuly->created_by_dist_code ?? $foundInJuly->dist_code ?? $foundInJuly->distcode ?? '',
                'app_serial' => $foundInJuly->app_serial ?? $foundInJuly->appaserial ?? '',
            ]
        ];

        // 2. Check in cross_check.family_members_apy_july_eligible
        try {
            $eligibleRecord = DB::connection($connection)->table('cross_check.family_members_apy_july_eligible')
                ->where('aadhaar_no', $this->aadhaar_no)
                ->first();
        } catch (\Exception $e) {
            $eligibleRecord = null;
        }

        if ($eligibleRecord) {
            $trackData['status'] = 'Eligible';
            $trackData['eligible'] = true;
            $trackData['lot_no'] = $eligibleRecord->lot_no ?? 0;

            // Fallback for app_serial / dist_code if not present in foundInJuly
            if (empty($trackData['applicant_details']['created_by_dist_code'])) {
                $trackData['applicant_details']['created_by_dist_code'] = $eligibleRecord->created_by_dist_code ?? $eligibleRecord->dist_code ?? $eligibleRecord->distcode ?? '';
            }
            if (empty($trackData['applicant_details']['app_serial'])) {
                $trackData['applicant_details']['app_serial'] = $eligibleRecord->app_serial ?? $eligibleRecord->appaserial ?? '';
            }

            // 4. check in cross_check.ay_lot_details if available and lot_no != 0
            if ($trackData['lot_no'] != 0) {
                try {
                    // Try with aadhaar_no first
                    $lotDetail = DB::connection($connection)->table('cross_check.ay_lot_details')
                        ->where('aadhaar_no', $this->aadhaar_no)
                        ->first();

                    // If not found by aadhaar_no, and if eligibleRecord has family_id, try by family_id
                    if (!$lotDetail && isset($eligibleRecord->family_id)) {
                        $lotDetail = DB::connection($connection)->table('cross_check.ay_lot_details')
                            ->where('family_id', $eligibleRecord->family_id)
                            ->first();
                    }

                    if ($lotDetail) {
                        $trackData['status'] = 'Lot Created';
                        $trackData['lot_created'] = true;
                        $trackData['lot_no'] = $lotDetail->lot_no; // from ay_lot_details

                        // Check in cross_check.ay_lot_master for master details
                        try {
                            $masterDetail = DB::connection($connection)->table('cross_check.ay_lot_master')
                                ->where('lot_no', $lotDetail->lot_no)
                                ->first();
                            if ($masterDetail) {
                                $trackData['master_details'] = $masterDetail;
                            }
                        } catch (\Exception $e) {
                            // ignore
                        }

                        // 5. check if approved_by is not null
                        if (!empty($lotDetail->approved_by)) {
                            $trackData['status'] = 'Approved for July lot Payment';
                            $trackData['approved'] = true;
                        }
                    }
                } catch (\Exception $e) {
                    // ignore
                }
            }
        } else {
            // 3. Not eligible, check conditions
            $trackData['status'] = 'Not Eligible';
        }

        $this->trackResult = $trackData;
    }
    public function render()
    {
        return view('livewire.mis-report.lot-wise-approve-track-payment');
    }
}
