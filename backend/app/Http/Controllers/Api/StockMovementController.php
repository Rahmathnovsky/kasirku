<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Models\RawMaterial;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $movements = StockMovement::where('tenant_id', $request->user()->tenant_id)
            ->with(['material:id,name,unit', 'user:id,name'])
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();
        return response()->json($movements);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'raw_material_id' => 'required|exists:raw_materials,id',
            'type' => 'required|in:in,out',
            'quantity' => 'required|numeric|min:0.0001',
            'note' => 'nullable|string|max:255',
        ]);

        $material = RawMaterial::findOrFail($data['raw_material_id']);

        if ($data['type'] === 'in') {
            $material->increment('stock', $data['quantity']);
        } else {
            $material->decrement('stock', min($data['quantity'], $material->stock));
        }

        $data['tenant_id'] = $request->user()->tenant_id;
        $data['user_id'] = $request->user()->id;
        $movement = StockMovement::create($data);

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'STOCK_MOVEMENT',
            'details' => ($data['type'] === 'in' ? 'Stock In' : 'Stock Out') . ": {$material->name} x{$data['quantity']}",
            'ip_address' => $request->ip(),
        ]);

        return response()->json($movement->load(['material:id,name,unit', 'user:id,name']), 201);
    }
}
