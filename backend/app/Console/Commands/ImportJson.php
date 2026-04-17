<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class ImportJson extends Command
{
    protected $signature = 'app:import-json';
    protected $description = 'Impor data dari file data_migration.json ke database produksi';

    public function handle()
    {
        $filePath = base_path('data_migration.json');

        if (!File::exists($filePath)) {
            $this->error('❌ File data_migration.json tidak ditemukan!');
            return;
        }

        $this->info('🚀 Memulai impor data ke Produksi...');

        $data = json_decode(File::get($filePath), true);

        // Urutan hapus (kebalikannya urutan insert)
        $tables = [
            'audit_logs',
            'stock_movements',
            'transaction_items',
            'transactions',
            'product_materials',
            'products',
            'raw_materials',
            'categories',
            'users',
            'tenants',
        ];

        // Matikan foreign key check (untuk beberapa database, Laravel Schema::disableForeignKeyConstraints)
        Schema::disableForeignKeyConstraints();

        foreach ($tables as $table) {
            $this->warn("Membersihkan tabel: {$table}...");
            DB::table($table)->truncate();
        }

        // Urutan insert (mempertimbangkan foreign key)
        $insertOrder = array_reverse($tables);

        foreach ($insertOrder as $table) {
            if (!isset($data[$table]) || empty($data[$table])) {
                $this->info("Tabel {$table} kosong, lanjut...");
                continue;
            }

            $this->info("Mengimpor data ke tabel: {$table} (" . count($data[$table]) . " baris)...");
            
            // Konversi objek kembali ke array jika diperlukan
            $rows = array_map(function($row) {
                return (array) $row;
            }, $data[$table]);

            DB::table($table)->insert($rows);

            // Khusus PostgreSQL: Reset sequence ID agar tidak bentrok saat input manual nantinya
            if (config('database.default') === 'pgsql') {
                $this->info("Resetting sequence untuk {$table}...");
                $maxId = DB::table($table)->max('id') ?: 0;
                $seqName = $table . '_id_seq';
                // Coba reset sequence jika kolom id ada
                try {
                    DB::statement("SELECT setval(pg_get_serial_sequence('$table', 'id'), " . ($maxId) . ", true)");
                } catch (\Exception $e) {
                    $this->warn("Gagal reset sequence untuk {$table}: " . $e->getMessage());
                }
            }
        }

        Schema::enableForeignKeyConstraints();

        $this->info('✨ MIGRASI DATA SELESAI! ✨');
        $this->info('Sistem KasirKu Anda sekarang memiliki data yang sama dengan lokal.');
    }
}
