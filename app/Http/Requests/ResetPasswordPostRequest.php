<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\UserIdRule;
use App\Rules\SourceTypeRule;
class ResetPasswordPostRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation()
    {
        $key = config('app.encryption_key');
        $iv = config('app.encryption_iv');

        $decrypted_user_password = openssl_decrypt($this->user_password, 'AES-128-CBC', $key, 0, $iv);
        $decrypted_confirm_user_password = openssl_decrypt($this->confirm_user_password, 'AES-128-CBC', $key, 0, $iv);

        if ($decrypted_user_password !== false) {
            $this->merge([
                'user_password' => $decrypted_user_password,
            ]);
        }
        if ($decrypted_confirm_user_password !== false) {
            $this->merge([
                'confirm_user_password' => $decrypted_confirm_user_password,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_password' => [
                    'required', 
                    'string', 
                    'min:8', 
                    'regex:/[a-z]/', 
                    'regex:/\d/', 
                    'regex:/[!@#$%^&*(),.?":{}|<>]/'
                ],
            'confirm_user_password' => ['required', 'same:user_password'],
            'captcha' => 'required|captcha'
        ];
    }

    public function messages()
    {
       
        return [
            'user_password.required' => __('messages.Passwordrequired'),
            'user_password.min' => __('messages.Passwordminchar'),
            'user_password.regex' => __('messages.Passwordhealth'),
            'confirm_user_password.required' => __('messages.ConfirmPasswordrequired'),
            'confirm_user_password.same' => __('messages.passwordsame'),
            'captcha.required' => __('messages.Captcharequired'),
            'captcha.captcha' => __('messages.invalidCaptcha'),
        ];
    }
}
