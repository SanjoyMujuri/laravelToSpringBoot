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
        abort_unless(app()->environment(['local', 'staging']), 404);

        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.dev-login');
    }

    public function store(DevLoginRequest $request): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'staging']), 404);

        $userObj = $this->userService->findbyMobile($request->validated()['mobile_no']);

        if (is_null($userObj)) {
            return back()->withErrors(['mobile_no' => [__('messages.mobilenonotregister')]]);
        }

        Auth::login($userObj);

        return redirect()->route('dashboard');
    }
}
