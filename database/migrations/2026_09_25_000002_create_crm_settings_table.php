<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_settings')) {
            Schema::create('crm_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('label')->nullable();
                $table->text('value')->nullable();
                $table->string('type')->default('string');
                $table->string('group')->default('general');
                $table->timestamps();
            });
        } else {
            Schema::table('crm_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('crm_settings', 'key')) {
                    $table->string('key')->nullable()->unique()->after('id');
                }
                if (!Schema::hasColumn('crm_settings', 'label')) {
                    $table->string('label')->nullable()->after('key');
                }
                if (!Schema::hasColumn('crm_settings', 'value')) {
                    $table->text('value')->nullable()->after('label');
                }
                if (!Schema::hasColumn('crm_settings', 'type')) {
                    $table->string('type')->default('string')->after('value');
                }
                if (!Schema::hasColumn('crm_settings', 'group')) {
                    $table->string('group')->default('general')->after('type');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_settings');
    }
};
