<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class Formcontroller extends Controller
{
    public function index()
    {
        return view('form');
    }
    public function edit()
    {
        return view('form-edit');
    }
    public function enquiryEdit()
    {
        return view('enquiry-form-edit');
    }
    public function applicationLists()
    {
        return view('applicationlists');
    }
}
