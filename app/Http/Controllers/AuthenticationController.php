<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForgetpasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\OtpVerificationRequest;
use App\Http\Requests\ResetPasswordPostRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\ValidateOtpRequest;
use App\Models\User;
use App\Models\User_audit_trail;
use App\Models\UserRoleSchemeOfficeMapping;
use App\Services\AuthenticationService;
use App\Services\SendSmsService;
use App\Services\UserService;
use App\Services\WbIfmsSmsService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AuthenticationController extends Controller
{
    public function __construct(
        protected AuthenticationService $authenticationService,
        protected SendSmsService $sendsmsService,
        protected UserService $userService,
        protected WbIfmsSmsService $wbIfmsSmsService,
    ) {}

    // ── Auth Pages ───────────────────────────────────────────────────────────

    public function login()
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.index');
    }

    public function forgetPassword(): View
    {
        return view('auth.forgetpassword');
    }

    // ── Login Flow ───────────────────────────────────────────────────────────

    public function loginCheck(LoginRequest $request)
    {
        $userData = $request->validated();

        $userObj = $this->userService->findbyMobile($userData['mobile_no']);

        if (is_null($userObj)) {
            return back()->withErrors(['mobile_no' => [__('messages.mobilenonotregister')]]);
        }

        if ($this->userService->isPasswordSet($userObj->id) === false) {
            return back()->withErrors(['password' => [__('messages.passwordnotsend')]]);
        }

        if ($this->userService->validPassword($userObj->id, $userData['password']) === false) {
            return back()->withErrors(['password' => [__('messages.invalidPassword')]]);
        }

        if ($this->userService->isPasswordExpired($userObj->id) === false) {
            return back()->withErrors(['password' => [__('messages.passwordexpire')]]);
        }

        return $this->sendOtpAndRedirect(
            userId: $userObj->id,
            mobileNo: $userData['mobile_no'],
            sourceType: 2
        );
    }

    // ── Forget Password Flow ─────────────────────────────────────────────────

    public function forgetPasswordPost(ForgetpasswordRequest $request): RedirectResponse
    {
        $userData = $request->validated();
        $user_obj = $this->userService->findbyMobile($userData['mobile_no']);

        if (empty($user_obj)) {
            return back()->withErrors(['mobile_no' => [__('messages.mobilenonotregister')]]);
        }

        return $this->sendOtpAndRedirect(
            userId: $user_obj->id,
            mobileNo: $userData['mobile_no'],
            sourceType: 1
        );
    }

    // ── OTP Pages ────────────────────────────────────────────────────────────

    public function otpVerification(OtpVerificationRequest $request)
    {
        $request->validated();

        return view('auth.otpverification', [
            'user_id' => Crypt::decrypt($request->get('token_id')),
            'source_type' => Crypt::decrypt($request->get('source_type')),
        ]);
    }

    public function otpValidate(ValidateOtpRequest $request)
    {
        $request->validated();

        $user_id = Crypt::decrypt($request->get('token_id'));
        $source_type = Crypt::decrypt($request->get('source_type'));

        $user = User::where('id', $user_id)->where('is_active', 1)->first();

        if (! $user) {
            return redirect('login')->withErrors(['errors' => [__('messages.invalidSignature')]]);
        }

        if (md5($request->get('otp')) !== $user->last_otp) {
            return back()->withErrors(['otp' => [__('messages.invalidOtp')]]);
        }

        if ($source_type == 1) {
            return redirect('reset-password?token_id=' . Crypt::encrypt($user_id) . '&source_type=' . Crypt::encrypt($source_type));
        }

        if ($source_type == 2) {
            // Check if user is already logged in from another device
            if ($user->is_login == 1) {
                return redirect()->route('already-logged-in', [
                    'token_id' => Crypt::encrypt($user_id),
                ]);
            }

            $updated = User::where('id', $user_id)->update(['flag_sent_otp' => 0]);

            if ($updated) {
                $user = User::where('id', $user_id)->where('is_active', 1)->first();
                $request->session()->flush();
                Auth::login($user);

                return redirect('/dashboard');
            }
        }
    }

    public function resendOtp(Request $request)
    {
        $user_id = Crypt::decrypt($request->get('token_id'));
        $source_type = Crypt::decrypt($request->get('source_type'));
        $user_obj = $this->userService->find($user_id);

        return $this->sendOtpAndRedirect(
            userId: $user_obj->id,
            mobileNo: $user_obj->mobile_no,
            sourceType: $source_type
        );
    }

    // ── Reset Password ────────────────────────────────────────────────────────

    public function resetPassword(ResetPasswordRequest $request)
    {
        $request->validated();

        return view('auth.resetpassword', [
            'user_id' => Crypt::decrypt($request->get('token_id')),
            'source_type' => Crypt::decrypt($request->get('source_type')),
        ]);
    }

    public function resetPasswordPost(ResetPasswordPostRequest $request)
    {
        $request->validated();

        $user_id = Crypt::decrypt($request->get('token_id'));
        $source_type = Crypt::decrypt($request->get('source_type'));
        $user_obj = $this->userService->find($user_id);

        if ($source_type != 1) {
            return back()->withErrors(['errors' => [__('messages.dbroolback')]]);
        }

        $c_time = Carbon::now()->setTimezone('Asia/Kolkata')->format('Y/m/d H:i:s');
        $password_expires_at = Carbon::now()->setTimezone('Asia/Kolkata')->addDays(90)->format('Y/m/d H:i:s');

        DB::beginTransaction();

        $trailSave = User_audit_trail::create([
            'old_password' => $user_obj->password,
            'new_password' => bcrypt($request->user_password),
            'operation_type' => 10,
            'operate_by' => $user_obj->id,
            'operate_to_user_id' => $user_obj->id,
            'ip_address' => request()->ip(),
            'user_agent' => $request->header('User-Agent'),
            'operation_time' => $c_time,
        ]);

        $updated = User::where('id', $user_obj->id)->update([
            'password' => bcrypt($request->user_password),
            'flag_sent_otp' => 0,
            'password_set_time' => $c_time,
            'password_expires_at' => $password_expires_at,
            'updated_at' => $c_time,
        ]);

        if ($updated && $trailSave->id) {
            DB::commit();

            return redirect('login')->with('success', __('messages.passwordsucessfullyreset'));
        }

        DB::rollback();

        return back()->withErrors(['errors' => [__('messages.dbroolback')]]);
    }

    // ── Already Logged In (Interstitial Page) ─────────────────────────────────

    public function alreadyLoggedIn(Request $request)
    {
        $user_id = Crypt::decrypt($request->get('token_id'));
        $user = User::where('id', $user_id)->where('is_active', 1)->first();

        if (! $user) {
            return redirect('login')->withErrors(['errors' => [__('messages.invalidSignature')]]);
        }

        $mapping = UserRoleSchemeOfficeMapping::where('user_id', $user->id)
            ->select('role_id')
            ->first();

        $roleName = $mapping ? \Spatie\Permission\Models\Role::find($mapping->role_id)?->name : 'N/A';

        return view('auth.already-logged-in', [
            'user_name' => $user->name,
            'user_role' => $roleName,
            'token_id'  => Crypt::encrypt($user_id),
        ]);
    }

    public function continueLogin(Request $request): RedirectResponse
    {
        $user_id = Crypt::decrypt($request->input('token_id'));
        $user = User::where('id', $user_id)->where('is_active', 1)->first();

        if (! $user) {
            return redirect('login')->withErrors(['errors' => [__('messages.invalidSignature')]]);
        }

        // Find active session IDs from activity log (login events without matching logout)
        $loginSessionIds = Activity::where('causer_id', $user->id)
            ->where('causer_type', User::class)
            ->where('log_name', 'auth')
            ->where('event', 'login')
            ->whereNotNull('session_id')
            ->pluck('session_id');

        $logoutSessionIds = Activity::where('causer_id', $user->id)
            ->where('causer_type', User::class)
            ->where('log_name', 'auth')
            ->whereIn('event', ['logout', 'force_logout_all'])
            ->whereNotNull('session_id')
            ->pluck('session_id');

        $activeSessionIds = $loginSessionIds->diff($logoutSessionIds)->unique();

        // Destroy each via session handler (works for both database and Redis)
        $handler = session()->getHandler();
        foreach ($activeSessionIds as $sid) {
            $handler->destroy($sid);
        }

        // Belt-and-suspenders: also delete from sessions table for database driver
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        // Reset flag, clear OTP, then login
        User::where('id', $user->id)->update(['is_login' => 0, 'flag_sent_otp' => 0]);

        $request->session()->flush();
        Auth::login($user); // Listener sets is_login = 1

        // Log the force-logout event
        activity('auth')
            ->causedBy($user)
            ->event('force_logout_all')
            ->tap(function ($activity) {
                $activity->session_id = session()->getId();
            })
            ->withProperties([
                'ip_address' => request()->ip(),
                'reason'     => 'continue_login_from_interstitial',
                'logout_time' => now(),
            ])
            ->log("{$user->name} force-logged out from all other devices and continued login");

        return redirect('/dashboard');
    }

    public function cancelLogin(): RedirectResponse
    {
        return redirect('login');
    }

    // ── Logout ────────────────────────────────────────────────────────────────

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    /**
     * Generate OTP, send via WB IFMS SMS gateway, track it, and redirect to OTP validation page.
     *
     * @param  int  $userId  ID of the user
     * @param  string  $mobileNo  Mobile number to send OTP to
     * @param  int  $sourceType  1 = forget-password flow, 2 = login flow
     */
    // private function sendOtpAndRedirect(int $userId, string $mobileNo, int $sourceType): RedirectResponse
    // {

    //     try {
    //         $otp = app()->isLocal() || app()->environment('staging')
    //             ? '123456'
    //             : (string) rand(111111, 999999);

    //         DB::beginTransaction();

    //         $message = "Your OTP for Annapurna Yojana Portal login is $otp. Annapurna Yojana Team, Govt of WB.";
    //         $smsResult = $this->wbIfmsSmsService->sendOtp($mobileNo, $message);
    //         $smsTracked = $this->sendsmsService->SmstrackInsert($userId, $mobileNo, $otp);
    //         $otpStored = $this->authenticationService->userLastOtpStore($userId, $otp);

    //         User::where('id', $userId)->update([
    //             "flag_sent_otp" => 1,
    //             "last_otp" => md5($otp),
    //             "updated_at" => date('Y-m-d H:i:s')
    //         ]);

    //         if ($smsResult['success'] && $smsTracked && $otpStored) {
    //             DB::commit();
    //             return redirect()->route('otp-validate', [
    //                 'source_type' => Crypt::encrypt($sourceType),
    //                 'token_id' => Crypt::encrypt($userId),
    //             ])->with('success', __('messages.otpsend'));
    //         } else {
    //             DB::rollBack();
    //             return back()->withErrors(['errors' => ['Failed To send Sms']]);
    //         }
    //     } catch (\Exception $e) {

    //         DB::rollBack();
    //         return back()->withErrors(['errors' => ["EX:" + $e->getMessage()]]);

    //         // return back()->withErrors(['errors' => ['Failed To send Sms']]);
    //     }
    // }
    private function sendOtpAndRedirect(int $userId, string $mobileNo, int $sourceType): RedirectResponse
    {
        try {
            $otp = app()->isLocal() || app()->environment('staging')
                ? '123456'
                : (string) rand(111111, 999999);

            DB::beginTransaction();

            $message = "Your OTP for Family Level Data Collection Portal login is $otp. Govt of West Bengal.";
            // $message1 = "Your OTP for Annapurna Yojana Portal login is $otp. Annapurna Yojana Team, Govt of WB.";
            $smsResult = null;

            if (app()->environment('production')) {
                $smsResult = $this->wbIfmsSmsService->sendOtp($mobileNo, $message);
            } else {
                $smsResult = (['success' => true]);
            }
            $smsTracked = $this->sendsmsService->SmstrackInsert($userId, $mobileNo, $otp);
            $otpStored = $this->authenticationService->userLastOtpStore($userId, $otp);

            User::where('id', $userId)->update([
                'flag_sent_otp' => 1,
                'last_otp' => md5($otp),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            if ($smsResult['success'] && $smsTracked && $otpStored) {
                DB::commit();

                return redirect()->route('otp-validate', [
                    'source_type' => Crypt::encrypt($sourceType),
                    'token_id' => Crypt::encrypt($userId),
                ])->with('success', __('messages.otpsend'));
            } else {
                DB::rollBack();

                return back()->withErrors(['errors' => ['Failed To send Sms']]);
            }
        } catch (\Exception $e) {

            DB::rollBack();

            return back()->withErrors(['errors' => ['EX:' + $e->getMessage()]]);

            // return back()->withErrors(['errors' => ['Failed To send Sms']]);
        }
    }
}
