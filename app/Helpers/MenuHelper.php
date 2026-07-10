<?php

namespace App\Helpers;

class MenuHelper
{
    public static function getIcons()
    {
        return [
            'default' => '
                <path opacity="0.3" d="M10.8939 22H13.1061C16.5526 22 18.2759 22 19.451 20.9882C20.626 19.9764 20.8697 18.2827 21.3572 14.8952L21.6359 12.9579C22.0154 10.3208 22.2051 9.00229 21.6646 7.87495C21.1242 6.7476 19.9738 6.06234 17.6731 4.69182L17.6731 4.69181L16.2882 3.86687C14.199 2.62229 13.1543 2 12 2C10.8457 2 9.80104 2.62229 7.71175 3.86687L6.32691 4.69181L6.32691 4.69181C4.02619 6.06234 2.87583 6.7476 2.33537 7.87495C1.79491 9.00229 1.98463 10.3208 2.36407 12.9579L2.64284 14.8952C3.13025 18.2827 3.37396 19.9764 4.54903 20.9882C5.72409 22 7.44737 22 10.8939 22Z" fill="currentColor" />',
            'dashboard_smile' => '
                <path d="M9.44666 15.397C9.11389 15.1504 8.64418 15.2202 8.39752 15.5529C8.15086 15.8857 8.22067 16.3554 8.55343 16.6021C9.52585 17.3229 10.7151 17.7496 12 17.7496C13.285 17.7496 14.4742 17.3229 15.4467 16.6021C15.7794 16.3554 15.8492 15.8857 15.6026 15.5529C15.3559 15.2202 14.8862 15.1504 14.5534 15.397C13.8251 15.9369 12.9459 16.2496 12 16.2496C11.0541 16.2496 10.175 15.9369 9.44666 15.397Z" fill="currentColor" />',
            'child' => '
                <path opacity="0.3" d="M6.22209 4.60104C6.66665 4.30399 7.13344 4.04635 7.6171 3.82975C8.98898 3.21538 9.67491 2.90819 10.5875 3.4994C11.5 4.0906 11.5 5.0604 11.5 7V8.5C11.5 10.3856 11.5 11.3284 12.0858 11.9142C12.6716 12.5 13.6144 12.5 15.5 12.5H17C18.9396 12.5 19.9094 12.5 20.5006 13.4125C21.0918 14.3251 20.7846 15.011 20.1702 16.3829C19.9536 16.8666 19.696 17.3333 19.399 17.7779C18.3551 19.3402 16.8714 20.5578 15.1355 21.2769C13.3996 21.9959 11.4895 22.184 9.64665 21.8175C7.80383 21.4509 6.11109 20.5461 4.78249 19.2175C3.45389 17.8889 2.5491 16.1962 2.18254 14.3534C1.81598 12.5105 2.00412 10.6004 2.72315 8.8645C3.44218 7.12861 4.65982 5.64491 6.22209 4.60104Z" fill="currentColor" />
                <path d="M21.446 7.06899C20.6342 5.0083 18.9917 3.36577 16.931 2.55397C15.3895 1.94668 14 3.34315 14 5V9C14 9.55229 14.4477 10 15 10H19C20.6569 10 22.0533 8.61054 21.446 7.06899Z" fill="currentColor" />',
            'workflow' => '
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />',
        ];
    }

