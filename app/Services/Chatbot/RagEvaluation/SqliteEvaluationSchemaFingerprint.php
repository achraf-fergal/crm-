<?php

namespace App\Services\Chatbot\RagEvaluation;

use PDO;
use RuntimeException;

/** Fingerprint only the SQLite schema and migration history used by Golden evaluation. */
final class SqliteEvaluationSchemaFingerprint
{
    /** @var list<string> */
    private const TABLES = [
        'phases',
        'projects',
        'properties',
        'property_attributes',
        'property_attribute_options',
        'property_attribute_values',
        'property_statuses',
        'property_type_attributes',
        'property_types',
    ];

    public function fingerprint(PDO $connection): string
    {
        if ($connection->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new RuntimeException('SQLite schema fingerprint requires a SQLite connection.');
        }

        $objects = $connection->query("SELECT type, name, tbl_name, sql FROM sqlite_master WHERE type IN ('table', 'index', 'trigger', 'view')")
            ->fetchAll(PDO::FETCH_ASSOC);
        $tableNames = [...self::TABLES, 'migrations'];
        $views = [];
        foreach ($objects as $object) {
            if ($object['type'] === 'view') {
                $views[$object['name']] = (string) ($object['sql'] ?? '');
            }
        }
        $relevantViews = $this->relevantViews($views);
        $schema = [];
        foreach ($objects as $object) {
            $type = (string) $object['type'];
            $name = (string) $object['name'];
            $tableName = (string) $object['tbl_name'];
            if (($type === 'table' && in_array($name, $tableNames, true))
                || (($type === 'index' || $type === 'trigger') && in_array($tableName, $tableNames, true))
                || ($type === 'view' && in_array($name, $relevantViews, true))) {
                $schema[] = [
                    'type' => $type,
                    'name' => $name,
                    'table' => $tableName,
                    'sql' => $object['sql'],
                ];
            }
        }
        usort($schema, static fn (array $left, array $right): int => [$left['type'], $left['name'], $left['table']] <=> [$right['type'], $right['name'], $right['table']]);

        $foreignKeys = [];
        foreach (self::TABLES as $table) {
            if (! $this->hasTable($objects, $table)) {
                continue;
            }
            $rows = $connection->query('PRAGMA foreign_key_list('.$this->quoteIdentifier($table).')')->fetchAll(PDO::FETCH_ASSOC);
            usort($rows, static fn (array $left, array $right): int => [(int) $left['id'], (int) $left['seq']] <=> [(int) $right['id'], (int) $right['seq']]);
            $foreignKeys[$table] = $rows;
        }

        $migrationHistory = null;
        if ($this->hasTable($objects, 'migrations')) {
            $migrationHistory = $connection->query('SELECT migration, batch FROM migrations ORDER BY migration, batch')->fetchAll(PDO::FETCH_ASSOC);
        }

        return hash('sha256', json_encode([
            'schema' => $schema,
            'foreign_keys' => $foreignKeys,
            'migration_history' => $migrationHistory,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    /** @param array<string, string> $views
     * @return list<string>
     */
    private function relevantViews(array $views): array
    {
        $relevant = [];
        $references = [...self::TABLES, 'migrations'];
        do {
            $changed = false;
            foreach ($views as $name => $sql) {
                if (isset($relevant[$name])) {
                    continue;
                }
                foreach ($references as $reference) {
                    if (preg_match('/(?<![A-Za-z0-9_])'.preg_quote($reference, '/').'(?![A-Za-z0-9_])/i', $sql) === 1) {
                        $relevant[$name] = true;
                        $references[] = $name;
                        $changed = true;
                        break;
                    }
                }
            }
        } while ($changed);

        $names = array_keys($relevant);
        sort($names, SORT_STRING);

        return $names;
    }

    /** @param list<array<string, mixed>> $objects */
    private function hasTable(array $objects, string $table): bool
    {
        foreach ($objects as $object) {
            if ($object['type'] === 'table' && $object['name'] === $table) {
                return true;
            }
        }

        return false;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
