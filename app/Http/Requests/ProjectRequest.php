<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $project = $this->route('project');
        $commercial = $this->user()?->hasRole('Commercial') ?? false;

        return [

            'reference' => $commercial ? ['prohibited'] : [
                'required', 'string', 'max:50', Rule::unique('projects', 'reference')->ignore($project),
            ],

            'label' => 'required|string|max:255',

            'opening_date' => 'required|date',

            'address' => 'required|string|max:255',

            'city' => 'required|string|max:100',

            'description' => 'nullable|string|max:1000',

            'status' => 'required|boolean',

            'is_published' => 'nullable|boolean',
            'published_at' => 'nullable|date',
            'is_featured' => 'nullable|boolean',

            'agent_ids' => $commercial ? ['prohibited'] : ['nullable', 'array'],
            'agent_ids.*' => $commercial ? ['prohibited'] : ['exists:users,id'],

            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',

            'cover_image_id' => 'nullable|integer|exists:project_images,id',

            'delete_images' => 'nullable|array',
            'delete_images.*' => 'integer|exists:project_images,id',

        ];
    }
}
