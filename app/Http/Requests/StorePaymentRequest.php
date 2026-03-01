<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference_number' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'The payment amount is required.',
            'amount.numeric' => 'The payment amount must be a number.',
            'amount.min' => 'The payment amount must be at least 0.01.',
            'payment_method.required' => 'The payment method is required.',
            'payment_method.enum' => 'The payment method must be one of: cash, bank_transfer, credit_card.',
            'reference_number.max' => 'The reference number may not exceed 255 characters.',
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'payment amount',
            'payment_method' => 'payment method',
            'reference_number' => 'reference number',
        ];
    }
}
