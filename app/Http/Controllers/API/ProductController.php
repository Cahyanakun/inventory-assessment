<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Product::query();

        // Filter by category
        if ($request->has('category')) {
            $query->where('category', $request->query('category'));
        }

        // Filter by active status
        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN);
            $query->where('is_active', $isActive);
        }

        // Search by name and sku
        if ($request->has('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $perPage = min((int)$request->query('per_page', 15), 100);
        $products = $query->paginate($perPage);

        return ProductResource::collection($products)->additional(['success' => true]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        // Eager load warehouses relationship (with pivot data)
        $product->load('warehouses');

        return (new ProductResource($product))->additional(['success' => true]);
    }
}
