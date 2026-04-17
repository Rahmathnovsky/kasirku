<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ExportJson extends Command
{
    protected $signature = 'app:export-json';
    protected $description = 'Ekspor semua data database ke file data_migration.json';

    public function handle()
    {
        $this->info('🚀 Memulai ekspor data...');

        $tables = [
            'tenants',
            'users',
            'categories',
            'raw_materials',
            'products',
            'product_materials',
            'transactions',
            'transaction_items',
            'stock_movements',
            'audit_logs',
        ];

        $data = [];

        foreach ($tables as $table) {
            $this->info("Mengekstrak tabel: {$table}...");
            $data[$table] = DB::table($table)->get()->toArray();
        }

        $json = json_encode($data, JSON_PRETTY_PRINT);
        File::put(base_path('data_migration.json'), $json);

        $this->info('✅ Ekspor selesai! File tersimpan di: data_migration.json');
        $this->info('Sekarang silakan lakukan git push file tersebut ke GitHub.');
    }
}
