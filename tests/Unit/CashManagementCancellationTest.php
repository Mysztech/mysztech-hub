<?php

use App\Models\CashManagement;
use App\Services\PendingChangesService;

test('device sync rejects cash management deletion', function () {
    $service = new class extends PendingChangesService
    {
        public function deleteCashManagement(): void
        {
            $this->handleDelete(CashManagement::class, 'entry');
        }
    };

    expect(fn () => $service->deleteCashManagement())
        ->toThrow(RuntimeException::class, 'Cash management entries cannot be deleted');
});
