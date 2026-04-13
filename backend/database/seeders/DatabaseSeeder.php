<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\StockMovement;
use App\Models\AuditLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Tenant
        $tenant = Tenant::create([
            'name' => 'Toko Berkah Jaya',
            'address' => 'Jl. Merdeka No. 123, Jakarta',
            'phone' => '081234567890',
            'receipt_footer' => 'Terima Kasih Atas Kunjungan Anda!',
        ]);

        // 2. Create Users
        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin Owner',
            'email' => 'owner@kasirku.com',
            'password' => Hash::make('password'),
            'role' => 'owner',
        ]);

        $manager = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Budi Manager',
            'email' => 'manager@kasirku.com',
            'password' => Hash::make('password'),
            'role' => 'manager',
        ]);

        $kasir = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Sari Kasir',
            'email' => 'kasir@kasirku.com',
            'password' => Hash::make('password'),
            'role' => 'kasir',
        ]);

        // 3. Create Categories
        $categories = [];
        $catData = [
            ['name' => 'Makanan', 'icon' => '🍜', 'description' => 'Menu makanan'],
            ['name' => 'Minuman', 'icon' => '🥤', 'description' => 'Menu minuman'],
            ['name' => 'Snack', 'icon' => '🍟', 'description' => 'Camilan'],
            ['name' => 'Dessert', 'icon' => '🍰', 'description' => 'Menu penutup'],
        ];
        foreach ($catData as $c) {
            $categories[] = Category::create(array_merge($c, ['tenant_id' => $tenant->id]));
        }

        // 4. Create Raw Materials
        $materials = [];
        $matData = [
            ['name' => 'Beras', 'unit' => 'kg', 'stock' => 50, 'min_stock' => 10, 'cost_per_unit' => 12000],
            ['name' => 'Mie Telur', 'unit' => 'bungkus', 'stock' => 100, 'min_stock' => 20, 'cost_per_unit' => 3500],
            ['name' => 'Ayam Potong', 'unit' => 'kg', 'stock' => 30, 'min_stock' => 5, 'cost_per_unit' => 35000],
            ['name' => 'Telur', 'unit' => 'butir', 'stock' => 200, 'min_stock' => 50, 'cost_per_unit' => 2500],
            ['name' => 'Minyak Goreng', 'unit' => 'liter', 'stock' => 20, 'min_stock' => 5, 'cost_per_unit' => 18000],
            ['name' => 'Gula Pasir', 'unit' => 'kg', 'stock' => 15, 'min_stock' => 3, 'cost_per_unit' => 16000],
            ['name' => 'Teh Celup', 'unit' => 'box', 'stock' => 30, 'min_stock' => 10, 'cost_per_unit' => 8000],
            ['name' => 'Kopi Bubuk', 'unit' => 'kg', 'stock' => 10, 'min_stock' => 2, 'cost_per_unit' => 85000],
            ['name' => 'Susu Kental Manis', 'unit' => 'kaleng', 'stock' => 25, 'min_stock' => 5, 'cost_per_unit' => 12000],
            ['name' => 'Kentang', 'unit' => 'kg', 'stock' => 20, 'min_stock' => 5, 'cost_per_unit' => 15000],
            ['name' => 'Tahu', 'unit' => 'biji', 'stock' => 100, 'min_stock' => 20, 'cost_per_unit' => 1000],
            ['name' => 'Alpukat', 'unit' => 'kg', 'stock' => 10, 'min_stock' => 3, 'cost_per_unit' => 25000],
        ];
        foreach ($matData as $m) {
            $materials[] = RawMaterial::create(array_merge($m, ['tenant_id' => $tenant->id]));
        }

        // 5. Create Products with BOM
        $prodData = [
            ['name' => 'Nasi Goreng Spesial', 'sku' => 'MKN-001', 'price' => 25000, 'cost_price' => 12000, 'cat' => 0, 'stock' => 100, 'unit' => 'porsi',
             'bom' => [[0, 0.15], [3, 1], [4, 0.05]]],  // Beras, Telur, Minyak
            ['name' => 'Mie Ayam Bakso', 'sku' => 'MKN-002', 'price' => 20000, 'cost_price' => 10000, 'cat' => 0, 'stock' => 80, 'unit' => 'porsi',
             'bom' => [[1, 1], [2, 0.1]]],  // Mie, Ayam
            ['name' => 'Ayam Geprek', 'sku' => 'MKN-003', 'price' => 22000, 'cost_price' => 11000, 'cat' => 0, 'stock' => 60, 'unit' => 'porsi',
             'bom' => [[2, 0.25], [4, 0.1]]],  // Ayam, Minyak
            ['name' => 'Sate Ayam', 'sku' => 'MKN-004', 'price' => 28000, 'cost_price' => 14000, 'cat' => 0, 'stock' => 50, 'unit' => 'porsi',
             'bom' => [[2, 0.2]]],  // Ayam
            ['name' => 'Es Teh Manis', 'sku' => 'MNM-001', 'price' => 5000, 'cost_price' => 1500, 'cat' => 1, 'stock' => 200, 'unit' => 'gelas',
             'bom' => [[6, 1], [5, 0.03]]],  // Teh, Gula
            ['name' => 'Jus Alpukat', 'sku' => 'MNM-002', 'price' => 15000, 'cost_price' => 7000, 'cat' => 1, 'stock' => 100, 'unit' => 'gelas',
             'bom' => [[11, 0.3], [8, 0.1]]],  // Alpukat, Susu
            ['name' => 'Kopi Susu', 'sku' => 'MNM-003', 'price' => 18000, 'cost_price' => 6000, 'cat' => 1, 'stock' => 150, 'unit' => 'gelas',
             'bom' => [[7, 0.02], [8, 0.05]]],  // Kopi, Susu
            ['name' => 'Air Mineral', 'sku' => 'MNM-004', 'price' => 4000, 'cost_price' => 1000, 'cat' => 1, 'stock' => 300, 'unit' => 'botol',
             'bom' => []],
            ['name' => 'Kentang Goreng', 'sku' => 'SNK-001', 'price' => 15000, 'cost_price' => 6000, 'cat' => 2, 'stock' => 80, 'unit' => 'porsi',
             'bom' => [[9, 0.2], [4, 0.1]]],  // Kentang, Minyak
            ['name' => 'Tahu Crispy', 'sku' => 'SNK-002', 'price' => 12000, 'cost_price' => 4000, 'cat' => 2, 'stock' => 100, 'unit' => 'porsi',
             'bom' => [[10, 5], [4, 0.1]]],  // Tahu, Minyak
            ['name' => 'Es Krim Coklat', 'sku' => 'DST-001', 'price' => 12000, 'cost_price' => 5000, 'cat' => 3, 'stock' => 60, 'unit' => 'cup',
             'bom' => []],
            ['name' => 'Puding Karamel', 'sku' => 'DST-002', 'price' => 10000, 'cost_price' => 4000, 'cat' => 3, 'stock' => 40, 'unit' => 'porsi',
             'bom' => []],
        ];

        $products = [];
        foreach ($prodData as $p) {
            $product = Product::create([
                'tenant_id' => $tenant->id,
                'category_id' => $categories[$p['cat']]->id,
                'name' => $p['name'],
                'sku' => $p['sku'],
                'price' => $p['price'],
                'cost_price' => $p['cost_price'],
                'stock' => $p['stock'],
                'unit' => $p['unit'],
            ]);

            // Attach BOM
            if (!empty($p['bom'])) {
                $bomSync = [];
                foreach ($p['bom'] as [$matIdx, $qty]) {
                    $bomSync[$materials[$matIdx]->id] = ['quantity' => $qty];
                }
                $product->materials()->sync($bomSync);
            }

            $products[] = $product;
        }

        // 6. Seed 30 days of transactions
        $kasirs = [$kasir, $manager];
        $methods = ['Tunai', 'QRIS', 'Transfer', 'Kartu'];
        $now = now();

        for ($d = 29; $d >= 0; $d--) {
            $date = $now->copy()->subDays($d);
            $txCount = rand(5, 12);

            for ($t = 0; $t < $txCount; $t++) {
                $txDate = $date->copy()->setTime(rand(8, 20), rand(0, 59));
                $txKasir = $kasirs[array_rand($kasirs)];
                $invoiceNo = 'INV-' . $txDate->format('md') . '-' . str_pad($t + 1, 3, '0', STR_PAD_LEFT);

                $itemCount = rand(1, 4);
                $usedProductIds = [];
                $txItems = [];
                $total = 0;

                for ($i = 0; $i < $itemCount; $i++) {
                    do {
                        $product = $products[array_rand($products)];
                    } while (in_array($product->id, $usedProductIds));

                    $usedProductIds[] = $product->id;
                    $qty = rand(1, 3);
                    $subtotal = $product->price * $qty;
                    $total += $subtotal;

                    $txItems[] = [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'price' => $product->price,
                        'quantity' => $qty,
                        'subtotal' => $subtotal,
                    ];
                }

                $payMethod = $methods[array_rand($methods)];
                $paid = $payMethod === 'Tunai' ? (int)(ceil($total / 10000) * 10000) : $total;

                $transaction = Transaction::create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $txKasir->id,
                    'invoice_no' => $invoiceNo,
                    'total' => $total,
                    'paid' => $paid,
                    'change' => $paid - $total,
                    'payment_method' => $payMethod,
                    'status' => 'completed',
                    'created_at' => $txDate,
                    'updated_at' => $txDate,
                ]);

                foreach ($txItems as $item) {
                    TransactionItem::create(array_merge($item, [
                        'transaction_id' => $transaction->id,
                        'created_at' => $txDate,
                        'updated_at' => $txDate,
                    ]));
                }
            }
        }

        // 7. Seed some stock movements
        for ($d = 14; $d >= 0; $d--) {
            $moveCount = rand(1, 3);
            for ($i = 0; $i < $moveCount; $i++) {
                $mat = $materials[array_rand($materials)];
                $type = rand(0, 4) < 3 ? 'in' : 'out';
                $qty = rand(1, 10);
                $moveDate = $now->copy()->subDays($d)->setTime(rand(7, 16), rand(0, 59));

                StockMovement::create([
                    'tenant_id' => $tenant->id,
                    'raw_material_id' => $mat->id,
                    'user_id' => $manager->id,
                    'type' => $type,
                    'quantity' => $qty,
                    'note' => $type === 'in' ? 'Pembelian bahan baku' : 'Penggunaan produksi',
                    'created_at' => $moveDate,
                    'updated_at' => $moveDate,
                ]);
            }
        }

        // 8. Initial audit log
        AuditLog::create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'action' => 'SYSTEM_INIT',
            'details' => 'Sistem KasirKu diinisialisasi dengan data demo',
            'ip_address' => '127.0.0.1',
        ]);

        $this->command->info('✅ Seeder selesai! 3 users, 12 produk, 12 bahan baku, ~240 transaksi');
    }
}
