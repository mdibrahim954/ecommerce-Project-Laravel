<?php

namespace App\Http\Requests;

use App\Models\Vendor;
use App\Support\Districts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VendorProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $ignore = $this->routeIs('vendor.*') ? $this->user()->vendor?->id : null;

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('vendors')->ignore($ignore)],
            'description' => ['nullable', 'string', 'max:3000'],
            'phone' => ['required', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'email' => ['required', 'email', 'max:255'],
            'district' => ['required', Rule::in(Districts::ALL)],
            'address' => ['required', 'string', 'max:255'],
            'payout_method' => ['required', Rule::in(array_keys(Vendor::PAYOUT_METHODS))],
            'payout_account' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'owner_email' => [Rule::requiredIf($this->routeIs('admin.*')), 'nullable', 'email'],
            'terms' => [$this->routeIs('sell.store') ? 'accepted' : 'nullable'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'Another store already uses this name.',
            'phone.regex' => 'Enter an 11-digit Bangladeshi mobile number, like 01712345678.',
            'terms.accepted' => 'Accept the seller terms to apply.',
        ];
    }

    /** @return array<string, mixed> */
    public function details(): array
    {
        return $this->safe()->only(['name', 'description', 'phone', 'email', 'district', 'address', 'payout_method', 'payout_account']);
    }
}
