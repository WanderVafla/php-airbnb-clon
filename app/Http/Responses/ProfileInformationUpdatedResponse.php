<?php

namespace App\Http\Responses;

use App\FlashType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\ProfileInformationUpdatedResponse as ProfileInformationUpdatedResponseContract;

/**
 * The answer of Fortify after the account form of the profile is saved (issue #14):
 * back to the profile page with a success toast, instead of Fortify's "status" key that the layout ignores.
 */
class ProfileInformationUpdatedResponse implements ProfileInformationUpdatedResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        return $request->wantsJson()
            ? new JsonResponse('', 200)
            : redirect()->route('profile.edit')->with(FlashType::Success->value, __('profile.updated'));
    }
}
