<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePropertyStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'property_status_id' => [
                'required',
                'integer',
                Rule::exists('property_statuses', 'id')
                    ->where(fn ($query) => $query->where('active', true)),
            ],
        ];
    }
}
