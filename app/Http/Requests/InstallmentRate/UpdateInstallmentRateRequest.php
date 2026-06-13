<?php

namespace App\Http\Requests\InstallmentRate;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInstallmentRateRequest extends FormRequest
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
            'installment_month' => ['required', 'integer', 'min:1', 'max:60'],
            'installment_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
