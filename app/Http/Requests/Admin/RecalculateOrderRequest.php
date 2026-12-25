<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RecalculateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.actual_qty' => ['required', 'numeric', 'min:0.01', 'max:9999.99'],
            'items.*.unit_price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'items.*.order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
