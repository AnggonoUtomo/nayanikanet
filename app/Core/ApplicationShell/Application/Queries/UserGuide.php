<?php

namespace App\Core\ApplicationShell\Application\Queries;

use Illuminate\Support\Facades\File;

class UserGuide
{
    public const EDITIONS = ['lengkap', 'super-system', 'super-admin', 'owner', 'admin', 'kasir', 'admin-jaringan'];

    public function content(): array
    {
        return File::json(resource_path('content/user-guide.json'));
    }

    public function publication(string $edition): string
    {
        abort_unless(in_array($edition, self::EDITIONS, true), 404);

        return base_path('output/pdf/user-guide/panduan-'.$edition.'.pdf');
    }
}
