<?php

namespace App\Http\Requests;

use App\ApartmentScope;
use App\ApartmentSort;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexApartmentRequest extends FormRequest
{
    /**
     * Invalid filters send the visitor back to the list without filters,
     * because going "back" could reload the same invalid address.
     *
     * @var string
     */
    protected $redirectRoute = 'apartments.index';

    /**
     * Determine if the user is authorized to make this request.
     * The list is public.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for the filters and the sort of the list.
     * The location limit follows addresses.city; guests can only use the "all" scope.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'location' => ['nullable', 'string', 'max:100'],
            'scope' => [
                'nullable',
                Rule::enum(ApartmentScope::class)->only(ApartmentScope::availableTo($this->user() !== null)),
            ],
            'sort' => ['nullable', Rule::enum(ApartmentSort::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Get the city text to search for, or null to show every city.
     */
    public function location(): ?string
    {
        return $this->validated('location');
    }

    /**
     * Get which apartments to show; all of them by default.
     */
    public function scope(): ApartmentScope
    {
        return $this->enum('scope', ApartmentScope::class, ApartmentScope::All);
    }

    /**
     * Get the sort order; cheapest first by default.
     */
    public function sort(): ApartmentSort
    {
        return $this->enum('sort', ApartmentSort::class, ApartmentSort::PriceAsc);
    }
}
