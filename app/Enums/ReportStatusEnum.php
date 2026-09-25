<?php

namespace App\Enums;

enum ReportStatusEnum: string
{
    case Generating = 'generating';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Generating => 'Generating',
            self::Completed => 'Ready',
            self::Failed => 'Failed',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Generating => 'warning',
            self::Completed => 'success',
            self::Failed => 'danger',
        };
    }
}
