<?php

namespace App\Http\Requests;

use App\Support\DateTimeHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'location' => ['required', 'string', 'max:255'],
            'max_participants' => ['required', 'integer', "min:{$minTeamSize}", 'max:1000'],
            'registration_starts_at' => ['required', 'date'],
            'registration_ends_at' => ['required', 'date', 'after_or_equal:registration_starts_at', 'before_or_equal:starts_at'],
            'image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'version' => ['nullable', 'integer'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->hasAny(['starts_at', 'ends_at'])) {
                return;
            }

            $starts = DateTimeHelper::parseAlmatyToUtc($this->input('starts_at'));
            $ends = DateTimeHelper::parseAlmatyToUtc($this->input('ends_at'));

            if ($starts && $ends && $starts->diffInMinutes($ends) > 12 * 60) {
                $v->errors()->add('ends_at', 'Продолжительность мероприятия не может превышать 12 часов.');
            }
        });
    }
}
