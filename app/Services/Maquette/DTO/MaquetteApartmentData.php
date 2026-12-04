<?php

declare(strict_types=1);

namespace App\Services\Maquette\DTO;

class MaquetteApartmentData
{
    public function __construct(
        public readonly string $id_apartment,
        public readonly ?string $project_reference = null,
        public readonly ?string $element_id = null,
        public readonly ?string $floor = null,
        public readonly ?float $surface = null,
        public readonly ?int $rooms = null,
        public readonly ?int $bedrooms = null,
        public readonly ?int $bathrooms = null,
        public readonly ?string $orientation = null,
        public readonly ?string $view = null,
        public readonly array $technical_attributes = [],
        public readonly array $media_references = [],
        public readonly array $raw_data = []
    ) {
    }

    public static function fromArray(array $data): self
    {
        $idApartment = (string) ($data['id_apartment'] ?? $data['id'] ?? $data['reference'] ?? '');
        $projectRef = isset($data['project_reference']) && is_scalar($data['project_reference'])
            ? (string) $data['project_reference']
            : null;

        $elementId = isset($data['element_id']) && is_scalar($data['element_id'])
            ? (string) $data['element_id']
            : null;

        $floor = isset($data['floor']) && is_scalar($data['floor'])
            ? (string) $data['floor']
            : null;

        $surface = isset($data['surface']) && is_numeric($data['surface'])
            ? (float) $data['surface']
            : null;

        $rooms = isset($data['rooms']) && is_numeric($data['rooms'])
            ? (int) $data['rooms']
            : null;

        $bedrooms = isset($data['bedrooms']) && is_numeric($data['bedrooms'])
            ? (int) $data['bedrooms']
            : null;

        $bathrooms = isset($data['bathrooms']) && is_numeric($data['bathrooms'])
            ? (int) $data['bathrooms']
            : null;

        $orientation = isset($data['orientation']) && is_scalar($data['orientation'])
            ? (string) $data['orientation']
            : null;

        $view = isset($data['view']) && is_scalar($data['view'])
            ? (string) $data['view']
            : null;

        $techAttrs = isset($data['technical_attributes']) && is_array($data['technical_attributes'])
            ? $data['technical_attributes']
            : [];

        $mediaRefs = isset($data['media_references']) && is_array($data['media_references'])
            ? $data['media_references']
            : [];

        return new self(
            id_apartment: $idApartment,
            project_reference: $projectRef,
            element_id: $elementId,
            floor: $floor,
            surface: $surface,
            rooms: $rooms,
            bedrooms: $bedrooms,
            bathrooms: $bathrooms,
            orientation: $orientation,
            view: $view,
            technical_attributes: $techAttrs,
            media_references: $mediaRefs,
            raw_data: $data
        );
    }

    public function toArray(): array
    {
        return array_merge($this->raw_data, [
            'id_apartment' => $this->id_apartment,
            'project_reference' => $this->project_reference,
            'element_id' => $this->element_id,
            'floor' => $this->floor,
            'surface' => $this->surface,
            'rooms' => $this->rooms,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'orientation' => $this->orientation,
            'view' => $this->view,
            'technical_attributes' => $this->technical_attributes,
            'media_references' => $this->media_references,
        ]);
    }

    public function toViewData(): array
    {
        $fields = [
            'id_apartment' => $this->id_apartment,
            'project_reference' => $this->project_reference,
            'element_id' => $this->element_id,
            'floor' => $this->floor,
            'surface' => $this->surface,
            'rooms' => $this->rooms,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'orientation' => $this->orientation,
            'view' => $this->view,
        ];

        return array_filter($fields, fn ($v) => $v !== null && $v !== '');
    }
}
