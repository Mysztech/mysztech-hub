<?php

namespace App\Database;

use DateTimeInterface;
use Illuminate\Database\PostgresConnection as BasePostgresConnection;

/**
 * The pgsql connection runs with PDO::ATTR_EMULATE_PREPARES enabled (see
 * config/database.php -- needed so prepared statements survive being handed
 * to a different backend by a connection pooler). Under emulated prepares,
 * PDO substitutes bound values directly into the SQL text according to their
 * PDO param type. The base Connection::prepareBindings() collapses a real
 * PHP bool into a plain (int) 0/1, which then binds as PDO::PARAM_INT and
 * gets embedded as a bare, unquoted numeric literal. Postgres treats that
 * unquoted literal as a concrete `integer`, and integer -> boolean has no
 * implicit/assignment cast, so any update/insert touching a boolean column
 * with a real PHP true/false value fails with:
 *   "column ... is of type boolean but expression is of type integer"
 *
 * Keeping the value as the string 'true'/'false' instead makes PDO bind it
 * as PARAM_STR, which becomes a quoted (untyped) SQL literal that Postgres's
 * boolean input parser accepts from context -- fixing every call site that
 * passes a genuine PHP bool (Eloquent boolean casts, Filament toggles,
 * ->where('flag', true), etc.) without needing to touch each one.
 */
class PostgresConnection extends BasePostgresConnection
{
    public function prepareBindings(array $bindings)
    {
        $grammar = $this->getQueryGrammar();

        foreach ($bindings as $key => $value) {
            if ($value instanceof DateTimeInterface) {
                $bindings[$key] = $value->format($grammar->getDateFormat());
            } elseif (is_bool($value)) {
                $bindings[$key] = $value ? 'true' : 'false';
            }
        }

        return $bindings;
    }
}
