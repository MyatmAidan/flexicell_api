<?php

namespace App\Http\Requests\SupplierPurchase;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveSupplierPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'exists:supplier_purchase_items,id'],
            'lines.*.devices' => ['required', 'array', 'min:1'],
            'lines.*.devices.*.imei' => ['required', 'string', 'max:50', 'distinct'],
            'lines.*.devices.*.battery_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'lines.*.devices.*.condition_grade' => ['nullable', 'string', 'max:20'],
            'lines.*.devices.*.selling_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.devices.*.warranty_id' => ['nullable', 'exists:warranties,id'],
        ];
    }
}
