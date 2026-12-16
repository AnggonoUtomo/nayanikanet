<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Actions;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\Identity\Domain\PasswordRules;
use App\Modules\System\UserManagement\Application\Actions\MutateUser;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateOperator
{
    public function execute(User $actor, array $input): Operator
    {
        Gate::forUser($actor)->authorize('create', Operator::class);
        if (array_diff(array_keys($input), ['code', 'name', 'timezone', 'owner_name', 'owner_email', 'password'])) {
            throw ValidationException::withMessages(['form' => 'Kolom pendaftaran tidak dikenal.']);
        }
        foreach (['code', 'name', 'owner_name', 'owner_email'] as $key) {
            if (is_string($input[$key] ?? null)) {
                $input[$key] = trim($input[$key]);
            }
        }
        if (is_string($input['code'] ?? null)) {
            $input['code'] = strtoupper($input['code']);
        }
        $data = Validator::make($input, ['code' => 'required|string|max:50|regex:/^[A-Z0-9][A-Z0-9_-]*$/|unique:operators,code', 'name' => 'required|string|max:200', 'timezone' => 'required|timezone', 'owner_name' => 'required|string|max:255', 'owner_email' => 'required|email|max:255', 'password' => PasswordRules::rules()], ['required' => 'Kolom :attribute wajib diisi.', 'unique' => 'Kode operator sudah digunakan.', 'regex' => 'Kode hanya berisi huruf, angka, garis bawah atau tanda hubung.', 'timezone' => 'Zona waktu tidak sah.'])->validate();
        try {
            return DB::transaction(function () use ($actor, $data) {
                Gate::forUser($actor)->authorize('create', Operator::class);
                $op = Operator::create(['code' => $data['code'], 'name' => $data['name'], 'timezone' => $data['timezone'], 'status' => 'PENDING_ACTIVATION']);
                try {
                    $user = app(MutateUser::class)->createForOperator($actor, ['name' => $data['owner_name'], 'email' => $data['owner_email'], 'password' => $data['password']], $op->id);
                } catch (ValidationException $e) {
                    $errors = [];
                    foreach ($e->errors() as $key => $messages) {
                        $errors[match ($key) {
                            'email' => 'owner_email','name' => 'owner_name',default => $key
                        }] = $messages;
                    } throw ValidationException::withMessages($errors);
                }
                OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $user->id, 'role_key' => 'owner', 'status' => 'PENDING_ACTIVATION']);
                app(RecordOperatorAudit::class)->execute($actor, $op->id, 'operator.created', [], ['code' => $op->code, 'name' => $op->name, 'status' => $op->status, 'owner_id' => $user->id]);

                return $op;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Kode atau akun sudah digunakan.']);
        }
    }
}
