<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** Validates the "Create account" form. */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // If no registration code is configured in .env, registration is switched off
        // and Laravel answers "403 Forbidden" before validating anything.
        return filled(config('catalogue.registration_code'));
    }

    protected function prepareForValidation(): void
    {
        // "Admin@Site.com " and "admin@site.com" must count as the same address.
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'registration_code' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    // hash_equals compares in constant time, so the code cannot be guessed by timing.
                    if (! hash_equals((string) config('catalogue.registration_code'), (string) $value)) {
                        $fail('That registration code is not correct.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Please choose a username.',
            'username.min' => 'The username must be at least 3 characters.',
            'username.regex' => 'Use only letters, numbers, dots, dashes and underscores.',
            'username.unique' => 'That username is already taken.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'That does not look like a valid email address.',
            'email.unique' => 'An account with that email address already exists.',
            'password.required' => 'Please choose a password.',
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => 'The password must be at least 8 characters.',
            'registration_code.required' => 'Please enter the registration code.',
        ];
    }
}
