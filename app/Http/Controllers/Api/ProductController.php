<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(): JsonResponse
{
    $products = Product::query()
        ->where('active', true)
        ->orderByDesc('id')
        ->get()
        ->map(function ($product) {
            $product->image_url = $product->image
                ? asset('storage/' . $product->image)
                : null;

            return $product;
        });

    return response()->json($products);
}
public function adminIndex(): JsonResponse
{
    $products = Product::query()
        ->orderByDesc('id')
        ->get()
        ->map(function ($product) {
            $product->image_url = $product->image
                ? asset('storage/' . $product->image)
                : null;

            return $product;
        });

    return response()->json($products);
}

    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $request
                ->file('image')
                ->store('products', 'public');
        }

        $product = Product::create($data);

        $product->image_url = $product->image
            ? asset('storage/' . $product->image)
            : null;

        return response()->json([
            'message' => 'Producto creado correctamente.',
            'product' => $product,
        ], 201);
    }

    public function show(Product $product): JsonResponse
{
    if (!$product->active) {
        return response()->json([
            'message' => 'Producto no encontrado.',
        ], 404);
    }

    $product->image_url = $product->image
        ? asset('storage/' . $product->image)
        : null;

    return response()->json($product);
}

    public function update(
        UpdateProductRequest $request,
        Product $product
    ): JsonResponse {
        $data = $request->validated();

        if ($request->hasFile('image')) {

            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $data['image'] = $request
                ->file('image')
                ->store('products', 'public');
        }

        $product->update($data);

        $product->image_url = $product->image
            ? asset('storage/' . $product->image)
            : null;

        return response()->json([
            'message' => 'Producto actualizado correctamente.',
            'product' => $product,
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json([
            'message' => 'Producto eliminado correctamente.',
        ]);
    }
}