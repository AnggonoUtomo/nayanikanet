<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

final class IsolatedTaskDatabase
{
    public static function allowed(): bool
    {
        $name = DB::selectOne('SELECT current_database() AS name')->name;
        if ($name === 'nayanikanet_testing') {
            return true;
        }
        if (! preg_match('/^nusanet_vs024_restore_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}$/D', $name)) {
            return false;
        }
        $taskRoot = realpath(dirname(storage_path()));
        $allowed = realpath(base_path('storage/app/private/vs024'));
        if (! $taskRoot || ! $allowed || ! str_starts_with($taskRoot, $allowed.DIRECTORY_SEPARATOR) || is_link($taskRoot)) {
            return false;
        }
        $marker = $taskRoot.'/owner.json';
        $owner = is_file($marker) ? json_decode(file_get_contents($marker), true) : [];

        return ($owner['task'] ?? null) === 'TASK-NN-024' && ($owner['database'] ?? null) === $name && ($owner['active_database_excluded'] ?? $name) !== $name;
    }
}
