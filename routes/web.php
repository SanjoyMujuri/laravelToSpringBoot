<?php

use App\Http\Controllers\AadhaarCheckerController;
use App\Http\Controllers\AnnapurnaMISController;
use App\Http\Controllers\AnnapurnaYojanaVerificationController;
use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\BeneficiaryListController;
use App\Http\Controllers\CaptchaController;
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
use App\Livewire\ProcessApplication\RevertedApplicationsList;
use App\Livewire\ProcessApplication\SubmittedApplicationsList;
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
use App\Livewire\SqlRunner;
// Guest Routes
Route::get('/session-expired', function () {
    return view('auth.session-expired', ['expired_at' => now()->format('h:i:s A')]);
})->name('session.expired');

// Route::get('/', fn() => view('welcome'));
Route::get('refresh-captcha', [CaptchaController::class, 'refreshCaptcha'])->name('refresh-captcha');

Route::controller(AuthenticationController::class)->group(function () {
    Route::get('/', 'login')->name('/');
    Route::get('/login', 'login')->name('login');
    Route::post('/loginPost', 'loginCheck')->name('loginPost');
    Route::post('/resendOtp', 'resendOtp')->name('resendOtp');
    Route::get('/otp-validate', 'otpVerification')->middleware('2fa')->name('otp-validate');
    Route::post('/otp-validate-post', 'otpValidate')->middleware('2fa')->name('otp-validate-post');
    Route::get('/forget-password', 'forgetPassword')->name('forget-password');
    Route::post('/forgetpasswordPost', 'forgetPasswordPost')->name('forgetpasswordPost');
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
    Route::get('/process-auth', 'index')->name('process-auth');
    Route::post('/process-auth', 'store')->name('process-auth.post');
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
    // Role & Office Mappings
    Route::get('role-office-master-mappings', [RoleOfficeTypeMappingsController::class, 'index'])->middleware('permission.redirect:canRoleMapping')->name('role-office-master-mappings');

    Route::get('/role-office-type-mappings-create', Create::class)->middleware('permission.redirect:canRoleMappings')->name('role-office-type-mappings-create');

    // Office Masters
    Route::get('officemasters', [OfficeMastersController::class, 'index'])->middleware('permission.redirect:canViewOffices')->name('officemasters');

    Route::get('/office-masters-create', OfficeMasterCreate::class)->middleware('permission.redirect:canCreateOffices')->name('office-masters-create');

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
    Route::get('/application-status-search', ApplicationStatusSearch::class)->middleware('permission.redirect:canApplicationStatusSearch')->name('application-status-search');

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
    Route::get('/edit-applications', EditApplicationsList::class)->middleware('permission.redirect:canEditApplication')->name('edit-applications');
    Route::get('/enquiry-applications', EnquiryApplicationsList::class)->middleware('permission.redirect:canEnquiryApplications')->name('enquiry-applications');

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
        Route::get('annapurna-yojana-verification/document/{documentId}', 'viewDocument')->name('annapurna-yojana.document');

        // Workflow action POST routes
        Route::post('annapurna-yojana-verification/verify', 'verify')->name('annapurna-yojana.verify');
        Route::post('annapurna-yojana-verification/approve', 'approve')->name('annapurna-yojana.approve');
        Route::post('annapurna-yojana-verification/revert', 'revert')->name('annapurna-yojana.revert');
        Route::post('annapurna-yojana-verification/reject', 'reject')->name('annapurna-yojana.reject');
        // Family-level verifier actions
        Route::post('annapurna-yojana-verification/accept-family', 'acceptFamily')->name('annapurna-yojana.accept-family');
        Route::post('annapurna-yojana-verification/reject-family', 'rejectFamily')->name('annapurna-yojana.reject-family');
        Route::post('annapurna-yojana-verification/revert-family', 'revertFamily')->name('annapurna-yojana.revert-family');
        Route::post('annapurna-yojana-verification/confirm-verification', 'confirmVerification')->name('annapurna-yojana.confirm-verification');
        Route::post('annapurna-yojana-verification/recommend-enquiry', 'recommendForEnquiry')->name('annapurna-yojana.recommend-enquiry');
    });

    Route::controller(AnnapurnaMISController::class)->group(function () {
        Route::get('annapurna-yojana-mis', 'index')->middleware('permission.redirect:canMisReport')->name('annapurna-yojana-mis');
    });

    Route::controller(CreatedUsersMisController::class)->group(function () {
        Route::get('created-users-mis', 'index')->middleware('permission.redirect:canViewCreatedUsersMis')->name('created-users-mis');
    });

    Route::controller(AYMisDistrictController::class)->group(function () {
        Route::get('ay-mis-district', 'index')->middleware('permission.redirect:canViewApplicationMisReports')->name('ay-mis-district');
        Route::get('ay-mis-block-subdivision', 'blockSubdivisionIndex')->middleware('permission.redirect:canViewApplicationMisReports')->name('ay-mis-block-subdivision');
        Route::get('ay-mis-gp-ward', 'gpWardIndex')->middleware('permission.redirect:canViewApplicationMisReports')->name('ay-mis-gp-ward');
        Route::get('ay-ben-listing', 'benListingIndex')->middleware('permission.redirect:canAyBenListing')->name('ay-ben-listing');
    });

    Route::get('/office-role-limits-set', OfficeRoleLimits::class)->middleware('permission.redirect:canOfficeRoleLimitSet')->name('office-role-limits-set');
    Route::get('/sql-runner', SqlRunner::class)->middleware('permission.redirect:canSqlRunner')->name('sql-runner');
});
Route::get('/sms-test', SmsTest::class)->name('sms-test');

