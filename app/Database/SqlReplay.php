<?php

namespace App\Database;

/**
 * SqlReplay — shared preprocessing for replaying mysqldump-style SQL files
 * (baseline schema + reference data). The dumps interleave full-line comments
 * with statements; naive splitting on ";\n" merges a leading comment block into
 * the following statement chunk, and callers that skip chunks starting with
 * "--" then silently drop real statements. This helper strips full-line
 * comments BEFORE splitting so every chunk is a pure SQL statement.
 */
class SqlReplay
{
    /**
     * @return string[] executable statements, comments and empties removed
     */
    public static function statements(string $sql): array
    {
        $lines = preg_split('/\R/', $sql) ?: [];
        $kept  = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            // Strip full-line comments and dump pragmas. Comment style here is
            // always line-oriented in our dumps; no mid-statement inline
            // comment blocks appear inside CREATE/INSERT bodies in these files.
            if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*') || str_starts_with($trimmed, '*/')) {
                continue;
            }
            $kept[] = $line;
        }

        $out = [];
        foreach (preg_split('/;\s*(\R|$)/', implode("\n", $kept)) ?: [] as $stmt) {
            $stmt = trim($stmt);
            if ($stmt !== '') {
                $out[] = $stmt;
            }
        }
        return $out;
    }
}
