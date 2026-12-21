<?php

namespace App\Modules\NusaNet\CustomerAccess\Domain;

use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CustomerAccessInput
{
    public static function only(array $input, array $keys): void
    {
        if (array_diff(array_keys($input), $keys)) {
            throw ValidationException::withMessages(['form' => 'Kolom permintaan tidak dikenal.']);
        }
    }

    public static function password(): array
    {
        return ['required', 'string', 'max:128', Password::min(12)->mixedCase()->numbers(), 'confirmed'];
    }

    public static function messages(): array
    {
        return ['*' => 'Periksa isian. Kata sandi minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan konfirmasi yang sama.'];
    }
}
