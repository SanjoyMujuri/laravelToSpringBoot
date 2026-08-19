<?php

namespace App\Livewire\MisReport;

use Illuminate\Support\Facades\DB;
use Livewire\Component;
use DateTime;

class LotWiseApproveTrack extends Component
{
    public $aadhaar_no = '';
    public $trackResult = null;
    public $errorCauses = [];
    public $paymentMonth = '7';
    public $paymentMonths = [];

    // ── DB connection ────────────────────────────────────────────────────
    public string $connRead = 'psql_conRead';

    protected $rules = [
        'aadhaar_no' => 'required|numeric|digits:12',
        'paymentMonth' => 'required|numeric',
    ];
    public function mount()
    {
        $this->paymentMonths = [
            '7' => 'July',
            '8' => 'August',
        ];
        if (empty($this->paymentMonth)) {
            $this->paymentMonth = '7';
        }
    }

    public function updatedPaymentMonth()
    {
        $this->trackResult = null;
        $this->errorCauses = [];
    }

    public function track()
    {
        $this->validate();
        $this->trackResult = null;
        $this->errorCauses = [];

        // DB connection matching other Lot components
        $connection = $this->connRead;
        $foundRecord = null;

        $monthName = $this->paymentMonths[(string)$this->paymentMonth] ?? '';

        $table_name = match ((string)$this->paymentMonth) {
            '8' => 'cross_check.apy_data_prep_07082026_1526',
            default => 'cross_check.family_members_apy_july',
        };

        // 1. Check in target table
        try {
            $foundRecord = DB::connection($connection)->table($table_name)
                ->where('aadhaar_no', $this->aadhaar_no)
                ->first();
        } catch (\Exception $e) {
            // Connection failed or table doesn't exist
        }

        if (!$foundRecord) {
            $this->trackResult = [
                'status' => 'Not Applied',
                'month_name' => $monthName,
                'message' => "Aadhaar not found in applied list ({$table_name}).",
                'applied' => false,
                'eligible' => false,
                'lot_created' => false,
                'approved' => false,
                'master_details' => null,
                'lot_no' => null,
                'applicant_details' => null
            ];
            return;
        }

        $sendDate = $foundRecord->send_at ?? $foundRecord->send_date ?? $foundRecord->sent_at ?? $foundRecord->sent_date ?? null;
        $isSent = !empty($sendDate) || (isset($foundRecord->is_sent) ? $this->isTrue($foundRecord->is_sent) : false);

        $trackData = [
            'status' => 'Applied',
            'month_name' => $monthName,
            'applied' => true,
            'eligible' => false,
            'lot_created' => false,
            'approved' => false,
            'bankStatus' => $foundRecord->aadhaar_seeding_status ?? null,
            'master_details' => null,
            'lot_no' => null,
            'priorityAdd' => isset($foundRecord->priority_add) ? $this->isTrue($foundRecord->priority_add) : null,
            'priorityDelete' => isset($foundRecord->priority_del) ? $this->isTrue($foundRecord->priority_del) : (isset($foundRecord->priority_delete) ? $this->isTrue($foundRecord->priority_delete) : null),
            'is_sent' => $isSent,
            'sendDate' => $sendDate,
            'applicant_details' => [
                'member_name' => $foundRecord->member_name ?? 'N/A',
                'mobile_no' => $foundRecord->mobile_no ?? 'N/A',
                'gender' => $foundRecord->gender ?? 'N/A',
                'dob' => $foundRecord->date_of_birth ?? 'N/A',
                'epic_no' => $foundRecord->epic_no ?? 'N/A',
                'family_id' => $foundRecord->family_id ?? 'N/A',
                'ekyc_status' => $foundRecord->ekyc_status ?? 'N/A'
            ]
        ];

        // 2. Check eligibility
        if ((string)$this->paymentMonth === '8') {
            $bankValidationFailed = isset($foundRecord->aadhaar_seeding_status) && !in_array($foundRecord->aadhaar_seeding_status, ['0', '00']);
            $isExcluded = $this->isTrue($foundRecord->is_excluded ?? false);

            if ($isExcluded) {
                $trackData['status'] = 'Not Eligible';
                $trackData['eligible'] = false;
                $this->errorCauses = $this->findIneligibilityCauses($foundRecord);
            } elseif ($bankValidationFailed) {
                $trackData['status'] = 'Bank Validation Failed';
                $trackData['eligible'] = false;
                $this->errorCauses = $this->findIneligibilityCauses($foundRecord);
            } else {
                $trackData['status'] = 'Eligible';
                $trackData['eligible'] = true;

                if (!empty($foundRecord->approved_by) || !empty($foundRecord->is_approved) || $isSent || !empty($sendDate)) {
                    $trackData['approved'] = true;
                    $trackData['status'] = "Approved for {$monthName} Payment";
                }
            }
        } else {
            // Month 7 logic
            try {
                $eligibleRecord = DB::connection($connection)->table('cross_check.family_members_apy_july_eligible')
                    ->where('aadhaar_no', $this->aadhaar_no)
                    ->first();
            } catch (\Exception $e) {
                $eligibleRecord = null;
            }

            if ($eligibleRecord) {
                $bankValidationFailed = isset($foundRecord->aadhaar_seeding_status) && !in_array($foundRecord->aadhaar_seeding_status, ['0', '00']);
                if ($bankValidationFailed) {
                    $trackData['status'] = 'Bank Validation Failed';
                    $trackData['eligible'] = false;
                    $this->errorCauses = $this->findIneligibilityCauses($foundRecord);
                } else {
                    $trackData['status'] = 'Eligible';
                    $trackData['eligible'] = true;
                }
                $trackData['lot_no'] = $eligibleRecord->lot_no ?? 0;

                if ($trackData['priorityAdd'] === null && isset($eligibleRecord->priority_add)) {
                    $trackData['priorityAdd'] = $this->isTrue($eligibleRecord->priority_add);
                }

                if ($trackData['priorityDelete'] === null) {
                    if (isset($eligibleRecord->priority_del)) {
                        $trackData['priorityDelete'] = $this->isTrue($eligibleRecord->priority_del);
                    } elseif (isset($eligibleRecord->priority_delete)) {
                        $trackData['priorityDelete'] = $this->isTrue($eligibleRecord->priority_delete);
                    }
                }

                $eligibleSendDate = $eligibleRecord->send_at ?? $eligibleRecord->send_date ?? null;
                if (empty($trackData['sendDate']) && !empty($eligibleSendDate)) {
                    $trackData['sendDate'] = $eligibleSendDate;
                }

                if (!empty($trackData['sendDate']) || $this->isTrue($eligibleRecord->is_sent ?? false)) {
                    $trackData['is_sent'] = true;
                }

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
                            $trackData['lot_no'] = $lotDetail->lot_no;

                            $lotSendDate = $lotDetail->send_at ?? $lotDetail->send_date ?? null;
                            if (empty($trackData['sendDate']) && !empty($lotSendDate)) {
                                $trackData['sendDate'] = $lotSendDate;
                                $trackData['is_sent'] = true;
                            }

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

                            if (!empty($lotDetail->approved_by) || !empty($trackData['sendDate'])) {
                                $trackData['status'] = "Approved for {$monthName} lot Payment";
                                $trackData['approved'] = true;
                            }
                        }
                    } catch (\Exception $e) {
                        // ignore
                    }
                }
            } else {
                // Not eligible
                $trackData['status'] = 'Not Eligible';
                $this->errorCauses = $this->findIneligibilityCauses($foundRecord);
            }
        }

        $this->trackResult = $trackData;
    }

    private function isTrue($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int)$value === 1;
        }
        if (is_string($value)) {
            $val = strtolower(trim($value));
            return in_array($val, ['true', 't', '1', 'y', 'yes'], true);
        }
        return false;
    }

    private function findIneligibilityCauses($record)
    {
        $causes = [];

        if (isset($record->aadhaar_seeding_status) && !in_array($record->aadhaar_seeding_status, ['0', '00'])) {
            $causes[] = "Bank Validation Failed";
        }

        if ((string)$this->paymentMonth === '8') {
            $govtChecks = [
                'govt_self_decl'        => "Govt sector (Self Declaration)",
                'govt_fd'               => "Govt sector (FD)",
                'govt_wbhs'             => "Govt sector (WBHS)",
                'govt_asha'             => "Govt sector (ASHA worker)",
                'govt_icds'             => "Govt sector (ICDS worker)",
                'three_room_urb'        => "Has three pucca rooms (Urban)",
                'land_mu_corp'          => "Landholding in Municipality / Corporation area",
                'oth_madrassah'         => "School type is Other Madrasah",
                'govt_fd_not_permanent' => "Govt sector (FD Not Permanent)",
            ];

            foreach ($govtChecks as $field => $label) {
                if ($this->isTrue($record->$field ?? false)) {
                    $causes[] = $label;
                }
            }

            if (empty($causes) && $this->isTrue($record->is_excluded ?? false)) {
                $causes[] = $record->exclusion_remarks ?? "Excluded";
            }

            return $causes;
        }

        $booleanChecks = [
            'pays_income_or_professional_tax' => "Pays income or professional tax",
            'is_registered_gst'               => "Is registered GST",
            'government_sector'               => "Works in government sector",
            'has_four_wheeler'                => "Has four wheeler",
            'has_three_pucca_rooms'           => "Has three pucca rooms",
        ];
        foreach ($booleanChecks as $field => $label) {
            if ($record->$field ?? false) {
                $causes[] = $label;
            }
        }

        if (isset($record->total_annual_family_income) && $record->total_annual_family_income >= 500000) {
            $causes[] = "Total annual family income >= 500000";
        }
        if (isset($record->landholding_size_decimals) && $record->landholding_size_decimals >= 50) {
            $causes[] = "Landholding size >= 50 decimals";
        }
        if (isset($record->school_type) && $record->school_type === 'Other Madrasah') {
            $causes[] = "School type is Other Madrasah";
        }
        if (!($record->not_in_asdd ?? false)) {
            $causes[] = "Found in ASDD / ASDD check failed";
        }

        $memberName = strtoupper(str_replace(' ', '', trim($record->member_name ?? '')));
        $aadhaarName = strtoupper(str_replace(' ', '', trim($record->name_as_per_aadhaar ?? '')));
        if ($memberName !== '' && $aadhaarName !== '' && $memberName !== $aadhaarName) {
            $causes[] = "Name mismatch (Member: '{$record->member_name}' vs Aadhaar: '{$record->name_as_per_aadhaar}')";
        }

        $memberGender = trim($record->gender ?? '');
        $aadhaarGender = trim($record->gender_as_per_aadhaar ?? '');
        if ($memberGender !== '' && $aadhaarGender !== '' && $memberGender !== $aadhaarGender) {
            $causes[] = "Gender mismatch (Member: '{$record->gender}' vs Aadhaar: '{$record->gender_as_per_aadhaar}')";
        }

        if (!empty($record->date_of_birth) && !empty($record->date_of_birth_as_per_aadhaar)) {
            $dobDb = date('Y-m-d', strtotime($record->date_of_birth));
            $aadhaarDateObj = DateTime::createFromFormat('d-m-Y', $record->date_of_birth_as_per_aadhaar);
            if ($aadhaarDateObj && $dobDb !== $aadhaarDateObj->format('Y-m-d')) {
                $causes[] = "DOB mismatch (DB: {$record->date_of_birth} vs Aadhaar: {$record->date_of_birth_as_per_aadhaar})";
            }
        }

        if (isset($record->ekyc_status) && strtoupper(trim($record->ekyc_status)) !== 'EKYC') {
            $causes[] = "EKYC Status is not EKYC (Current: '{$record->ekyc_status}')";
        }

        return $causes;
    }

    public function render()
    {
        return view('livewire.mis-report.lot-wise-approve-track');
    }
}
