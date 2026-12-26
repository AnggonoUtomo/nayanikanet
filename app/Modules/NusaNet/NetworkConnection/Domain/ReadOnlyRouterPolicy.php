<?php

namespace App\Modules\NusaNet\NetworkConnection\Domain;

final class ReadOnlyRouterPolicy
{
    public static function allows(string $policy): bool
    {
        $items = explode(',', $policy);
        if (in_array('!read', $items, true) || in_array('!api', $items, true)) {
            return false;
        }
        // RouterOS juga mencantumkan hak yang ditolak, misalnya !write.
        $allowed = array_values(array_filter($items, fn ($item) => ! str_starts_with($item, '!')));
        sort($allowed);

        return $allowed === ['api', 'read'];
    }
}
