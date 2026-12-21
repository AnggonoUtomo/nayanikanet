<?php

namespace App\Modules\NusaNet\CustomerService\Domain;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerListInput
{
    public static function validate(array $input, array $statuses = [], bool $period = false): array
    {
        $keys = ['page', 'per_page', ...($statuses ? ['status'] : []), ...($period ? ['period'] : [])];
        if (array_diff(array_keys($input), $keys)) {
            throw ValidationException::withMessages(['form' => 'Penyaring tidak dikenal.']);
        }
        $data = validator($input, ['page' => 'sometimes|required|integer|min:1|max:100000', 'per_page' => 'sometimes|required|integer|min:1|max:100',
            ...($statuses ? ['status' => ['sometimes', 'required', 'string', Rule::in($statuses)]] : []),
            ...($period ? ['period' => 'sometimes|required|date_format:Y-m'] : [])], ['*' => 'Periksa halaman, jumlah baris, status, atau periode yang diminta.'])->validate();

        return ['page' => (int) ($data['page'] ?? 1), 'per_page' => (int) ($data['per_page'] ?? 20), ...array_intersect_key($data, array_flip(['status', 'period']))];
    }
}
