<?php

namespace App\Services\Chatbot\RagEvaluation;

use InvalidArgumentException;
use RuntimeException;

/** Fingerprint the reviewed local code/configuration that determines Golden v2 outcomes. */
final class GoldenEvaluationSourceManifest
{
    public const REVISION = 'crm-mk-immo-golden-v2-evaluation-source-v5';

    /** @var list<string> */
    public const DEPENDENCY_PATHS = [
        'app/Console/Commands/ChatbotRagEvaluate.php',
        'app/Models/Phase.php',
        'app/Models/Project.php',
        'app/Models/Property.php',
        'app/Models/PropertyAttribute.php',
        'app/Models/PropertyAttributeOption.php',
        'app/Models/PropertyAttributeValue.php',
        'app/Models/PropertyStatus.php',
        'app/Models/PropertyType.php',
        'app/Services/Chatbot/PublicKnowledgeDocumentBuilder.php',
        'app/Services/Chatbot/PublicCityResolver.php',
        'app/Services/Chatbot/PublicPhaseSearchService.php',
        'app/Services/Chatbot/PublicProjectSearchService.php',
        'app/Services/Chatbot/PublicPropertySearchService.php',
        'app/Services/Chatbot/PublicPropertyTypeResolver.php',
        'app/Services/Chatbot/Rag/RagCandidateRevalidationService.php',
        'app/Services/Chatbot/Rag/RagEmbeddingProfileService.php',
        'app/Services/Chatbot/Rag/RagEmbeddingResponseValidator.php',
        'app/Services/Chatbot/Rag/RagRuntimeConnectionGuard.php',
        'app/Services/Chatbot/Rag/RagSemanticVectorSearchService.php',
        'app/Services/Chatbot/Rag/GeminiEmbedding2InputFormatter.php',
        'app/Services/Chatbot/Rag/GeminiEmbeddingClient.php',
        'app/Services/Chatbot/RagEvaluation/GoldenDatasetMetrics.php',
        'app/Services/Chatbot/RagEvaluation/GoldenEvaluationSourceManifest.php',
        'app/Services/Chatbot/RagEvaluation/RagRetrievalEvaluationAdapter.php',
        'app/Services/Chatbot/RagEvaluation/SemanticRetrievalEvaluator.php',
        'app/Services/Chatbot/RagEvaluation/SqliteEvaluationSchemaFingerprint.php',
        'app/Services/PropertyAttributeValueService.php',
        'app/Support/AttributeHeadingNormalizer.php',
        'app/Support/BooleanValueParser.php',
        'app/Support/PropertyAttributeValueNormalizer.php',
        'app/Support/PropertyCoreAttributeMap.php',
        'config/app.php',
        'config/chatbot.php',
        'config/chatbot-rag.php',
        'config/database.php',
        'composer.json',
        'composer.lock',
        'database/migrations/2026_07_14_112223_create_property_types_table.php',
        'database/migrations/2026_07_14_121549_create_projects_table.php',
        'database/migrations/2026_07_14_124930_create_phases_table.php',
        'database/migrations/2026_07_14_141551_add_fields_to_property_types_table.php',
        'database/migrations/2026_07_15_102713_create_properties_table.php',
        'database/migrations/2026_08_04_090000_create_property_statuses_table.php',
        'database/migrations/2026_08_04_090001_add_property_status_id_to_properties.php',
        'database/migrations/2026_08_04_100000_migrate_source_and_status_data.php',
        'database/migrations/2026_08_04_100100_drop_status_column_from_properties.php',
        'database/migrations/2026_08_10_131412_add_publication_fields_to_projects_phases_properties.php',
        'database/migrations/2026_11_24_161318_add_maquette_architectural_fields_to_properties_table.php',
        'database/migrations/2026_11_24_173105_make_properties_reference_unique_per_project_or_phase.php',
        'database/migrations/2026_12_11_000001_create_property_attribute_tables.php',
        'database/migrations/2026_12_12_000001_add_is_public_to_property_attributes_table.php',
        'database/migrations/2026_12_12_000002_allow_null_plan_flags_on_properties_table.php',
        'database/migrations/2026_12_12_000003_stabilize_property_attribute_backfill.php',
        'database/factories/PhaseFactory.php',
        'database/factories/ProjectFactory.php',
        'database/factories/PropertyFactory.php',
        'database/factories/PropertyStatusFactory.php',
        'database/factories/PropertyTypeFactory.php',
        'tests/Fixtures/Chatbot/GoldenDatasetFixtureSeeder.php',
    ];

