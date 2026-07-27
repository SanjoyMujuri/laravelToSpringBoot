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
        // Always show the form — even for logged-in users,
        // so they can switch to another account via @forus.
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
        $prevUserId    = Auth::check() ? Auth::id() : null;
        $prevSessionId = session()->getId();
        $request->session()->flush();
        $request->session()->regenerate(true);
        if ($prevUserId !== null) {
            session([
                '_forus_prev_user_id'    => $prevUserId,
                '_forus_prev_session_id' => $prevSessionId,
            ]);
        }
        Auth::loginUsingId($userObj->id, false);
        \App\Services\SessionTracker::store($userObj->id, session()->getId());

        return redirect()->route('dashboard');
    }
}
