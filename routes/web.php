<?php

use App\Http\Controllers\AcMapMasterController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AadhaarCheckerController;
use App\Http\Controllers\AnnapurnaMISController;
use App\Http\Controllers\AnnapurnaYojanaApproverController;
use App\Http\Controllers\AnnapurnaYojanaVerificationController;
use App\Http\Controllers\AnnapurnaYojanaLotController;
use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\AuthenticationTestController;
use App\Http\Controllers\ApplicationStatusSearchController;
use App\Http\Controllers\AYApplicationSearchController;
use App\Http\Controllers\AYPriorityProcessController;
use App\Http\Controllers\AYBenListingReportController;
use App\Http\Controllers\AYStatusConsolidatedMISController;
use App\Http\Controllers\BeneficiaryListController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\ClaimGrievanceController;
use App\Http\Controllers\CreateAssignOtherFormFieldController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevLoginController;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\DynamicFormController;
use App\Http\Controllers\DynamicWorkflow\UpdateMarkBeneficiaryDetailsController;
use App\Http\Controllers\ElasticSearchController;
use App\Http\Controllers\Formcontroller;
use App\Http\Controllers\MasterTabCreationController;
use App\Http\Controllers\MisReport\AYMisDistrictController;
use App\Http\Controllers\MisReport\CreatedUsersMisController;
use App\Http\Controllers\MisReport\ProbableHoldUpApplicationsController;
use App\Http\Controllers\OfficeMastersController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\RoleOfficeTypeMappingsController;
use App\Http\Controllers\RolePermisssionManagementController;
use App\Http\Controllers\SchemeCapacityController;
use App\Http\Controllers\SchemeController;
use App\Http\Controllers\TrackBeneficiaryDetailsController;
use App\Http\Controllers\UserDutyManagementController;
use App\Http\Controllers\UserPermissionController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\ValidationManagerController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\workflowmanagementController;
use App\Http\Controllers\VisualDashboardController;
use App\Livewire\CsvSplitter;
use App\Livewire\DynamicWorkflow\DynamicProcessPage;
use App\Livewire\DynamicWorkflow\ProcessWorkflow;
use App\Livewire\DynamicWorkflow\RequestUpdateBeneficiary;
use App\Livewire\DynamicWorkflow\WorkflowWizard;
use App\Livewire\MasterTabManager;
use App\Livewire\OfficeMasters\Create as OfficeMasterCreate;
use App\Livewire\OfficeRoleLimits;
use App\Livewire\ProcessApplication\DraftApplicationsList;
use App\Livewire\ProcessApplication\DraftApplicationView;
use App\Livewire\ProcessApplication\EditApplicationsList;
use App\Livewire\ProcessApplication\EnquiryApplicationsList;
use App\Livewire\ProcessApplication\ExportExcelSubmittedLists;
use App\Livewire\ProcessApplication\RevertedApplicationsList;
use App\Livewire\ProcessApplication\SubmittedApplicationsList;
use App\Livewire\ProcessApplication\SchemeApplicationsList;
use App\Livewire\ProcessApplication\HeldUpApplicationsList;
use App\Livewire\RoleOfficeTypeMappings\Create;
use App\Livewire\RolerankManagement;
use App\Livewire\SchemeTabFieldManager;
use App\Livewire\UserPermission\AssignPermissionsPage;
use App\Livewire\Users\Create as UsersCreate;
use App\Livewire\Users\Edit as UsersEdit;
use App\Livewire\ApplicationStatusSearch;
use Illuminate\Support\Facades\Route;
use App\Livewire\SmsTest;
use App\Http\Controllers\AuthVerifyController;
use App\Http\Controllers\JksPaeMarking\JksPaeMarkingController;
use App\Http\Controllers\MisReport\ApplicantStatusTrackController;
use App\Livewire\SqlRunner;
use App\Http\Controllers\SysDiagSessionProfilerController;
use App\Livewire\AadhaarTester;
use App\Livewire\MisReport\AnnapurnaYojanaConsolidatedMIS;
use App\Livewire\ProcessApplication\VerifierApplicationsList;
use App\Livewire\ProcessApplication\ApproverApplicationsList;
use App\Livewire\ProcessApplication\GrievanceClaimProcessingList;
use App\Livewire\ProcessApplication\GrievanceClaimApprovalList;
use App\Livewire\MisReport\OtherLocationEntriesReport;
use App\Livewire\MisReport\LotMisReport;
use App\Livewire\MisReport\LotWiseApproveTrack;
use App\Livewire\MisReport\GpWardWiseBeneficiaryReport;
use App\Http\Controllers\MisReport\AugustPaidBeneficiaryListController;
use App\Livewire\MisReport\GpWardWiseRejectReport;
use App\Livewire\MisReport\NonAppliedFamiliesReport;
use App\Livewire\MisReport\GpWardWiseEnquiryQueueReport;
use App\Livewire\MisReport\LotWiseApproveTrackPayment;
use App\Http\Controllers\AYRejAppBenController;
use App\Http\Controllers\DocumentTestController;
use App\Http\Controllers\MisReport\GrievanceClaimTrackController;
use App\Http\Controllers\MisReport\GpWardWiseEnquiryQueueReportController;
use App\Http\Controllers\MisReport\AssemblyWiseEnquiryReportController;
use App\Livewire\ElasticSearchTester;
use App\Livewire\AYRejectApprove\RevertRejectToApprove;
use App\Livewire\NextLevelRoleManager;
use App\Livewire\CrossCheck\ApyDataPrepViewer;
use App\Http\Controllers\CrossCheck\ApyDataPrepExportController;

