<?php

namespace App\Models\Concerns;

/**
 * Eloquent does not support composite primary keys natively.
 *
 * The localized description tables use `(entity_id, language_id)`. Without an
 * override, save()/delete() constrain on the default `id` column, which does
 * not exist. SQLite silently matched zero rows (so updates were lost), while
 * MySQL/MariaDB raised "Unknown column 'id'". Declaring `$compositeKey` on the
 * model makes writes constrain on the real key columns.
 */
trait HasCompositeKey
{
    protected function setKeysForSaveQuery($query)
    {
        $columns = (array) ($this->compositeKey ?? []);

        if ($columns === []) {
            return parent::setKeysForSaveQuery($query);
        }

        foreach ($columns as $column) {
            $query->where($column, '=', $this->getAttribute($column));
        }

        return $query;
    }
}
