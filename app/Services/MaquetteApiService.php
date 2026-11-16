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
        if (str_ends_with($baseUrl, '/api')) {
            $baseUrl = substr($baseUrl, 0, -4);
        }
        $url = $baseUrl === '' ? '' : $baseUrl.'/admin/api_status.php';
        $token = (string) config('services.maquette.token', '');

        if ($url === '' || $token === '') {
            return $this->result('failed', 'configuration_missing', 'configuration_error', 'Maquette synchronization is not configured.');
        }

        try {
            $response = Http::withToken($token)->acceptJson()->connectTimeout(3)->timeout(8)->post($url, [
                'reference' => $maquetteReference,
                'etat' => $etat,
            ]);
        } catch (ConnectionException $exception) {
            return $this->result('failed', 'timeout_or_connection_error', 'connection_error', 'Maquette could not be reached.', retryable: true);
        } catch (\Throwable $exception) {
            report($exception);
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

        $response = null;
        if (str_ends_with($baseUrl, '/api')) {
            $response = Http::acceptJson()->connectTimeout(3)->timeout(8)->get($baseUrl . '/apartments/' . rawurlencode($apartmentId));
        } else {
            try {
                $apiResponse = Http::acceptJson()->connectTimeout(3)->timeout(8)->get($baseUrl . '/admin/api.php?id=' . rawurlencode($apartmentId));
                if ($apiResponse->successful() && is_array($apiResponse->json())) {
                    $response = $apiResponse;
                }
            } catch (\Throwable) {
                $response = null;
            }

            if (! $response) {
                $response = Http::acceptJson()->connectTimeout(3)->timeout(8)->get($baseUrl . '/apartments/' . rawurlencode($apartmentId));
            }
        }

        if ($response->notFound()) {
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
}
