<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'start_date')) {
                $table->date('start_date')->nullable();
            }

            if (!Schema::hasColumn('assignments', 'expected_return_date')) {
                $table->date('expected_return_date')->nullable();
            }

            if (!Schema::hasColumn('assignments', 'actual_return_date')) {
                $table->date('actual_return_date')->nullable();
            }

            if (!Schema::hasColumn('assignments', 'daily_rate')) {
                $table->decimal('daily_rate', 10, 2)->default(0);
            }

            if (!Schema::hasColumn('assignments', 'status')) {
                $table->enum('status', [
                    'active',
                    'completed',
                    'cancelled'
                ])->default('active');
            }

            if (!Schema::hasColumn('assignments', 'notes')) {
                $table->text('notes')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $columns = array_filter([
                'start_date',
                'expected_return_date',
                'actual_return_date',
                'daily_rate',
                'status',
                'notes',
            ], fn (string $column) => Schema::hasColumn('assignments', $column));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};