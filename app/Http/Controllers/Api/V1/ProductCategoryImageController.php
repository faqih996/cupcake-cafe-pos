<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadProductCategoryImageRequest;
use App\Http\Resources\ProductCategoryResource;
use App\Models\ProductCategory;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ProductCategoryImageController extends Controller
{
    public function store(UploadProductCategoryImageRequest $request, string $id)
    {

        $category = ProductCategory::find($id);

        if (!$category) {
            return ApiResponse::error('Product category not found', Response::HTTP_NOT_FOUND);
        }

        if($category->image) {
            // Delete the old image if it exists
            Storage::disk('public')->delete($category->image);
        }

        $path = $request->file('image')->store('product_category_images', 'public');

        $category->update(['image' => $path]);

        return ApiResponse::success(
            new ProductCategoryResource($category),
            'product category image uploaded',
        );
    }
}
