<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForgetpasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\OtpVerificationRequest;
use App\Http\Requests\ResetPasswordPostTestRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\ValidateOtpRequest;
use App\Models\User;
use App\Models\User_audit_trail;
use App\Models\UserRoleSchemeOfficeMapping;
use App\Services\AuthenticationService;
use App\Services\SendSmsService;
use App\Services\SessionTracker;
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

class AuthenticationTestController extends Controller
{
    public function __construct(
        protected AuthenticationService $authenticationService,
        protected SendSmsService $sendsmsService,
        protected UserService $userService,
        protected WbIfmsSmsService $wbIfmsSmsService,
    ) {}

    // ── Auth Pages ───────────────────────────────────────────────────────────

    public function loginTest()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.index_test');
    }

    public function forgetPassword(): View
    {
        return view('auth.forgetpassword');
    }

    // ── Login Flow (With CryptoJS Password Decryption) ─────────────────────────

    public function loginCheckTest(LoginRequest $request)
    {
        $userData = $request->validated();

        try {
            $key = config('app.encryption_key');
            $iv = config('app.encryption_iv');
            $decryptedPassword = openssl_decrypt($userData['password'], 'AES-128-CBC', $key, 0, $iv);
            if ($decryptedPassword !== false) {
                $userData['password'] = $decryptedPassword;
            }
        } catch (\Exception $e) {
            // keep original if decryption fails
        }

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
            return redirect('reset-password-test?token_id=' . Crypt::encrypt($user_id) . '&source_type=' . Crypt::encrypt($source_type));
        }

        if ($source_type == 2) {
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
                $request->session()->regenerate();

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

    // ── Reset Password (With Cloned Decryption Request) ───────────────────────

    public function resetPasswordTest(ResetPasswordRequest $request)
    {
        $request->validated();

        return view('auth.resetpassword_test', [
            'user_id' => Crypt::decrypt($request->get('token_id')),
            'source_type' => Crypt::decrypt($request->get('source_type')),
        ]);
    }

    public function resetPasswordPostTest(ResetPasswordPostTestRequest $request)
    {
        $userData = $request->validated();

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

            return redirect('login-test')->with('success', __('messages.passwordsucessfullyreset'));
        }

        DB::rollback();

        return back()->withErrors(['errors' => [__('messages.dbroolback')]]);
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    private function sendOtpAndRedirect(int $userId, string $mobileNo, int $sourceType): RedirectResponse
    {
        try {
            $otp = app()->isLocal() || app()->environment('staging')
                ? '123456'
                : (string) rand(111111, 999999);

            DB::beginTransaction();

            $message = "Your OTP for Family Level Data Collection Portal login is $otp. Govt of West Bengal.";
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

            return back()->withErrors(['errors' => ['EX:' . $e->getMessage()]]);
        }
    }
}
