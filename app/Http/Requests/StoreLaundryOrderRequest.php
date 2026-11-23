<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLaundryOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // MUST BE TRUE
    }

    public function rules(): array
    {
        return [
            // Blocks numbers, symbols, and spam text in names.
            // Only allows letters, spaces, periods, and hyphens.
            'customer_name'     => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s\.\-]+$/'],
            
            'contact_number'    => ['required', 'string', 'regex:/^[+0-9() .-]{10,20}$/'],
            'pickup_date'       => ['required', 'date', 'after_or_equal:today'],
            'payment_status'    => ['nullable', 'in:Unpaid,Paid'],
            'express_service'   => ['nullable', 'boolean'],

            'items'                     => ['required', 'array', 'min:1'],
            'items.*.service_type_id'   => ['required', 'exists:service_types,id'],
            
            // Max weight is now strictly 100kg per item
            'items.*.weight_kg'         => [
                'required',
                'numeric',
                'min:0.1',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (!is_numeric($value)) {
                        return;
                    }

                    $weight = (float) $value;
                    if (is_finite($weight) && $weight <= 100) {
                        return;
                    }

                    if (str_contains((string) $value, 'e') || str_contains((string) $value, 'E')) {
                        $fail('That weight is too large to be a valid laundry order.');
                        return;
                    }

                    $fail('This order amount is too high to be valid. Please enter a realistic laundry weight.');
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.regex'        => 'The customer name may only contain letters, spaces, and hyphens.',
            'contact_number.regex'       => 'Enter a valid contact number using 10–11 digits.',
            'pickup_date.after_or_equal' => 'Pickup date cannot be in the past.',
            'items.required'             => 'At least one service item is required.',
            'items.*.weight_kg.min'      => 'Weight must be greater than 0.',
            
            // Updated error message to reflect the 100kg limit
            'items.*.weight_kg.max'      => 'Weight cannot exceed 100 kg per item.',
        ];
    }
}