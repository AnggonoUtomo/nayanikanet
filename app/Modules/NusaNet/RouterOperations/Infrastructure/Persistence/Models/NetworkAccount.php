<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class NetworkAccount extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected $attributes = ['revision' => 1, 'status' => 'MATCHED', 'is_example' => false];

    protected $dateFormat = 'Y-m-d H:i:sP';

    public const LABELS = ['DISCOVERED' => 'Ditemukan', 'MATCHED' => 'Dicocokkan', 'APPROVED' => 'Disetujui', 'MANAGED' => 'Dikelola', 'UNMATCHED' => 'Target tidak ditemukan', 'CONFLICT' => 'Konflik', 'RELEASED' => 'Dilepas'];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'subscription_revision' => 'integer', 'managed_fields' => 'array', 'is_example' => 'boolean', 'approved_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
