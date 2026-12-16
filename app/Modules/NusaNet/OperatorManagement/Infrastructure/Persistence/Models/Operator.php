<?php

namespace App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Factories\OperatorFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Operator extends Model
{
    use HasFactory, HasUlids;

    public const STATUSES = ['DRAFT', 'PENDING_ACTIVATION', 'ACTIVE', 'SUSPENDED', 'CLOSED'];

    protected $guarded = ['id', 'revision'];

    protected $attributes = ['status' => 'DRAFT', 'timezone' => 'Asia/Jakarta'];

    protected function casts(): array
    {
        return ['activated_at' => 'immutable_datetime'];
    }

    protected static function newFactory(): OperatorFactory
    {
        return OperatorFactory::new();
    }

    protected static function booted(): void
    {
        static::updating(function (self $model): void {
            $model->revision = ((int) $model->getOriginal('revision')) + 1;
        });
        static::saving(function (self $operator): void {
            $operator->code = strtoupper(trim($operator->code));
            $operator->name = trim($operator->name);
            validator($operator->getAttributes(), [
                'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/D'],
                'name' => ['required', 'string', 'max:200'],
                'status' => ['required', Rule::in(self::STATUSES)],
                'timezone' => ['required', 'string', 'max:64', 'timezone:all'],
            ], ['*' => 'Identitas operator tidak sah.'])->validate();
        });
    }
}
