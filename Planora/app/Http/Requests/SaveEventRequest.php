<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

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
        // Unchecked tag choices do not send a tags field.
        if (! $this->has('tags')) {
            $this->merge(['tags' => []]);
        }

        $newTags = $this->input('new_tags') ?? [];
        if (is_string($newTags)) {
            $newTags = explode(',', $newTags);
        }

        if (is_array($newTags)) {
            $normalizedTags = [];
            $seenNames = [];

            foreach ($newTags as $name) {
                if (! is_string($name)) {
                    $normalizedTags[] = $name;
                    continue;
                }

                $name = Str::squish($name);
                $key = mb_strtolower($name);
                if ($name !== '' && ! isset($seenNames[$key])) {
                    $normalizedTags[] = $name;
                    $seenNames[$key] = true;
                }
            }

            $newTags = $normalizedTags;
        }

        $this->merge(['new_tags' => $newTags]);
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
            'new_tags' => ['array', 'max:10'],
            'new_tags.*' => ['bail', 'required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,999999.99'],
            'max_participants' => ['required', 'integer', 'min:1'],
            'min_age' => ['required', 'integer', 'min:0'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_tags.array' => 'La liste des nouveaux tags est invalide.',
            'new_tags.max' => 'Vous pouvez créer au maximum 10 nouveaux tags par événement.',
            'new_tags.*.required' => 'Chaque nouveau tag doit avoir un nom.',
            'new_tags.*.string' => 'Chaque nouveau tag doit avoir un nom valide.',
            'new_tags.*.max' => 'Chaque nouveau tag doit contenir au maximum 50 caractères.',
        ];
    }
}
