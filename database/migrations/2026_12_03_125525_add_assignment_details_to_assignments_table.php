<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->date('start_date')->nullable();
            $table->date('expected_return_date')->nullable();
            $table->date('actual_return_date')->nullable();
            $table->decimal('daily_rate', 10, 2)->default(0);
            $table->enum('status', [
                'active',
                'completed',
                'cancelled'
            ])->default('active');
            $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn([
                'start_date',
                'expected_return_date',
                'actual_return_date',
                'daily_rate',
                'status',
                'notes',
            ]);
        });
    }
};