// Guest Routes
Route::get('/session-expired', function () {
    return view('auth.session-expired', ['expired_at' => now()->format('h:i:s A')]);
})->name('session.expired');

Route::view('/menu-permissions-report', 'menu_report')->name('menu-permissions-report');

// Route::get('/', fn() => view('welcome'));
Route::get('refresh-captcha', [CaptchaController::class, 'refreshCaptcha'])
    ->middleware('throttle:captcha') // ✅ 15 refreshes/min per IP (named limiter)
    ->name('refresh-captcha');

Route::controller(AuthenticationController::class)->group(function () {
    Route::get('/', 'login')->name('/');
    Route::get('/login', 'login')->name('login');
    Route::post('/loginPost', 'loginCheck')
        ->middleware('throttle:login') // ✅ 5 attempts/min per IP (named limiter)
        ->name('loginPost');
    Route::post('/resendOtp', 'resendOtp')
        ->middleware('throttle:otp') // ✅ 5 resends/min per IP (named limiter)
        ->name('resendOtp');
    Route::get('/otp-validate', 'otpVerification')->middleware('2fa')->name('otp-validate');
    Route::post('/otp-validate-post', 'otpValidate')
        ->middleware(['2fa', 'throttle:otp']) // ✅ 5 OTP attempts/min per IP (named limiter)
        ->name('otp-validate-post');
    Route::get('/forget-password', 'forgetPassword')->name('forget-password');
    Route::post('/forgetpasswordPost', 'forgetPasswordPost')
        ->middleware('throttle:forgot') // ✅ 5 attempts/min per IP (named limiter)
        ->name('forgetpasswordPost');
    Route::get('/reset-password', 'resetPassword')->middleware('2fa')->name('reset-password');
    Route::post('/resetPasswordPost', 'resetPasswordPost')->middleware('2fa')->name('resetPasswordPost');
    Route::post('/logout', 'logout')->name('logout');


    Route::get('/already-logged-in', 'alreadyLoggedIn')->name('already-logged-in');
    Route::post('/continue-login', 'continueLogin')->name('continueLogin');
    Route::post('/cancel-login', 'cancelLogin')->name('cancelLogin');
});

