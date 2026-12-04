<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDOException;
use Throwable;

class ChatbotRagConnectionCheck extends Command
{
    protected $signature = 'chatbot:rag:connection-check';

    protected $description = 'Vérifie sans écriture la connexion PostgreSQL dédiée au RAG du chatbot.';

    public function handle(): int
    {
        $connections = config('database.connections', []);
        $connection = $connections['pgsql_rag'] ?? null;
        $defaultConnection = config('database.default');
        $configurationIssues = [];

        if ($defaultConnection !== 'sqlite') {
            $configurationIssues[] = 'DB_CONNECTION doit rester sqlite';
        }

        if (! is_array($connection) || ($connection['driver'] ?? null) !== 'pgsql') {
            $configurationIssues[] = 'connexion database.connections.pgsql_rag avec driver pgsql';
            $connection = is_array($connection) ? $connection : [];
        }

        $schemaName = $connection['schema'] ?? null;
        $schemaName = is_string($schemaName) ? trim($schemaName) : '';

        if ($schemaName !== '' && preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $schemaName) !== 1) {
            $configurationIssues[] = 'RAG_DB_SCHEMA doit être un identifiant PostgreSQL simple et valide';
        }

        $required = [
            'RAG_DB_HOST' => $connection['host'] ?? null,
            'RAG_DB_PORT' => $connection['port'] ?? null,
            'RAG_DB_DATABASE' => $connection['database'] ?? null,
            'RAG_DB_USERNAME' => $connection['username'] ?? null,
            'RAG_DB_PASSWORD' => $connection['password'] ?? null,
            'RAG_DB_SSLMODE' => $connection['sslmode'] ?? null,
            'RAG_DB_SCHEMA' => $schemaName,
        ];

        foreach ($required as $name => $value) {
            if (! is_string($value) && ! is_int($value) || trim((string) $value) === '') {
                $configurationIssues[] = $name;
            }
        }

        $host = trim((string) ($connection['host'] ?? ''));

        if ($host !== '' && $this->isConnectionUrl($host)) {
            $configurationIssues[] = 'RAG_DB_HOST doit contenir uniquement un nom d’hôte, pas une URL';
        }

        $port = $connection['port'] ?? null;

        if (is_string($port) || is_int($port)) {
            $portNumber = filter_var($port, FILTER_VALIDATE_INT);

            if ($portNumber === false || $portNumber < 1 || $portNumber > 65535) {
                $configurationIssues[] = 'RAG_DB_PORT doit être un port entre 1 et 65535';
            }
        }

        $sslMode = strtolower(trim((string) ($connection['sslmode'] ?? '')));

        if ($sslMode !== '' && ! in_array($sslMode, ['require', 'verify-ca', 'verify-full'], true)) {
            $configurationIssues[] = 'RAG_DB_SSLMODE doit imposer SSL';
        }

        $this->line('Configuration : '.($configurationIssues === [] ? 'OK' : 'incomplète ou invalide'));

        if ($configurationIssues !== []) {
            foreach (array_unique($configurationIssues) as $issue) {
                $this->error('À corriger : '.$issue.'.');
            }
        }

        $pdoExtensionLoaded = extension_loaded('pdo_pgsql');
        $pdoDriverAvailable = in_array('pgsql', \PDO::getAvailableDrivers(), true);
        $nativePgsqlExtensionLoaded = extension_loaded('pgsql');
        $pdoAvailable = $this->pdoPgsqlAvailable();

        $this->line('PHP : pdo_pgsql '.($pdoExtensionLoaded ? 'chargé' : 'absent')
            .'; pilote PDO pgsql '.($pdoDriverAvailable ? 'disponible' : 'absent')
            .'; extension native pgsql '.($nativePgsqlExtensionLoaded ? 'chargée' : 'absente').'.');

        if (! $pdoAvailable) {
            $this->error('Connexion : non tentée; le pilote PDO PostgreSQL est obligatoire.');
            $this->line('php.ini actif : '.(php_ini_loaded_file() ?: 'aucun fichier php.ini chargé').'.');

            return self::FAILURE;
        }

        if ($configurationIssues !== []) {
            $this->error('Connexion : non tentée tant que la configuration n’est pas corrigée.');

            return self::FAILURE;
        }

        $this->line('Pilote PDO PostgreSQL : prêt');

        try {
            $db = DB::connection('pgsql_rag');
            $probe = $db->selectOne('SELECT 1 AS connection_ok');

            if (! $probe || (int) $probe->connection_ok !== 1) {
                $this->error('Connexion : échec du contrôle SELECT 1.');

                return self::FAILURE;
            }

            $version = $db->selectOne("SELECT current_setting('server_version') AS server_version");
            $vector = $db->selectOne(
                "SELECT EXISTS (SELECT 1 FROM pg_extension WHERE extname = 'vector') AS vector_installed",
            );
            $schema = $db->selectOne(
                'SELECT EXISTS (SELECT 1 FROM pg_namespace WHERE nspname = ?) AS schema_exists',
                [$schemaName],
            );
        } catch (Throwable $exception) {
            $sqlState = $this->sqlState($exception);

            if ($sqlState !== null) {
                $this->error('Connexion : échec (SQLSTATE '.$sqlState.'). Détails masqués.');
            } else {
                $this->error('Connexion : échec. Détails masqués; vérifiez le réseau, SSL et les identifiants.');
            }

            return self::FAILURE;
        }

        $this->info('Connexion PostgreSQL : OK');
        $this->line('Version PostgreSQL : '.($version->server_version ?? 'indisponible'));

        $vectorInstalled = $this->databaseBoolean($vector->vector_installed ?? false);
        $schemaExists = $this->databaseBoolean($schema->schema_exists ?? false);

        $this->line('pgvector : '.($vectorInstalled ? 'installé' : 'non installé (information uniquement)'));
        $this->line("Schéma {$schemaName} : ".($schemaExists ? 'présent' : 'absent (information uniquement)'));

        return self::SUCCESS;
    }

    protected function pdoPgsqlAvailable(): bool
    {
        return extension_loaded('pdo_pgsql')
            && in_array('pgsql', \PDO::getAvailableDrivers(), true);
    }

    private function isConnectionUrl(string $host): bool
    {
        return preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $host) === 1
            || strpbrk($host, '/?#@') !== false;
    }

    private function databaseBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['1', 't', 'true', 'yes'], true);
    }

    private function sqlState(Throwable $exception): ?string
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            $code = $current->getCode();

            if (is_string($code) && preg_match('/\A[A-Z0-9]{5}\z/i', $code) === 1) {
                return strtoupper($code);
            }

            if ($current instanceof PDOException) {
                $errorInfo = $current->errorInfo;
                $state = is_array($errorInfo) ? ($errorInfo[0] ?? null) : null;

                if (is_string($state) && preg_match('/\A[A-Z0-9]{5}\z/i', $state) === 1) {
                    return strtoupper($state);
                }
            }
        }

        return null;
    }
}
