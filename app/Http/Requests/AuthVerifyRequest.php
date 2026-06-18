<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuthVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mobile_no' => 'required|regex:/[0-9]{10}/|digits:10',
            'otp' => 'required|digits:6',
        ];
    }

    public function messages(): array
    {
        return [
            'mobile_no.required' => __('messages.mobilerequired'),
            'mobile_no.regex' => __('messages.invalidMobile'),
            'mobile_no.digits' => __('messages.mobile10digit'),
            'otp.required' => 'OTP is required.',
            'otp.digits' => 'OTP must be 6 digits.',
        ];
    }
}
