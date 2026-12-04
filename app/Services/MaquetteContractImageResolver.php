<?php

namespace App\Services;

use App\Models\Property;
use InvalidArgumentException;
use RuntimeException;

class MaquetteContractImageResolver
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png'];
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png'];
    private const MAX_FILE_SIZE = 15728640; // 15 Mo

    public function __construct(
        private ?string $plansPath = null
    ) {
        $this->plansPath = $plansPath ?? config('services.maquette.plans_path')
            ?? (dirname(base_path()) . '/interactive_mouzoune/vr/vr00/plans');
    }

    /**
     * Résout les illustrations 2D et 3D pour un bien ou un identifiant d'appartement.
     *
     * @param Property|string|null $source
     * @return array
     */
    public function resolve(Property|string|null $source): array
    {
        $apartmentId = $this->extractApartmentId($source);

        $defaultResult = [
            'apartment_id' => $apartmentId,
            'plan_2d' => [
                'available' => false,
                'path' => null,
                'filename' => null,
                'mime_type' => null,
                'size' => null,
                'data_uri' => null,
                'error' => 'Identifiant d\'appartement non spécifié ou invalide.',
            ],
            'vue_3d' => [
                'available' => false,
                'path' => null,
                'filename' => null,
                'mime_type' => null,
                'size' => null,
                'data_uri' => null,
                'error' => 'Identifiant d\'appartement non spécifié ou invalide.',
            ],
            'has_images' => false,
        ];

        if (! $apartmentId) {
            return $defaultResult;
        }

        $baseDir = $this->getBaseDirectory();
        if (! $baseDir) {
            $defaultResult['plan_2d']['error'] = 'Répertoire des plans Maquette non configuré ou inaccessible.';
            $defaultResult['vue_3d']['error'] = 'Répertoire des plans Maquette non configuré ou inaccessible.';
            return $defaultResult;
        }

        // Résolution stricte du plan 2D
        $plan2d = $this->resolveSingleImage($baseDir, $apartmentId, '2D');

        // Résolution stricte de la vue 3D
        $vue3d = $this->resolveSingleImage($baseDir, $apartmentId, '3D');

        return [
            'apartment_id' => $apartmentId,
            'plan_2d' => $plan2d,
            'vue_3d' => $vue3d,
            'has_images' => ($plan2d['available'] || $vue3d['available']),
        ];
    }

    /**
     * Résout une image spécifique (2D ou 3D) pour un identifiant d'appartement.
     */
    private function resolveSingleImage(string $baseDir, string $apartmentId, string $type): array
    {
        $type = strtoupper($type);
        if (! in_array($type, ['2D', '3D'], true)) {
            return [
                'available' => false,
                'path' => null,
                'filename' => null,
                'mime_type' => null,
                'size' => null,
                'data_uri' => null,
                'error' => "Type d'illustration invalide : {$type}.",
            ];
        }

        // Nom de fichier conventionnel : {ID}_{TYPE}.jpg
        $expectedFilename = "{$apartmentId}_{$type}.jpg";
        $filePath = $baseDir . DIRECTORY_SEPARATOR . $expectedFilename;

        // Détection de fichiers correspondants dans le répertoire
        if (! file_exists($filePath)) {
            // Recherche exacte insensible à la casse
            $found = null;
            $pattern = strtolower($expectedFilename);
            $entries = @scandir($baseDir);

            if ($entries) {
                $matches = [];
                foreach ($entries as $entry) {
                    if (strtolower($entry) === $pattern) {
                        $matches[] = $entry;
                    }
                }

                if (count($matches) === 1) {
                    $found = $baseDir . DIRECTORY_SEPARATOR . $matches[0];
                } elseif (count($matches) > 1) {
                    return [
                        'available' => false,
                        'path' => null,
                        'filename' => null,
                        'mime_type' => null,
                        'size' => null,
                        'data_uri' => null,
                        'error' => "Ambiguïté détectée : plusieurs fichiers correspondent à {$expectedFilename}.",
                    ];
                }
            }

            if (! $found) {
                return [
                    'available' => false,
                    'path' => null,
                    'filename' => null,
                    'mime_type' => null,
                    'size' => null,
                    'data_uri' => null,
                    'error' => "Illustration {$type} non disponible pour la référence {$apartmentId}.",
                ];
            }

            $filePath = $found;
        }

        // Vérification de sécurité stricte : realpath et restriction au répertoire configuré
        $realFilePath = realpath($filePath);
        if ($realFilePath === false) {
            return [
                'available' => false,
                'path' => null,
                'filename' => null,
                'mime_type' => null,
                'size' => null,
                'data_uri' => null,
                'error' => "Chemin de fichier invalide pour l'illustration {$type}.",
            ];
        }

        // Anti-traversal check
        $normalizedBase = rtrim(str_replace('\\', '/', $baseDir), '/') . '/';
        $normalizedPath = str_replace('\\', '/', $realFilePath);
        if (! str_starts_with($normalizedPath, $normalizedBase)) {
            return [
                'available' => false,
                'path' => null,
                'filename' => null,
                'mime_type' => null,
                'size' => null,
                'data_uri' => null,
                'error' => "Tentative d'accès non autorisé hors du répertoire des plans.",
            ];
        }

        // Validation de l'extension
        $extension = strtolower(pathinfo($realFilePath, PATHINFO_EXTENSION));
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return [
                'available' => false,
                'path' => null,
                'filename' => null,
                'mime_type' => null,
                'size' => null,
                'data_uri' => null,
                'error' => "Extension de fichier non autorisée : .{$extension}.",
            ];
        }

        // Validation de la taille
        $fileSize = @filesize($realFilePath);
        if ($fileSize === false || $fileSize === 0 || $fileSize > self::MAX_FILE_SIZE) {
            return [
                'available' => false,
                'path' => null,
                'filename' => null,
                'mime_type' => null,
                'size' => null,
                'data_uri' => null,
                'error' => "Fichier {$type} manquant, vide ou dépassant la taille maximale autorisée.",
            ];
        }

        // Validation du type MIME
        $mimeType = @mime_content_type($realFilePath);
        if (! $mimeType || ! in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            return [
                'available' => false,
                'path' => null,
                'filename' => null,
                'mime_type' => null,
                'size' => null,
                'data_uri' => null,
                'error' => "Type MIME non autorisé pour l'illustration : {$mimeType}.",
            ];
        }

        // Génération du data URI Base64 pour l'intégration sécurisée DomPDF
        $contents = @file_get_contents($realFilePath);
        if ($contents === false) {
            return [
                'available' => false,
                'path' => null,
                'filename' => null,
                'mime_type' => null,
                'size' => null,
                'data_uri' => null,
                'error' => "Impossible de lire le fichier {$type}.",
            ];
        }

        $dataUri = 'data:' . $mimeType . ';base64,' . base64_encode($contents);

        return [
            'available' => true,
            'path' => $realFilePath,
            'filename' => basename($realFilePath),
            'mime_type' => $mimeType,
            'size' => $fileSize,
            'data_uri' => $dataUri,
            'error' => null,
        ];
    }

    /**
     * Extrait et valide l'identifiant d'appartement à partir d'une Propriété ou d'une chaîne.
     */
    public function extractApartmentId(Property|string|null $source): ?string
    {
        if ($source instanceof Property) {
            // Priorité à maquette_reference si renseigné, sinon reference
            $candidates = array_filter([
                $source->maquette_reference,
                $source->reference,
            ]);

            foreach ($candidates as $candidate) {
                $cleaned = $this->sanitizeId($candidate);
                if ($cleaned && $this->apartmentFilesExist($cleaned)) {
                    return $cleaned;
                }
            }

            // Si aucun fichier trouvé pour les candidats, retourner le premier candidat valide
            foreach ($candidates as $candidate) {
                $cleaned = $this->sanitizeId($candidate);
                if ($cleaned) {
                    return $cleaned;
                }
            }

            return null;
        }

        if (is_string($source)) {
            return $this->sanitizeId($source);
        }

        return null;
    }

    /**
     * Nettoie et valide un identifiant pour éviter les injections de chemin.
     */
    private function sanitizeId(mixed $id): ?string
    {
        if (! is_string($id)) {
            return null;
        }

        $trimmed = trim($id);
        if ($trimmed === '') {
            return null;
        }

        // Rejeter toute tentative de traversal ou caractères suspects
        if (preg_match('/[\/\\\\]|\.\./', $trimmed)) {
            return null;
        }

        // Seuls les caractères alphanumériques, tirets et underscores sont admis
        if (! preg_match('/^[A-Za-z0-9_-]{2,32}$/', $trimmed)) {
            return null;
        }

        return $trimmed;
    }

    /**
     * Vérifie si au moins un fichier (2D ou 3D) existe pour un ID donné.
     */
    private function apartmentFilesExist(string $id): bool
    {
        $baseDir = $this->getBaseDirectory();
        if (! $baseDir) {
            return false;
        }

        return file_exists($baseDir . DIRECTORY_SEPARATOR . "{$id}_2D.jpg")
            || file_exists($baseDir . DIRECTORY_SEPARATOR . "{$id}_3D.jpg");
    }

    /**
     * Retourne le chemin réel du répertoire des plans validé.
     */
    public function getBaseDirectory(): ?string
    {
        if (! $this->plansPath) {
            return null;
        }

        $real = realpath($this->plansPath);
        if ($real === false || ! is_dir($real) || ! is_readable($real)) {
            return null;
        }

        return $real;
    }
}