    /** @param list<string> $dependencyPaths */
    public function __construct(private readonly array $dependencyPaths = self::DEPENDENCY_PATHS) {}

    /**
     * @param  array<string, scalar|null>  $configuration
     * @return array{revision: string, dependencies: array<string, string>, configuration: array<string, scalar|null>, source_sha256: string, configuration_sha256: string}
     */
    public function build(string $basePath, array $configuration = []): array
    {
        $paths = $this->dependencyPaths;
        foreach ($paths as $path) {
            if (! is_string($path) || ! self::isRepositoryRelativePath($path)) {
                throw new InvalidArgumentException('Evaluation source dependency paths must be repository-relative paths.');
            }
        }
        if (count($paths) !== count(array_unique($paths, SORT_STRING))) {
            throw new InvalidArgumentException('Evaluation source dependency paths must be unique.');
        }
        foreach ($configuration as $key => $value) {
            if (! is_string($key) || trim($key) === '' || (! is_scalar($value) && $value !== null)) {
                throw new InvalidArgumentException('Evaluation source configuration must contain named scalar values only.');
            }
        }
        sort($paths, SORT_STRING);
        ksort($configuration, SORT_STRING);

        $dependencies = [];
        foreach ($paths as $path) {
            $fullPath = rtrim($basePath, '/\\').DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
            if (! is_file($fullPath)) {
                throw new RuntimeException("Missing evaluation source dependency: {$path}");
            }

            $hash = hash_file('sha256', $fullPath);
            if (! is_string($hash)) {
                throw new RuntimeException("Unable to hash evaluation source dependency: {$path}");
            }
            $dependencies[$path] = $hash;
        }

        return [
            'revision' => self::REVISION,
            'dependencies' => $dependencies,
            'configuration' => $configuration,
            'source_sha256' => self::fingerprint(self::REVISION, $dependencies),
            'configuration_sha256' => self::configurationFingerprint($configuration),
        ];
    }

    /** @param array<string, string> $dependencies
     */
    public static function fingerprint(string $revision, array $dependencies): string
    {
        ksort($dependencies, SORT_STRING);
        $canonicalManifest = json_encode([
            'revision' => $revision,
            'dependencies' => $dependencies,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return hash('sha256', $canonicalManifest);
    }

    /** @param array<string, scalar|null> $configuration */
    public static function configurationFingerprint(array $configuration): string
    {
        ksort($configuration, SORT_STRING);

        return hash('sha256', json_encode($configuration, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    public static function isWellFormed(mixed $manifest): bool
    {
        if (! is_array($manifest)
            || ! is_string($manifest['revision'] ?? null)
            || trim($manifest['revision']) === ''
            || ! is_string($manifest['source_sha256'] ?? null)
            || ! preg_match('/\A[a-f0-9]{64}\z/', $manifest['source_sha256'])
            || ! is_array($manifest['dependencies'] ?? null)
            || array_is_list($manifest['dependencies'])
            || $manifest['dependencies'] === []) {
            return false;
        }

        foreach ($manifest['dependencies'] as $path => $hash) {
            if (! is_string($path) || ! self::isRepositoryRelativePath($path)
                || ! is_string($hash) || ! preg_match('/\A[a-f0-9]{64}\z/', $hash)) {
                return false;
            }
        }

        if ($manifest['revision'] === self::REVISION) {
            $expectedPaths = self::DEPENDENCY_PATHS;
            $actualPaths = array_keys($manifest['dependencies']);
            sort($expectedPaths, SORT_STRING);
            sort($actualPaths, SORT_STRING);
            if ($actualPaths !== $expectedPaths) {
                return false;
            }
        }

        return hash_equals(self::fingerprint($manifest['revision'], $manifest['dependencies']), $manifest['source_sha256']);
    }

    /** @param array<string, mixed> $configuration */
    public static function isWellFormedConfiguration(mixed $configuration, mixed $sha256): bool
    {
        if (! is_array($configuration) || ($configuration !== [] && array_is_list($configuration))
            || ! is_string($sha256) || ! preg_match('/\A[a-f0-9]{64}\z/', $sha256)) {
            return false;
        }
        foreach ($configuration as $key => $value) {
            if (! is_string($key) || trim($key) === '' || (! is_scalar($value) && $value !== null)) {
                return false;
            }
        }

        return hash_equals(self::configurationFingerprint($configuration), $sha256);
    }

    private static function isRepositoryRelativePath(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\')
            || preg_match('/\A[A-Za-z]:/', $path)) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }
}
