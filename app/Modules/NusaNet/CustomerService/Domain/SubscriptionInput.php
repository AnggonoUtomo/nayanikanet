<?php

namespace App\Modules\NusaNet\CustomerService\Domain;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SubscriptionInput
{
    public function details(array $input, bool $update = false): array
    {
        $allowed = ['location_id', 'package_id', 'billing_start_at', ...($update ? ['revision'] : ['customer_id', 'request_key'])];
        $this->keys($input, $allowed);

        return Validator::make($input, [
            'location_id' => 'required|ulid', 'package_id' => 'required|ulid',
            'billing_start_at' => ['required', 'date_format:Y-m-d', 'regex:/^[0-9]{4}-[0-9]{2}-01$/D', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            ...($update ? ['revision' => 'required|integer|min:1'] : ['customer_id' => 'required|ulid', 'request_key' => 'required|uuid']),
        ], $this->messages(), ['location_id' => 'lokasi', 'package_id' => 'paket', 'customer_id' => 'pelanggan', 'billing_start_at' => 'awal penagihan', 'request_key' => 'kunci permintaan', 'revision' => 'versi'])->validate();
    }

    public function transition(array $input): array
    {
        $this->keys($input, ['status', 'revision', 'reason']);
        if (is_string($input['reason'] ?? null)) {
            $input['reason'] = trim($input['reason']);
        }

        return Validator::make($input, ['status' => 'required|in:ACTIVE,SUSPENDED,TERMINATED', 'revision' => 'required|integer|min:1', 'reason' => ['required', 'string', 'min:5', 'max:500', 'not_regex:/\x00/']], $this->messages(), ['reason' => 'alasan', 'status' => 'status', 'revision' => 'versi'])->validate();
    }

    private function keys(array $input, array $allowed): void
    {
        if (array_diff(array_keys($input), $allowed)) {
            throw ValidationException::withMessages(['form' => 'Kolom layanan tidak dikenal. Harga dan status awal ditentukan server.']);
        }
    }

    private function messages(): array
    {
        return ['required' => 'Kolom :attribute wajib diisi.', 'ulid' => 'Pilihan :attribute tidak sah.', 'uuid' => 'Kunci permintaan tidak sah.', 'date_format' => 'Awal penagihan harus tanggal pertama bulan yang dipilih.', 'regex' => 'Awal penagihan harus tanggal pertama bulan yang dipilih.', 'after_or_equal' => 'Awal penagihan paling awal Januari 2000.', 'before' => 'Awal penagihan paling akhir Desember 2099.', 'in' => 'Status tidak tersedia.', 'integer' => 'Versi harus berupa bilangan bulat.', 'min' => 'Kolom :attribute terlalu singkat.', 'max' => 'Kolom :attribute terlalu panjang.', 'not_regex' => 'Kolom :attribute mengandung karakter terlarang.'];
    }
}
