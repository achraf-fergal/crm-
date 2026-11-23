<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ProjectApiConnection;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

class MaquetteApiService
{
    /**
     * @return array{status:string,http_status:?int,outcome:string,failure_code:?string,failure_message:?string,retryable:bool}
     */
    public function syncPropertyStatus(
        ?string $maquetteReference,
        string $crmStatusCode,
        ?string $etat = null,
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
        $normalized = strtolower(trim($crmStatusCode));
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

            $baseUrl = $connection->status_url ?: $connection->base_url;
            $credentials = $connection->credentials ?? [];
            $token = is_array($credentials) ? (string) ($credentials['token'] ?? '') : '';
        } else {
            $baseUrl = config('services.maquette.status_url')
                ?: Setting::getValue('maquette_api_base_url')
                ?: config('services.maquette.base_url');
            $token = (string) config('services.maquette.token', '');
        }

        $baseUrl = rtrim((string) $baseUrl, '/');

        if ($baseUrl === '') {
            return $this->result('failed', 'configuration_missing', 'configuration_error', 'Maquette synchronization is not configured.');
        }

        try {
            $baseUrl = MaquetteUrlValidator::validate($baseUrl);
        } catch (InvalidArgumentException $e) {
            return $this->result('failed', 'invalid_url', 'invalid_url', $e->getMessage());
        }

        $candidateBases = $this->getCandidateBaseUrls($baseUrl);
        $response = null;
        $lastException = null;

        foreach ($candidateBases as $candidateBase) {
            $cleanBase = str_ends_with($candidateBase, '/api') ? substr($candidateBase, 0, -4) : $candidateBase;
            $url = $cleanBase . '/admin/api_status.php';

            try {
                $client = Http::acceptJson()->connectTimeout(2)->timeout(5);
                if ($token !== '') {
                    $client = $client->withToken($token);
                }

                $response = $client->post($url, [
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
            if ($lastException instanceof ConnectionException) {
                $outcome = 'timeout_or_connection_error';
            } else {
                $outcome = 'request_error';
            }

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

    public function getApartment(string $apartmentId, ?ProjectApiConnection $connection = null): ?array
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
            $client = Http::acceptJson()->connectTimeout(2)->timeout(5);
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

        return $data;
    }

    /**
     * Test a ProjectApiConnection without altering state or commercial data.
     *
     * @return array{success:bool,http_status:?int,error_code:?string,error_message:?string}
     */
    public function testConnection(ProjectApiConnection $connection): array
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
            ];
        }

        $credentials = $connection->credentials ?? [];
        $token = is_array($credentials) ? (string) ($credentials['token'] ?? '') : '';

        $candidateBases = $this->getCandidateBaseUrls($baseUrl);
        $response = null;
        $lastException = null;

        foreach ($candidateBases as $candidateBase) {
            $client = Http::acceptJson()->connectTimeout(2)->timeout(5);
            if ($token !== '') {
                $client = $client->withToken($token);
            }

            $candidateBase = rtrim($candidateBase, '/');
            $cleanBase = str_ends_with($candidateBase, '/api') ? substr($candidateBase, 0, -4) : $candidateBase;

            // Try candidate health/read endpoints non-destructively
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
                } catch (ConnectionException $e) {
                    $lastException = $e;
                } catch (\Throwable $e) {
                    $lastException = $e;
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
            ];
        }

        if ($response->successful()) {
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
            ];
        }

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
        ];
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
