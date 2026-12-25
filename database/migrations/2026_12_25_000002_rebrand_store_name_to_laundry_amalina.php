<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'store.name')
            ->where('value', 'LaundryKu')
            ->update(['value' => 'Laundry Amalina', 'updated_at' => now()]);

        DB::table('users')
            ->where('role', 'admin')
            ->where('name', 'Admin LaundryKu')
            ->update(['name' => 'Admin Laundry Amalina', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('key', 'store.name')
            ->where('value', 'Laundry Amalina')
            ->update(['value' => 'LaundryKu', 'updated_at' => now()]);

        DB::table('users')
            ->where('role', 'admin')
            ->where('name', 'Admin Laundry Amalina')
            ->update(['name' => 'Admin LaundryKu', 'updated_at' => now()]);
    }
};
