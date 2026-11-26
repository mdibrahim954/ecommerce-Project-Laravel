<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Support\Districts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'district' => ['required', Rule::in(Districts::ALL)],
            'area' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'transaction_id' => [
                Rule::requiredIf(fn (): bool => PaymentMethod::tryFrom((string) $this->input('payment_method'))?->needsTransactionId() ?? false),
                'nullable', 'alpha_num', 'between:6,30',
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter an 11-digit Bangladeshi mobile number, like 01712345678.',
            'transaction_id.required' => 'Enter the transaction ID from your payment message.',
        ];
    }

    /** @return array{customer_name: string, email: ?string, phone: string, district: string, area: string, address: string, note: ?string, payment_method: string, transaction_id: ?string} */
    public function details(): array
    {
        $data = $this->safe()->only(['customer_name', 'email', 'phone', 'district', 'area', 'address', 'note', 'payment_method', 'transaction_id']);

        if (! PaymentMethod::from($data['payment_method'])->needsTransactionId()) {
            $data['transaction_id'] = null;
        }

        return $data;
    }
}
