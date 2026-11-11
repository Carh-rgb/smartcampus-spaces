<?php

namespace App\Http\Requests;

use App\Models\Resource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion del alta de un recurso en el catalogo.
 */
class StoreResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Resource::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('resources', 'name')],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['operational', 'maintenance', 'out_of_service'])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Ese recurso ya esta en el catalogo.',
        ];
    }
}
