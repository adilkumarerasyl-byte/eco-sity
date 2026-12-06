<?php

namespace App\Http\Requests;

use App\Enums\ParticipationFormat;
use App\Http\Requests\Concerns\HasRegistrationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VolunteerApplicationRequest extends FormRequest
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
            'full_name' => $this->personNameRules(true),
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => $this->registrationPhoneRules(false),
            'participation_format' => ['required', Rule::enum(ParticipationFormat::class)],
            'team_name' => ['nullable', 'required_if:participation_format,team', 'string', 'max:100'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'preferred_times' => ['required', 'array', 'min:1'],
            'preferred_times.*' => ['string', Rule::in(['Будние дни утром', 'Будние дни вечером', 'Выходные дни'])],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }
}
