<?php

use App\Enums\CashManagementTypeEnum;
use App\Models\CashManagement;

test('safe drops have a distinct type and label', function () {
    $entry = new CashManagement(['type' => CashManagementTypeEnum::SafeDrop()->value]);

    expect(CashManagementTypeEnum::SafeDrop()->value)->toBe('3')
        ->and($entry->type_label)->toBe('Safe Drop');
});
