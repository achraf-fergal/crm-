<?php

declare(strict_types=1);

namespace App\Services\Maquette;

use App\Models\ProjectApiConnection;
use App\Services\Maquette\Adapters\LegacyMaquetteV1Adapter;
use App\Services\Maquette\Contracts\MaquetteConnectorInterface;
use InvalidArgumentException;

class MaquetteConnectorFactory
{
    /**
     * Resolve the appropriate connector for a given connection model.
     */
    public function makeForConnection(?ProjectApiConnection $connection = null): MaquetteConnectorInterface
    {
        $provider = $connection?->provider ?? ProjectApiConnection::PROVIDER_MAQUETTE;
        $mode = $connection?->endpoint_mode ?? ProjectApiConnection::ENDPOINT_MODE_V1;

        return $this->create($provider, $mode);
    }

    /**
     * Create a connector instance by provider and endpoint mode.
     */
    public function create(?string $provider = 'maquette', ?string $mode = 'v1'): MaquetteConnectorInterface
    {
        $provider = $provider ?: ProjectApiConnection::PROVIDER_MAQUETTE;
        $mode = $mode ?: ProjectApiConnection::ENDPOINT_MODE_V1;

        if ($provider === ProjectApiConnection::PROVIDER_MAQUETTE && in_array($mode, [ProjectApiConnection::ENDPOINT_MODE_V1, 'v1', null, ''], true)) {
            return app(LegacyMaquetteV1Adapter::class);
        }

        throw new InvalidArgumentException("Unsupported Maquette provider [{$provider}] or mode [{$mode}].");
    }
}
