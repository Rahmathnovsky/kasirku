<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::where('tenant_id', $request->user()->tenant_id)
            ->withCount('products')
            ->orderBy('name')
            ->get();
        return response()->json($categories);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'string|max:10',
            'description' => 'nullable|string|max:255',
        ]);

        $data['tenant_id'] = $request->user()->tenant_id;
        $category = Category::create($data);

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'CATEGORY_CREATE',
            'details' => "Kategori \"{$category->name}\" ditambahkan",
            'ip_address' => $request->ip(),
        ]);

        return response()->json($category, 201);
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'string|max:10',
            'description' => 'nullable|string|max:255',
        ]);

        $category->update($data);

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'CATEGORY_UPDATE',
            'details' => "Kategori \"{$category->name}\" diperbarui",
            'ip_address' => $request->ip(),
        ]);

        return response()->json($category);
    }

    public function destroy(Request $request, Category $category)
    {
        $name = $category->name;
        $category->delete();

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'CATEGORY_DELETE',
            'details' => "Kategori \"{$name}\" dihapus",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => 'Deleted']);
    }
}
