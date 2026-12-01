<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') return;

        $rows = DB::select('SELECT s.TABLE_NAME, s.INDEX_NAME, s.NON_UNIQUE, s.SEQ_IN_INDEX,
            s.COLUMN_NAME, s.SUB_PART, c.DATA_TYPE, c.CHARACTER_MAXIMUM_LENGTH,
            c.CHARACTER_OCTET_LENGTH, c.IS_NULLABLE, c.COLUMN_DEFAULT, c.COLLATION_NAME
            FROM information_schema.STATISTICS s
            JOIN information_schema.COLUMNS c ON c.TABLE_SCHEMA=s.TABLE_SCHEMA
                AND c.TABLE_NAME=s.TABLE_NAME AND c.COLUMN_NAME=s.COLUMN_NAME
            WHERE s.TABLE_SCHEMA=DATABASE() ORDER BY s.TABLE_NAME,s.INDEX_NAME,s.SEQ_IN_INDEX');
        $groups = collect($rows)->groupBy(fn ($r) => $r->TABLE_NAME.'.'.$r->INDEX_NAME);
        $shorten = [];
        $indexes = [];
        foreach ($groups as $columns) {
            $strings = $columns->filter(fn ($c) => in_array($c->DATA_TYPE, ['varchar', 'char', 'text', 'tinytext', 'mediumtext', 'longtext']));
            $bytes = $columns->sum(fn ($c) => $strings->contains($c)
                ? ($c->SUB_PART ?? $c->CHARACTER_MAXIMUM_LENGTH) * ($c->CHARACTER_OCTET_LENGTH / $c->CHARACTER_MAXIMUM_LENGTH)
                : 8);
            if ($bytes <= 1000 || $strings->isEmpty()) continue;
            // Leave room for non-string columns and engine bookkeeping.
            $budget = 960 - ($columns->count() - $strings->count()) * 8;
            $limits = [];
            foreach ($strings as $c) {
                $length = min(191, (int) floor($budget / $strings->count() / ($c->CHARACTER_OCTET_LENGTH / $c->CHARACTER_MAXIMUM_LENGTH)));
                $limits[$c->COLUMN_NAME] = min($length, (int)$c->CHARACTER_MAXIMUM_LENGTH);
                if (!$c->NON_UNIQUE) {
                    // Unique/primary indexes must cover the entire value, never a prefix.
                    $key = $c->TABLE_NAME.'.'.$c->COLUMN_NAME;
                    $shorten[$key] = ['column'=>$c, 'length'=>min($shorten[$key]['length'] ?? PHP_INT_MAX, $limits[$c->COLUMN_NAME])];
                }
            }
            if ($columns->first()->NON_UNIQUE) $indexes[] = [$columns, $limits];
        }

        // Check every affected column before the first DDL; never truncate existing data.
        foreach ($shorten as ['column'=>$c, 'length'=>$length]) {
            $max = DB::table($c->TABLE_NAME)->max(DB::raw('CHAR_LENGTH('.$this->quote($c->COLUMN_NAME).')'));
            if ($max > $length) throw new RuntimeException("Cannot shorten {$c->TABLE_NAME}.{$c->COLUMN_NAME}: existing value exceeds {$length} characters. No index repair was applied.");
        }
        foreach ($shorten as ['column'=>$c, 'length'=>$length]) {
            $default = $c->COLUMN_DEFAULT === null ? ($c->IS_NULLABLE === 'YES' ? ' DEFAULT NULL' : '')
                : ' DEFAULT '.DB::connection()->getPdo()->quote($c->COLUMN_DEFAULT);
            DB::statement('ALTER TABLE '.$this->quote($c->TABLE_NAME).' MODIFY '.$this->quote($c->COLUMN_NAME)
                .' '.$c->DATA_TYPE.'('.$length.') COLLATE '.$this->quote($c->COLLATION_NAME)
                .' '.($c->IS_NULLABLE === 'YES' ? 'NULL' : 'NOT NULL').$default);
        }
        foreach ($indexes as [$columns, $limits]) {
            $first = $columns->first();
            $fields = $columns->map(function ($c) use ($limits, $shorten) {
                $field = $this->quote($c->COLUMN_NAME);
                $currentLength = $shorten[$c->TABLE_NAME.'.'.$c->COLUMN_NAME]['length'] ?? $c->CHARACTER_MAXIMUM_LENGTH;
                return isset($limits[$c->COLUMN_NAME]) && $limits[$c->COLUMN_NAME] < $currentLength
                    ? $field.'('.$limits[$c->COLUMN_NAME].')' : $field;
            })->implode(', ');
            DB::statement('ALTER TABLE '.$this->quote($first->TABLE_NAME).' DROP INDEX '.$this->quote($first->INDEX_NAME)
                .', ADD INDEX '.$this->quote($first->INDEX_NAME).' ('.$fields.')');
        }
    }

    private function quote(string $name): string
    {
        return '`'.str_replace('`', '``', $name).'`';
    }

    public function down(): void
    {
        // Keep compatible indexes: restoring wider ones would reintroduce import failures.
    }
};
