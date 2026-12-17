<?php

namespace App\Modules\NusaNet\CustomerService\Domain;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CustomerInput
{
    public function validate(array $input, bool $update = false): array
    {
        if (array_diff(array_keys($input), ['number', 'name', 'phone', 'notes', 'status', ...($update ? ['revision'] : [])])) {
            throw ValidationException::withMessages(['form' => 'Kolom pelanggan tidak dikenal.']);
        }
        foreach (['number', 'name', 'phone', 'notes', 'status'] as $key) {
            if (is_string($input[$key] ?? null)) {
                $input[$key] = trim($input[$key]);
            }
        }
        if (is_string($input['number'] ?? null)) {
            $input['number'] = strtoupper($input['number']);
        }

        return Validator::make($input, [
            'number' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/D'],
            'name' => ['required', 'string', 'max:120', 'regex:/^[^\x00-\x1F\x7F]+$/u'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^(?=(?:\D*[0-9]){7,15}\D*$)\+?[0-9][0-9 ()-]{6,28}$/D'],
            'notes' => ['nullable', 'string', 'max:2000', 'not_regex:/\x00/'], 'status' => 'required|in:ACTIVE,ARCHIVED',
            ...($update ? ['revision' => 'required|integer|min:1'] : []),
        ], ['required' => 'Kolom :attribute wajib diisi.', 'max' => 'Kolom :attribute terlalu panjang.', 'regex' => 'Format :attribute tidak sah.', 'in' => 'Pilihan :attribute tidak tersedia.', 'integer' => 'Versi harus berupa bilangan bulat.'], ['number' => 'nomor pelanggan', 'name' => 'nama', 'phone' => 'telepon', 'notes' => 'catatan', 'status' => 'status', 'revision' => 'versi'])->validate();
    }
}
