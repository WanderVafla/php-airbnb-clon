<?php

namespace App\Http\Requests;

use App\Models\Apartment;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The dates of a new booking (table bookings).
 * Only start_date and end_date come from the form: user_id is the signed-in user,
 * apartment_id is the {apartment} of the route, status starts as "pending" (column default)
 * and total_price is computed by a database trigger.
 */
class StoreBookingRequest extends FormRequest
{
    /**
     * The largest value of bookings.total_price, a numeric(10,2) column.
     */
    public const string MAX_TOTAL_PRICE = '99999999.99';

    /**
     * Determine if the user is authorized to make this request.
     * Any signed-in user can book; the route is behind the auth middleware.
     * The owner of the apartment is refused by the controller, with a message.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     * end_date is the departure day, so it must be after start_date (also a database check).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                'after:start_date',
                'before_or_equal:'.$this->latestEndDate(),
            ],
        ];
    }

    /**
     * Get the checks that run after the rules: the total price must fit in bookings.total_price.
     * Without it, a very expensive stay would make the insert fail with a database error.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $totalPrice = BigDecimal::of($this->apartment()->price_per_night)->multipliedBy($this->nights());

                if ($totalPrice->isGreaterThan(self::MAX_TOTAL_PRICE)) {
                    $validator->errors()->add('end_date', __('bookings.validation.total_too_high'));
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
            'start_date' => __('bookings.validation.attributes.start_date'),
            'end_date' => __('bookings.validation.attributes.end_date'),
        ];
    }

    /**
     * Get the apartment of the route.
     */
    public function apartment(): Apartment
    {
        return $this->route('apartment');
    }

    /**
     * Get the check-in day. Call it only once the rules have passed (in after() or in the controller).
     */
    public function startDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->input('start_date'));
    }

    /**
     * Get the check-out (departure) day. Call it only once the rules have passed (in after() or in the controller).
     */
    public function endDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->input('end_date'));
    }

    /**
     * Get the number of nights between the check-in and the check-out.
     */
    public function nights(): int
    {
        return (int) $this->startDate()->diffInDays($this->endDate());
    }

    /**
     * Get the latest check-out day allowed: start_date + config('bookings.max_nights').
     * If start_date is not a valid date yet, its own rules fail, so today is used.
     */
    private function latestEndDate(): string
    {
        $startDate = $this->input('start_date');
        $isValidStartDate = is_string($startDate)
            && CarbonImmutable::canBeCreatedFromFormat($startDate, 'Y-m-d');

        $from = $isValidStartDate ? CarbonImmutable::createFromFormat('!Y-m-d', $startDate) : today()->toImmutable();

        return $from->addDays(config('bookings.max_nights'))->toDateString();
    }
}
