<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class MediaSeeder extends Seeder
{
    /**
     * Attribue des images de démonstration aux projets et biens publiés.
     *
     * Comme GD/Imagick n'est pas toujours disponible, on copie des images
     * existantes déjà présentes dans le stockage pour constituer une galerie
     * cohérente sur le portail public.
     */
    public function run(): void
    {
        $sourceFiles = $this->getSourceImages();

        if ($sourceFiles->isEmpty()) {
            $this->command?->warn('Aucune image source trouvée. Les projets/biens n\'auront pas de photos de démonstration.');

            return;
        }

        $this->seedProjectImages($sourceFiles);
        $this->seedPropertyImages($sourceFiles);
    }

    /**
     * Retourne la liste des fichiers image disponibles dans le stockage.
     */
    private function getSourceImages(): \Illuminate\Support\Collection
    {
        $disk = Storage::disk('public');
        $candidates = [];

        // Images déjà uploadées pour les biens
        if ($disk->exists('properties/1')) {
            foreach ($disk->files('properties/1') as $file) {
                if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'png') {
                    $candidates[] = $file;
                }
            }
        }

        // Avatars en fallback (moins pertinent mais disponibles)
        if (empty($candidates) && $disk->exists('avatars')) {
            foreach ($disk->files('avatars') as $file) {
                if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'])) {
                    $candidates[] = $file;
                }
            }
        }

        return collect($candidates);
    }

    /**
     * Crée une image de couverture pour chaque projet publié.
     */
    private function seedProjectImages(\Illuminate\Support\Collection $sourceFiles): void
    {
        $projects = Project::published()->get();

        foreach ($projects as $index => $project) {
            // Ne pas écraser une image existante
            if ($project->coverImage) {
                continue;
            }

            $source = $sourceFiles[$index % $sourceFiles->count()];
            $destination = 'projects/'.$project->id.'/'.uniqid('cover_', true).'.'.pathinfo($source, PATHINFO_EXTENSION);

            if ($this->copyImage($source, $destination)) {
                ProjectImage::create([
                    'project_id' => $project->id,
                    'path' => $destination,
                    'original_name' => 'Cover '.$project->label,
                    'is_cover' => true,
                    'sort_order' => 0,
                ]);
            }
        }
    }

    /**
     * Crée une image de couverture pour chaque bien publié et disponible.
     */
    private function seedPropertyImages(\Illuminate\Support\Collection $sourceFiles): void
    {
        $properties = Property::published()->available()->get();

        foreach ($properties as $index => $property) {
            // Ne pas écraser une image existante
            if ($property->coverImage) {
                continue;
            }

            $source = $sourceFiles[$index % $sourceFiles->count()];
            $destination = 'properties/'.$property->id.'/'.uniqid('cover_', true).'.'.pathinfo($source, PATHINFO_EXTENSION);

            if ($this->copyImage($source, $destination)) {
                PropertyImage::create([
                    'property_id' => $property->id,
                    'path' => $destination,
                    'original_name' => 'Cover '.$property->title,
                    'is_cover' => true,
                    'sort_order' => 0,
                ]);
            }
        }
    }

    /**
     * Copie un fichier image source vers sa destination.
     */
    private function copyImage(string $source, string $destination): bool
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($source)) {
            return false;
        }

        try {
            $content = $disk->get($source);
            $disk->put($destination, $content);

            return $disk->exists($destination);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
