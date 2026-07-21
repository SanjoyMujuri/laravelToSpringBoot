<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;

class CaptchaController extends Controller
{
    public function refreshCaptcha()
    {
        return '<img src="'.config('app.url').'/captcha/flat?'.Str::random(8).'" alt="captcha" class="h-full w-auto object-contain rounded-lg">';

    }
}
