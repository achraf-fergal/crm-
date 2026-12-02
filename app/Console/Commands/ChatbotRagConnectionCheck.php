<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ChatbotRagConnectionCheck extends Command
{
    protected $signature = 'chatbot:rag:connection-check';

    protected $description = 'Vérifie sans écriture la connexion PostgreSQL dédiée au RAG du chatbot.';

    public function handle(): int
    {
        $connection = config('database.connections.pgsql_rag', []);
        $required = [
            'RAG_DB_HOST' => $connection['host'] ?? null,
            'RAG_DB_DATABASE' => $connection['database'] ?? null,
            'RAG_DB_USERNAME' => $connection['username'] ?? null,
            'RAG_DB_PASSWORD' => $connection['password'] ?? null,
        ];
        $missing = array_keys(array_filter(
            $required,
            fn (mixed $value): bool => ! is_string($value) || trim($value) === '',
        ));

        if ($missing !== []) {
            $this->warn('Connexion RAG non configurée. Renseignez : '.implode(', ', $missing).'.');

            return self::FAILURE;
        }

        $sslMode = strtolower((string) ($connection['sslmode'] ?? ''));

        if (! in_array($sslMode, ['require', 'verify-ca', 'verify-full'], true)) {
            $this->error('La connexion RAG exige SSL. Définissez RAG_DB_SSLMODE=require ou un mode de vérification de certificat.');

            return self::FAILURE;
        }

        $this->line('Configuration RAG présente; aucune valeur secrète ne sera affichée.');
        $this->line('SSL : activé ('.$sslMode.').');

        $pdoPgsqlAvailable = $this->pdoPgsqlAvailable();
        $pgsqlExtensionAvailable = extension_loaded('pgsql');
        $this->line('Extensions PHP : pdo_pgsql '.($pdoPgsqlAvailable ? 'disponible' : 'absent').'; pgsql '.($pgsqlExtensionAvailable ? 'disponible' : 'absent').'.');

        if (! $pdoPgsqlAvailable) {
            $this->error('Le pilote PDO PostgreSQL pdo_pgsql est indisponible pour ce PHP CLI.');
            $this->line('php.ini actif : '.(php_ini_loaded_file() ?: 'aucun fichier php.ini chargé').'.');
            $this->line('Activez pdo_pgsql dans cette configuration PHP, puis relancez la commande.');

            return self::FAILURE;
        }

        if (! $pgsqlExtensionAvailable) {
            $this->comment('L’extension pgsql procédurale manque, mais pdo_pgsql suffit à Laravel PDO.');
        }

        $schemaName = (string) ($connection['schema'] ?? 'chatbot');

        try {
            $db = DB::connection('pgsql_rag');
            $probe = $db->selectOne('SELECT 1 AS connection_ok');
            $version = $db->selectOne('SELECT version() AS version');
            $vector = $db->selectOne(
                "SELECT EXISTS (SELECT 1 FROM pg_extension WHERE extname = 'vector') AS vector_installed",
            );
            $schema = $db->selectOne(
                'SELECT EXISTS (SELECT 1 FROM information_schema.schemata WHERE schema_name = ?) AS schema_exists',
                [$schemaName],
            );
        } catch (Throwable $exception) {
            $this->error('Échec de la vérification de connexion ('.$exception::class.'). Vérifiez les paramètres Supabase, le mode de connexion, SSL et les identifiants.');

            return self::FAILURE;
        }

        if (! $probe || (int) $probe->connection_ok !== 1) {
            $this->error('La vérification SELECT 1 n’a pas retourné le résultat attendu.');

            return self::FAILURE;
        }

        $this->info('Connexion PostgreSQL : OK');
        $this->line('Version PostgreSQL : '.($version->version ?? 'inconnue'));

        if ((bool) ($vector->vector_installed ?? false)) {
            $this->info('Extension pgvector : installée.');
        } else {
            $this->warn('Extension pgvector : absente. À faire plus tard : demander son activation dans Supabase si nécessaire; cette commande ne l’active pas.');
        }

        if ((bool) ($schema->schema_exists ?? false)) {
            $this->info("Schéma {$schemaName} : présent.");
        } else {
            $this->warn("Schéma {$schemaName} : absent. À faire plus tard : créer le schéma RAG avec un rôle autorisé; cette commande ne le crée pas.");
        }

        return self::SUCCESS;
    }

    protected function pdoPgsqlAvailable(): bool
    {
        return extension_loaded('pdo_pgsql')
            && in_array('pgsql', \PDO::getAvailableDrivers(), true);
    }
}
