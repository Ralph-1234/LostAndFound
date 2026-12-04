<?php

namespace App\Http\Requests;

use App\Rules\NoProfanityOrPlaceholder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', new NoProfanityOrPlaceholder],
            'type' => ['required', 'in:lost,found'],
            'category_id' => ['required', 'exists:categories,id'],
            'location' => ['required', 'string', 'max:255', new NoProfanityOrPlaceholder],
            'date_reported' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'min:5'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
            'tag_note' => ['nullable', 'string', 'max:100'],
        ];
    }
}