Route::controller(PrivacyController::class)->group(function () {
    Route::get('legal-disclaimer', 'disclaimer')->name('legal-disclaimer');
    Route::get('privacy-policy', 'privacyPolicy')->name('privacy-policy');
    Route::get('terms-and-conditions', 'termsAndConditions')->name('terms-and-conditions');
    Route::get('copyright-policy', 'copyrightPolicy')->name('copyright-policy');
    Route::get('hyperlink-policy', 'hyperlinkPolicy')->name('hyperlink-policy');
});
// Route::controller(WelcomeController::class)->group(function () {
//     Route::get('/', 'welcome')->name('/');
// });
Route::controller(AuthVerifyController::class)->group(function () {
    Route::get('/@forus', 'index')->name('@forus');
    Route::post('/@forus', 'store')->name('@forus.post');
});
// Authenticated Routes
Route::middleware(['auth', 'verified'])->group(function () {
    // Bulk Aadhaar Availability Checker
    Route::get('/aadhaar-checker', [AadhaarCheckerController::class, 'index'])->middleware('permission.redirect:canCheckAadhaarDuplicate')->name('aadhaar-checker');
    // Dashboard
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');


    Route::get('/application', DraftApplicationView::class)->name('draft-application.view');

    // User Management
    Route::get('/user-managements', [UsersController::class, 'index'])->middleware('permission.redirect:canViewUser')->name('user-managements');

    Route::get('/users/create', UsersCreate::class)->middleware('permission.redirect:canCreateUsers')->name('users');
    Route::match(['get', 'post'], '/users/edit', UsersEdit::class)->middleware('permission.redirect:canUpdateUser')->name('users.edit');
    Route::get('/users/enable', [UsersController::class, 'enableList'])->middleware('permission.redirect:canEnableUsers')->name('users.enable-list'); //sr add

    // Role & Office Mappings
    Route::get('role-office-master-mappings', [RoleOfficeTypeMappingsController::class, 'index'])->middleware('permission.redirect:canRoleMapping')->name('role-office-master-mappings');

    Route::get('/role-office-type-mappings-create', Create::class)->middleware('permission.redirect:canRoleMappings')->name('role-office-type-mappings-create');

    // Office Masters
    Route::get('officemasters', [OfficeMastersController::class, 'index'])->middleware('permission.redirect:canViewOffices')->name('officemasters');

    Route::get('/office-masters-create', OfficeMasterCreate::class)->middleware('permission.redirect:canCreateOffices')->name('office-masters-create');

    // AC Map Master
    Route::get('/ac-map-master', [AcMapMasterController::class, 'index'])->middleware('permission.redirect:canAcMapMaster')->name('ac-map-master');

    // Permissions Management
    Route::get('/permission', [PermissionController::class, 'index'])->middleware('permission.redirect:canViewPermission')->name('permission');

    Route::get('/user-permission', [UserPermissionController::class, 'index'])->middleware('permission.redirect:canViewUserPermisson')->name('user-permission');

    Route::get('/assign-users-permissions', AssignPermissionsPage::class)->name('assign-users-permissions');

    Route::get('/role-permission-management', [RolePermisssionManagementController::class, 'index'])->middleware('permission.redirect:canRolePermissionManagement')->name('role-permission-management');

    // Duty Management
    Route::get('/userDutymanagement', [UserDutyManagementController::class, 'index'])->middleware('permission.redirect:manage user duties')->name('userDutymanagement.index');

    // Design Pages (Dev Only – Remove in Prod)
    Route::get('/tableDesign', [DesignController::class, 'tableDesign'])->name('tableDesign');
    Route::get('/selectionDesign', [DesignController::class, 'selectionDesign'])->name('selectionDesign');
    Route::get('/viewpage', [DesignController::class, 'viewPage'])->name('viewpage');
    Route::get('/getelsticsearchIndex', [ElasticSearchController::class, 'index'])->name('getelsticsearchIndex');

    // Track Beneficiary Details
    Route::get('track-beneficiary-details', [TrackBeneficiaryDetailsController::class, 'TrackBeneficiaryDetails'])->middleware('permission.redirect:canTrackBeneficiaryDetails')->name('track-beneficiary-details');

    // Application Status Search (O & C)
    Route::get('/application-status-search', [ApplicationStatusSearchController::class, 'index'])->middleware('permission.redirect:canApplicationStatusSearch')->name('application-status-search');

    Route::controller(CreateAssignOtherFormFieldController::class)->group(function () {
        Route::get('/create-dynamicformfield', 'createdynamicformfield')->name('create-dynamicformfield');
    });

    Route::get('/dynamic-form-page', [DynamicFormController::class, 'show'])->name('dynamic-form-page');

    Route::get('/master-tab', MasterTabManager::class)->middleware('permission.redirect:canMasterTab')->name('master-tab');
    Route::get('/tab-field-manager', SchemeTabFieldManager::class)->name('tab-field-manager');

    Route::get('/edit-validation', [ValidationManagerController::class, 'index'])->name('edit-validation');
    Route::get('/master-tab-creation', [MasterTabCreationController::class, 'index'])->name('master-tab-creation');

    Route::get('/schemes-final-submitted', [SchemeController::class, 'finalSubmitted'])->middleware('permission.redirect:canEntry')->name('schemes.final-submitted');

    Route::get('/duplicate-checks', [SchemeController::class, 'finalSubmitted'])->name('duplicate-checks');
    Route::get('/age-management', [SchemeController::class, 'finalSubmitted'])->name('age-management');

    Route::controller(workflowmanagementController::class)->group(function () {
        Route::any('/create-steps', 'createSteps')->name('create-steps');
        Route::any('/assign-workflow', 'assignWorkflow')->name('assign-workflow');
    });

    Route::get('/role-rank-management', RolerankManagement::class)->middleware('permission.redirect:canRoleRankManagement')->name('role-rank-management');

    Route::get('/define-workflow', [SchemeController::class, 'finalSubmitted'])->middleware('permission.redirect:canDefineWorkflow')->name('define-workflow');

    Route::get('/beneficiaries_selection', [BeneficiaryListController::class, 'index'])->name('beneficiaries_selection.index');

    Route::get('/report', [BeneficiaryListController::class, 'show'])->name('report.show');

    Route::any('draftedit', [SchemeController::class, 'draftedit'])->name('draftedit');

    Route::any('/custom_application', [SchemeController::class, 'applicationView'])->name('custom_application.view');

    Route::get('/scheme-capacity', [SchemeCapacityController::class, 'index'])->name('scheme-capacity');

    Route::get('/csv-splitter', CsvSplitter::class)->name('csv-splitter');

    Route::get('/form', [Formcontroller::class, 'index'])->middleware('permission.redirect:canEntry')->name('form');
    Route::get('application-lists', [Formcontroller::class, 'applicationLists'])->name('application-lists');
    Route::get('/define-workflow1', [workflowmanagementController::class, 'index'])->name('define-workflow1');
    Route::get('/form-edit', [Formcontroller::class, 'edit'])->name('form-edit');
    Route::get('/enquiry-form-edit', [Formcontroller::class, 'enquiryEdit'])->name('enquiry-form-edit');
    Route::get('/draft-applications', DraftApplicationsList::class)->middleware('permission.redirect:canDraftApplications')->name('draft-applications');
    Route::get('/reverted-applications', RevertedApplicationsList::class)->middleware('permission.redirect:canRevertedApplications')->name('reverted-applications');
    Route::get('/submitted-applications', SubmittedApplicationsList::class)->middleware('permission.redirect:canSubmittedApplications')->name('submitted-applications');
    Route::get('/export-excel-submitted-lists', ExportExcelSubmittedLists::class)->middleware('permission.redirect:canSubmittedApplications')->name('export-excel-submitted-lists');
    Route::get('/edit-applications', EditApplicationsList::class)->middleware('permission.redirect:canEditApplication')->name('edit-applications');
    Route::get('/enquiry-applications', EnquiryApplicationsList::class)->middleware('permission.redirect:canEnquiryApplications')->name('enquiry-applications');
    Route::get('/family-member-schemes', SchemeApplicationsList::class)->middleware('permission.redirect:canFamilyMemberSchemes')->name('family-member-schemes');

    // / Global Dynamic Workflow Routes
    Route::get('dynamic-workflow-config', WorkflowWizard::class)->middleware('permission.redirect:canDynamicWorkflowManagement')->name('dynamic-workflow-config');
    // Route::get('dynamic-workflow-request', RequestUpdateBeneficiary::class)->name('dynamic-workflow-request');
    // Route::get('dynamic-workflow-action', ProcessWorkflow::class)->name('dynamic-workflow-action');

    // Route::get('dynamic-workflow-request', RequestUpdateBeneficiary::class)->name('dynamic-workflow-request');
    // Route::get('dynamic-workflow-action', ProcessWorkflow::class)->name('dynamic-workflow-action');
    // Route::get('dynamic-process-workflow', DynamicProcessPage::class)->name('dynamic-process-workflow');

    Route::controller(UpdateMarkBeneficiaryDetailsController::class)->group(function () {
        Route::get('request-update-beneficiary', 'updateRequest')->name('request-update-beneficiary');
        Route::get('update-mark-beneficiary-details', 'index')->name('update-mark-beneficiary-details');
        Route::get('update-beneficiary-list', 'listdetails')->name('update-beneficiary-list');
    });

    // Route::get('caste-management', [CasteManagementController::class, 'index'])->name('caste-management');
    // Route::get('caste-management-request-list', [CasteManagementController::class, 'requestdedlistdetails'])->name('caste-management-request-list');
    // Route::get('/view-beneficiary-details', [CasteModificationController::class, 'viewAppDetails'])
    //     // ->middleware('permission.redirect:canBeneficiaryDetails')
    //     ->name('view-beneficiary-details');

    // Track Beneficiary Details
    Route::controller(TrackBeneficiaryDetailsController::class)->group(function () {
        Route::get('track-beneficiary-details', 'TrackBeneficiaryDetails')->name('track-beneficiary-details');
        Route::post('beneficiary-payment-history-log', 'BeneficiaryPaymentHistory')->name('beneficiary-payment-history-log');
        Route::post('beneficiary-details', 'BeneficiaryDetailslogs')->name('beneficiary-details');
    });

    Route::controller(AnnapurnaYojanaVerificationController::class)->group(function () {
        Route::get('annapurna-yojana-verification', 'verifierIndex')->middleware('permission.redirect:canProcessVerifyApplication')->name('annapurna-yojana-verification');
        Route::get('annapurna-yojana-approval', 'approverIndex')->middleware('permission.redirect:canProcessApproveApplication')->name('annapurna-yojana-approval');
        Route::get('annapurna-yojana-details/{family_id}', 'details')->name('annapurna-yojana.details');
        Route::get('annapurna-yojana-verification/document/{documentId}/{lgd_district_code}', 'viewDocument')->name('annapurna-yojana.document');


        // Workflow action POST routes
        Route::post('annapurna-yojana-verification/verify', 'verify')->name('annapurna-yojana.verify');
        Route::post('annapurna-yojana-verification/approve', 'approve')->name('annapurna-yojana.approve');
        Route::post('annapurna-yojana-verification/bulk-approve-list', 'bulkApproveList')->name('annapurna-yojana.bulk-approve-list');
        Route::post('annapurna-yojana-verification/revert', 'revert')->name('annapurna-yojana.revert');
        Route::post('annapurna-yojana-verification/reject', 'reject')->name('annapurna-yojana.reject');
        Route::post('annapurna-yojana-verification/heldup', 'heldup')->name('annapurna-yojana.heldup');
        Route::post('annapurna-yojana-verification/heldup-single', 'heldupSingle')->name('annapurna-yojana.heldup-single');
        // Family-level verifier actions
        Route::post('annapurna-yojana-verification/accept-family', 'acceptFamily')->name('annapurna-yojana.accept-family');
        Route::post('annapurna-yojana-verification/reject-family', 'rejectFamily')->name('annapurna-yojana.reject-family');
        Route::post('annapurna-yojana-verification/revert-family', 'revertFamily')->name('annapurna-yojana.revert-family');
        Route::post('annapurna-yojana-verification/heldup-family', 'heldupFamily')->name('annapurna-yojana.heldup-family');
        Route::post('annapurna-yojana-verification/confirm-verification', 'confirmVerification')->name('annapurna-yojana.confirm-verification');
        Route::post('annapurna-yojana-verification/recommend-enquiry', 'recommendForEnquiry')->name('annapurna-yojana.recommend-enquiry');
    });

    Route::controller(AnnapurnaYojanaApproverController::class)->group(function () {
        Route::get('annapurna-yojana-temporary-hold-up', 'approverIndex')->middleware('permission.redirect:canAnnapurnaYojanaTemporaryHoldUp')->name('annapurna-yojana-temporary-hold-up');
        Route::post('annapurna-yojana-temporary-hold-up/action', 'AYTempHoldApprover')->name('annapurna-yojana.temp-hold-approver');
        Route::post('annapurna-yojana-temporary-hold-up/bulk-action', 'AYTempHoldApproverBulk')->middleware('permission.redirect:canAnnapurnaYojanaTemporaryHoldUpBulkAction')->name('annapurna-yojana.bulk-holdup-approve-list');
    });

    Route::get('annapurna-yojana-verification/local-revert-documents', \App\Livewire\ProcessApplication\LocalRevertDocumentsList::class)->name('annapurna-yojana.local-revert-documents');

    Route::get('annapurna-yojana-lot-generation', [AnnapurnaYojanaLotController::class, 'lotGenerationIndex'])->middleware('permission.redirect:canCreateVerifyLot')->name('ay-lot-generation');
    Route::get('annapurna-yojana-lot-approval', [AnnapurnaYojanaLotController::class, 'lotApprovalIndex'])->middleware('permission.redirect:canApproveVerifyLot')->name('ay-lot-approval');


    Route::controller(AnnapurnaMISController::class)->group(function () {
        Route::get('annapurna-yojana-mis', 'index')->middleware('permission.redirect:canAnnapurnaYojanaMis')->name('annapurna-yojana-mis');
    });

    Route::controller(CreatedUsersMisController::class)->group(function () {
        Route::get('created-users-mis', 'index')->middleware('permission.redirect:canViewCreatedUsersMis')->name('created-users-mis');
    });

    Route::controller(AYMisDistrictController::class)->group(function () {
        Route::get('ay-mis-district', 'index')->middleware('permission.redirect:canAyMisDistrict')->name('ay-mis-district');
        Route::get('ay-mis-block-subdivision', 'blockSubdivisionIndex')->middleware('permission.redirect:canAyMisBlockSubdivision')->name('ay-mis-block-subdivision');
        Route::get('ay-mis-gp-ward', 'gpWardIndex')->middleware('permission.redirect:canAyMisGpWard')->name('ay-mis-gp-ward');
        Route::get('ay-ben-listing', 'benListingIndex')->middleware('permission.redirect:canAyBenListing')->name('ay-ben-listing');
        Route::get('ay-mis-district-count', 'districtCountIndex')->middleware('permission.redirect:canViewAymisDistrictCount')->name('ay-mis-district-count');
        Route::get('ay-mis-block-subdivision-count', 'blockSubdivisionCountIndex')->middleware('permission.redirect:canViewAymisBlockSubdivisionCount')->name('ay-mis-block-subdivision-count');
        Route::get('ay-mis-gp-ward-count', 'gpWardCountIndex')->middleware('permission.redirect:canViewAymisGpWardCount')->name('ay-mis-gp-ward-count');
        Route::get('app-status-mis', 'appStatusMisIndex')->middleware('permission.redirect:canViewAppStatusMis')->name('app-status-mis');
        Route::get('ay-app-status-mis', 'ayAppStatusMisIndex')->middleware('permission.redirect:canViewAYAppStatusMis')->name('ay-app-status-mis');
        Route::get('ay-mis-block-municipality', 'blockMunicipalityIndex')->middleware('permission.redirect:canAYMisReportBlockMunicipality')->name('ay-mis-block-municipality');
        Route::get('summarised-report-mis', 'summarisedReportMisIndex')->middleware('permission.redirect:canSummarisedReportMis')->name('summarised-report-mis');
        Route::get('ay-consolidated-enquiry-mis', 'consolidatedEnquiryMisReportIndex')->middleware('permission.redirect:canAyConsolidatedEnquiryMis')->name('ay-consolidated-enquiry-mis');
        Route::get('paid-on-3june-status-mis', 'digitalizationStatusIndex')->middleware('permission.redirect:canPaidOn3juneStatusMis')->name('paid-on-3june-status-mis');
    });

    Route::get('/probable-holdup-applications', [ProbableHoldUpApplicationsController::class, 'index'])->middleware('permission.redirect:canProbableHoldUpApplications')->name('probable-holdup-applications');

    Route::get('gp-ward-wise-enquiry-queue-report', [GpWardWiseEnquiryQueueReportController::class, 'index'])->middleware('permission.redirect:canGpWardWiseEnquiryQueueReport')->name('gp-ward-wise-enquiry-queue-report');
    Route::get('assembly-wise-enquiry-report', [AssemblyWiseEnquiryReportController::class, 'index'])->middleware('permission.redirect:canAssemblyWiseEnquiryReport')->name('assembly-wise-enquiry-report');
    Route::get('assembly-wise-enquiry-report-new', [AssemblyWiseEnquiryReportController::class, 'indexNew'])->middleware('permission.redirect:canAssemblyWiseEnquiryReportNew')->name('assembly-wise-enquiry-report-new');
    Route::get('assembly-wise-enquiry-report-excel', [AssemblyWiseEnquiryReportController::class, 'exportExcel'])->name('assembly-wise-enquiry-report.excel');
    Route::get('assembly-wise-enquiry-report-pdf', [AssemblyWiseEnquiryReportController::class, 'exportPdf'])->name('assembly-wise-enquiry-report.pdf');
    Route::get('assembly-wise-enquiry-report-print', [AssemblyWiseEnquiryReportController::class, 'printReport'])->name('assembly-wise-enquiry-report.print');
    Route::get('assembly-wise-enquiry-report-html', [AssemblyWiseEnquiryReportController::class, 'downloadHtml'])->name('assembly-wise-enquiry-report.html');
    Route::get('ay-applicant-list-report', [AssemblyWiseEnquiryReportController::class, 'indexAYApplicantReport'])->middleware('permission.redirect:canAyApplicantListReport')->name('ay-applicant-list-report');

    Route::get('/office-role-limits-set', OfficeRoleLimits::class)->middleware('permission.redirect:canOfficeRoleLimitSet')->name('office-role-limits-set');
    Route::get('/sql-runner', SqlRunner::class)->middleware('permission.redirect:canSqlRunner')->name('sql-runner');
    Route::get('ay-mis-consolidate', AnnapurnaYojanaConsolidatedMIS::class)->name('ay-mis-consolidate');
    Route::get('/verifier-applications-list', VerifierApplicationsList::class)->middleware('permission.redirect:canVerifierApplicationsList')->name('verifier-applications-list');
    Route::get('/approver-applications-list', ApproverApplicationsList::class)->middleware('permission.redirect:canApproverApplicationsList')->name('approver-applications-list');
    Route::get('/held-up-applications', HeldUpApplicationsList::class)->middleware('permission.redirect:canViewHeldUpApplicationsList')->name('held-up-applications');
    Route::get('other-location-entry-mis', OtherLocationEntriesReport::class)->middleware('permission.redirect:canSeeOtherLocationEntryMis')->name('other-location-entry-mis');
    Route::get('lot-mis-report', LotMisReport::class)->middleware('permission.redirect:canLotMisReport')->name('lot-mis-report');
    Route::get('gp-ward-wise-beneficiary-report', GpWardWiseBeneficiaryReport::class)->middleware('permission.redirect:canViewGpWardWiseBeneficiaryReport')->name('gp-ward-wise-beneficiary-report');
    Route::get('august-paid-beneficiary-list', [AugustPaidBeneficiaryListController::class, 'index'])->middleware('permission.redirect:canViewAugustPaidBeneficiaryList')->name('august-paid-beneficiary-list');
    Route::get('gp-ward-wise-reject-report', GpWardWiseRejectReport::class)->middleware('permission.redirect:canViewGpWardWiseRejectReport')->name('gp-ward-wise-reject-report');
    Route::get('non-applied-families-report', NonAppliedFamiliesReport::class)->name('non-applied-families-report');


    Route::get('lot-track-admin-payment-02072026', LotWiseApproveTrack::class)->middleware('permission.redirect:canLotTrack')->name('lot-track-admin-payment-02072026');
    Route::get('lot-wise-approve-track', LotWiseApproveTrackPayment::class)->middleware('permission.redirect:canLotWiseApproveTrack')->name('lot-wise-approve-track');
    Route::get('applicant-status-check', [ApplicantStatusTrackController::class, 'index'])->middleware('permission.redirect:canApplicantStatusCheck')->name('applicant-status-check');
    Route::get('applicant-status-check1', [ApplicantStatusTrackController::class, 'index1'])->name('applicant-status-check1');
    Route::get('applicant-status-check-new', [ApplicantStatusTrackController::class, 'indexNew'])->middleware('permission.redirect:canApplicantStatusCheckNew')->name('applicant-status-check-new');
    Route::get('grievance-claim-track', [GrievanceClaimTrackController::class, 'index'])->middleware('permission.redirect:canGrievanceClaimTrack')->name('grievance-claim-track');
    Route::get('elasticsearch-tester', ElasticSearchTester::class)->name('elasticsearch-tester');
    Route::get('aadhaar-tester', AadhaarTester::class)->name('aadhaar-tester');

    Route::controller(AYRejAppBenController::class)->group(function () {
        Route::get('/ay-recommend-reject-approved-beneficiary', 'verifierIndex')->middleware('permission.redirect:canAyRecommendationForRejectApprovedBeneficiary')->name('ay-recommend-reject-approved-beneficiary');
        Route::get('/ay-reject-revert-approved-beneficiary', 'approverIndex')->middleware('permission.redirect:canAyRejectRevertApprovedBeneficiary')->name('ay-reject-revert-approved-beneficiary');
        Route::get('/ay-reject-recomended-beneficiary', 'approverRejectIndex')->middleware('permission.redirect:canAyRejectRecommendedBeneficiary')->name('ay-reject-recomended-beneficiary');
        Route::get('/ay-revert-reject-beneficiary', 'revertRejectIndex')->middleware('permission.redirect:canAyRevertRejectBeneficiary')->name('ay-revert-reject-beneficiary');
        Route::get('/ay-revert-exception-beneficiary', 'revertRejectIndex')->middleware('permission.redirect:canAyRevertExceptionBeneficiary')->name('ay-revert-exception-beneficiary');
    });
    Route::get('/jks-pae-marking', [JksPaeMarkingController::class, 'index'])->middleware('permission.redirect:canJksPaeMarking')->name('jks-pae-marking');

    Route::get('/ay-revert-reject-to-approve', RevertRejectToApprove::class)
        ->middleware('permission.redirect:canAyRevertRejectToApprove')
        ->name('ay-revert-reject-to-approve');

    Route::controller(AYStatusConsolidatedMISController::class)->group(function () {
        Route::get('/ay-status-consolidated-mis-enquiry', 'enquiryIndex')->middleware('permission.redirect:canAyStatusConsolidatedMisEnquiry')->name('ay-status-consolidated-mis-enquiry');
        Route::get('/ay-status-consolidated-mis-verifier', 'verifierIndex')->middleware('permission.redirect:canAyStatusConsolidatedMisVerifier')->name('ay-status-consolidated-mis-verifier');
        Route::get('/ay-status-consolidated-mis-approver', 'approverIndex')->middleware('permission.redirect:canAyStatusConsolidatedMisApprover')->name('ay-status-consolidated-mis-approver');
        Route::get('/ay-jks-pfe-consolidated-mis', 'JksPfeConsolidatedMisIndex')->middleware('permission.redirect:canAyJksPfeConsolidatedMis')->name('ay-jks-pfe-consolidated-mis');
        Route::get('/ay-consolidated-status-report', 'consolidatedStatusIndex')->middleware('permission.redirect:canConsolidationSumarizedStatusMisReport')->name('ay-consolidated-status-report');
        Route::get('/ay-consolidated-mis-july', 'consolidatedMisJulyIndex')->middleware('permission.redirect:canAyConsolidatedMisJuly')->name('ay-consolidated-mis-july');
        Route::get('/ay-detailed-status-mis-report', 'detailedStatusIndex')->name('ay-detailed-status-mis-report');
        Route::get('/ay-consolidated-mis-august-payment', 'consolidatedMisAugustPaymentIndex')->middleware('permission.redirect:canAyConsolidatedMisAugustPayment')->name('ay-consolidated-mis-august-payment');
    });

    Route::controller(AdminController::class)->group(function () {
        Route::get('/lgd-mismatch-report', 'lgdMismatchReport')->name('lgd-mismatch-report');
        Route::get('role-wise-menu', 'roleWiseMenu')->name('role-wise-menu');
    });

    Route::controller(AYBenListingReportController::class)->group(function () {
        Route::get('ay-ben-listing-report', 'index')->middleware('permission.redirect:canAyBenListingReport')->name('ay-ben-listing-report');
    });

    // Edit Non Applied Annapurna Application Module
    Route::get('/edit-non-applied-annapurna-application', [AYApplicationSearchController::class, 'index'])->middleware('permission.redirect:canEditNonAppliedAnnapurnaApplication')->name('edit-non-applied-annapurna-application');

    // Next Level Role ID Management Route
    Route::get('/next-level-role-manager', NextLevelRoleManager::class)->name('next-level-role-manager');

    // APY Data Prep Viewer (Cross Check)
    Route::get('/apy-data-prep-viewer', ApyDataPrepViewer::class)->name('apy-data-prep-viewer');
    Route::get('/apy-data-prep-viewer/export-csv', [ApyDataPrepExportController::class, 'export'])->name('apy-data-prep.export-csv');

    // Visual Dashboard
    Route::controller(VisualDashboardController::class)->group(function () {
        Route::get('ay-district-protlet', 'districtPorlet')->name('ay-district-protlet');
        Route::post('ay-district-count', 'getDistrictCounts')->name('ay-district-count');
        Route::post('map-district-count', 'getDistrictCounts')->name('map.district.count');
    });

    Route::controller(AYPriorityProcessController::class)->group(function () {
        Route::get('/ay-priority-verifier-index', 'verifierIndex')->name('ay-priority-verifier-index');
        Route::get('/ay-priority-approver-index', 'approverIndex')->middleware('permission.redirect:canAyPriorityApproverIndex')->name('ay-priority-approver-index');
        Route::post('/ay-priority-approve', 'ayPriorityApprove')->name('ay-priority-approve');
        Route::post('/ay-priority-bulk-approve', 'bulkApproveList')->middleware('permission.redirect:canAyPriorityBulkApprove')->name('ay-priority-bulk-approve');
        Route::get('/priority-app', 'index')->middleware('permission.redirect:canPriorityVerifier')->name('priority-app');
        Route::get('/priority-app/details/{family_id}', 'getDetails')->name('priority-app.details');
    });


    Route::controller(ClaimGrievanceController::class)->group(function () {
        Route::get('grievance-claim-processing', 'grievanceClaimProcessing')->middleware('permission.redirect:canGrievanceClaimProcessing')->name('grievance-claim-processing');
        Route::get('grievance-claim-approval', 'grievanceClaimApproval')->middleware('permission.redirect:canAyPriorityApproverIndex')->name('grievance-claim-approval');
        Route::get('grievance-claim/document/{documentId}/{lgd_district_code?}', 'viewDocument')->name('grievance-claim.document');
        Route::get('grievance-claim-mis', 'grievanceClaimMis')->middleware('permission.redirect:canGrievanceClaimMis')->name('grievance-claim-mis');
    });
});
Route::get('/sms-test', SmsTest::class)->name('sms-test');
Route::get('/debug-session-logs', [SysDiagSessionProfilerController::class, 'inspect'])->name('debug-session-logs');
Route::controller(DocumentTestController::class)->group(function () {
    Route::get('/document-tester', 'index')->name('document-tester.index');
    Route::get('/document-response-viewer', 'viewByResponseId')->name('document-tester.response-viewer');
    Route::get('/document-tester/view/{response_id}', 'viewDocument')->name('document-tester.view');
    Route::post('/document-tester/upload', 'uploadDocumentForMember')->name('document-tester.upload');
});

Route::controller(AuthenticationTestController::class)->group(function () {
    Route::get('/login-test', 'loginTest')->name('login-test');
    Route::post('/loginPost-test', 'loginCheckTest')
        ->middleware('throttle:login')
        ->name('loginPost-test');
    Route::get('/reset-password-test', 'resetPasswordTest')->middleware('2fa')->name('reset-password-test');
    Route::post('/resetPasswordPost-test', 'resetPasswordPostTest')->middleware('2fa')->name('resetPasswordPost-test');
});
