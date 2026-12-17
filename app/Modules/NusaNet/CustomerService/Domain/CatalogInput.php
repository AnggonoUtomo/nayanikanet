<?php

namespace App\Modules\NusaNet\CustomerService\Domain;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CatalogInput
{
    public function package(array $input, bool $update = false): array
    {
        $this->keys($input, ['code', 'name', 'speed_label', 'monthly_price', 'active', 'description', ...($update ? ['revision'] : [])]);
        $input = $this->trim($input);
        if (is_string($input['code'] ?? null)) {
            $input['code'] = strtoupper($input['code']);
        }
        $price = $input['monthly_price'] ?? null;
        if ((! is_int($price) && ! is_string($price)) || ! preg_match('/^(0|[1-9][0-9]{0,11})$/D', (string) $price)) {
            throw ValidationException::withMessages(['monthly_price' => 'Harga harus bilangan bulat rupiah antara 0 dan 999999999999, tanpa pecahan atau pemisah.']);
        }
        $data = Validator::make($input, [
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/D'],
            'name' => 'required|string|max:120', 'speed_label' => 'required|string|max:80',
            'monthly_price' => 'required', 'active' => 'required|boolean', 'description' => ['nullable', 'string', 'max:2000', 'not_regex:/\x00/'],
            ...($update ? ['revision' => 'required|integer|min:1'] : []),
        ], $this->messages(), ['code' => 'kode paket', 'name' => 'nama', 'speed_label' => 'label kecepatan', 'active' => 'status', 'description' => 'deskripsi'])->validate();
        $data['monthly_price'] = (int) $data['monthly_price'];
        $data['active'] = (bool) $data['active'];

        return $data;
    }

    public function location(array $input, bool $update = false): array
    {
        $this->keys($input, ['address', 'notes', ...($update ? ['revision'] : [])]);

        return Validator::make($this->trim($input), [
            'address' => ['required', 'string', 'max:2000', 'not_regex:/\x00/'], 'notes' => ['nullable', 'string', 'max:2000', 'not_regex:/\x00/'],
            ...($update ? ['revision' => 'required|integer|min:1'] : []),
        ], $this->messages(), ['address' => 'alamat', 'notes' => 'catatan'])->validate();
    }

    private function keys(array $input, array $allowed): void
    {
        if (array_diff(array_keys($input), $allowed)) {
            throw ValidationException::withMessages(['form' => 'Kolom tidak dikenal.']);
        }
    }

    private function trim(array $input): array
    {
        return array_map(fn ($value) => is_string($value) ? trim($value) : $value, $input);
    }

    private function messages(): array
    {
        return ['required' => 'Kolom :attribute wajib diisi.', 'string' => 'Kolom :attribute harus berupa teks.', 'max' => 'Kolom :attribute terlalu panjang.', 'regex' => 'Format :attribute tidak sah.', 'not_regex' => 'Kolom :attribute mengandung karakter terlarang.', 'boolean' => 'Status tidak sah.', 'integer' => 'Versi harus berupa bilangan bulat.'];
    }
}
