<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;

class CaptchaController extends Controller
{
    public function refreshCaptcha()
    {
        return '<img src="'.config('app.url').'/captcha/math?'.Str::random(8).'" alt="captcha">';

    }
}
