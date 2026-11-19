<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;
use UnexpectedValueException;

class MaquetteApiService
{
    /** @return array{status:string,http_status:?int,outcome:string,failure_code:?string,failure_message:?string,retryable:bool} */
    public function syncPropertyStatus(?string $maquetteReference, string $crmStatusCode, ?string $etat = null): array
    {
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

        $baseUrl = config('services.maquette.status_url')
            ?: Setting::getValue('maquette_api_base_url')
            ?: config('services.maquette.base_url');
        $baseUrl = rtrim((string) $baseUrl, '/');
        $token = (string) config('services.maquette.token', '');

        if ($baseUrl === '' || $token === '') {
            return $this->result('failed', 'configuration_missing', 'configuration_error', 'Maquette synchronization is not configured.');
        }

        $candidateBases = $this->getCandidateBaseUrls($baseUrl);
        $response = null;
        $lastException = null;

        foreach ($candidateBases as $candidateBase) {
            $cleanBase = str_ends_with($candidateBase, '/api') ? substr($candidateBase, 0, -4) : $candidateBase;
            $url = $cleanBase . '/admin/api_status.php';

            try {
                $response = Http::withToken($token)->acceptJson()->connectTimeout(2)->timeout(5)->post($url, [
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
            if ($lastException instanceof ConnectionException) {
                return $this->result('failed', 'timeout_or_connection_error', 'connection_error', 'Maquette could not be reached.', retryable: true);
            }
            return $this->result('failed', 'request_error', 'request_error', 'Maquette synchronization failed.', retryable: true);
        }

        $status = $response->status();
        if ($status === 401 || $status === 403) {
            return $this->result('failed', 'authentication_error', 'authentication_error', 'Maquette rejected the configured credentials.', $status);
        }
        if ($status === 404) {
            return $this->result('failed', 'not_found', 'not_found', 'The Maquette property reference was not found.', $status);
        }
        if ($status === 422 || $status === 400) {
            return $this->result('failed', 'validation_error', 'validation_error', 'Maquette rejected the status update.', $status);
        }
        if ($status >= 500) {
            return $this->result('failed', 'server_error', 'server_error', 'Maquette returned a server error.', $status, true);
        }
        if (! $response->successful()) {
            return $this->result('failed', 'http_error', 'http_error', 'Maquette rejected the status update.', $status);
        }

        $payload = $response->json();
        $validContract = is_array($payload)
            && ($payload['success'] ?? false) === true
            && ($payload['new_etat'] ?? null) === $etat
            && isset($payload['reference_input'])
            && is_string($payload['reference_input'])
            && hash_equals($maquetteReference, $payload['reference_input']);

        if (! $validContract) {
            return $this->result('failed', 'invalid_response', 'invalid_response', 'Maquette returned an unexpected response.', $status);
        }

        return $this->result('synchronized', 'success', null, null, $status);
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

    public function getApartment(string $apartmentId): ?array
    {
        if (! preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $apartmentId)) {
            throw new UnexpectedValueException('Invalid apartment ID.');
        }

        $baseUrl = Setting::getValue('maquette_api_base_url') ?: config('services.maquette.base_url', '');
        $baseUrl = rtrim((string) $baseUrl, '/');
        if ($baseUrl === '') {
            throw new RuntimeException('Maquette API URL is not configured.');
        }

        $candidateBases = $this->getCandidateBaseUrls($baseUrl);
        $response = null;
        $lastException = null;

        foreach ($candidateBases as $candidateBase) {
            $candidateBase = rtrim($candidateBase, '/');
            if (str_ends_with($candidateBase, '/api')) {
                try {
                    $response = Http::acceptJson()->connectTimeout(1.5)->timeout(5)->get($candidateBase . '/apartments/' . rawurlencode($apartmentId));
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
                    $apiResponse = Http::acceptJson()->connectTimeout(1.5)->timeout(5)->get($candidateBase . '/admin/api.php?id=' . rawurlencode($apartmentId));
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
                    $apiResponse = Http::acceptJson()->connectTimeout(1.5)->timeout(5)->get($candidateBase . '/apartments/' . rawurlencode($apartmentId));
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
            throw new RuntimeException('Maquette API returned HTTP '.$response->status());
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
