<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetProductCategoryRequest;
use App\Http\Requests\StoreProductCategoryRequest;
use App\Http\Requests\UpdateProductCategoryRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\ProductCategoryResource;
use App\Models\ProductCategory;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Middleware\PermissionMiddleware;

class ProductCategoryController extends Controller implements HasMiddleware
{
    public static function middleware()
    {
        return[
            new Middleware(PermissionMiddleware::using('view_product_categories'), only:['index', 'show', 'options']),
            new Middleware(PermissionMiddleware::using('create_product_categories'), only:['store']),
            new Middleware(PermissionMiddleware::using('edit_product_categories'), only:['update']),
            new Middleware(PermissionMiddleware::using('delete_product_categories'), only:['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(GetProductCategoryRequest $request)
    {
        $categories = ProductCategory::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->search($request->search);
            })
            ->paginate($request->input('limit', 10));

        return ApiResponse::success(
            new PaginatedResource(
                $categories,
                ProductCategoryResource::class
            ),
            'product category list'
        );
    }

    public function options(GetProductCategoryRequest $request)
    {
        $categories = ProductCategory::select('id', 'name')
        ->orderBy('name')
        ->get();

        return ApiResponse::success(
            ProductCategoryResource::collection($categories),
            'product categories list'
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductCategoryRequest $request)
    {
        $category = ProductCategory::create($request->validated());

        return ApiResponse::success(
            new ProductCategoryResource($category),
            'product category created',
            Response::HTTP_CREATED
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $category = ProductCategory::find($id);

        if(!$category){
            return ApiResponse::error(
                'product category not found',
                Response::HTTP_NOT_FOUND
            );
        }

        return ApiResponse::success(
            new ProductCategoryResource($category),
            'product category details'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductCategoryRequest $request, string $id)
    {
        $category = ProductCategory::find($id);

        if(!$category){
            return ApiResponse::error(
                'product category not found',
                Response::HTTP_NOT_FOUND
            );
        }

        $category->update($request->validated());

        return ApiResponse::success(
            new ProductCategoryResource($category),
            'product category updated successfully'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $category = ProductCategory::find($id);

        if (!$category) {
            return ApiResponse::error(
                'Product category not found',
                Response::HTTP_NOT_FOUND
            );
        }

        if($category->image){
            Storage::disk('public')->delete($category->image);
        }

        $category->delete();

        return ApiResponse::success(
            null,
            'product category deleted successfully'
        );
    }
}
