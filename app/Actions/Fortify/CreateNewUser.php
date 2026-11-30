<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function create(array $input): User
    {
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['bail', 'required', 'string', Password::min(8), 'confirmed',
                static function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('Пароль должен занимать не более 72 байт в UTF-8.');
                    }
                },
            ],
        ], [
            'name.required' => 'Введите имя.',
            'email.required' => 'Введите электронную почту.',
            'email.email' => 'Проверьте адрес электронной почты.',
            'email.unique' => 'Этот адрес уже зарегистрирован.',
            'password.required' => 'Введите пароль.',
            'password.min' => 'Пароль должен содержать не менее 8 символов.',
            'password.max' => 'Пароль должен содержать не более 72 символов.',
            'password.confirmed' => 'Пароли не совпадают.',
        ])->validate();

        return User::create($validated);
    }
}

