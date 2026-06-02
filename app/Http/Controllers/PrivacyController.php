<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PrivacyController extends Controller
{
    public function copyrightPolicy()
    {
        return view('policy.copyright');
    }

    public function disclaimer()
    {
        return view('policy.disclaimer');
    }

    public function hyperlinkPolicy()
    {
        return view('policy.hyperlink');
    }

    public function privacyPolicy()
    {
        return view('policy.privacy-policy');
    }

    public function termsAndConditions()
    {
        return view('policy.terms-and-conditions');
    }
}
