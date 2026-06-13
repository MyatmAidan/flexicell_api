<?php

namespace App\Http\Requests\TradeInSale;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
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
            'tradein_phone_model_id' => 'required|exists:phone_models,id',
            'tradein_imei' => 'required|string|max:50|unique:second_phone_purchases,imei',
            'tradein_ram' => 'nullable|string|max:30',
            'tradein_storage' => 'nullable|string|max:30',
            'tradein_color' => 'nullable|string|max:50',
            'tradein_condition' => 'required|in:A,B,C',
            'tradein_battery' => 'required|integer|min:0|max:100',
            'tradein_buy_price' => 'required|numeric|min:0',
            'tradein_purchase_at' => 'nullable|date',
            'tradein_images' => 'nullable|array',
            'tradein_images.*' => 'nullable|string',
            'tradein_image_files' => 'nullable|array',
            'tradein_image_files.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',

            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:50',
            'customer_nrc' => 'nullable|string|max:100',
            'customer_address' => 'nullable|string|max:500',

            'payment_type' => 'required|in:cash,installment',
            'installment_rate_id' => 'nullable|exists:installment_rates,id',
            'down_payment' => 'nullable|numeric|min:0',

            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.discount_price' => 'nullable|numeric|min:0',
            'items.*.device_id' => 'nullable|exists:devices,id',
            'items.*.imei' => 'nullable|string',
            'items.*.ram_option_id' => 'nullable|integer',
            'items.*.storage_option_id' => 'nullable|integer',
            'items.*.color_option_id' => 'nullable|integer',
            'items.*.product_variant_id' => 'nullable|integer|exists:product_variants,id',
        ];
    }
}
