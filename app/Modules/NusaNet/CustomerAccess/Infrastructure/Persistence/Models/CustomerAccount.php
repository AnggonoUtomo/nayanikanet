<?php

namespace App\Modules\NusaNet\CustomerAccess\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class CustomerAccount extends Authenticatable
{
    use HasApiTokens, HasUlids;

    protected $guarded = ['id'];

    protected $hidden = ['password'];

    protected $attributes = ['is_active' => false, 'revision' => 1];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'revision' => 'integer', 'password' => 'hashed', 'password_changed_at' => 'immutable_datetime'];
    }
}
