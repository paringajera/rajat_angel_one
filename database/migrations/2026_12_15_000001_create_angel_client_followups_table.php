<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('angel_client_followups')) {
            Schema::create('angel_client_followups', function (Blueprint $table) {
                $table->id();
                $table->string('client_code')->index();
                $table->string('entry_type', 30)->default('Note'); // Note, Meeting, Call, Follow-up
                $table->string('title')->nullable();
                $table->text('note');
                $table->date('followup_date')->nullable();
                $table->string('followup_time', 20)->nullable();
                $table->date('next_followup_date')->nullable();
                $table->string('status', 30)->default('Completed'); // Completed, Scheduled, Pending
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->foreign('client_code')->references('client_code')->on('angel_clients')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('angel_client_followups');
    }
};
