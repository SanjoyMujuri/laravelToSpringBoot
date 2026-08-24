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

            // Parent Custom Icons
            'dashboard' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />',
            'duty_management' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />',
            'permission_key' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />',
            'form_doc' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />',
            'process_cog' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
            'report_chart' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />',
            'limits_adj' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />',
            'aadhaar_finger' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />',
            'search_zoom' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />',
            'applied_users' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />',
            'mis_report' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />',
            'levelcode_icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />',
            'verified_badge' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
            'location_pin' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z" />',
            'reject_x' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />',
            'truck_lot' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />',
            'currency_pay' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 8h6m-5 0a3 3 0 110 6H9l3 3m-3-6h6m6 1a9 9 0 11-18 0 9 9 0 0118 0z" />',
            'database_sql' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />',

            // Children Specific Icons
            'child_map' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />',
            'child_office' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />',
            'child_users' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />',
            'child_doc' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />',
            'child_check' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
            'child_pending' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
            'child_search' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />',
            'child_back' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />',
            'child_chart' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />',
            'child_key' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />',
            'child_shield' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />',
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
                'icon' => $icons['dashboard'],
            ],
            [
                'label' => 'Duty Management',
                'key' => 'DutyManagement',
                'icon' => $icons['duty_management'],
                'permission' => 'canDutyManagement',
                'children' => [
                    [
                        'label' => 'Role Office Type Mapping',
                        'route' => 'role-office-master-mappings',
                        'permission' => 'canRoleMapping',
                        'icon' => $icons['child_map'],
                    ],
                    ['label' => 'Office Masters', 'route' => 'officemasters', 'permission' => 'canViewOffices', 'icon' => $icons['child_office']],
                    ['label' => 'Users', 'route' => 'user-managements', 'permission' => 'canViewUser', 'icon' => $icons['child_users']],
                ],
            ],
            [
                'label' => 'Permission',
                'key' => 'CreatePermission',
                'icon' => $icons['permission_key'],
                'permission' => 'canUserPermission',
                'children' => [
                    [
                        'label' => 'Role Rank Management',
                        'route' => 'role-rank-management',
                        'permission' => 'canRoleRankManagement',
                        'icon' => $icons['child_users'],
                    ],
                    ['label' => 'Create Permission', 'route' => 'permission', 'permission' => 'canViewPermission', 'icon' => $icons['child_key']],
                    ['label' => 'Assign Permission', 'route' => 'user-permission', 'permission' => 'canViewUserPermisson', 'icon' => $icons['child_users']],
                    [
                        'label' => 'Role Permission Management',
                        'route' => 'role-permission-management',
                        'permission' => 'canRolePermissionManagement',
                        'icon' => $icons['child_shield'],
                    ],
                ],
            ],
            [
                'label' => 'Family Level Data Collection Form',
                'key' => 'LBFrom',
                'icon' => $icons['form_doc'],
                'permission' => 'canAnyLbMenu',
                'children' => [
                    ['label' => 'Application Form', 'route' => 'form', 'permission' => 'canEntry', 'icon' => $icons['child_doc']],
                    [
                        'label' => 'Draft Applications',
                        'route' => 'draft-applications',
                        'permission' => 'canDraftApplications',
                        'icon' => $icons['child_pending'],
                    ],
                    [
                        'label' => 'Submitted Applications',
                        'route' => 'submitted-applications',
                        'permission' => 'canSubmittedApplications',
                        'icon' => $icons['child_check'],
                    ],
                    [
                        'label' => 'Enquiry Applications',
                        'route' => 'enquiry-applications',
                        'permission' => 'canEnquiryApplications',
                        'icon' => $icons['child_search'],
                    ],
                    [
                        'label' => 'Reverted Applications',
                        'route' => 'reverted-applications',
                        'permission' => 'canRevertedApplications',
                        'icon' => $icons['child_back'],
                    ],
                    [
                        'label' => 'Held Up Applications',
                        'route' => 'held-up-applications',
                        'permission' => 'canViewHeldUpApplicationsList',
                        'icon' => $icons['child_pending'],
                    ],
                    [
                        'label' => 'Family Member Schemes',
                        'route' => 'family-member-schemes',
                        'permission' => 'canFamilyMemberSchemes',
                        'icon' => $icons['child_users'],
                    ],
                ],
            ],
            [
                'label' => 'Process Application',
                'key' => 'ProcessApplication',
                'icon' => $icons['process_cog'],
                'permission' => 'canProcessApplication',
                'children' => [
                    [
                        'label' => 'Verify Application',
                        'route' => 'annapurna-yojana-verification',
                        'permission' => 'canProcessVerifyApplication',
                        'icon' => $icons['child_check'],
                    ],
                    [
                        'label' => 'Approve Application',
                        'route' => 'annapurna-yojana-approval',
                        'permission' => 'canProcessApproveApplication',
                        'icon' => $icons['child_check'],
                    ],
                    [
                        'label' => 'Probable Hold-Up Applications',
                        'route' => 'annapurna-yojana-temporary-hold-up',
                        'permission' => 'canAnnapurnaYojanaTemporaryHoldUp',
                        'icon' => $icons['child_check'],
                    ],
                    [
                        'label' => 'Verifier In Lot',
                        'route' => 'ay-lot-generation',
                        'permission' => 'canCreateVerifyLot',
                        'icon' => $icons['child_pending'],
                    ],
                    [
                        'label' => 'Approver In Lot',
                        'route' => 'ay-lot-approval',
                        'permission' => 'canApproveVerifyLot',
                        'icon' => $icons['child_check'],
                    ],
                    [
                        'label' => 'JKS & PAE Marking',
                        'route' => 'jks-pae-marking',
                        'permission' => 'canJksPaeMarking',
                        'icon' => $icons['child_check'],
                    ],
                ],
            ],
            [
                'label' => 'MIS Reports',
                'key' => 'MISReports',
                'icon' => $icons['report_chart'],
                'permission' => 'canViewMisReports',
                'children' => [
                    [
                        'label' => 'Consolidated Mis Report',
                        'route' => 'annapurna-yojana-mis',
                        'permission' => 'canAnnapurnaYojanaMis',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 901,
                    ],
                    [
                        'label' => 'Consolidated Enquiry MIS Report',
                        'route' => 'ay-consolidated-enquiry-mis',
                        'permission' => 'canAyConsolidatedEnquiryMis',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 902,
                    ],
                    [
                        'label' => 'Application District Wise MIS Report',
                        'route' => 'ay-mis-district',
                        'permission' => 'canAyMisDistrict',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 101,
                    ],
                    [
                        'label' => 'Application Block/Subdivision Wise MIS Report',
                        'route' => 'ay-mis-block-subdivision',
                        'permission' => 'canAyMisBlockSubdivision',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 201,
                    ],
                    [
                        'label' => 'Application Ward/GP MIS Report',
                        'route' => 'ay-mis-gp-ward',
                        'permission' => 'canAyMisGpWard',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 301,
                    ],
                    [
                        'label' => 'Created Users MIS',
                        'route' => 'created-users-mis',
                        'permission' => 'canViewCreatedUsersMis',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 903,
                    ],
                    [
                        'label' => 'Summarised Report MIS',
                        'route' => 'summarised-report-mis',
                        'permission' => 'canSummarisedReportMis',
                        'icon' => $icons['child_doc'],
                    ],
                    [
                        'label' => 'Lot MIS Report',
                        'route' => 'lot-mis-report',
                        'permission' => 'canLotMisReport',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 907,
                    ],
                ],
            ],
            [
                'label' => 'Office Role Limits',
                'icon' => $icons['limits_adj'],
                'route' => 'office-role-limits-set',
                'permission' => 'canOfficeRoleLimitSet',
            ],
            [
                'label' => 'Aadhaar Availability Checker',
                'icon' => $icons['aadhaar_finger'],
                'route' => 'aadhaar-checker',
                'permission' => 'canCheckAadhaarDuplicate',
            ],
            [
                'label' => 'Application Status Search',
                'icon' => $icons['search_zoom'],
                'route' => 'application-status-search',
                'permission' => 'canApplicationStatusSearch',
            ],
            [
                'label' => 'Applied Annapurna Yojana ',
                'icon' => $icons['applied_users'],
                'route' => 'ay-ben-listing',
                'permission' => 'canAyBenListing',
            ],
            [
                'label' => 'AY Beneficiary List Report',
                'icon' => $icons['applied_users'],
                'route' => 'ay-ben-listing-report',
                'permission' => 'canAyBenListingReport',
            ],
            [
                'label' => 'Annapurna Applied MIS Reports',
                'key' => 'AnnapurnaAppliedMISReports',
                'icon' => $icons['mis_report'],
                'permission' => 'canViewAnnapurnaAppliedMisReports',
                'children' => [
                    [
                        'label' => 'AY-Ben District Wise MIS Report',
                        'route' => 'ay-mis-district-count',
                        'permission' => 'canViewAymisDistrictCount',
                        'icon' => $icons['child_chart'],
                    ],
                    [
                        'label' => 'AY-Ben Block/Subdivision Wise MIS Report',
                        'route' => 'ay-mis-block-subdivision-count',
                        'permission' => 'canViewAymisBlockSubdivisionCount',
                        'icon' => $icons['child_chart'],
                    ],
                    [
                        'label' => 'AY-Ben Ward/GP MIS Report',
                        'route' => 'ay-mis-gp-ward-count',
                        'permission' => 'canViewAymisGpWardCount',
                        'icon' => $icons['child_chart'],
                    ],
                ],
            ],
            [
                'label' => 'Annapurna Processed MIS Reports',
                'key' => 'AnnapurnaProcessedMISReports',
                'icon' => $icons['mis_report'],
                'permission' => 'canViewAppStatusMis',
                'children' => [
                    [
                        'label' => 'Application Status MIS Report',
                        'route' => 'app-status-mis',
                        'permission' => 'canViewAppStatusMis',
                        'icon' => $icons['child_chart'],
                    ],
                    [
                        'label' => 'AY Application Status MIS Report',
                        'route' => 'ay-app-status-mis',
                        'permission' => 'canViewAYAppStatusMis',
                        'icon' => $icons['child_chart'],
                    ],
                    [
                        'label' => 'AY Block/Municipality Wise MIS Report',
                        'route' => 'ay-mis-block-municipality',
                        'permission' => 'canAYMisReportBlockMunicipality',
                        'icon' => $icons['child_chart'],
                    ],
                ],
            ],
            [
                'label' => 'Verified & Approvered List',
                'key' => 'VerificationApprovalLists',
                'icon' => $icons['verified_badge'],
                'permission' => 'canAnyVerifierApproverMenu',
                'children' => [
                    [
                        'label' => 'Verified But Approval Pending List',
                        'route' => 'verifier-applications-list',
                        'permission' => 'canVerifierApplicationsList',
                        'icon' => $icons['child_pending'],
                    ],
                    [
                        'label' => 'Approvered List',
                        'route' => 'approver-applications-list',
                        'permission' => 'canApproverApplicationsList',
                        'icon' => $icons['child_check'],
                    ],
                ],
            ],
            [
                'label' => 'Other Location Entries MIS Report',
                'icon' => $icons['location_pin'],
                'route' => 'other-location-entry-mis',
                'permission' => 'canSeeOtherLocationEntryMis',
            ],
            [
                'label' => 'Beneficiaries List For Annapurna Yojana',
                'icon' => $icons['applied_users'],
                'route' => 'gp-ward-wise-beneficiary-report',
                'permission' => 'canViewGpWardWiseBeneficiaryReport',
            ],
            [
                'label' => 'Auguest Paid beneficiary List',
                'icon' => $icons['applied_users'],
                'route' => 'august-paid-beneficiary-list',
                'permission' => 'canViewAugustPaidBeneficiaryList',
            ],
            [
                'label' => 'Rejected Applications List',
                'icon' => $icons['reject_x'],
                'route' => 'gp-ward-wise-reject-report',
                'permission' => 'canViewGpWardWiseRejectReport',
            ],
            [
                'label' => 'Lot Track',
                'icon' => $icons['truck_lot'],
                'route' => 'lot-track-admin-payment-02072026',
                'permission' => 'canLotTrack',
            ],
            [
                'label' => 'Lot Track Payment',
                'icon' => $icons['currency_pay'],
                'route' => 'lot-wise-approve-track',
                'permission' => 'canLotWiseApproveTrack',
            ],
            [
                'label' => 'Status Check',
                'icon' => $icons['search_zoom'],
                'route' => 'applicant-status-check',
                'permission' => 'canApplicantStatusCheck',
            ],
            [
                'label' => 'Current Status Check',
                'icon' => $icons['search_zoom'],
                'route' => 'applicant-status-check-new',
                'permission' => 'canApplicantStatusCheckNew',
            ],
            [
                'label' => 'Sql Runner',
                'icon' => $icons['database_sql'],
                'route' => 'sql-runner',
                'permission' => 'canSqlRunner',
            ],
            [
                'label' => 'Assembly Wise Enquiry Report',
                'icon' => $icons['location_pin'],
                'route' => 'assembly-wise-enquiry-report',
                'permission' => 'canAssemblyWiseEnquiryReport',
            ],
            [
                'label' => 'Paid On 3rd June Status MIS',
                'icon' => $icons['report_chart'],
                'route' => 'paid-on-3june-status-mis',
                'permission' => 'canPaidOn3juneStatusMis',
                'level_code' => 101,
            ],
            [
                'label' => 'Gp Ward Wise Enquiry Queue List',
                'icon' => $icons['report_chart'],
                'route' => 'gp-ward-wise-enquiry-queue-report',
                'permission' => 'canGpWardWiseEnquiryQueueReport',
            ],
            [
                'label' => 'AY Reject/Revert Approved Beneficiary',
                'key' => 'AYRejectRevertApprovedBeneficiary',
                'icon' => $icons['reject_x'],
                'permission' => 'canAnyAyRejectRevertMenu',
                'children' => [
                    [
                        'label' => 'AY Recomendation for Reject Approved Beneficiary',
                        'route' => 'ay-recommend-reject-approved-beneficiary',
                        'permission' => 'canAyRecommendationForRejectApprovedBeneficiary',
                        'icon' => $icons['child_chart'],
                    ],
                    [
                        'label' => 'AY Reject/Revert Approved Beneficiary',
                        'route' => 'ay-reject-revert-approved-beneficiary',
                        'permission' => 'canAyRejectRevertApprovedBeneficiary',
                        'icon' => $icons['child_chart'],
                    ],
                    [
                        'label' => 'AY Recomended for Reject Beneficiary',
                        'route' => 'ay-reject-recomended-beneficiary',
                        'permission' => 'canAyRejectRecommendedBeneficiary',
                        'icon' => $icons['child_chart'],
                    ],
                    [
                        'label' => 'Approve Rejected Beneficiary',
                        'route' => 'ay-revert-reject-to-approve',
                        'permission' => 'canAyRevertRejectToApprove',
                        'icon' => $icons['child_chart'],
                    ],
                ],
            ],
            [
                'label' => 'AY Revert Rejected Beneficiary',
                'icon' => $icons['child_users'],
                'route' => 'ay-revert-reject-beneficiary',
                'permission' => 'canAyRevertRejectBeneficiary',
            ],
            [
                'label' => 'AY Non Application',
                'icon' => $icons['child_chart'],
                'route' => 'ay-revert-exception-beneficiary',
                'permission' => 'canAyRevertExceptionBeneficiary',
            ],
            [
                'label' => 'AY Status Consolidated MIS',
                'key' => 'AYStatusConsolidatedMIS',
                'icon' => $icons['report_chart'],
                'permission' => 'canAnyAyStatusConsolidatedMisMenu',
                'children' => [
                    [
                        'label' => 'AY Enquiry Status Consolidated MIS',
                        'route' => 'ay-status-consolidated-mis-enquiry',
                        'permission' => 'canAyStatusConsolidatedMisEnquiry',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 904,
                    ],
                    [
                        'label' => 'AY Verifier Status Consolidated MIS',
                        'route' => 'ay-status-consolidated-mis-verifier',
                        'permission' => 'canAyStatusConsolidatedMisVerifier',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 905,
                    ],
                    [
                        'label' => 'AY Approver Status Consolidated MIS',
                        'route' => 'ay-status-consolidated-mis-approver',
                        'permission' => 'canAyStatusConsolidatedMisApprover',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 602,
                    ],
                    [
                        'label' => 'AY JKS PAE Consolidated MIS',
                        'route' => 'ay-jks-pfe-consolidated-mis',
                        'permission' => 'canAyJksPfeConsolidatedMis',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 906,
                    ],
                    [
                        'label' => 'AY July Lot Consolidated MIS',
                        'route' => 'ay-consolidated-mis-july',
                        'permission' => 'canAyConsolidatedMisJuly',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 907,
                    ],
                    [
                        'label' => 'AY August Payment Consolidated MIS',
                        'route' => 'ay-consolidated-mis-august-payment',
                        'permission' => 'canAyConsolidatedMisAugustPayment',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 911,
                    ],
                ],
            ],
            [
                'label' => 'Sumarized MIS',
                'key' => 'ConsolidationSumarizedMIS',
                'icon' => $icons['report_chart'],
                'permission' => 'canAnyConsolidationSumarizedMISMenu',
                'children' => [
                    [
                        'label' => 'Consolidation Sumarized Status MIS',
                        'route' => 'ay-consolidated-status-report',
                        'permission' => 'canConsolidationSumarizedStatusMisReport',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 908,
                    ],
                    [
                        'label' => 'Probable Hold-Up Applications MIS',
                        'route' => 'probable-holdup-applications',
                        'permission' => 'canProbableHoldUpApplications',
                        'icon' => $icons['levelcode_icon'],
                        'level_code' => 909,
                    ],
                ],
            ],
            [
                'label' => 'Correction Non Applyed Annapurna Application',
                'icon' => $icons['form_doc'],
                'route' => 'edit-non-applied-annapurna-application',
                'permission' => 'canEditNonAppliedAnnapurnaApplication',
            ],
            [
                'label' => 'Applicant List For Annapurna Yojona',
                'icon' => $icons['location_pin'],
                'route' => 'ay-applicant-list-report',
                'permission' => 'canAyApplicantListReport',
            ],
            [
                'label' => 'Assembly Constituency (AC) Maping',
                'icon' => $icons['form_doc'],
                'route' => 'ac-map-master',
                'permission' => 'canAcMapMaster',
            ],
            [
                'label' => 'Priority Process Application',
                'key' => 'PriorityProcessApplication',
                'icon' => $icons['report_chart'],
                'permission' => 'canAnyPriorityProcessApplicationMenu',
                'children' => [
                    [
                        'label' => 'Approved Application',
                        'route' => 'ay-priority-approver-index',
                        'permission' => 'canAyPriorityApproverIndex',
                        'icon' => $icons['levelcode_icon'],
                    ],
                    [
                        'label' => 'Verified Application',
                        'route' => 'priority-app',
                        'permission' => 'canPriorityVerifier',
                        'icon' => $icons['levelcode_icon'],
                    ],
                ],
            ],
            [
                'label' => 'Objections & Claim Management',
                'key' => 'GrievanceClaimManagement',
                'icon' => $icons['form_doc'],
                'permission' => 'canGrievanceClaimManagement',
                'children' => [
                    [
                        'label' => 'Objection / Claim',
                        'route' => 'grievance-claim-track',
                        'permission' => 'canGrievanceClaimTrack',
                        'icon' => $icons['child_doc'],
                    ],
                    [
                        'label' => 'Objection & Claim List',
                        'route' => 'grievance-claim-processing',
                        'permission' => 'canGrievanceClaimProcessing',
                        'icon' => $icons['child_pending'],
                    ],
                    [
                        'label' => 'Objection & Claim List',
                        'route' => 'grievance-claim-approval',
                        'permission' => 'canGrievanceClaimApproval',
                        'icon' => $icons['child_check'],
                    ],
                    [
                        'label' => 'Objection & Claim MIS',
                        'route' => 'grievance-claim-mis',
                        'permission' => 'canGrievanceClaimMis',
                        'icon' => $icons['report_chart'],
                        'level_code' => 910,
                    ],
                ],
            ],

        ];
    }
}
