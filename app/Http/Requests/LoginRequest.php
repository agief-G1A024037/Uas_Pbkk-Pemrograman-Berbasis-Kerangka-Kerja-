<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    protected $redirectRoute = 'login';

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'max:254', 'email'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function authenticate(): void
    {
        $key = 'login:'.hash('sha256', $this->ip().'|'.$this->email);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'password' => "Terlalu banyak percobaan. Coba lagi dalam $seconds detik.",
            ])->redirectTo(route('login'));
        }

        if (! Auth::attempt($this->validated())) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'password' => 'Email atau kata sandi salah. Periksa kembali dan coba lagi.',
            ])->redirectTo(route('login'));
        }

        RateLimiter::clear($key);
    }
}
