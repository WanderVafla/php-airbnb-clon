<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The delete confirmation of a user on the Manage users page (issue #15, Admin\UserController::destroy).
 * The "I understand" box of the dialog must be ticked; without it, the admin goes back to the dialog
 * with an error. Refusing to delete your own account is done by the controller, with a message.
 */
class DestroyUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Only admins (the `admin` gate); the route is also behind can:admin.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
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
            'confirm.accepted' => __('admin.users.delete_dialog.confirm_required'),
        ];
    }
}
