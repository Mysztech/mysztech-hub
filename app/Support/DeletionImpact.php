<?php

namespace App\Support;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Builds the read-only "related data" summary shown inside delete confirmation modals.
 * Display only: it never changes how a record is deleted.
 */
class DeletionImpact
{
    /**
     * @param  array<string, array{label: string, note?: string, relations: array<string, string>}>  $groups
     *                                                                                                        Keyed by group id; relations map a display label to a relationship method on the model.
     */
    public static function view(Model $record, array $groups): View
    {
        $impact = [];

        foreach ($groups as $key => $group) {
            $counts = self::count($record, $group['relations']);

            if ($counts !== []) {
                $impact[$key] = [
                    'label' => $group['label'],
                    'note' => $group['note'] ?? null,
                    'counts' => $counts,
                ];
            }
        }

        return view('filament.components.delete-impact', ['impact' => $impact]);
    }

    /**
     * @param  array<string, string>  $relations
     * @return array<string, int>
     */
    public static function count(Model $record, array $relations): array
    {
        $counts = [];

        foreach ($relations as $label => $relation) {
            if (! method_exists($record, $relation)) {
                continue;
            }

            try {
                $total = $record->{$relation}()->withoutGlobalScopes()->count();
            } catch (Throwable $e) {
                report($e);

                continue;
            }

            if ($total > 0) {
                $counts[$label] = $total;
            }
        }

        return $counts;
    }
}
