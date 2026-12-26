<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class TunnelProvision extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected $hidden = ['username', 'password'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return ['username' => 'encrypted', 'password' => 'encrypted', 'binding_revision' => 'integer'];
    }
}
