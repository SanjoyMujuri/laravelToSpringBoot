<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Operation Type Mapping for Application Timeline & Status
    |--------------------------------------------------------------------------
    |
    | Defines titles, actors, and icons for each operation type recorded
    | in dbt_apy.accept_reject_info table.
    |
    */

    'op_type_map' => [
        'SUBMITTED' => [
            'title' => 'Application Submitted',
            'actor' => 'Citizen/Office',
            'icon' => 'submit'
        ],
        'ACCEPT_FAMILY' => [
            'title' => 'Application Accepted (Family Level)',
            'actor' => 'Office (Verifier)',
            'icon' => 'verify'
        ],
        'VERIFY' => [
            'title' => 'Application Verified',
            'actor' => 'Office (Verifier)',
            'icon' => 'verify'
        ],
        'APPROVE' => [
            'title' => 'Application Approved',
            'actor' => 'Office (Approver)',
            'icon' => 'approve'
        ],
        'APPROVED' => [
            'title' => 'Application Approved',
            'actor' => 'Office (Approver)',
            'icon' => 'approve'
        ],
        'REJECT' => [
            'title' => 'Application Rejected',
            'actor' => 'Office',
            'icon' => 'reject'
        ],
        'REJECT_FAMILY' => [
            'title' => 'Application Rejected (Family Level)',
            'actor' => 'Office',
            'icon' => 'reject'
        ],
        'REVERT' => [
            'title' => 'Application Reverted',
            'actor' => 'Office',
            'icon' => 'revert'
        ],
        'REVERT_FAMILY' => [
            'title' => 'Application Reverted (Family Level)',
            'actor' => 'Office',
            'icon' => 'revert'
        ],
        'RECOMMEND_ENQUIRY' => [
            'title' => 'Application Sent for Enquiry',
            'actor' => 'Office',
            'icon' => 'enquiry'
        ],
        'ENQUIRY_PROCESSED' => [
            'title' => 'Enquiry Processed',
            'actor' => 'Office',
            'icon' => 'enquiry'
        ],
        'ENQUIRY_REVERTED' => [
            'title' => 'Enquiry Reverted',
            'actor' => 'Office',
            'icon' => 'enquiry'
        ],
        'REJECTED_A' => [
            'title' => 'Application Rejected',
            'actor' => 'Office',
            'icon' => 'reject'
        ],
        'REVERTED_A' => [
            'title' => 'Application Reverted',
            'actor' => 'Office',
            'icon' => 'revert'
        ],
        'REVERTED_R_A' => [
            'title' => 'Application Reverted',
            'actor' => 'Office',
            'icon' => 'revert'
        ],
        'APPROVE_FROM_REJECT' => [
            'title' => 'Application Approved (from Rejection)',
            'actor' => 'Office',
            'icon' => 'approve'
        ],
        'REJECT_TO_ENQUIRY' => [
            'title' => 'Sent for Enquiry (from Rejection)',
            'actor' => 'Office',
            'icon' => 'enquiry'
        ],
        'ENQUIRY_REJECTED' => [
            'title' => 'Enquiry Rejected',
            'actor' => 'Office',
            'icon' => 'enquiry'
        ],
        'HELDUP_A' => [
            'title' => 'Application Held Up',
            'actor' => 'Office (Approver)',
            'icon' => 'heldup'
        ],
        'HELDUP_V' => [
            'title' => 'Application Held Up',
            'actor' => 'Office (Verifier)',
            'icon' => 'heldup'
        ],
        'RECOMEND_FOR_REJECT' => [
            'title' => 'Recommended for Rejection',
            'actor' => 'Office (Verifier)',
            'icon' => 'reject'
        ],
        'REJECT_RECOMENDED' => [
            'title' => 'Application Rejected',
            'actor' => 'Office (Approver)',
            'icon' => 'reject'
        ],
        'MEMBER_EDITED' => [
            'title' => 'Member Details Edited',
            'actor' => 'Office',
            'icon' => 'verify'
        ],
    ],
];