    /**
     * MIS Report Level Codes Mapping:
     * -------------------------------
     * 901 - State User, District, Block
     * 902 - State User, District, Block (Enquiry)
     * 601 - State + District
     * 101 - State only
     * 201 - District only
     * 301 - Block/Subdivision only
     */
    public static function getMenuItems()
    {
        $icons = self::getIcons();
        return [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
            ],
            [
                'label' => 'Duty Management',
                'key' => 'DutyManagement',
                'icon' => $icons['default'],
                'permission' => 'canDutyManagement',
                'children' => [
                    [
                        'label' => 'Role Office Type Mapping',
                        'route' => 'role-office-master-mappings',
                        'permission' => 'canRoleMapping',
                    ],
                    ['label' => 'Office Masters', 'route' => 'officemasters', 'permission' => 'canViewOffices'],
                    ['label' => 'Users', 'route' => 'user-managements', 'permission' => 'canViewUser'],
                ],
            ],
            [
                'label' => 'Permission',
                'key' => 'CreatePermission',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'permission' => 'canUserPermission',
                'children' => [
                    [
                        'label' => 'Role Rank Management',
                        'route' => 'role-rank-management',
                        'permission' => 'canRoleRankManagement',
                    ],
                    ['label' => 'Create Permission', 'route' => 'permission', 'permission' => 'canViewPermission'],
                    ['label' => 'Assign Permission', 'route' => 'user-permission', 'permission' => 'canViewUserPermisson'],
                    [
                        'label' => 'Role Permission Management',
                        'route' => 'role-permission-management',
                        'permission' => 'canRolePermissionManagement',
                    ],
                ],
            ],
            [
                'label' => 'Family Level Data Collection Form',
                'key' => 'LBFrom',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'permission' => 'canAnyLbMenu',
                'children' => [
                    ['label' => 'Application Form', 'route' => 'form', 'permission' => 'canEntry'],
                    [
                        'label' => 'Draft Applications',
                        'route' => 'draft-applications',
                        'permission' => 'canDraftApplications',
                    ],
                    [
                        'label' => 'Submitted Applications',
                        'route' => 'submitted-applications',
                        'permission' => 'canSubmittedApplications',
                    ],
                    [
                        'label' => 'Enquiry Applications',
                        'route' => 'enquiry-applications',
                        'permission' => 'canEnquiryApplications',
                    ],
                    [
                        'label' => 'Reverted Applications',
                        'route' => 'reverted-applications',
                        'permission' => 'canRevertedApplications',
                    ],
                    [
                        'label' => 'Family Member Schemes',
                        'route' => 'family-member-schemes',
                        'permission' => 'canFamilyMemberSchemes',
                    ],
                ],
            ],
            [
                'label' => 'Process Application',
                'key' => 'ProcessApplication',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'permission' => 'canProcessApplication',
                'children' => [
                    [
                        'label' => 'Verify Application',
                        'route' => 'annapurna-yojana-verification',
                        'permission' => 'canProcessVerifyApplication',
                    ],
                    [
                        'label' => 'Approve Application',
                        'route' => 'annapurna-yojana-approval',
                        'permission' => 'canProcessApproveApplication',
                    ],
                    [
                        'label' => 'Verifier In Lot',
                        'route' => 'ay-lot-generation',
                        'permission' => 'canCreateVerifyLot',
                    ],
                    [
                        'label' => 'Approver In Lot',
                        'route' => 'ay-lot-approval',
                        'permission' => 'canApproveVerifyLot',
                    ],
                    [
                        'label' => 'JKS & PAE Marking',
                        'route' => 'jks-pae-marking',
                        'permission' => 'canJksPaeMarking',
                    ],
                ],
            ],
            [
                'label' => 'MIS Reports',
                'key' => 'MISReports',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'permission' => 'canViewMisReports',
                'children' => [
                    [
                        'label' => 'Consolidated Mis Report',
                        'route' => 'annapurna-yojana-mis',
                        'permission' => 'canAnnapurnaYojanaMis', //--901
                        'level_code' => 901,
                    ],
                    [
                        'label' => 'Consolidated Enquiry MIS Report',
                        'route' => 'ay-consolidated-enquiry-mis',
                        'permission' => 'canAyConsolidatedEnquiryMis', //--902
                        'level_code' => 902,
                    ],
                    [
                        'label' => 'Application District Wise MIS Report',
                        'route' => 'ay-mis-district',
                        'permission' => 'canAyMisDistrict', //--101
                        'level_code' => 101,
                    ],
                    [
                        'label' => 'Application Block/Subdivision Wise MIS Report',
                        'route' => 'ay-mis-block-subdivision',
                        'permission' => 'canAyMisBlockSubdivision', //--201
                        'level_code' => 201,
                    ],
                    [
                        'label' => 'Application Ward/GP MIS Report',
                        'route' => 'ay-mis-gp-ward',
                        'permission' => 'canAyMisGpWard', //--301
                        'level_code' => 301,
                    ],
                    [
                        'label' => 'Created Users MIS',
                        'route' => 'created-users-mis',
                        'permission' => 'canViewCreatedUsersMis',
                    ],
                    [
                        'label' => 'Summarised Report MIS',
                        'route' => 'summarised-report-mis',
                        'permission' => 'canSummarisedReportMis',
                    ],
                    [
                        'label' => 'Lot MIS Report',
                        'route' => 'lot-mis-report',
                        'permission' => 'canLotMisReport',
                    ],
                ],
            ],
            [
                'label' => 'Office Role Limits',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'office-role-limits-set',
                'permission' => 'canOfficeRoleLimitSet',
            ],
            [
                'label' => 'Aadhaar Availability Checker',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'aadhaar-checker',
                'permission' => 'canCheckAadhaarDuplicate',
            ],
            [
                'label' => 'Application Status Search',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'application-status-search',
                'permission' => 'canApplicationStatusSearch',
            ],
            [
                'label' => 'Applied Annapurna Yojana ',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'ay-ben-listing',
                'permission' => 'canAyBenListing',
            ],
            [
                'label' => 'Annapurna Applied MIS Reports',
                'key' => 'AnnapurnaAppliedMISReports',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'permission' => 'canViewAnnapurnaAppliedMisReports',
                'children' => [
                    [
                        'label' => 'AY-Ben District Wise MIS Report',
                        'route' => 'ay-mis-district-count',
                        'permission' => 'canViewAymisDistrictCount',
                    ],
                    [
                        'label' => 'AY-Ben Block/Subdivision Wise MIS Report',
                        'route' => 'ay-mis-block-subdivision-count',
                        'permission' => 'canViewAymisBlockSubdivisionCount',
                    ],
                    [
                        'label' => 'AY-Ben Ward/GP MIS Report',
                        'route' => 'ay-mis-gp-ward-count',
                        'permission' => 'canViewAymisGpWardCount',
                    ],
                ],
            ],
            [
                'label' => 'Annapurna Processed MIS Reports',
                'key' => 'AnnapurnaProcessedMISReports',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'permission' => 'canViewAppStatusMis',
                'children' => [
                    [
                        'label' => 'Application Status MIS Report',
                        'route' => 'app-status-mis',
                        'permission' => 'canViewAppStatusMis',
                    ],
                    [
                        'label' => 'AY Application Status MIS Report',
                        'route' => 'ay-app-status-mis',
                        'permission' => 'canViewAYAppStatusMis',
                    ],
                    [
                        'label' => 'AY Block/Municipality Wise MIS Report',
                        'route' => 'ay-mis-block-municipality',
                        'permission' => 'canAYMisReportBlockMunicipality',
                    ],
                ],
            ],
            [
                'label' => 'Verified & Approvered List',
                'key' => 'VerificationApprovalLists',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'permission' => 'canAnyVerifierApproverMenu',
                'children' => [
                    [
                        'label' => 'Verified But Approval Pending List',
                        'route' => 'verifier-applications-list',
                        'permission' => 'canVerifierApplicationsList',
                    ],
                    [
                        'label' => 'Approvered List',
                        'route' => 'approver-applications-list',
                        'permission' => 'canApproverApplicationsList',
                    ],
                ],
            ],
            [
                'label' => 'Other Location Entries MIS Report',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'other-location-entry-mis',
                'permission' => 'canSeeOtherLocationEntryMis',
            ],
            [
                'label' => 'Beneficiaries List For Annapurna Yojana',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'gp-ward-wise-beneficiary-report',
                'permission' => 'canViewGpWardWiseBeneficiaryReport',
            ],
            [
                'label' => 'Rejected Applications List',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'gp-ward-wise-reject-report',
                'permission' => 'canViewGpWardWiseRejectReport',
            ],
            [
                'label' => 'Lot Track',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'lot-track-admin-payment-02072026',
                'permission' => 'canLotTrack',
            ],
            [
                'label' => 'Lot Track Payment',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'lot-wise-approve-track',
                'permission' => 'canLotWiseApproveTrack',
            ],
            [
                'label' => 'Applicant Status Check',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'applicant-status-check',
                'permission' => 'canTrackApplicantStatus',
            ],
            [
                'label' => 'Sql Runner',
                'icon' => $icons['default'] . $icons['dashboard_smile'],
                'route' => 'sql-runner',
                'permission' => 'canSqlRunner',
            ],
        ];
    }
}
