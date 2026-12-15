<?php

namespace App\Services\Chatbot\RagEvaluation;

use InvalidArgumentException;
use RuntimeException;

/** Fingerprint the reviewed local code/configuration that determines Golden v2 outcomes. */
final class GoldenEvaluationSourceManifest
{
    public const REVISION = 'crm-mk-immo-golden-v2-evaluation-source-v1';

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
        'app/Services/Chatbot/PublicPhaseSearchService.php',
        'app/Services/Chatbot/PublicProjectSearchService.php',
        'app/Services/Chatbot/PublicPropertySearchService.php',
        'app/Services/Chatbot/Rag/RagCandidateRevalidationService.php',
        'app/Services/Chatbot/RagEvaluation/GoldenDatasetMetrics.php',
        'app/Services/Chatbot/RagEvaluation/GoldenEvaluationSourceManifest.php',
        'app/Services/Chatbot/RagEvaluation/SemanticRetrievalEvaluator.php',
        'app/Services/PropertyAttributeValueService.php',
        'app/Support/AttributeHeadingNormalizer.php',
        'app/Support/BooleanValueParser.php',
        'app/Support/PropertyAttributeValueNormalizer.php',
        'app/Support/PropertyCoreAttributeMap.php',
        'config/app.php',
        'config/chatbot.php',
        'tests/Fixtures/Chatbot/GoldenDatasetFixtureSeeder.php',
    ];

    /** @param list<string> $dependencyPaths */
    public function __construct(private readonly array $dependencyPaths = self::DEPENDENCY_PATHS) {}

    /**
     * @param  array<string, scalar|null>  $configuration
     * @return array{revision: string, dependencies: array<string, string>, configuration: array<string, scalar|null>, sha256: string}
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
            'sha256' => self::fingerprint(self::REVISION, $dependencies, $configuration),
        ];
    }

    /** @param array<string, string> $dependencies
     * @param  array<string, scalar|null>  $configuration
     */
    public static function fingerprint(string $revision, array $dependencies, array $configuration = []): string
    {
        ksort($dependencies, SORT_STRING);
        ksort($configuration, SORT_STRING);
        $canonicalManifest = json_encode([
            'revision' => $revision,
            'dependencies' => $dependencies,
            'configuration' => $configuration,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return hash('sha256', $canonicalManifest);
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    public static function isWellFormed(mixed $manifest): bool
    {
        if (! is_array($manifest)
            || ! is_string($manifest['revision'] ?? null)
            || trim($manifest['revision']) === ''
            || ! is_string($manifest['sha256'] ?? null)
            || ! preg_match('/\A[a-f0-9]{64}\z/', $manifest['sha256'])
            || ! is_array($manifest['dependencies'] ?? null)
            || array_is_list($manifest['dependencies'])
            || $manifest['dependencies'] === []
            || ! is_array($manifest['configuration'] ?? null)
            || ($manifest['configuration'] !== [] && array_is_list($manifest['configuration']))) {
            return false;
        }

        foreach ($manifest['dependencies'] as $path => $hash) {
            if (! is_string($path) || ! self::isRepositoryRelativePath($path)
                || ! is_string($hash) || ! preg_match('/\A[a-f0-9]{64}\z/', $hash)) {
                return false;
            }
        }
        foreach ($manifest['configuration'] as $key => $value) {
            if (! is_string($key) || trim($key) === '' || (! is_scalar($value) && $value !== null)) {
                return false;
            }
        }

        return hash_equals(
            self::fingerprint($manifest['revision'], $manifest['dependencies'], $manifest['configuration']),
            $manifest['sha256'],
        );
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
