<?php

namespace App\Http\Requests;

use App\Models\Apartment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The delete confirmation of an apartment (ApartmentController::destroy).
 * The "I understand" box of the dialog must be ticked; without it, the user goes back to the dialog
 * with an error. Refusing to delete an apartment with upcoming bookings is done by the controller, with a message.
 */
class DestroyApartmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Only the owner or an admin (ApartmentPolicy::delete); this runs before the validation,
     * so anyone else gets 403 even without the box ticked.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('delete', $this->apartment()) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'confirm' => ['accepted'],
        ];
    }

    /**
     * Get the error messages for the rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirm.accepted' => __('apartments.delete_dialog.confirm_required'),
        ];
    }

    /**
     * Get the apartment of the route.
     */
    public function apartment(): Apartment
    {
        return $this->route('apartment');
    }
}
