<?php

namespace App\Http\Requests;

use App\Models\Apartment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The apartment form, for both creating (apartments.store) and editing (apartments.update) an apartment.
 * On edit, the route has the apartment: the photos become optional, and the current photos can be deleted.
 */
class StoreApartmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Any signed-in user can offer an apartment; the route is behind the auth middleware.
     * Only the owner or an admin may edit one (ApartmentPolicy::update); this runs before the
     * validation, so anyone else gets 403 even with invalid data.
     */
    public function authorize(): bool
    {
        if ($this->isUpdating()) {
            return $this->user()->can('update', $this->apartment());
        }

        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     * Field limits follow the database columns; the description and photo rules come from config/apartments.php.
     * On edit, the new photos are optional and deleted_photos may only hold images of this apartment.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:'.config('apartments.description.max_length')],
            'rooms' => ['required', 'integer', 'min:1', 'max:32767'],
            'price_per_night' => ['required', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'street' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:100'],
            'photos' => [
                $this->isUpdating() ? 'nullable' : 'required',
                'array',
                'max:'.config('apartments.photos.max_files'),
            ],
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

        if ($this->isUpdating()) {
            $rules['deleted_photos'] = ['nullable', 'array'];
            $rules['deleted_photos.*'] = [
                'integer',
                Rule::exists('images', 'id')->where('apartment_id', $this->apartment()->id),
            ];
        }

        return $rules;
    }

    /**
     * Get the checks that run after the rules. On edit, the apartment must keep between one photo
     * and the maximum: its current photos, minus the deleted ones, plus the new ones.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        if (! $this->isUpdating()) {
            return [];
        }

        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $maxPhotos = config('apartments.photos.max_files');
                $photoCountAfterSave = $this->apartment()->images()->count()
                    - count($this->deletedPhotoIds())
                    + count($this->file('photos', []));

                if ($photoCountAfterSave < 1) {
                    $validator->errors()->add('photos', __('apartments.validation.photos_min'));
                } elseif ($photoCountAfterSave > $maxPhotos) {
                    $validator->errors()->add('photos', __('apartments.validation.photos_max', ['max' => $maxPhotos]));
                }
            },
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

    /**
     * Get the apartment being edited, or null when a new one is created.
     */
    public function apartment(): ?Apartment
    {
        return $this->route('apartment');
    }

    /**
     * Whether the form edits an existing apartment (apartments.update) instead of creating one.
     */
    public function isUpdating(): bool
    {
        return $this->apartment() !== null;
    }

    /**
     * Get the ids of the current photos to delete, without duplicates.
     * Call it once the rules have passed (in after() or in the controller), so they are images of this apartment.
     *
     * @return list<int>
     */
    public function deletedPhotoIds(): array
    {
        return collect($this->input('deleted_photos', []))
            ->map(fn (int|string $imageId): int => (int) $imageId)
            ->unique()
            ->values()
            ->all();
    }
}
