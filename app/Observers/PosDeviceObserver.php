<?php

namespace App\Observers;

use App\Models\PosDevice;

class PosDeviceObserver
{
    public function deleting(PosDevice $posDevice): void
    {

        $posDevice->shifts()->delete();

        $posDevice->printerSettings()->delete();

        $posDevice->printingLogs()->delete();

        $posDevice->cashDrawerLogs()->delete();

        $posDevice->errorLogs()->delete();

    }
}
