<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GetDashboardStatisticsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'best_selling_limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'chart_days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ];
    }
}
