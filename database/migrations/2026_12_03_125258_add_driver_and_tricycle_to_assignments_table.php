<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'driver_id')) {
                $table->foreignId('driver_id')
                    ->constrained('drivers')
                    ->restrictOnDelete();
            }

            if (!Schema::hasColumn('assignments', 'tricycle_id')) {
                $table->foreignId('tricycle_id')
                    ->constrained('tricycles')
                    ->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            if (Schema::hasColumn('assignments', 'driver_id')) {
                $table->dropForeign(['driver_id']);
                $table->dropColumn('driver_id');
            }

            if (Schema::hasColumn('assignments', 'tricycle_id')) {
                $table->dropForeign(['tricycle_id']);
                $table->dropColumn('tricycle_id');
            }
        });
    }
};