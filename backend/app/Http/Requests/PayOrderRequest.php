<?php

namespace App\Http\Requests;

use App\Rules\LuhnCardNumber;
use App\Services\Payments\PaymentCard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * POST /api/orders/{order}/pay with test card details.
 * (Real shops let the payment provider collect card data; see PaymentCard.)
 */
class PayOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // ownership is checked by OrderPolicy in the controller
    }

    /** "4242 4242 4242 4242" -> "4242424242424242" */
    protected function prepareForValidation(): void
    {
        $this->merge(['card_number' => preg_replace('/\D+/', '', (string) $this->input('card_number'))]);
    }

    public function rules(): array
    {
        return [
            // Format + checksum first: a typo is "invalid", not "declined".
            'card_number' => ['required', 'digits:16', new LuhnCardNumber],
            'exp_month' => ['required', 'integer', 'between:1,12'],
            'exp_year' => ['required', 'integer', 'between:2000,2100'],
            'cvc' => ['required', 'digits_between:3,4'],
        ];
    }

    /** Extra rule needing two fields at once: the card must not be expired. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $expiresEndOf = now()->setDate((int) $this->input('exp_year'), (int) $this->input('exp_month'), 1)->endOfMonth();
            if ($expiresEndOf->isPast()) {
                $validator->errors()->add('exp_month', 'This card has expired.');
            }
        }];
    }

    public function card(): PaymentCard
    {
        return new PaymentCard(
            number: $this->validated('card_number'),
            expiryMonth: (int) $this->validated('exp_month'),
            expiryYear: (int) $this->validated('exp_year'),
            cvc: $this->validated('cvc'),
        );
    }
}
