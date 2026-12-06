<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasRegistrationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    use HasRegistrationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => $this->passwordRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'Текущий пароль указан неверно.',
            'password.regex' => 'Пароль должен содержать минимум одну букву и одну цифру.',
        ];
    }
}
