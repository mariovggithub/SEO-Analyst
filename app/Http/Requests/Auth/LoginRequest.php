<?php

namespace App\Http\Requests\Auth;

use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class LoginRequest extends FortifyLoginRequest
{
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $usernameField = Fortify::username();
        $rawUsername = $this->input($usernameField);

        if (is_string($rawUsername)) {
            $this->merge([
                $usernameField => Str::lower(trim($rawUsername)),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            Fortify::username() => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom validation messages for login fields.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $usernameField = Fortify::username();

        return [
            "{$usernameField}.required" => 'Username wajib diisi.',
            "{$usernameField}.string" => 'Format username tidak valid.',
            "{$usernameField}.min" => 'Username minimal 3 karakter.',
            "{$usernameField}.max" => 'Username maksimal 50 karakter.',
            "{$usernameField}.regex" => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Format kata sandi tidak valid.',
            'password.max' => 'Kata sandi melebihi panjang maksimum yang diizinkan.',
        ];
    }

    /**
     * Never honor persistent "remember me" tokens under strict 15-minute idle policy.
     */
    public function boolean($key = null, $default = false, $strict = false): bool
    {
        if ($key === 'remember') {
            return false;
        }

        return parent::boolean($key, $default, $strict);
    }
}
