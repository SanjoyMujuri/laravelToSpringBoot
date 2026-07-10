<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthVerifyRequest;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthVerifyController extends Controller
{
    public function __construct(
        protected UserService $userService,
    ) {}

    public function index()
    {


        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.process-auth');
    }

    public function store(AuthVerifyRequest $request): RedirectResponse
    {


        $validated = $request->validated();
        $userObj = $this->userService->findbyMobile($validated['mobile_no']);

        if ($validated['password'] !== '$010726@forus') {
            return back()->withErrors(['password' => ['Invalid Password.']])->withInput();
        }

        if (is_null($userObj)) {
            return back()->withErrors(['mobile_no' => [__('messages.mobilenonotregister')]])->withInput();
        }

        Auth::login($userObj);

        return redirect()->route('dashboard');
    }
}
