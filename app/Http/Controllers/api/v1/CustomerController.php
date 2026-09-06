<?php

namespace App\Http\Controllers\api\v1;

use Throwable;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\CustomerResource;
use App\Models\Customer;

use Illuminate\Http\Response;
use App\ApiPaginatorTrait;

class CustomerController extends Controller
{
    use ApiPaginatorTrait;

    public function list()
    {
        $take = request()->get('take', 10); // Default limit to 1000 records
        $search = request()->get('search', ''); // Get the search term from the request
        $lastSyncAt = request()->header('last-sync-at');
        // $outletId = request()->get('outlet', null); // Get the outlet ID from the request
        $customers = Customer::query(); // Start the query for customers

        try {
            // if ($outletId) { // Check if an outlet ID was provided
            //     $customers->where('outlet_id', $outletId); // Filter by outlet ID
            // }

            if ($lastSyncAt) {
                $customers->where('updated_at', '>', $lastSyncAt);
            }

            if ($search !== '') { // Check if a search term was provided
                $customers = $customers->where(function ($query) use ($search) {
                    // Search in name, phone_no, and email fields
                    $query->where('name', 'ilike', '%' . $search . '%')
                        ->orWhere('phone_no', 'ilike', '%' . $search . '%')
                        ->orWhere('email', 'ilike', '%' . $search . '%');
                });
            }

            // Paginate the results based on the specified limit
            $data = $customers->paginate($take);

            // Return paginated response using the specified resource
            return $this->return_paginated_api(
                true,
                Response::HTTP_OK,
                null,
                CustomerResource::collection($data),
                null,
                $this->apiPaginator($data)
            );
        } catch (Throwable $th) {
            // Error handling
            return $this->return_api(
                false,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $th->getMessage(),
                null,
                null
            );
        }
    }

    public function show($id)
    {
        try {
            $customer = Customer::find($id);

            if (!$customer) {
                return $this->return_api(false, Response::HTTP_NOT_FOUND, 'Customer not found', null, null);
            }

            return $this->return_api(true, Response::HTTP_OK, null, new CustomerResource($customer), null);
        } catch (Throwable $th) {
            return $this->return_api(false, Response::HTTP_INTERNAL_SERVER_ERROR, $th->getMessage(), null, null);
        }
    }
}
