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
            'password' => 'required|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'mobile_no.required' => __('messages.mobilerequired'),
            'mobile_no.regex' => __('messages.invalidMobile'),
            'mobile_no.digits' => __('messages.mobile10digit'),
            'password.required' => 'Password is required.',
        ];
    }
}
