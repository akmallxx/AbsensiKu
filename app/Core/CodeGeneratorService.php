<?php

namespace App\Core;

use CodeIgniter\Database\BaseConnection;

/**
 * Generates sequential ERP document numbers (e.g. INV/202612/0001, PEG-0001).
 */
class CodeGeneratorService
{
    public static function nextCode(
        string $table,
        string $column,
        string $prefix,
        int $padLength = 4,
        ?BaseConnection $db = null
    ): string {
        $db ??= \Config\Database::connect();

        $row = $db->table($table)
            ->select($column)
            ->like($column, $prefix, 'after')
            ->orderBy($column, 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $nextNumber = 1;
        if ($row && ! empty($row[$column])) {
            $suffix = substr((string) $row[$column], strlen($prefix));
            if (is_numeric($suffix)) {
                $nextNumber = ((int) $suffix) + 1;
            }
        }

        return $prefix . str_pad((string) $nextNumber, $padLength, '0', STR_PAD_LEFT);
    }
}
