<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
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
            'code' => ['nullable', 'string', 'max:50', 'unique:transactions,code'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $items = $this->input('items', []);
            if (!is_array($items)) {
                return;
            }

            $productQuantities = [];
            foreach ($items as $item) {
                if (isset($item['product_id'], $item['quantity']) && is_numeric($item['product_id']) && is_numeric($item['quantity'])) {
                    $productId = (int) $item['product_id'];
                    $productQuantities[$productId] = ($productQuantities[$productId] ?? 0) + (int) $item['quantity'];
                }
            }

            foreach ($productQuantities as $productId => $totalRequestedQuantity) {
                $product = Product::find($productId);
                if ($product && $product->stock < $totalRequestedQuantity) {
                    $validator->errors()->add(
                        'items',
                        "Insufficient stock for product '{$product->name}'. Available: {$product->stock}, requested: {$totalRequestedQuantity}."
                    );
                }
            }
        });
    }
}
