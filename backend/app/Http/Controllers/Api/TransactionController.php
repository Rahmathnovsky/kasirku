<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::where('tenant_id', $request->user()->tenant_id)
            ->with(['items', 'user:id,name']);

        if ($request->start_date && $request->end_date) {
            $query->whereDate('created_at', '>=', $request->start_date)
                  ->whereDate('created_at', '<=', $request->end_date);
        }

        return response()->json(
            $query->orderByDesc('created_at')->limit(500)->get()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'total' => 'required|integer|min:0',
            'paid' => 'required|integer|min:0',
            'change' => 'integer|min:0',
            'payment_method' => 'required|string',
        ]);

        $user = $request->user();
        $tenantId = $user->tenant_id;

        return DB::transaction(function () use ($data, $user, $tenantId, $request) {
            // Generate invoice number
            $today = now();
            $count = Transaction::where('tenant_id', $tenantId)
                ->whereDate('created_at', $today)->count();
            $invoiceNo = 'INV-' . $today->format('md') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

            $transaction = Transaction::create([
                'tenant_id' => $tenantId,
                'user_id' => $user->id,
                'invoice_no' => $invoiceNo,
                'total' => $data['total'],
                'paid' => $data['paid'],
                'change' => $data['change'] ?? 0,
                'payment_method' => $data['payment_method'],
                'status' => 'completed',
            ]);

            foreach ($data['items'] as $item) {
                $product = Product::with('materials')->find($item['product_id']);
                if (!$product) continue;

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $product->price * $item['quantity'],
                ]);

                // Deduct BOM materials or product stock
                if ($product->materials->count() > 0) {
                    foreach ($product->materials as $material) {
                        $deductQty = $material->pivot->quantity * $item['quantity'];
                        $material->decrement('stock', min($deductQty, $material->stock));

                        StockMovement::create([
                            'tenant_id' => $tenantId,
                            'raw_material_id' => $material->id,
                            'user_id' => $user->id,
                            'type' => 'out',
                            'quantity' => $deductQty,
                            'note' => "Auto: Terjual {$item['quantity']}x {$product->name} ({$invoiceNo})",
                        ]);
                    }
                } else {
                    $product->decrement('stock', min($item['quantity'], $product->stock));
                }
            }

            AuditLog::create([
                'tenant_id' => $tenantId,
                'user_id' => $user->id,
                'action' => 'TRANSACTION_CREATE',
                'details' => "Transaksi {$invoiceNo} sebesar Rp " . number_format($data['total'], 0, ',', '.'),
                'ip_address' => $request->ip(),
            ]);

            return response()->json($transaction->load(['items', 'user:id,name']), 201);
        });
    }
}