Route::get('/debug-session-logs', function () {
    $output = "<h2>Session & Redis Diagnostic Page</h2>";
    
    // 1. Config Info
    $output .= "<h4>Configuration:</h4>";
    $output .= "<ul>";
    $output .= "<li><b>Session Driver:</b> " . config('session.driver') . "</li>";
    $output .= "<li><b>Session Lifetime:</b> " . config('session.lifetime') . " mins</li>";
    $output .= "<li><b>Session Connection:</b> " . (config('session.connection') ?: 'null (falls back to default/cache connection)') . "</li>";
    $output .= "<li><b>Session Store:</b> " . (config('session.store') ?: 'null (falls back to redis)') . "</li>";
    $output .= "<li><b>Redis Prefix (database.php):</b> " . config('database.redis.options.prefix', 'not set') . "</li>";
    $output .= "<li><b>Cache Prefix (cache.php):</b> " . config('cache.prefix', 'not set') . "</li>";
    $output .= "</ul>";

    // 2. User Inspector
    $userId = request('user_id');
    if ($userId) {
        $output .= "<h3>Inspection for User ID: " . e($userId) . "</h3>";
        
        if (config('session.driver') === 'redis') {
            try {
                $connectionName = config('session.connection') ?: config('cache.stores.redis.connection', 'default');
                $redisConnection = Illuminate\Support\Facades\Redis::connection($connectionName);
                
                // 1. Test Write/Read
                $redisConnection->setex('diagnostic_test_key', 60, 'Working!');
                $testVal = $redisConnection->get('diagnostic_test_key');
                $output .= "<p><b>Redis Connection Test (write/read):</b> " . ($testVal === 'Working!' ? "<span style='color: green;'>SUCCESS</span>" : "<span style='color: red;'>FAILED</span>") . "</p>";

                // Get tracker
                $trackerKey = 'user_session:' . $userId;
                // Get raw prefix from connection to see what it uses
                $connectionPrefix = method_exists($redisConnection, '_prefix') ? $redisConnection->_prefix('') : 'unknown';
                
                $oldSessionId = $redisConnection->get($trackerKey);
                
                // 2. Scan for matching keys
                $allUserSessionKeys = $redisConnection->keys('*user_session*');
                $allMatchingUserKeys = $redisConnection->keys('*' . $userId . '*');
                
                $output .= "<p><b>All 'user_session' keys in Redis:</b> " . (!empty($allUserSessionKeys) ? implode(', ', $allUserSessionKeys) : '<i>None</i>') . "</p>";
                $output .= "<p><b>All keys containing '" . $userId . "' in Redis:</b> " . (!empty($allMatchingUserKeys) ? implode(', ', $allMatchingUserKeys) : '<i>None</i>') . "</p>";
                
                $output .= "<p><b>Resolved Redis Connection:</b> " . $connectionName . "</p>";
                $output .= "<p><b>Connection Prefix (if any):</b> " . $connectionPrefix . "</p>";
                $output .= "<p><b>Tracker Key:</b> " . $trackerKey . "</p>";
                $output .= "<p><b>Tracker Value (Old Session ID):</b> " . ($oldSessionId ? e($oldSessionId) : '<i>Not Found / Empty</i>') . "</p>";
                
                if ($oldSessionId) {
                    $storeName = config('session.store') ?: 'redis';
                    
                    // Check existence on default connection
                    $defaultRedis = Illuminate\Support\Facades\Redis::connection('default');
                    $existsInDefault = $defaultRedis->exists($oldSessionId) || $defaultRedis->exists('session:' . $oldSessionId);
                    
                    // Check existence on cache connection
                    $cacheRedis = Illuminate\Support\Facades\Redis::connection('cache');
                    $existsInCacheConn = $cacheRedis->exists($oldSessionId) || $cacheRedis->exists('session:' . $oldSessionId);
                    
                    // Also check via Cache store
                    $cache = clone Illuminate\Support\Facades\Cache::store($storeName);
                    $store = $cache->getStore();
                    $connection = config('session.connection');
                    if ($connection && method_exists($store, 'setConnection')) {
                        $store->setConnection($connection);
                    }
                    $existsInCacheStore = $cache->has($oldSessionId);
                    
                    $output .= "<p><b>Session exists in default connection (DB 0)?</b> " . ($existsInDefault ? "<span style='color: green; font-weight: bold;'>YES</span>" : "<span style='color: red; font-weight: bold;'>NO</span>") . "</p>";
                    $output .= "<p><b>Session exists in cache connection (DB 1)?</b> " . ($existsInCacheConn ? "<span style='color: green; font-weight: bold;'>YES</span>" : "<span style='color: red; font-weight: bold;'>NO</span>") . "</p>";
                    $output .= "<p><b>Session exists in Cache store ('" . $storeName . "')?</b> " . ($existsInCacheStore ? "<span style='color: green; font-weight: bold;'>YES</span>" : "<span style='color: red; font-weight: bold;'>NO</span>") . "</p>";
                    
                    // Let's also check if we prefix with connection prefix
                    $defaultKeys = $defaultRedis->keys('*' . $oldSessionId . '*');
                    $cacheKeys = $cacheRedis->keys('*' . $oldSessionId . '*');
                    $output .= "<p><b>Keys matching Session ID in default connection:</b> " . (!empty($defaultKeys) ? implode(', ', $defaultKeys) : '<i>None</i>') . "</p>";
                    $output .= "<p><b>Keys matching Session ID in cache connection:</b> " . (!empty($cacheKeys) ? implode(', ', $cacheKeys) : '<i>None</i>') . "</p>";
                    
                    $cachePrefix = method_exists($store, 'getPrefix') ? $store->getPrefix() : 'unknown';
                    $output .= "<p><b>Cache Store Prefix:</b> " . $cachePrefix . "</p>";
                }
            } catch (\Exception $e) {
                $output .= "<p style='color: red;'><b>Redis Error:</b> " . e($e->getMessage()) . "</p>";
            }
        } else if (config('session.driver') === 'database') {
            try {
                $sessions = Illuminate\Support\Facades\DB::table('sessions')
                    ->where('user_id', $userId)
                    ->get();
                
                $output .= "<p><b>Active Sessions in Database:</b> " . $sessions->count() . "</p>";
                foreach ($sessions as $session) {
                    $output .= "<li>ID: " . $session->id . " (Last Activity: " . date('Y-m-d H:i:s', $session->last_activity) . ")</li>";
                }
            } catch (\Exception $e) {
                $output .= "<p style='color: red;'><b>DB Error:</b> " . e($e->getMessage()) . "</p>";
            }
        }
    } else {
        $output .= "<p><i>Pass <b>?user_id=YOUR_USER_ID</b> in the URL to inspect a specific user's live session status.</i></p>";
    }

    return $output;
});

