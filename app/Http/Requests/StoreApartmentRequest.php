<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApartmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Any signed-in user can offer an apartment; the route is behind the auth middleware.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     * Field limits follow the database columns; the description and photo rules come from config/apartments.php.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:'.config('apartments.description.max_length')],
            'rooms' => ['required', 'integer', 'min:1', 'max:32767'],
            'price_per_night' => ['required', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'street' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:100'],
            'photos' => ['required', 'array', 'max:'.config('apartments.photos.max_files')],
            'photos.*' => [
                'bail',
                'required',
                'image',
                'mimes:'.implode(',', config('apartments.photos.mimes')),
                'max:'.config('apartments.photos.max_size_kb'),
                Rule::dimensions()
                    ->minWidth(config('apartments.photos.min_width'))
                    ->minHeight(config('apartments.photos.min_height')),
            ],
        ];
    }

    /**
     * Get the names of the fields used in validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'photos.*' => __('apartments.validation.photo_attribute'),
        ];
    }
}
