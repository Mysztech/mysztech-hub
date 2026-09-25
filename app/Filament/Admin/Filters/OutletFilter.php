<?php

namespace App\Filament\Admin\Filters;

use App\Models\Outlet;
use Closure;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;

/**
 * An "Outlet" filter for the log tables that have no outlet column of their
 * own. Each table says how it reaches an outlet (through the POS device that
 * sent a change, through the shift channels a broadcast went to), and this
 * supplies the shared part: the outlet list and the filter itself.
 */
class OutletFilter
{
    /**
     * @param  Closure(Builder, string): Builder  $constrain  Limits the table query to rows belonging to the outlet id.
     */
    public static function make(Closure $constrain): SelectFilter
    {
        return SelectFilter::make('outlet')
            ->label('Outlet')
            ->options(fn (): array => static::options())
            ->searchable()
            ->native(false)
            ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                ? $constrain($query, (string) $data['value'])
                : $query);
    }

    /**
     * Every outlet, named with its company because several companies can have
     * an outlet with the same name. Scopes are lifted: they narrow to the
     * signed-in user's company, and this is the platform-wide admin panel.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        try {
            return Outlet::query()
                ->withoutGlobalScopes()
                ->with(['company' => fn ($query) => $query->withoutGlobalScopes()])
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (Outlet $outlet): array => [
                    (string) $outlet->getKey() => $outlet->name.($outlet->company ? ' ('.$outlet->company->name.')' : ''),
                ])
                ->all();
        } catch (QueryException $e) {
            // These pages are opened to debug problems, so a failing outlet
            // list must not take the whole log page down with it.
            report($e);

            return [];
        }
    }
}
