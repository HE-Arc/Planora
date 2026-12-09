<?php

namespace App\Http\Requests;

use App\Models\Event;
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
        $user = $this->user();

        if ($user?->role?->name !== 'organizer') {
            return false;
        }

        $event = $this->route('event');

        return $event === null || (
            $event instanceof Event && (int) $event->organizer_id === (int) $user->id
        );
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
        $createsLocation = $this->isMethod('POST') && $this->input('location_id') === 'new';

        return [
            'location_id' => $createsLocation
                ? ['required', 'in:new']
                : ['bail', 'required', 'integer', 'exists:locations,id'],
            'new_location' => ['exclude_unless:location_id,new', 'required', 'array:name,address'],
            'new_location.name' => ['exclude_unless:location_id,new', 'bail', 'required', 'string', 'max:255'],
            'new_location.address' => ['exclude_unless:location_id,new', 'bail', 'required', 'string', 'max:255'],
            'tags' => ['array'],
            'tags.*' => ['bail', 'integer', 'distinct', 'exists:tags,id'], //bail = stop if one rule fails on element (goto next element)
            'new_tags' => ['array', 'max:10'],
            'new_tags.*' => ['bail', 'required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,999999.99'],
            'max_participants' => ['required', 'integer', 'min:1'],
            'min_age' => ['required', 'integer', 'min:0'],
            'contact_email' => ['bail', 'nullable', 'string', 'email', 'max:255'],
            'photos' => ['sometimes', 'array', 'max:10'],
            'photos.*' => ['bail', 'required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'location_id.required' => 'Choisissez un lieu existant ou ajoutez un nouveau lieu.',
            'location_id.integer' => 'Le lieu sélectionné est invalide.',
            'location_id.exists' => 'Ce lieu n’est plus disponible. Choisissez un autre lieu.',
            'new_location.required' => 'Indiquez le nom et l’adresse du nouveau lieu.',
            'new_location.array' => 'Les informations du nouveau lieu sont invalides.',
            'new_location.name.required' => 'Indiquez le nom du lieu.',
            'new_location.name.string' => 'Le nom du lieu doit être du texte.',
            'new_location.name.max' => 'Le nom du lieu ne doit pas dépasser 255 caractères.',
            'new_location.address.required' => 'Indiquez l’adresse du lieu.',
            'new_location.address.string' => 'L’adresse du lieu doit être du texte.',
            'new_location.address.max' => 'L’adresse du lieu ne doit pas dépasser 255 caractères.',
            'new_tags.array' => 'La liste des nouveaux tags est invalide.',
            'new_tags.max' => 'Vous pouvez créer au maximum 10 nouveaux tags par événement.',
            'new_tags.*.required' => 'Chaque nouveau tag doit avoir un nom.',
            'new_tags.*.string' => 'Chaque nouveau tag doit avoir un nom valide.',
            'new_tags.*.max' => 'Chaque nouveau tag doit contenir au maximum 50 caractères.',
            'contact_email.string' => 'L’adresse de contact doit être du texte.',
            'contact_email.email' => 'Indiquez une adresse e-mail valide.',
            'contact_email.max' => 'L’adresse de contact ne doit pas dépasser 255 caractères.',
            'photos.array' => 'La sélection de photos est invalide.',
            'photos.max' => 'Vous pouvez ajouter au maximum 10 photos à la fois.',
            'photos.*.required' => 'Choisissez une photo valide.',
            'photos.*.image' => 'Chaque fichier doit être une image.',
            'photos.*.mimes' => 'Les photos doivent être au format JPG ou PNG.',
            'photos.*.max' => 'Chaque photo doit faire au maximum 2 Mo.',
            'photos.*.uploaded' => 'L’envoi d’une photo a échoué. Sélectionnez-la à nouveau.',
        ];
    }
}
