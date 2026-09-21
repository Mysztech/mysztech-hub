<?php

namespace App\Enums;

enum ReportTypeEnum: string
{
    case ItemsExport = 'items_export';

    public function label(): string
    {
        return match ($this) {
            self::ItemsExport => 'Items export',
        };
    }
}
