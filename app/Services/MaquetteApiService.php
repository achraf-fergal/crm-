<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ProjectApiConnection;
use App\Services\Maquette\Contracts\MaquetteConnectorInterface;
use App\Services\Maquette\DTO\MaquetteApartmentData;
use App\Services\Maquette\MaquetteConnectorFactory;

class MaquetteApiService
{
    private MaquetteConnectorFactory $connectorFactory;

    public function __construct(?MaquetteConnectorFactory $connectorFactory = null)
    {
        $this->connectorFactory = $connectorFactory ?? app(MaquetteConnectorFactory::class);
    }

    /**
     * Get connector instance for a connection or default.
     */
    public function getConnector(?ProjectApiConnection $connection = null): MaquetteConnectorInterface
    {
        return $this->connectorFactory->makeForConnection($connection);
    }

    /**
     * @return array{status:string,http_status:?int,outcome:string,failure_code:?string,failure_message:?string,retryable:bool}
     */
    public function syncPropertyStatus(
        ?string $maquetteReference,
        string $crmStatusCode,
        ?string $etat = null,
        ?ProjectApiConnection $connection = null
    ): array {
        $connector = $this->connectorFactory->makeForConnection($connection);

        return $connector->syncStatus((string) $maquetteReference, $crmStatusCode, $etat, $connection);
    }

    /**
     * Retrieve apartment data as array for backward compatibility.
     */
    public function getApartment(string $apartmentId, ?ProjectApiConnection $connection = null): ?array
    {
        $dto = $this->getApartmentData($apartmentId, $connection);

        return $dto?->toArray();
    }

    /**
     * Retrieve normalized apartment data DTO.
     */
    public function getApartmentData(string $apartmentId, ?ProjectApiConnection $connection = null): ?MaquetteApartmentData
    {
        $connector = $this->connectorFactory->makeForConnection($connection);

        return $connector->getApartment($apartmentId, $connection);
    }

    /**
     * Test a ProjectApiConnection without altering state or commercial data.
     *
     * @return array{success:bool,http_status:?int,error_code:?string,error_message:?string,details?:array}
     */
    public function testConnection(ProjectApiConnection $connection, ?string $sampleApartmentId = null): array
    {
        $connector = $this->connectorFactory->makeForConnection($connection);

        return $connector->testConnection($connection, $sampleApartmentId);
    }
}
