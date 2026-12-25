<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReceiptSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:100'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'paper_width' => ['required', 'integer', Rule::in([58, 80])],
            'header_note' => ['nullable', 'string', 'max:200'],
            'footer_note' => ['nullable', 'string', 'max:300'],
            'printer_name' => ['nullable', 'string', 'max:120'],
            'print_copies' => ['required', 'integer', 'min:1', 'max:3'],
            'show_customer_phone' => ['nullable', 'boolean'],
            'show_cashier_name' => ['nullable', 'boolean'],
            'auto_print' => ['nullable', 'boolean'],
        ];
    }
}
