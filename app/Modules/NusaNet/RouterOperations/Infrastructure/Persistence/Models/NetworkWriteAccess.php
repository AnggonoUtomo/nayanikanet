<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class NetworkWriteAccess extends Model
{
    use HasUlids;

    protected $table = 'network_write_access';

    protected $guarded = ['id'];

    protected $hidden = ['username', 'password'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return ['username' => 'encrypted', 'password' => 'encrypted', 'revision' => 'integer'];
    }
}
