<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        //To-do later once authentication system is working
        return true;
    }

    protected function prepareForValidation(): void
    {
        // An empty multi-select does not send a tags field.
        if (! $this->has('tags')) {
            $this->merge(['tags' => []]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'tags' => ['array'],
            'tags.*' => ['bail', 'integer', 'distinct', 'exists:tags,id'], //bail = stop if one rule fails on element (goto next element)
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,999999.99'],
            'max_participants' => ['required', 'integer', 'min:1'],
            'min_age' => ['required', 'integer', 'min:0'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }
}
