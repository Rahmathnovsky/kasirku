<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::where('tenant_id', $request->user()->tenant_id)
            ->with(['category:id,name,icon', 'materials:id,name,unit'])
            ->orderBy('name')
            ->get();
        return response()->json($products);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:50',
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|integer|min:0',
            'cost_price' => 'integer|min:0',
            'stock' => 'numeric|min:0',
            'unit' => 'string|max:50',
            'bom' => 'nullable|array',
            'bom.*.material_id' => 'required_with:bom|exists:raw_materials,id',
            'bom.*.quantity' => 'required_with:bom|numeric|min:0.0001',
        ]);

        $data['tenant_id'] = $request->user()->tenant_id;
        $product = Product::create($data);

        if (!empty($data['bom'])) {
            $bomData = [];
            foreach ($data['bom'] as $item) {
                $bomData[$item['material_id']] = ['quantity' => $item['quantity']];
            }
            $product->materials()->sync($bomData);
        }

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'PRODUCT_CREATE',
            'details' => "Produk \"{$product->name}\" ditambahkan",
            'ip_address' => $request->ip(),
        ]);

        return response()->json($product->load('materials:id,name,unit'), 201);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:50',
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|integer|min:0',
            'cost_price' => 'integer|min:0',
            'stock' => 'numeric|min:0',
            'unit' => 'string|max:50',
            'bom' => 'nullable|array',
            'bom.*.material_id' => 'required_with:bom|exists:raw_materials,id',
            'bom.*.quantity' => 'required_with:bom|numeric|min:0.0001',
        ]);

        $product->update($data);

        // Sync BOM
        if (isset($data['bom'])) {
            $bomData = [];
            foreach ($data['bom'] as $item) {
                $bomData[$item['material_id']] = ['quantity' => $item['quantity']];
            }
            $product->materials()->sync($bomData);
        }

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'PRODUCT_UPDATE',
            'details' => "Produk \"{$product->name}\" diperbarui",
            'ip_address' => $request->ip(),
        ]);

        return response()->json($product->load('materials:id,name,unit'));
    }

    public function destroy(Request $request, Product $product)
    {
        $name = $product->name;
        $product->delete();

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'PRODUCT_DELETE',
            'details' => "Produk \"{$name}\" dihapus",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => 'Deleted']);
    }
}
