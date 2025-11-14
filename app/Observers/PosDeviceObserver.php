<?php

namespace App\Observers;

use App\Models\PosDevice;

class PosDeviceObserver
{
    public function deleting(PosDevice $posDevice): void
    {

        $posDevice->shifts()->withoutGlobalScopes()->delete();

        $posDevice->printerSettings()->withoutGlobalScopes()->delete();

        $posDevice->printingLogs()->withoutGlobalScopes()->delete();

        $posDevice->cashDrawerLogs()->withoutGlobalScopes()->delete();

        $posDevice->errorLogs()->withoutGlobalScopes()->delete();

    }
}
