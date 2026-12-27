<?php

namespace App\Modules\NusaNet\OperatorManagement\Domain;

class RequestOperatorContext
{
    public ?OperatorContext $current = null;

    /** Hanya selama penghitungan petunjuk UI; tidak dipakai untuk tindakan server. */
    public ?OperatorContext $uiReadContext = null;
}
