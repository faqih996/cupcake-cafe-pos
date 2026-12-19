<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetCustomerRequest;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\PaginatedResource;
use App\Models\Customer;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;

class CustomerController extends Controller implements HasMiddleware
{
    public static function middleware()
    {
        return[
            new Middleware(PermissionMiddleware::using('view_customers'), only:['index', 'show', 'options']),
            new Middleware(PermissionMiddleware::using('create_customers'), only:['store']),
            new Middleware(PermissionMiddleware::using('edit_customers'), only:['update']),
            new Middleware(PermissionMiddleware::using('delete_customers'), only:['destroy']),
        ];
    }
    /**
     * Display a listing of the resource.
     */
    public function index(GetCustomerRequest $request)
    {
        $customers = Customer::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->search($request->search);
            })
            ->paginate(10);

        return ApiResponse::success(
            new PaginatedResource($customers, CustomerResource::class),
            'customer list'
        );
    }

    public function options(GetCustomerRequest $request)
    {
        $customers = Customer::select('id', 'name', 'phone')
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            CustomerResource::collection($customers),
            'customers list'
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCustomerRequest $request)
    {
        $customer = Customer::create($request->validated());

        return ApiResponse::success(
            new CustomerResource($customer),
            'customer created',
            Response::HTTP_CREATED
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $customer = Customer::find($id);

        if(!$customer){
            return ApiResponse::error(
                'customer not found',
                Response::HTTP_NOT_FOUND
            );
        }

        return ApiResponse::success(
            new CustomerResource($customer),
            'customer details'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCustomerRequest $request, string $id)
    {
        $customer = Customer::find($id);

        if(!$customer){
            return ApiResponse::error(
                'customer not found',
                Response::HTTP_NOT_FOUND
            );
        }

        $customer->update($request->validated());

        return ApiResponse::success(
            new CustomerResource($customer),
            'customer updated successfully'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $customer = Customer::find($id);

        if (!$customer) {
            return ApiResponse::error(
                'Customer not found',
                Response::HTTP_NOT_FOUND
            );
        }

        $customer->delete();

        return ApiResponse::success(
            null,
            'customer deleted successfully'
        );
    }
}
