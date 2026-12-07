<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('services.manage') ?? false;
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        $category = $this->route('category');
        $categoryId = $category instanceof Category ? $category->getKey() : null;

        return [
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categorias', 'nombre')->ignore($categoryId),
            ],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'icono' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:50'],
            'activo' => ['required', 'boolean'],
            'orden' => ['required', 'integer', 'min:0'],
        ];
    }
}
