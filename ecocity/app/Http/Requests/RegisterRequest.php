<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasRegistrationRules;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use HasRegistrationRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmailAndPhoneInput();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => $this->personNameRules(false),
            'phone' => $this->registrationPhoneRules(true),
            'email' => $this->registrationEmailRules(),
            'password' => $this->passwordRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('ecocity.email_taken'),
            'phone.unique' => 'Пользователь с таким номером телефона уже зарегистрирован.',
            'password.regex' => 'Пароль должен содержать минимум одну букву и одну цифру.',
        ];
    }
}
