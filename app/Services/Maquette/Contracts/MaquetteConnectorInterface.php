<?php

declare(strict_types=1);

namespace App\Services\Maquette\Contracts;

use App\Models\ProjectApiConnection;
use App\Services\Maquette\DTO\MaquetteApartmentData;

interface MaquetteConnectorInterface
{
    /**
     * Retrieve and normalize apartment data from the external Maquette API.
     */
    public function getApartment(string $apartmentId, ?ProjectApiConnection $connection = null): ?MaquetteApartmentData;

    /**
     * Synchronize a property's status to the external Maquette API.
     *
     * @return array{status:string,outcome:string,failure_code:?string,failure_message:?string,http_status:?int,retryable:bool}
     */
    public function syncStatus(
        string $maquetteReference,
        string $newStatusCode,
        ?string $etat,
        ?ProjectApiConnection $connection = null
    ): array;

    /**
     * Test reachability, auth, status endpoint, and optional sample apartment read.
     *
     * @return array{success:bool,http_status:?int,error_code:?string,error_message:?string,details?:array}
     */
    public function testConnection(ProjectApiConnection $connection, ?string $sampleApartmentId = null): array;
}
