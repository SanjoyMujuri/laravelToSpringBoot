<?php

namespace App\Helpers;

use App\Models\Codemaster;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\PermissionRegistrar;

class WorkFlowPermissionHelper
{
    public static function getSchemeId()
    {
        $schemeId = session('scheme_id');

        if (!$schemeId && session()->has('lgd_session.scheme_id')) {
            try {
                $schemeId = Crypt::decryptString(session('lgd_session.scheme_id'));
            } catch (\Exception $e) {
                $schemeId = null;
            }
        }

        return $schemeId ? (int) $schemeId : null;
    }

    public static function hasPermission(string $permissionKey, $schemeId = null)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        $registrar = app(PermissionRegistrar::class);
        $originalTeamId = $registrar->getPermissionsTeamId();

        try {
            if ($schemeId) {
                $registrar->setPermissionsTeamId((int) $schemeId);
                $user->unsetRelation('roles')->unsetRelation('permissions');

                $hasPerm = $user->hasDirectPermission($permissionKey);

                $registrar->setPermissionsTeamId($originalTeamId);
                $user->unsetRelation('roles')->unsetRelation('permissions');

                return $hasPerm;
            }

            $userSchemes = self::getUserSchemes();

            if (empty($userSchemes)) {
                return false;
            }

            $hasPerm = false;
            foreach ($userSchemes as $scheme) {
                $registrar->setPermissionsTeamId((int) $scheme);
                $user->unsetRelation('roles')->unsetRelation('permissions');
                if ($user->hasDirectPermission($permissionKey)) {
                    $hasPerm = true;
                    break;
                }
            }

            $registrar->setPermissionsTeamId($originalTeamId);
            $user->unsetRelation('roles')->unsetRelation('permissions');

            return $hasPerm;
        } catch (PermissionDoesNotExist $e) {
            $registrar->setPermissionsTeamId($originalTeamId);

            return false;
        }
    }

    public static function getUserId(): ?int
    {
        return session('lgd_session')
            ? (int) Crypt::decryptString(session('lgd_session.user_id'))
            : null;
    }

    private static function getUserSchemes(): array
    {
        $schemes = Session::get('lgd_session.scheme_id');

        $schemeList = [];

        if (!$schemes) {
            return [];
        }

        foreach ($schemes as $scheme) {
            $schemeList[] = Crypt::decryptString($scheme);
        }

        return $schemeList;
    }
    public static function canEntry($schemeId = null): bool
    {
        return self::hasPermission('submit-lb-form', $schemeId);
    }
    public static function canViewUser($schemeId = null): bool
    {
        return self::hasPermission('view users', $schemeId);
    }
    public static function canViewOffices($schemeId = null): bool
    {
        return self::hasPermission('view offices', $schemeId);
    }

    public static function canRoleMapping($schemeId = null): bool
    {
        return self::hasPermission('manage role mappings', $schemeId);
    }

    public static function canViewPermission($schemeId = null): bool
    {
        return self::hasPermission('view permission', $schemeId);
    }

    public static function canViewUserPermisson($schemeId = null): bool
    {
        return self::hasPermission('view user permission', $schemeId);
    }

    public static function canRolePermissionManagement($schemeId = null): bool
    {
        return self::hasPermission('role-permission-management', $schemeId);
    }
    public static function canDutyManagement($schemeId = null): bool
    {
        return self::hasPermission('view users', $schemeId)
            || self::hasPermission('view offices', $schemeId) || self::hasPermission('manage role mappings', $schemeId);
    }

    public static function canUserPermission($schemeId = null): bool
    {
        return self::hasPermission('view user permission', $schemeId)
            || self::hasPermission('view permission', $schemeId);
    }
    public static function canRoleRankManagement($schemeId = null): bool
    {
        return self::hasPermission('role-rank-management', $schemeId);
    }
    public static function canProcessVerifyApplication($schemeId = null): bool
    {
        return self::hasPermission('process-verify-application', $schemeId);
    }

    public static function canProcessApproveApplication($schemeId = null): bool
    {
        return self::hasPermission('process-approve-application', $schemeId);
    }

    public static function canProcessApplication($schemeId = null): bool
    {
        return self::canProcessVerifyApplication($schemeId) || self::canProcessApproveApplication($schemeId);
    }

    public static function canViewCreatedUsersMis($schemeId = null): bool
    {
        return self::hasPermission('view-created-users-mis', $schemeId);
    }
    public static function canViewMisReports($schemeId = null): bool
    {
        return self::hasPermission('view-mis-report', $schemeId);
    }

    public static function canSubmittedApplications($schemeId = null): bool
    {
        return self::hasPermission('submitted-applications-list', $schemeId);
    }
    public static function canDraftApplications($schemeId = null): bool
    {
        return self::hasPermission('draft-applications-list', $schemeId);
    }

    public static function canAnyLbMenu($schemeId = null): bool
    {
        return self::hasPermission('lb-application-list', $schemeId) || self::hasPermission('submit-lb-form', $schemeId) || self::hasPermission('submitted-applications', $schemeId) || self::hasPermission('draft-applications', $schemeId) || self::hasPermission('enquiry-applications-list', $schemeId) || self::hasPermission('view-held-up-applications', $schemeId);
    }

    public static function canOfficeRoleLimitSet($schemeId = null): bool
    {
        return self::hasPermission('office-role-limits-set', $schemeId);
    }

    public static function canRevertedApplications($schemeId = null): bool
    {
        return self::hasPermission('reverted-applications-list', $schemeId);
    }

    public static function canViewHeldUpApplicationsList($schemeId = null): bool
    {
        return self::hasPermission('view-held-up-applications', $schemeId);
    }

    public static function canCheckAadhaarDuplicate($schemeId = null): bool
    {
        return self::hasPermission('aadhaar-checker-duplicate', $schemeId);
    }

    public static function canEnquiryApplications($schemeId = null): bool
    {
        return self::hasPermission('enquiry-applications-list', $schemeId);
    }

    public static function canAyBenListing($schemeId = null): bool
    {
        return self::hasPermission('ay-ben-listing', $schemeId);
    }

    public static function canAyBenListingReport($schemeId = null): bool
    {
        return self::hasPermission('ay-ben-listing-report', $schemeId);
    }

    public static function canAyBenListingSubmitted($schemeId = null): bool
    {
        return self::hasPermission('ay-ben-listing-submitted', $schemeId);
    }

    public static function canAyBenListingEnquiry($schemeId = null): bool
    {
        return self::hasPermission('ay-ben-listing-enquiry', $schemeId);
    }

    public static function canAyBenListingVerified($schemeId = null): bool
    {
        return self::hasPermission('ay-ben-listing-verified', $schemeId);
    }

    public static function canAyBenListingApproved($schemeId = null): bool
    {
        return self::hasPermission('ay-ben-listing-approved', $schemeId);
    }

    public static function canAyBenListingReverted($schemeId = null): bool
    {
        return self::hasPermission('ay-ben-listing-reverted', $schemeId);
    }

    public static function canAyBenListingRejected($schemeId = null): bool
    {
        return self::hasPermission('ay-ben-listing-rejected', $schemeId);
    }

    public static function canApplicationStatusSearch($schemeId = null): bool
    {
        return self::hasPermission('application-status-search', $schemeId);
    }

    public static function canSqlRunner($schemeId = null): bool
    {
        return self::hasPermission('sql-runner', $schemeId);
    }

    public static function canViewAnnapurnaAppliedMisReports($schemeId = null): bool
    {
        return self::hasPermission('view-annapurna-applied-mis-reports', $schemeId);
    }

    public static function canViewAymisDistrictCount($schemeId = null): bool
    {
        return self::hasPermission('ay-mis-district-count', $schemeId);
    }

    public static function canViewAymisBlockSubdivisionCount($schemeId = null): bool
    {
        return self::hasPermission('ay-mis-block-subdivision-count', $schemeId);
    }

    public static function canViewAymisGpWardCount($schemeId = null): bool
    {
        return self::hasPermission('ay-mis-gp-ward-count', $schemeId);
    }

    public static function canViewAppStatusMis($schemeId = null): bool
    {
        return self::hasPermission('app-status-mis', $schemeId);
    }
    public static function canViewAYAppStatusMis($schemeId = null): bool
    {
        return self::hasPermission('ay-app-status-mis', $schemeId);
    }

    public static function canSummarisedReportMis($schemeId = null): bool
    {
        return self::hasPermission('summarised-report-mis', $schemeId);
    }

    public static function canAYMisReportBlockMunicipality($schemeId = null): bool
    {
        return self::hasPermission('ay-mis-block-municipality', $schemeId);
    }

    public static function canVerifierApplicationsList($schemeId = null): bool
    {
        return self::hasPermission('verifier-applications-list', $schemeId);
    }

    public static function canApproverApplicationsList($schemeId = null): bool
    {
        return self::hasPermission('approver-applications-list', $schemeId);
    }

    public static function canAnyVerifierApproverMenu($schemeId = null): bool
    {
        return self::canVerifierApplicationsList($schemeId) || self::canApproverApplicationsList($schemeId);
    }

    public static function canSeeOtherLocationEntryMis($schemeId = null): bool
    {
        return self::hasPermission('other-location-entry-mis', $schemeId);
    }
    public static function canCreateVerifyLot($schemeId = null): bool
    {
        return self::hasPermission('create-verify-lot', $schemeId);
    }

    public static function canApproveVerifyLot($schemeId = null): bool
    {
        return self::hasPermission('approve-verify-lot', $schemeId);
    }

    public static function canLotMisReport($schemeId = null): bool
    {
        return self::hasPermission('lot-mis-report', $schemeId);
    }
    public static function canViewGpWardWiseBeneficiaryReport($schemeId = null): bool
    {
        return self::hasPermission('view-gp-ward-wise-beneficiary-report', $schemeId);
    }
    public static function canViewAugustPaidBeneficiaryList($schemeId = null): bool
    {
        return self::hasPermission('view-august-paid-beneficiary-list', $schemeId);
    }
    public static function canLotTrack($schemeId = null): bool
    {
        return self::hasPermission('lot-track', $schemeId);
    }

    public static function canLotWiseApproveTrack($schemeId = null): bool
    {
        return self::hasPermission('lot-wise-approve-track', $schemeId);
    }
    public static function canViewGpWardWiseRejectReport($schemeId = null): bool
    {
        return self::hasPermission('view-gp-ward-wise-reject-report', $schemeId);
    }
    public static function canAyConsolidatedEnquiryMis($schemeId = null): bool
    {
        return self::hasPermission('ay-consolidated-enquiry-mis', $schemeId);
    }
    public static function canTrackApplicantStatus($schemeId = null): bool
    {
        return self::hasPermission('track-applicant-status', $schemeId);
    }
    public static function canFamilyMemberSchemes($schemeId = null): bool
    {
        return self::hasPermission('family-member-schemes', $schemeId);
    }
    public static function canAyMisBlockSubdivision($schemeId = null): bool
    {
        return self::hasPermission('ay-mis-block-subdivision', $schemeId);
    }
    public static function canAnnapurnaYojanaMis($schemeId = null): bool
    {
        return self::hasPermission('annapurna-yojana-mis', $schemeId);
    }
    public static function canAyMisDistrict($schemeId = null): bool
    {
        return self::hasPermission('ay-mis-district', $schemeId);
    }
    public static function canAyMisGpWard($schemeId = null): bool
    {
        return self::hasPermission('ay-mis-gp-ward', $schemeId);
    }
    public static function canDownloadApplication($schemeId = null): bool
    {
        return self::hasPermission('download-application', $schemeId);
    }
    public static function canRoleMappings($schemeId = null): bool
    {
        return self::hasPermission('create role mappings', $schemeId);
    }
    public static function canCreateUsers($schemeId = null): bool
    {
        return self::hasPermission('create users', $schemeId);
    }

    public static function canUpdateUser($schemeId = null): bool
    {
        return self::hasPermission('update user', $schemeId);
    }

    public static function canDeleteUser($schemeId = null): bool
    {
        return self::hasPermission('delete user', $schemeId);
    }

    public static function canUpdateUserRole($schemeId = null): bool
    {
        return self::hasPermission('update user role', $schemeId);
    }
    public static function canAYBulkApprove($schemeId = null): bool
    {
        return self::hasPermission('ay-bulk-approve', $schemeId);
    }
    public static function canClaimRejectedApplication($schemeId = null): bool
    {
        return self::hasPermission('claim-rejected-application', $schemeId);
    }
    public static function canEditApplication($schemeId = null): bool
    {
        return self::hasPermission('edit-applications', $schemeId);
    }

    public static function canFilterCitizenEntry($schemeId = null): bool
    {
        return self::hasPermission('filter-citizen-entry', $schemeId);
    }

    public static function canEnableUsers($schemeId = null): bool
    {
        return self::hasPermission('enable-users', $schemeId);
    }
    public static function canPreviewRejectedApplication($schemeId = null): bool
    {
        return self::hasPermission('preview-rejected-application', $schemeId);
    }
    public static function canJksPaeMarking($schemeId = null): bool
    {
        return self::hasPermission('jks-pae-marking', $schemeId);
    }
    public static function canAyRecommendationForRejectApprovedBeneficiary($schemeId = null): bool
    {
        return self::hasPermission('ay-recommend-reject-approved-beneficiary', $schemeId);
    }
    public static function canAyRejectRevertApprovedBeneficiary($schemeId = null): bool
    {
        return self::hasPermission('ay-reject-revert-approved-beneficiary', $schemeId);
    }
    public static function canAyRejectRecommendedBeneficiary($schemeId = null): bool
    {
        return self::hasPermission('ay-reject-recomended-beneficiary', $schemeId);
    }
    public static function canAyRevertRejectToApprove($schemeId = null): bool
    {
        return self::hasPermission('ay-revert-reject-to-approve', $schemeId);
    }
    public static function canAyModifyStatus($schemeId = null): bool
    {
        return self::hasPermission('ay-modify-status', $schemeId);
    }
    public static function canAnyAyRejectRevertMenu($schemeId = null): bool
    {
        return self::canAyRecommendationForRejectApprovedBeneficiary($schemeId) || self::canAyRejectRevertApprovedBeneficiary($schemeId) || self::canAyRejectRecommendedBeneficiary($schemeId) || self::canAyRevertRejectToApprove($schemeId);
    }
    public static function canCreateOffices($schemeId = null): bool
    {
        return self::hasPermission('create offices', $schemeId);
    }
    public static function canAyStatusConsolidatedMisEnquiry($schemeId = null): bool
    {
        return self::hasPermission('ay-status-consolidated-mis-enquiry', $schemeId);
    }
    public static function canAyStatusConsolidatedMisVerifier($schemeId = null): bool
    {
        return self::hasPermission('ay-status-consolidated-mis-verifier', $schemeId);
    }
    public static function canAyStatusConsolidatedMisApprover($schemeId = null): bool
    {
        return self::hasPermission('ay-status-consolidated-mis-approver', $schemeId);
    }
    public static function canAnyAyStatusConsolidatedMisMenu($schemeId = null): bool
    {
        return self::canAyStatusConsolidatedMisEnquiry($schemeId) || self::canAyStatusConsolidatedMisVerifier($schemeId) || self::canAyStatusConsolidatedMisApprover($schemeId) || self::canAyJksPfeConsolidatedMis($schemeId) || self::canAyConsolidatedMisAugustPayment($schemeId);
    }
    public static function canApplicantStatusCheck($schemeId = null): bool
    {
        return self::hasPermission('applicant-status-check', $schemeId);
    }
    public static function canPaidOn3juneStatusMis($schemeId = null): bool
    {
        return self::hasPermission('paid-on-3june-status-mis', $schemeId);
    }
    public static function canAyJksPfeConsolidatedMis($schemeId = null): bool
    {
        return self::hasPermission('ay-jks-pfe-consolidated-mis', $schemeId);
    }
    public static function canApproveRejectBeneficiary($schemeId = null): bool
    {
        return self::hasPermission('ay-approve-reject-beneficiary', $schemeId);
    }
    public static function canApproveRevertBeneficiary($schemeId = null): bool
    {
        return self::hasPermission('ay-approve-revert-beneficiary', $schemeId);
    }
    public static function canGpWardWiseEnquiryQueueReport($schemeId = null): bool
    {
        return self::hasPermission('gp-ward-wise-enquiry-queue-report', $schemeId);
    }
    public static function canDownloadGPWardWiseEnquiryQueueReport($schemeId = null): bool
    {
        return self::hasPermission('download-gp-ward-wise-enquiry-queue-report', $schemeId);
    }
    public static function canAyConsolidatedMisJuly($schemeId = null): bool
    {
        return self::hasPermission('ay-consolidated-mis-july', $schemeId);
    }
    public static function canAyConsolidatedMisAugustPayment($schemeId = null): bool
    {
        return self::hasPermission('ay-consolidated-mis-august-payment', $schemeId);
    }
    public static function canConsolidationSumarizedStatusMisReport($schemeId = null): bool
    {
        return self::hasPermission('consolidation-summarized-status-mis-report', $schemeId);
    }
    public static function canAnyConsolidationSumarizedMISMenu($schemeId = null): bool
    {
        return self::hasPermission('view-consolidation-summarized-mis-menu', $schemeId) || self::canConsolidationSumarizedStatusMisReport($schemeId) || self::canProbableHoldUpApplications($schemeId);
    }
    public static function canAssemblyWiseEnquiryReport($schemeId = null): bool
    {
        return self::hasPermission('assembly-wise-enquiry-report', $schemeId);
    }
    public static function canAssemblyWiseEnquiryReportNew($schemeId = null): bool
    {
        return self::hasPermission('assembly-wise-enquiry-report-new', $schemeId);
    }
    public static function canAyRevertRejectBeneficiary($schemeId = null): bool
    {
        return self::hasPermission('ay-revert-reject-beneficiary', $schemeId);
    }
    public static function canEditNonAppliedAnnapurnaApplication($schemeId = null): bool
    {
        return self::hasPermission('edit-non-applied-annapurna-application', $schemeId);
    }
    public static function canAyApplicantListReport($schemeId = null): bool
    {
        return self::hasPermission('ay-applicant-list-report', $schemeId);
    }
    public static function canAyRevertExceptionBeneficiary($schemeId = null): bool
    {
        return self::hasPermission('ay-revert-exception-beneficiary', $schemeId);
    }
    public static function canAnnapurnaYojanaTemporaryHoldUp($schemeId = null): bool
    {
        return self::hasPermission('annapurna-yojana-temporary-hold-up', $schemeId);
    }
    public static function canAnnapurnaYojanaTemporaryHoldUpBulkAction($schemeId = null): bool
    {
        return self::hasPermission('annapurna-yojana-temporary-hold-up-bulk-action', $schemeId);
    }
    public static function canAnnapurnaYojanaPrioritizeApplication($schemeId = null): bool
    {
        return self::hasPermission('annapurna-yojana-prioritize-application', $schemeId);
    }
    public static function canProbableHoldUpApplications($schemeId = null): bool
    {
        return self::hasPermission('probable-holdup-applications-report', $schemeId);
    }
    public static function canAcMapMaster($schemeId = null): bool
    {
        return self::hasPermission('ac-map-master', $schemeId);
    }
    public static function canAyPriorityApproverIndex($schemeId = null): bool
    {
        return self::hasPermission('ay-priority-approver-index', $schemeId);
    }
    public static function canAyPriorityBulkApprove($schemeId = null): bool
    {
        return self::hasPermission('ay-priority-bulk-approve', $schemeId);
    }
    public static function canPriorityVerifier($schemeId = null): bool
    {
        return self::hasPermission('priority-app', $schemeId);
    }
    public static function canAnyPriorityProcessApplicationMenu($schemeId = null): bool
    {
        return self::hasPermission('ay-priority-approver-index', $schemeId) || self::hasPermission('ay-priority-bulk-approve', $schemeId) || self::canPriorityVerifier($schemeId);
    }
    public static function canGrievanceClaimTrack($schemeId = null): bool
    {
        return self::hasPermission('grievance-claim-track', $schemeId);
    }
    public static function canGrievanceClaimProcessing($schemeId = null): bool
    {
        return self::hasPermission('grievance-claim-processing', $schemeId);
    }
    public static function canGrievanceClaimApproval($schemeId = null): bool
    {
        return self::hasPermission('grievance-claim-approval', $schemeId);
    }
    public static function canApplicantStatusCheckNew($schemeId = null): bool
    {
        return self::hasPermission('applicant-status-check-new', $schemeId);
    }
    public static function canGrievanceClaimMis($schemeId = null): bool
    {
        return self::hasPermission('grievance-claim-mis', $schemeId);
    }
    public static function canGrievanceClaimManagement($schemeId = null): bool
    {
        return self::canGrievanceClaimProcessing($schemeId) || self::canGrievanceClaimApproval($schemeId) || self::canGrievanceClaimTrack($schemeId) || self::canGrievanceClaimMis($schemeId);
    }
    public static function canSpecialPermissionAccess($schemeId = null): bool
    {
        return self::hasPermission('special-permission-access', $schemeId);
    }
    //     public static function canDynamicWorkflowManagement($schemeId = null): bool
    //     {
    //         return self::hasPermission('dynamic-workflow-management', $schemeId);
    //     }   

    //     public static function canDraftList($schemeId = null): bool
    //     {
    //         return self::hasPermission('view draft list', $schemeId);
    //     }
    // 
    //     public static function canEditDraft($schemeId = null): bool
    //     {
    //         return self::hasPermission('edit draft', $schemeId);
    //     }
    // 
    //     public static function canViewBeneficiaries($schemeId = null): bool
    //     {
    //         return self::hasPermission('view beneficiaries', $schemeId);
    //     }
    // 
    //     public static function canViewReport($schemeId = null): bool
    //     {
    //         return self::hasPermission('view reports', $schemeId);
    //     }
    //  
    // 
    //     public static function canApproveApplication($schemeId = null): bool
    //     {
    //         return self::hasPermission('approve application', $schemeId);
    //     }
    // 
    //     public static function canRevertApplication($schemeId = null): bool
    //     {
    //         return self::hasPermission('revert application', $schemeId);
    //     }
    //    
    // 
    //     public static function canNormalEntryAllow($schemeId = null): bool
    //     {
    //         return self::hasPermission('Normal Entry', $schemeId);
    //     }
    // 
    //     public static function canDuareSarkarEntryAllow($schemeId = null): bool
    //     {
    //         return self::hasPermission('Duare Sarkar Entry', $schemeId);
    //     }
    // 
    //     public static function canEntryAllow($schemeId = null): bool
    //     {
    //         return self::hasPermission('Entry Allow', $schemeId);
    //     }
    // 
    //     public static function canCreateEntry($schemeId = null): bool
    //     {
    //         return self::canNormalEntryAllow($schemeId) || self::canDuareSarkarEntryAllow($schemeId);
    //     }
    // 
    //     public static function getAllowedEntryTypes()
    //     {
    //         $entryTypes = collect();
    // 
    //         if (self::canNormalEntryAllow()) {
    //             $normal = Codemaster::where('short_name', 'entry_type_normal')->get();
    //             $entryTypes = $entryTypes->merge($normal);
    //         }
    // 
    //         if (self::canDuareSarkarEntryAllow()) {
    //             $duare = Codemaster::where('short_name', 'entry_type_duare_sarkar')->get();
    //             $entryTypes = $entryTypes->merge($duare);
    //         }
    // 
    //         return $entryTypes;
    //     }
    // 
    //     public static function canBeneficiaryDetails($schemeId = null): bool
    //     {
    //         return self::hasPermission('view beneficiary details', $schemeId);
    //     }  

    //     public static function canViewLbApplications($schemeId = null): bool
    //     {
    //         return self::hasPermission('lb-application-list', $schemeId);
    //     }
    // 
    //     public static function canViewApplication($schemeId = null): bool
    //     {
    //         return self::hasPermission('view application', $schemeId);
    //     }
    // 
    //     public static function canViewApprovedList($schemeId = null): bool
    //     {
    //         return self::hasPermission('view approved list', $schemeId);
    //     }
    // 
    //     public static function canViewIncompleteList($schemeId = null): bool
    //     {
    //         return self::hasPermission('view incomplete applications', $schemeId);
    //     }    // 

    // 
    //     public static function canApprovedWise($schemeId = null): bool
    //     {
    //         return self::hasPermission('view approved ba wise', $schemeId);
    //     }
    // 
    //     public static function canWorkflowPermission($schemeId = null): bool
    //     {
    //         return self::hasPermission('Workflow Permission', $schemeId);
    //     }
    // 
    //     public static function canVerificationAllow($schemeId = null): bool
    //     {
    //         return self::hasPermission('Verification Allow', $schemeId);
    //     }
    // 
    //     public static function canApproverAllow($schemeId = null): bool
    //     {
    //         return self::hasPermission('Approver Allow', $schemeId);
    //     }
    // 
    //     public static function canRejectAllow($schemeId = null): bool
    //     {
    //         return self::hasPermission('Reject Allow', $schemeId);
    //     }
    // 
    //     public static function canRevertAllow($schemeId = null): bool
    //     {
    //         return self::hasPermission('Revert Allow', $schemeId);
    //     }  
    // public static function canBulkActionAllow(int $entryType, string $action, bool $isBulk = false): bool
    // {
    //     $user = Auth::user();

    //     switch ($entryType) {
    //         case 1:
    //             $prefix = 'Normal Entry';
    //             break;
    //         case 2:
    //             $prefix = 'Duare Sarkar Entry';
    //             break;
    //         default:
    //             return false;
    //     }

    //     switch (strtolower($action)) {
    //         case 'verification':
    //             $suffix = 'Verification Allow';
    //             break;
    //         case 'approver':
    //             $suffix = 'Approver Allow';
    //             break;
    //         case 'reject':
    //             $suffix = 'Reject Allow';
    //             break;
    //         case 'revert':
    //             $suffix = 'Revert Allow';
    //             break;
    //         default:
    //             return false;
    //     }

    //     $permission = $isBulk ? "Bulk Actions {$prefix} {$suffix}" : "{$prefix} {$suffix}";

    //     return $user->can($permission);
    // }

    //     public static function canBulkActionAllow(int $entryType, string $action, bool $isBulk = false, $schemeId = null): bool
    //     {
    // 
    //         switch ($entryType) {
    //             case 1:
    //                 $prefix = 'Normal Entry';
    //                 break;
    // 
    //             case 2:
    //                 $prefix = 'Duare Sarkar Entry';
    //                 break;
    // 
    //             default:
    //                 return false;
    //         }
    // 
    //         switch (strtolower($action)) {
    // 
    //             case 'verification':
    //                 $suffix = 'Verification Allow';
    //                 break;
    // 
    //             case 'approver':
    //                 $suffix = 'Approver Allow';
    //                 break;
    // 
    //             case 'reject':
    //                 $suffix = 'Reject Allow';
    //                 break;
    // 
    //             case 'revert':
    //                 $suffix = 'Revert Allow';
    //                 break;
    // 
    //             default:
    //                 return false;
    //         }
    // 
    //         $permission = $isBulk ? "Bulk Actions {$prefix} {$suffix}" : "{$prefix} {$suffix}";
    // 
    //         return self::hasPermission($permission, $schemeId);
    //     }
    // 
    //     public static function canEditRevertApplication($schemeId = null): bool
    //     {
    //         return self::hasPermission('EditRevertApplication', $schemeId);
    //     }
    // 
    //     public static function canMasterTab($schemeId = null): bool
    //     {
    //         return self::hasPermission('master-tab', $schemeId);
    //     } 
    //     public static function canDefineWorkflow($schemeId = null): bool
    //     {
    //         return self::hasPermission('define-workflow', $schemeId);
    //     }
    // 
    //     public static function canSchemeOnboard($schemeId = null): bool
    //     {
    //         return self::hasPermission('master-tab', $schemeId)
    //             || self::hasPermission('role-rank-management', $schemeId) || self::hasPermission('define-workflow', $schemeId);
    //     }
    // 
    //     public static function canSchemeCapacitySetting($schemeId = null): bool
    //     {
    //         return self::hasPermission('scheme-capacity-setting', $schemeId);
    //     }
    // 
    //     public static function canUpdateMarkBeneficiaryDetails($schemeId = null): bool
    //     {
    //         return self::hasPermission('update-mark-beneficiary-details', $schemeId);
    //     }
    // 
    //     public static function canUpdateBeneficiaryList($schemeId = null): bool
    //     {
    //         return self::hasPermission('update-beneficiary-list', $schemeId);
    //     }
    // 
    //     public static function canRequestUpdateBeneficiary($schemeId = null): bool
    //     {
    //         return self::hasPermission('request-update-beneficiary', $schemeId);
    //     }
    // 
    //     public static function canUpdateMarkBeneficiary($schemeId = null): bool
    //     {
    //         return self::hasPermission('update-mark-beneficiary-details', $schemeId)
    //             || self::hasPermission('update-beneficiary-list', $schemeId) || self::hasPermission('request-update-beneficiary', $schemeId);
    //     }
    // 
    //     public static function canMisReport($schemeId = null): bool
    //     {
    //         return self::hasPermission('view-mis-report', $schemeId);
    //     }
    //     public static function canViewApplicationMisReports($schemeId = null): bool
    //     {
    //         return self::hasPermission('view-application-mis-reports', $schemeId);
    //     }     
    //     public static function canPreviewApproveBeneficiary($schemeId = null): bool
    //     {
    //         return self::hasPermission('preview-approve-beneficiary', $schemeId);
    //     }
}
