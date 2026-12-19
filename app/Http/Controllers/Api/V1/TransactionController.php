<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetTransactionRequest;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\TransactionResource;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Throwable;

class TransactionController extends Controller implements HasMiddleware
{
    public static function middleware()
    {
        return[
            new Middleware(PermissionMiddleware::using('view_transactions'), only:['index', 'show']),
            new Middleware(PermissionMiddleware::using('create_transactions'), only:['store']),
        ];
    }

    public function index(GetTransactionRequest $request)
    {
        $transactions = Transaction::query()
            ->with(['customer', 'items.product'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->search($request->search);
            })
            ->latest()
            ->paginate($request->input('limit', 10));

        return ApiResponse::success(
            new PaginatedResource($transactions, TransactionResource::class),
            'transaction list'
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTransactionRequest $request)
    {
        DB::beginTransaction();

        try {
            $validated = $request->validated();

            // Generate unique transaction code if not provided
            $code = $validated['code'] ?? 'TRX-' . date('YmdHis') . '-' . strtoupper(Str::random(4));

            $items = $validated['items'];

            // Aggregate product quantities to handle possible duplicate products in items payload
            $productQuantities = [];
            foreach ($items as $item) {
                $productId = (int) $item['product_id'];
                $productQuantities[$productId] = ($productQuantities[$productId] ?? 0) + (int) $item['quantity'];
            }

            // Lock products for update to avoid race conditions
            $products = Product::whereIn('id', array_keys($productQuantities))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Validate stock availability
            foreach ($productQuantities as $productId => $requestedQuantity) {
                $product = $products->get($productId);

                if (!$product) {
                    DB::rollBack();
                    return ApiResponse::error(
                        "Product with ID {$productId} not found",
                        Response::HTTP_NOT_FOUND
                    );
                }

                if ($product->stock < $requestedQuantity) {
                    DB::rollBack();
                    return ApiResponse::error(
                        "Insufficient stock for product '{$product->name}'. Available: {$product->stock}, requested: {$requestedQuantity}.",
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }

            // Calculate subtotals and prepare transaction items data
            $subtotal = 0;
            $itemsData = [];

            foreach ($items as $item) {
                $product = $products->get((int) $item['product_id']);
                $price = isset($item['price']) ? (float) $item['price'] : (float) $product->price;
                $quantity = (int) $item['quantity'];
                $itemSubtotal = $price * $quantity;
                $subtotal += $itemSubtotal;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'price' => $price,
                    'quantity' => $quantity,
                    'subtotal' => $itemSubtotal,
                ];

                // Decrement stock
                $product->decrement('stock', $quantity);
            }

            $tax = isset($validated['tax']) ? (float) $validated['tax'] : 0;
            $total = $subtotal + $tax;

            // Create transaction header
            $transaction = Transaction::create([
                'code' => $code,
                'customer_id' => $validated['customer_id'] ?? null,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
            ]);

            // Create transaction items
            $transaction->items()->createMany($itemsData);

            DB::commit();

            return ApiResponse::success(
                new TransactionResource($transaction->load(['customer', 'items.product'])),
                'transaction created successfully',
                Response::HTTP_CREATED
            );
        } catch (Throwable $e) {
            DB::rollBack();

            return ApiResponse::error(
                'Failed to create transaction: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $transaction = Transaction::with(['customer', 'items.product'])->find($id);

        if (!$transaction) {
            return ApiResponse::error(
                'transaction not found',
                Response::HTTP_NOT_FOUND
            );
        }

        return ApiResponse::success(
            new TransactionResource($transaction),
            'transaction details'
        );
    }
}
