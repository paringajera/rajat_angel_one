<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where(function ($q) {
                    $q->where('email', 'matsyafinancial2022@gmail.com')
                      ->orWhere('name', 'Matsya Financial Admin');
                })
                ->update([
                    'role' => 'Super Admin',
                    'designation' => 'Main Administrator',
                    'status' => 'Active',
                    'is_active' => true,
                ]);
        }
    }

    public function down(): void
    {
        //
    }
};
