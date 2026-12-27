<?php

return [
    // NUSACORE-DELTA: penanda lokal ini tidak termasuk database/media cadangan.
    'root' => env('RECOVERY_ROOT', storage_path('app/private/'.(env('APP_ENV') === 'testing' ? 'vs024/testing-recovery' : 'recovery'))),
];
