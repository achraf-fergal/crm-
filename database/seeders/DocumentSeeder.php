<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

class DocumentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (DocumentCategory::count() === 0) {
            $this->call(DocumentCategorySeeder::class);
        }

        $categories = DocumentCategory::where('status', true)->pluck('id');
        $users = User::pluck('id');

        if ($categories->isEmpty() || $users->isEmpty()) {
            return;
        }

        $parents = collect()
            ->merge(Client::limit(15)->get())
            ->merge(Property::limit(10)->get())
            ->merge(Transaction::limit(10)->get())
            ->merge(Appointment::limit(10)->get());

        if ($parents->isEmpty()) {
            return;
        }

        foreach (range(1, 25) as $i) {
            $model = $parents->random();
            $extension = fake()->randomElement(['pdf', 'jpg', 'png', 'docx', 'xlsx']);
            $file = UploadedFile::fake()->create('document-'.$i.'.'.$extension, fake()->numberBetween(50, 500));

            $path = $file->store(
                'documents/'.strtolower(class_basename($model)).'s/'.$model->id,
                'local'
            );

            Document::create([
                'reference' => Document::generateReference(),
                'documentable_type' => get_class($model),
                'documentable_id' => $model->id,
                'document_category_id' => $categories->random(),
                'title' => fake()->sentence(3),
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'notes' => fake()->optional(70)->text(200),
                'uploaded_by' => $users->random(),
            ]);
        }
    }
}
