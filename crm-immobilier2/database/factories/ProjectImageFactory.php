<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectImage>
 */
class ProjectImageFactory extends Factory
{
    protected $model = ProjectImage::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'path' => 'projects/'.$this->faker->uuid().'.jpg',
            'original_name' => $this->faker->word().'.jpg',
            'is_cover' => false,
            'sort_order' => 0,
        ];
    }
}
