<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RawMaterial;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class RawMaterialController extends Controller
{
    public function index(Request $request)
    {
        $materials = RawMaterial::where('tenant_id', $request->user()->tenant_id)
            ->orderBy('name')
            ->get();
        return response()->json($materials);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'required|string|max:50',
            'stock' => 'numeric|min:0',
            'min_stock' => 'numeric|min:0',
            'cost_per_unit' => 'integer|min:0',
        ]);

        $data['tenant_id'] = $request->user()->tenant_id;
        $material = RawMaterial::create($data);

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'MATERIAL_CREATE',
            'details' => "Bahan baku \"{$material->name}\" ditambahkan",
            'ip_address' => $request->ip(),
        ]);

        return response()->json($material, 201);
    }

    public function update(Request $request, RawMaterial $rawMaterial)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'required|string|max:50',
            'stock' => 'numeric|min:0',
            'min_stock' => 'numeric|min:0',
            'cost_per_unit' => 'integer|min:0',
        ]);

        $rawMaterial->update($data);

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'MATERIAL_UPDATE',
            'details' => "Bahan baku \"{$rawMaterial->name}\" diperbarui",
            'ip_address' => $request->ip(),
        ]);

        return response()->json($rawMaterial);
    }

    public function destroy(Request $request, RawMaterial $rawMaterial)
    {
        $name = $rawMaterial->name;
        $rawMaterial->delete();

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'MATERIAL_DELETE',
            'details' => "Bahan baku \"{$name}\" dihapus",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => 'Deleted']);
    }
}
