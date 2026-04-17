<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pastikan tabel tenants dan users sudah ada sebelum dijalankan
        if (Schema::hasTable('tenants') && Schema::hasTable('users')) {
            
            // 1. Buat Tenant Default (Toko Berkah Jaya)
            $tenant = Tenant::updateOrCreate(
                ['name' => 'Toko KasirKu Demo'],
                [
                    'address' => 'Jl. Merdeka No. 123, Jakarta',
                    'phone' => '081234567890',
                    'receipt_footer' => 'Terima Kasih Atas Kunjungan Anda!',
                ]
            );

            // 2. Buat User Owner
            User::updateOrCreate(
                ['email' => 'owner@kasirku.com'],
                [
                    'tenant_id' => $tenant->id,
                    'name' => 'Admin Owner',
                    'password' => Hash::make('password'),
                    'role' => 'owner',
                ]
            );

            // 3. Buat User Manager (Opsional)
            User::updateOrCreate(
                ['email' => 'manager@kasirku.com'],
                [
                    'tenant_id' => $tenant->id,
                    'name' => 'Budi Manager',
                    'password' => Hash::make('password'),
                    'role' => 'manager',
                ]
            );

            // 4. Buat User Kasir (Opsional)
            User::updateOrCreate(
                ['email' => 'kasir@kasirku.com'],
                [
                    'tenant_id' => $tenant->id,
                    'name' => 'Sari Kasir',
                    'password' => Hash::make('password'),
                    'role' => 'kasir',
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak perlu menghapus data saat rollback untuk keamanan
    }
};
