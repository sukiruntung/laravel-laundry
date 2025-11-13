<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Outlet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerController extends Controller
{
    /**
     * Get customers for a specific outlet
     */
    public function index(Outlet $outlet, Request $request): JsonResponse
    {
        $query = $outlet->customers();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Order by name
        $query->orderBy('name');

        $customers = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $customers->items(),
            'meta' => [
                'pagination' => [
                    'current_page' => $customers->currentPage(),
                    'last_page' => $customers->lastPage(),
                    'per_page' => $customers->perPage(),
                    'total' => $customers->total(),
                ],
            ],
        ]);
    }

    /**
     * Store a new customer
     */
    public function store(Outlet $outlet, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:customers,phone,NULL,id,outlet_id,' . $outlet->id,
            'email' => 'nullable|email|max:255|unique:customers,email,NULL,id,outlet_id,' . $outlet->id,
            'address' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $customer = $outlet->customers()->create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'is_active' => $request->get('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully',
            'data' => $customer,
        ], 201);
    }

    /**
     * Get a specific customer
     */
    public function show(Outlet $outlet, Customer $customer): JsonResponse
    {
        // Ensure customer belongs to the outlet
        if ($customer->outlet_id !== $outlet->id) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found in this outlet',
            ], 404);
        }

        // Load customer with recent orders
        $customer->load(['orders' => function ($query) {
            $query->latest()->take(5);
        }]);

        return response()->json([
            'success' => true,
            'data' => $customer,
        ]);
    }

    /**
     * Update a customer
     */
    public function update(Outlet $outlet, Customer $customer, Request $request): JsonResponse
    {
        // Ensure customer belongs to the outlet
        if ($customer->outlet_id !== $outlet->id) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found in this outlet',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|required|string|max:20|unique:customers,phone,' . $customer->id . ',id,outlet_id,' . $outlet->id,
            'email' => 'nullable|email|max:255|unique:customers,email,' . $customer->id . ',id,outlet_id,' . $outlet->id,
            'address' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $customer->update($request->only([
            'name',
            'phone',
            'email',
            'address',
            'is_active'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully',
            'data' => $customer->fresh(),
        ]);
    }

    /**
     * Delete a customer
     */
    public function destroy(Outlet $outlet, Customer $customer): JsonResponse
    {
        // Ensure customer belongs to the outlet
        if ($customer->outlet_id !== $outlet->id) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found in this outlet',
            ], 404);
        }

        // Check if customer has orders
        if ($customer->orders()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete customer with existing orders. Set inactive instead.',
            ], 400);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully',
        ]);
    }

    /**
     * Get customer orders
     */
    public function orders(Outlet $outlet, Customer $customer, Request $request): JsonResponse
    {
        // Ensure customer belongs to the outlet
        if ($customer->outlet_id !== $outlet->id) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found in this outlet',
            ], 404);
        }

        $query = $customer->orders()->with(['items.variant']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        // Filter by date range
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->get('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->get('to_date'));
        }

        $orders = $query->latest()->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'meta' => [
                'pagination' => [
                    'current_page' => $orders->currentPage(),
                    'last_page' => $orders->lastPage(),
                    'per_page' => $orders->perPage(),
                    'total' => $orders->total(),
                ],
            ],
        ]);
    }
}
