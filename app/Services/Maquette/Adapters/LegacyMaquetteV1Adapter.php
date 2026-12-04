<?php

declare(strict_types=1);

namespace App\Services\Maquette\Adapters;

use App\Models\ProjectApiConnection;
use App\Models\Setting;
use App\Services\Maquette\Contracts\MaquetteConnectorInterface;
use App\Services\Maquette\DTO\MaquetteApartmentData;
use App\Services\MaquetteUrlValidator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

class LegacyMaquetteV1Adapter implements MaquetteConnectorInterface
{
    /**
     * Retrieve and normalize apartment data from the external Maquette API.
     */
    public function getApartment(string $apartmentId, ?ProjectApiConnection $connection = null): ?MaquetteApartmentData
    {
        if (! preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $apartmentId)) {
            throw new UnexpectedValueException('Invalid apartment ID.');
        }

        if ($connection !== null) {
            if ($connection->isArchived()) {
                throw new RuntimeException('La connexion Maquette est archivée.');
            }
            if ($connection->isPaused()) {
                throw new RuntimeException('La connexion Maquette est suspendue.');
            }
            if (! $connection->isPublished()) {
                throw new RuntimeException('La connexion Maquette n\'est pas publiée.');
            }

            $baseUrl = $connection->base_url;
            $credentials = $connection->credentials ?? [];
            $token = is_array($credentials) ? (string) ($credentials['token'] ?? '') : '';
        } else {
            $baseUrl = Setting::getValue('maquette_api_base_url') ?: config('services.maquette.base_url', '');
            $token = (string) config('services.maquette.token', '');
        }

        $baseUrl = rtrim((string) $baseUrl, '/');
        if ($baseUrl === '') {
            throw new RuntimeException('Maquette API URL is not configured.');
        }

        $baseUrl = MaquetteUrlValidator::validate($baseUrl);

        $candidateBases = $this->getCandidateBaseUrls($baseUrl);
        $response = null;
        $lastException = null;

        foreach ($candidateBases as $candidateBase) {
            $candidateBase = rtrim($candidateBase, '/');
            $client = Http::acceptJson()->connectTimeout(2)->timeout(5)->withOptions(['allow_redirects' => false]);
            if ($token !== '') {
                $client = $client->withToken($token);
            }

            if (str_ends_with($candidateBase, '/api')) {
                try {
                    $response = $client->get($candidateBase . '/apartments/' . rawurlencode($apartmentId));
                    if ($response) {
                        break;
                    }
                } catch (ConnectionException $e) {
                    $lastException = $e;
                    continue;
                } catch (\Throwable $e) {
                    $lastException = $e;
                    break;
                }
            } else {
                try {
                    $apiResponse = $client->get($candidateBase . '/admin/api.php?id=' . rawurlencode($apartmentId));
                    if ($apiResponse->successful() && is_array($apiResponse->json())) {
                        $response = $apiResponse;
                        break;
                    }
                    if ($apiResponse->notFound() || in_array($apiResponse->status(), [400, 401, 403, 422, 500, 502, 503], true)) {
                        $response = $apiResponse;
                        break;
                    }
                } catch (ConnectionException $e) {
                    $lastException = $e;
                } catch (\Throwable $e) {
                    $lastException = $e;
                }

                try {
                    $apiResponse = $client->get($candidateBase . '/apartments/' . rawurlencode($apartmentId));
                    if ($apiResponse) {
                        $response = $apiResponse;
                        break;
                    }
                } catch (ConnectionException $e) {
                    $lastException = $e;
                    continue;
                } catch (\Throwable $e) {
                    $lastException = $e;
                    break;
                }
            }
        }

        if (! $response && $lastException) {
            throw $lastException;
        }

        if (! $response || $response->notFound()) {
            return null;
        }

        if (! $response->successful()) {
            throw new RuntimeException('Maquette API returned HTTP ' . $response->status());
        }

        $payload = $response->json();
        if (! is_array($payload) || ($payload['success'] ?? false) !== true || ! is_array($payload['data'] ?? null)) {
            throw new UnexpectedValueException('Invalid Maquette API response.');
        }

        $data = $payload['data'];
        if (($data['id_apartment'] ?? null) !== $apartmentId) {
            throw new UnexpectedValueException('Invalid apartment identifier.');
        }

