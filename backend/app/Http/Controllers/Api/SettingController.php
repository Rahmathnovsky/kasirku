<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(Request $request)
    {
        $settings = Setting::where('tenant_id', $request->user()->tenant_id)
            ->pluck('value', 'key');

        // Merge with tenant defaults
        $tenant = $request->user()->tenant;
        return response()->json([
            'storeName' => $settings['storeName'] ?? $tenant->name,
            'address' => $settings['address'] ?? ($tenant->address ?? ''),
            'phone' => $settings['phone'] ?? ($tenant->phone ?? ''),
            'receiptFooter' => $settings['receiptFooter'] ?? ($tenant->receipt_footer ?? 'Terima Kasih!'),
            'rolePermissions' => json_decode($settings['rolePermissions'] ?? 'null', true) ?: [
                'manager' => ['products', 'categories', 'materials', 'stock', 'transactions', 'reports', 'users', 'pos', 'settings'],
                'kasir' => ['pos', 'transactions', 'products_view', 'stock_view'],
                'staff' => ['pos', 'stock_view']
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'storeName' => 'required|string',
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
            'receiptFooter' => 'nullable|string',
            'rolePermissions' => 'nullable|array',
        ]);

        $tenantId = $request->user()->tenant_id;

        foreach ($data as $key => $value) {
            $storeValue = is_array($value) ? json_encode($value) : $value;
            Setting::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                ['value' => $storeValue]
            );
        }

        // Also update tenant name
        $request->user()->tenant->update([
            'name' => $data['storeName'],
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'receipt_footer' => $data['receiptFooter'] ?? 'Terima Kasih!',
        ]);

        AuditLog::create([
            'tenant_id' => $tenantId,
            'user_id' => $request->user()->id,
            'action' => 'SETTINGS_UPDATE',
            'details' => 'Pengaturan toko diperbarui',
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => 'Settings updated']);
    }
}
