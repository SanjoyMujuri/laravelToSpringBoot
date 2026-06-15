<?php

namespace App\Http\Controllers;

use App\Http\Requests\DevLoginRequest;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DevLoginController extends Controller
{
    public function __construct(
        protected UserService $userService,
    ) {}

    public function index()
    {


        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.dev-login');
    }

    public function store(DevLoginRequest $request): RedirectResponse
    {


        $validated = $request->validated();
        $userObj = $this->userService->findbyMobile($validated['mobile_no']);

        if ($validated['otp'] !== '555888') {
            return back()->withErrors(['otp' => ['Invalid OTP.']])->withInput();
        }

        if (is_null($userObj)) {
            return back()->withErrors(['mobile_no' => [__('messages.mobilenonotregister')]])->withInput();
        }

        Auth::login($userObj);

        return redirect()->route('dashboard');
    }
}
