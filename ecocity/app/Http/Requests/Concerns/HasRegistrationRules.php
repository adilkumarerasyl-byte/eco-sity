<?php

namespace App\Http\Requests\Concerns;

use App\Support\PhoneNormalizer;
use Illuminate\Validation\Rule;

trait HasRegistrationRules
{
    /**
     * Общие правила для имени / имени и фамилии.
     *
     * @return list<mixed>
     */
    protected function personNameRules(bool $requireTwoWords = false): array
    {
        $rules = [
            'required',
            'string',
            'min:2',
            'max:100',
            'regex:/^[\p{L}\s-]+$/u',
        ];

        if ($requireTwoWords) {
            $rules[] = function (string $attribute, mixed $value, \Closure $fail): void {
                $words = preg_split('/\s+/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);
                if (! $words || count($words) < 2) {
                    $fail('Укажите имя и фамилию (минимум два слова).');
                }
            };
        }

        return $rules;
    }

    /**
     * Общие правила для email.
     *
     * @return list<mixed>
     */
    protected function registrationEmailRules(?int $ignoreUserId = null): array
    {
        $unique = Rule::unique('users', 'email');
        if ($ignoreUserId !== null) {
            $unique->ignore($ignoreUserId);
        }

        return ['required', 'string', 'email', 'max:255', $unique];
    }

    /**
     * Общие правила для нормализованного телефона.
     *
     * @return list<mixed>
     */
    protected function registrationPhoneRules(bool $uniqueInUsers = true, ?int $ignoreUserId = null): array
    {
        $rules = [
            'required',
            'string',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (PhoneNormalizer::normalize((string) $value) === null) {
                    $fail('Укажите корректный номер телефона в формате +7 (701) 123-45-67.');
                }
            },
        ];

        if ($uniqueInUsers) {
            $unique = Rule::unique('users', 'phone');
            if ($ignoreUserId !== null) {
                $unique->ignore($ignoreUserId);
            }
            $rules[] = $unique;
        }

        return $rules;
    }

    /**
     * Общие правила для пароля: не менее 8 символов, минимум одна буква и одна цифра.
     *
     * @return list<mixed>
     */
    protected function passwordRules(): array
    {
        return [
            'required',
            'string',
            'min:8',
            'confirmed',
            'regex:/\p{L}/u',
            'regex:/[0-9]/',
        ];
    }

    protected function normalizeEmailAndPhoneInput(): void
    {
        $merge = [];
        if ($this->has('email')) {
            $merge['email'] = mb_strtolower(trim((string) $this->input('email')));
        }
        if ($this->has('phone')) {
            $normalized = PhoneNormalizer::normalize((string) $this->input('phone'));
            if ($normalized !== null) {
                $merge['phone'] = $normalized;
            }
        }
        if (! empty($merge)) {
            $this->merge($merge);
        }
    }
}
