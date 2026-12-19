<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Middleware\PermissionMiddleware;

class ProductController extends Controller implements HasMiddleware
{
    public static function middleware()
    {
        return[
            new Middleware(PermissionMiddleware::using('view_products'), only:['index', 'show', 'options']),
            new Middleware(PermissionMiddleware::using('create_products'), only:['store']),
            new Middleware(PermissionMiddleware::using('edit_products'), only:['update']),
            new Middleware(PermissionMiddleware::using('delete_products'), only:['destroy']),
        ];
    }
    /**
     * Display a listing of the resource.
     */
    public function index(GetProductRequest $request)
    {
        $products = Product::query()
            ->with('category')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->search($request->search);
            })
            ->paginate(10);

        return ApiResponse::success(
            new PaginatedResource($products, ProductResource::class),
            'product list'
        );
    }

    public function options(GetProductRequest $request)
    {
        $products = Product::query()
            ->when($request->filled('search'), fn ($query) => $query->search($request->search))
            ->when($request->filled('product_category_id'), fn ($query) => $query->byCategory($request->product_category_id))
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            ProductResource::collection($products),
            'products list'
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request)
    {
        $product = Product::create($request->validated());

        return ApiResponse::success(
            new ProductResource($product->load('category')),
            'product created',
            Response::HTTP_CREATED
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $product = Product::with('category')->find($id);

        if(!$product){
            return ApiResponse::error(
                'product not found',
                Response::HTTP_NOT_FOUND
            );
        }

        return ApiResponse::success(
            new ProductResource($product),
            'product details'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, string $id)
    {
        $product = Product::find($id);

        if(!$product){
            return ApiResponse::error(
                'product not found',
                Response::HTTP_NOT_FOUND
            );
        }

        $product->update($request->validated());

        return ApiResponse::success(
            new ProductResource($product->load('category')),
            'product updated successfully'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return ApiResponse::error(
                'Product not found',
                Response::HTTP_NOT_FOUND
            );
        }

        if($product->image){
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return ApiResponse::success(
            null,
            'product deleted successfully'
        );
    }
}
