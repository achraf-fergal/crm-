<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\UploadedFile;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Document>
     */
    protected $model = Document::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $documentable = fake()->randomElement([
            Client::factory(),
            Property::factory(),
            Transaction::factory(),
            Appointment::factory(),
        ]);

        $model = $documentable->create();
        $extension = fake()->randomElement(['pdf', 'jpg', 'png', 'docx']);
        $file = UploadedFile::fake()->create('document-'.fake()->unique()->randomNumber(5).'.'.$extension, 100);

        $path = $file->store(
            'documents/'.strtolower(class_basename($model)).'s/'.$model->id,
            'local'
        );

        return [
            'documentable_type' => get_class($model),
            'documentable_id' => $model->id,
            'document_category_id' => DocumentCategory::factory(),
            'title' => fake()->sentence(3),
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'notes' => fake()->optional()->text(200),
            'uploaded_by' => User::factory(),
        ];
    }

    /**
     * Attacher le document à un modèle spécifique.
     */
    public function forModel(object $model): static
    {
        return $this->state(fn (array $attributes) => [
            'documentable_type' => get_class($model),
            'documentable_id' => $model->id,
        ]);
    }
}
