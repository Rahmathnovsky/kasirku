<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Product;
use App\Models\RawMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->user()->tenant_id;
        $today = now()->toDateString();

        $todayTransactions = Transaction::where('tenant_id', $tenantId)
            ->whereDate('created_at', $today);

        $todayTotal = (clone $todayTransactions)->sum('total');
        $todayCount = (clone $todayTransactions)->count();
        $totalProducts = Product::where('tenant_id', $tenantId)->count();

        $lowStockMaterials = RawMaterial::where('tenant_id', $tenantId)
            ->whereColumn('stock', '<=', 'min_stock')
            ->select('id', 'name', 'stock', 'min_stock', 'unit')
            ->get();

        // Daily summary for last 30 days
        $dailySummary = Transaction::where('tenant_id', $tenantId)
            ->where('created_at', '>=', now()->subDays(30))
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total) as total'),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get();

        // Top products
        $topProducts = DB::table('transaction_items')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->where('transactions.tenant_id', $tenantId)
            ->select(
                'transaction_items.name',
                DB::raw('SUM(transaction_items.quantity) as qty'),
                DB::raw('SUM(transaction_items.subtotal) as revenue')
            )
            ->groupBy('transaction_items.name')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        // Recent transactions
        $recentTransactions = Transaction::where('tenant_id', $tenantId)
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return response()->json([
            'todayTotal' => $todayTotal,
            'todayCount' => $todayCount,
            'totalProducts' => $totalProducts,
            'lowStockMaterials' => $lowStockMaterials,
            'dailySummary' => $dailySummary,
            'topProducts' => $topProducts,
            'recentTransactions' => $recentTransactions,
        ]);
    }
}