        return MaquetteApartmentData::fromArray($data);
    }

    /**
     * Synchronize a property's status to the external Maquette API.
     *
     * @return array{status:string,http_status:?int,outcome:string,failure_code:?string,failure_message:?string,retryable:bool}
     */
    public function syncStatus(
        string $maquetteReference,
        string $newStatusCode,
        ?string $etat,
        ?ProjectApiConnection $connection = null
    ): array {
        $mapping = [
            'available'      => 'D',
            'reserved'       => 'R',
            'negotiation'    => 'R',
            'under_contract' => 'R',
            'pending'        => 'R',
            'to_renovate'    => 'R',
            'sold'           => 'V',
            'rented'         => 'V',
        ];
        $normalized = strtolower(trim($newStatusCode));
        if (! array_key_exists($normalized, $mapping)) {
            return $this->result('unsupported_status', 'unsupported_status', 'unsupported_status', 'This CRM status has no Maquette equivalent.');
        }

        $expectedEtat = $mapping[$normalized];
        if ($etat !== null && $etat !== $expectedEtat) {
            return $this->result('failed', 'invalid_mapping', 'invalid_mapping', 'The CRM status mapping is invalid.');
        }
        $etat = $expectedEtat;

        if (blank($maquetteReference)) {
            return $this->result('unmapped', 'unmapped', 'unmapped', 'No Maquette reference is configured for this property.');
        }

        if ($connection !== null) {
            if ($connection->isArchived()) {
                return $this->result('failed', 'connection_archived', 'connection_archived', 'La connexion API est archivée.');
            }
            if ($connection->isPaused()) {
                return $this->result('failed', 'connection_paused', 'connection_paused', 'La connexion API est temporairement suspendue.');
            }
            if (! $connection->isPublished()) {
                return $this->result('failed', 'connection_not_published', 'connection_not_published', 'La connexion API n\'est pas encore publiée.');
            }

            $rawStatusUrl = $connection->status_url;
            $rawBaseUrl = $connection->base_url;
            $targetUrl = $this->resolveStatusUrl($rawBaseUrl, $rawStatusUrl);

            $credentials = $connection->credentials ?? [];
            $token = is_array($credentials) ? (string) ($credentials['token'] ?? '') : '';
            if (($token === '' || $token === 'password') && (!empty($connection->base_url) && str_contains($connection->base_url, '127.0.0.1:8000'))) {
                $token = (string) (config('services.maquette.token') ?: env('MAQUETTE_API_TOKEN', ''));
            }
        } else {
            $rawStatusUrl = config('services.maquette.status_url');
            $rawBaseUrl = Setting::getValue('maquette_api_base_url') ?: config('services.maquette.base_url');
            $targetUrl = $this->resolveStatusUrl($rawBaseUrl, $rawStatusUrl);
            $token = (string) config('services.maquette.token', '');
        }

        if ($targetUrl === '') {
            return $this->result('failed', 'configuration_missing', 'configuration_error', 'Maquette synchronization is not configured.');
        }

        try {
            $targetUrl = MaquetteUrlValidator::validate($targetUrl);
        } catch (InvalidArgumentException $e) {
            return $this->result('failed', 'invalid_url', 'invalid_url', $e->getMessage());
        }

        $candidateUrls = $this->getCandidateBaseUrls($targetUrl);
        $response = null;
        $lastException = null;

        foreach ($candidateUrls as $candidateUrl) {
            try {
                $client = Http::acceptJson()->connectTimeout(2)->timeout(5)->withOptions(['allow_redirects' => false]);
                if ($token !== '') {
                    $client = $client->withToken($token);
                }

                $response = $client->post($candidateUrl, [
                    'reference' => $maquetteReference,
                    'etat' => $etat,
                ]);
                break;
            } catch (ConnectionException $exception) {
                $lastException = $exception;
                continue;
            } catch (\Throwable $exception) {
                $lastException = $exception;
                report($exception);
                break;
            }
        }

        if (! $response) {
            $failureMessage = 'Maquette could not be reached.';
            $failureCode = 'connection_error';
            $outcome = ($lastException instanceof ConnectionException)
                ? 'timeout_or_connection_error'
                : 'request_error';

            $result = $this->result('failed', $outcome, $failureCode, $failureMessage, retryable: true);
            $this->updateConnectionHealth($connection, false, $failureCode, $failureMessage);

            return $result;
        }

        $status = $response->status();
        if ($status === 401 || $status === 403) {
            $res = $this->result('failed', 'authentication_error', 'authentication_error', 'Maquette rejected the configured credentials.', $status);
            $this->updateConnectionHealth($connection, false, 'authentication_error', 'Erreur d\'authentification (401/403)');
            return $res;
        }
        if ($status === 404) {
            $res = $this->result('failed', 'not_found', 'not_found', 'The Maquette property reference was not found.', $status);
            $this->updateConnectionHealth($connection, false, 'not_found', 'Référence non trouvée (404)');
            return $res;
        }
        if ($status === 422 || $status === 400) {
            $res = $this->result('failed', 'validation_error', 'validation_error', 'Maquette rejected the status update.', $status);
            $this->updateConnectionHealth($connection, false, 'validation_error', 'Validation rejetée par Maquette');
            return $res;
        }
        if ($status >= 500) {
            $res = $this->result('failed', 'server_error', 'server_error', 'Maquette returned a server error.', $status, true);
            $this->updateConnectionHealth($connection, false, 'server_error', 'Erreur serveur Maquette (5xx)');
            return $res;
        }
        if (! $response->successful()) {
            $res = $this->result('failed', 'http_error', 'http_error', 'Maquette rejected the status update.', $status);
            $this->updateConnectionHealth($connection, false, 'http_error', 'Erreur HTTP ' . $status);
            return $res;
        }

        $payload = $response->json();
        $validContract = is_array($payload)
            && ($payload['success'] ?? false) === true
            && ($payload['new_etat'] ?? null) === $etat
            && isset($payload['reference_input'])
            && is_string($payload['reference_input'])
            && hash_equals($maquetteReference, $payload['reference_input']);

        if (! $validContract) {
            $res = $this->result('failed', 'invalid_response', 'invalid_response', 'Maquette returned an unexpected response.', $status);
            $this->updateConnectionHealth($connection, false, 'invalid_response', 'Réponse invalide de Maquette');
            return $res;
        }

        $this->updateConnectionHealth($connection, true, null, null);

        return $this->result('synchronized', 'success', null, null, $status);
    }

    /**
     * Test reachability, auth, status endpoint, and optional sample apartment read.
     *
     * @return array{success:bool,http_status:?int,error_code:?string,error_message:?string,details?:array}
     */
    public function testConnection(ProjectApiConnection $connection, ?string $sampleApartmentId = null): array
    {
        $baseUrl = rtrim((string) $connection->base_url, '/');
        if ($baseUrl === '') {
            $connection->update([
                'health_status' => 'failed',
                'last_tested_at' => now(),
                'last_error_code' => 'missing_base_url',
                'last_error_message' => 'L\'URL de base n\'est pas configurée.',
            ]);

            return [
                'success' => false,
                'http_status' => null,
                'error_code' => 'missing_base_url',
                'error_message' => 'L\'URL de base n\'est pas configurée.',
                'details' => [],
            ];
        }

        try {
            $baseUrl = MaquetteUrlValidator::validate($baseUrl);
        } catch (InvalidArgumentException $e) {
            $connection->update([
                'health_status' => 'failed',
                'last_tested_at' => now(),
                'last_error_code' => 'invalid_url',
                'last_error_message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'http_status' => null,
                'error_code' => 'invalid_url',
                'error_message' => $e->getMessage(),
                'details' => [],
            ];
        }

        $credentials = $connection->credentials ?? [];
        $token = is_array($credentials) ? (string) ($credentials['token'] ?? '') : '';

        $candidateBases = $this->getCandidateBaseUrls($baseUrl);
        $response = null;

        foreach ($candidateBases as $candidateBase) {
            $client = Http::acceptJson()->connectTimeout(2)->timeout(5)->withOptions(['allow_redirects' => false]);
            if ($token !== '') {
                $client = $client->withToken($token);
            }

            $candidateBase = rtrim($candidateBase, '/');
            $cleanBase = str_ends_with($candidateBase, '/api') ? substr($candidateBase, 0, -4) : $candidateBase;

            $testUrls = [
                $cleanBase . '/admin/api.php',
                $candidateBase . '/apartments',
                $candidateBase . '/health',
            ];

            foreach ($testUrls as $testUrl) {
                try {
                    $testResponse = $client->get($testUrl);
                    if ($testResponse->successful() || in_array($testResponse->status(), [401, 403, 404, 422, 500], true)) {
                        $response = $testResponse;
                        break 2;
                    }
                } catch (\Throwable $e) {
                    // continue testing
                }
            }
        }

        if (! $response) {
            $code = 'connection_timeout';
            $message = 'Impossible de joindre le serveur Maquette (délai dépassé ou connexion refusée).';

            $connection->update([
                'health_status' => 'failed',
                'last_tested_at' => now(),
                'last_error_code' => $code,
                'last_error_message' => $message,
            ]);

            return [
                'success' => false,
                'http_status' => null,
                'error_code' => $code,
                'error_message' => $message,
                'details' => [],
            ];
        }

        $status = $response->status();

        if ($status === 401 || $status === 403) {
            $code = 'auth_failed';
            $message = 'Identifiants ou token rejetés par le serveur Maquette (' . $status . ').';
            $connection->update([
                'health_status' => 'failed',
                'last_tested_at' => now(),
                'last_error_code' => $code,
                'last_error_message' => $message,
            ]);

            return [
                'success' => false,
                'http_status' => $status,
                'error_code' => $code,
                'error_message' => $message,
                'details' => [],
            ];
        }

        if ($status >= 500) {
            $code = 'server_error';
            $message = 'Le serveur Maquette a renvoyé une erreur interne (' . $status . ').';
            $connection->update([
                'health_status' => 'failed',
                'last_tested_at' => now(),
                'last_error_code' => $code,
                'last_error_message' => $message,
            ]);

            return [
                'success' => false,
                'http_status' => $status,
                'error_code' => $code,
                'error_message' => $message,
                'details' => [],
            ];
        }

        if (! $response->successful()) {
            $code = 'http_error';
            $message = 'Le serveur Maquette a renvoyé le statut HTTP ' . $status . '.';
            $connection->update([
                'health_status' => 'failed',
                'last_tested_at' => now(),
                'last_error_code' => $code,
                'last_error_message' => $message,
            ]);

            return [
                'success' => false,
                'http_status' => $status,
                'error_code' => $code,
                'error_message' => $message,
                'details' => [],
            ];
        }

        // Optional deep validation: if a sample apartment reference and an
        // external project reference are both configured, verify that the
        // sample can actually be read and belongs to the expected project.
        // When neither is configured, the connection is considered healthy as
        // long as the server responded above.
        $sampleRef = $sampleApartmentId ?: $connection->sample_apartment_reference;
        $details = [
            'sample_reference_tested' => $sampleRef,
            'apartment_fetched' => false,
            'external_project_reference_matched' => null,
        ];

        $sampleError = null;
        if (filled($sampleRef) && filled($connection->external_project_reference)) {
            try {
                $apartment = $this->fetchApartmentNonStrict((string) $sampleRef, $connection);
                $details['apartment_fetched'] = $apartment !== null;
                if ($apartment) {
                    $details['external_project_reference_matched'] = (
                        $apartment->project_reference === $connection->external_project_reference
                    );
                    if (! $details['external_project_reference_matched']) {
                        $sampleError = 'Le bien de test ne correspond pas au projet Maquette configuré.';
                    }
                } else {
                    $sampleError = 'Impossible de lire le bien Maquette de test.';
                }
            } catch (\Throwable $e) {
                $details['apartment_fetch_error'] = $e->getMessage();
                $sampleError = 'La lecture du bien Maquette de test a échoué.';
            }
        }

        if ($sampleError !== null) {
            $connection->update([
                'health_status' => 'failed',
                'last_tested_at' => now(),
                'last_error_code' => 'sample_validation_failed',
                'last_error_message' => $sampleError,
            ]);

            return [
                'success' => false,
                'http_status' => $status,
                'error_code' => 'sample_validation_failed',
                'error_message' => $sampleError,
                'details' => $details,
            ];
        }

        $connection->update([
            'health_status' => 'healthy',
            'last_tested_at' => now(),
            'last_success_at' => now(),
            'last_error_code' => null,
            'last_error_message' => null,
        ]);

        return [
            'success' => true,
            'http_status' => $status,
            'error_code' => null,
            'error_message' => null,
            'details' => $details,
        ];
    }

    /**
     * Resolves the target status update URL accurately.
     */
    public function resolveStatusUrl(?string $baseUrl, ?string $statusUrl): string
    {
        $statusUrl = trim((string) $statusUrl);
        $baseUrl = trim((string) $baseUrl);

        if ($statusUrl !== '') {
            $parsedStatus = parse_url($statusUrl);
            $hasStatusPath = !empty($parsedStatus['path']) && $parsedStatus['path'] !== '/';

            // If already absolute URL (http:// or https://) with a specific path
            if (preg_match('#^https?://#i', $statusUrl) && $hasStatusPath) {
                return $statusUrl;
            }

            // Relative path: combine with baseUrl exactly once
            if (!preg_match('#^https?://#i', $statusUrl)) {
                $baseUrl = rtrim($baseUrl, '/');
                $statusUrl = ltrim($statusUrl, '/');
                return $baseUrl !== '' ? "{$baseUrl}/{$statusUrl}" : "/{$statusUrl}";
            }
        }

        // Default: take base URL, strip /api if present, append /admin/api_status.php
        $baseUrl = rtrim($baseUrl, '/');
        if ($baseUrl === '') {
            return '';
        }

        $cleanBase = str_ends_with($baseUrl, '/api') ? substr($baseUrl, 0, -4) : $baseUrl;
        return $cleanBase . '/admin/api_status.php';
    }

    private function fetchApartmentNonStrict(string $apartmentId, ProjectApiConnection $connection): ?MaquetteApartmentData
    {
        $baseUrl = rtrim((string) $connection->base_url, '/');
        $baseUrl = MaquetteUrlValidator::validate($baseUrl);

        $credentials = $connection->credentials ?? [];
        $token = is_array($credentials) ? (string) ($credentials['token'] ?? '') : '';

        $candidateBases = $this->getCandidateBaseUrls($baseUrl);

        foreach ($candidateBases as $candidateBase) {
            $candidateBase = rtrim($candidateBase, '/');
            $client = Http::acceptJson()->connectTimeout(2)->timeout(5)->withOptions(['allow_redirects' => false]);
            if ($token !== '') {
                $client = $client->withToken($token);
            }

            if (str_ends_with($candidateBase, '/api')) {
                try {
                    $response = $client->get($candidateBase . '/apartments/' . rawurlencode($apartmentId));
                    if ($response && $response->successful()) {
                        $payload = $response->json();
                        if (is_array($payload) && ($payload['success'] ?? false) === true && is_array($payload['data'] ?? null)) {
                            return MaquetteApartmentData::fromArray($payload['data']);
                        }
                    }
                } catch (\Throwable $e) {
                    continue;
                }
            } else {
                try {
                    $response = $client->get($candidateBase . '/admin/api.php?id=' . rawurlencode($apartmentId));
                    if ($response && $response->successful()) {
                        $payload = $response->json();
                        if (is_array($payload) && ($payload['success'] ?? false) === true && is_array($payload['data'] ?? null)) {
                            return MaquetteApartmentData::fromArray($payload['data']);
                        }
                    }
                } catch (\Throwable $e) {
                    // continue
                }
            }
        }

        return null;
    }

    private function updateConnectionHealth(?ProjectApiConnection $connection, bool $success, ?string $code, ?string $message): void
    {
        if (! $connection) {
            return;
        }

        if ($success) {
            $connection->update([
                'health_status' => 'healthy',
                'last_success_at' => now(),
                'last_error_code' => null,
                'last_error_message' => null,
            ]);
        } else {
            $connection->update([
                'health_status' => 'failed',
                'last_error_code' => $code,
                'last_error_message' => $message,
            ]);
        }
    }

    private function result(string $status, string $outcome, ?string $failureCode, ?string $failureMessage, ?int $httpStatus = null, bool $retryable = false): array
    {
        return [
            'status' => $status,
            'http_status' => $httpStatus,
            'outcome' => $outcome,
            'failure_code' => $failureCode,
            'failure_message' => $failureMessage,
            'retryable' => $retryable,
        ];
    }

    /**
     * Get candidate base URLs for loopback connections (IPv4, IPv6, localhost).
     *
     * @return array<int, string>
     */
    private function getCandidateBaseUrls(string $baseUrl): array
    {
        $baseUrl = rtrim($baseUrl, '/');
        $candidates = [$baseUrl];

        if (str_contains($baseUrl, '127.0.0.1')) {
            $candidates[] = str_replace('127.0.0.1', '[::1]', $baseUrl);
            $candidates[] = str_replace('127.0.0.1', 'localhost', $baseUrl);
        } elseif (str_contains($baseUrl, '[::1]')) {
            $candidates[] = str_replace('[::1]', '127.0.0.1', $baseUrl);
            $candidates[] = str_replace('[::1]', 'localhost', $baseUrl);
        } elseif (str_contains($baseUrl, 'localhost')) {
            $candidates[] = str_replace('localhost', '127.0.0.1', $baseUrl);
            $candidates[] = str_replace('localhost', '[::1]', $baseUrl);
        }

        return array_values(array_unique($candidates));
    }
}
