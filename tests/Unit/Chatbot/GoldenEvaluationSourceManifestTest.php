<?php

namespace Tests\Unit\Chatbot;

use App\Services\Chatbot\RagEvaluation\GoldenEvaluationSourceManifest;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class GoldenEvaluationSourceManifestTest extends TestCase
{
    public function test_manifest_contains_sorted_repository_relative_paths_and_file_hashes(): void
    {
        $basePath = $this->temporaryDirectory();
        $manifest = new GoldenEvaluationSourceManifest;

        try {
            foreach ($manifest::DEPENDENCY_PATHS as $index => $path) {
                $this->writeDependency($basePath, $path, 'dependency-'.$index);
            }

            $result = $manifest->build($basePath);
            $paths = $manifest::DEPENDENCY_PATHS;
            sort($paths, SORT_STRING);

            $this->assertSame($paths, array_keys($result['dependencies']));
            $this->assertSame($manifest::REVISION, $result['revision']);
            foreach ($result['dependencies'] as $path => $hash) {
                $this->assertSame(hash_file('sha256', $basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path)), $hash);
            }
            $this->assertSame($manifest::fingerprint($result['revision'], $result['dependencies']), $result['source_sha256']);
            $this->assertSame($manifest::configurationFingerprint($result['configuration']), $result['configuration_sha256']);
        } finally {
            (new Filesystem)->deleteDirectory($basePath);
        }
    }

    public function test_changing_each_declared_dependency_changes_the_aggregate_hash(): void
    {
        $basePath = $this->temporaryDirectory();
        $manifest = new GoldenEvaluationSourceManifest;
        $originalContents = [];

        try {
            foreach ($manifest::DEPENDENCY_PATHS as $index => $path) {
                $originalContents[$path] = 'dependency-'.$index;
                $this->writeDependency($basePath, $path, $originalContents[$path]);
            }
            $originalHash = $manifest->build($basePath)['source_sha256'];

            foreach ($manifest::DEPENDENCY_PATHS as $path) {
                $this->writeDependency($basePath, $path, $originalContents[$path].'-changed');
                $this->assertNotSame($originalHash, $manifest->build($basePath)['source_sha256'], $path);
                $this->writeDependency($basePath, $path, $originalContents[$path]);
                $this->assertSame($originalHash, $manifest->build($basePath)['source_sha256'], $path);
            }
        } finally {
            (new Filesystem)->deleteDirectory($basePath);
        }
    }

    public function test_behavior_affecting_configuration_changes_the_aggregate_hash(): void
    {
        $basePath = $this->temporaryDirectory();
        $manifest = new GoldenEvaluationSourceManifest;

        try {
            foreach ($manifest::DEPENDENCY_PATHS as $index => $path) {
                $this->writeDependency($basePath, $path, 'dependency-'.$index);
            }

            $fiveResultLimit = $manifest->build($basePath, ['chatbot.property_search.max_results' => 5]);
            $tenResultLimit = $manifest->build($basePath, ['chatbot.property_search.max_results' => 10]);

            $this->assertSame($fiveResultLimit['source_sha256'], $tenResultLimit['source_sha256']);
            $this->assertNotSame($fiveResultLimit['configuration_sha256'], $tenResultLimit['configuration_sha256']);
        } finally {
            (new Filesystem)->deleteDirectory($basePath);
        }
    }

    public function test_missing_dependency_fails_with_its_repository_relative_path(): void
    {
        $basePath = $this->temporaryDirectory();
        $manifest = new GoldenEvaluationSourceManifest(['app/MissingEvaluationDependency.php']);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Missing evaluation source dependency: app/MissingEvaluationDependency.php');

            $manifest->build($basePath);
        } finally {
            (new Filesystem)->deleteDirectory($basePath);
        }
    }

    private function temporaryDirectory(): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'golden-evaluation-manifest-'.bin2hex(random_bytes(8));
        mkdir($path, 0700, true);

        return $path;
    }

    private function writeDependency(string $basePath, string $path, string $contents): void
    {
        $fullPath = $basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        $directory = dirname($fullPath);
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        file_put_contents($fullPath, $contents);
    }
}
