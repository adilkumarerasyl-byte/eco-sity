<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasRegistrationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    use HasRegistrationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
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
        $userId = $this->user()->id;

        return [
            'name' => $this->personNameRules(false),
            'phone' => $this->registrationPhoneRules(true, $userId),
            'email' => $this->registrationEmailRules($userId),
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
        ];
    }
}
