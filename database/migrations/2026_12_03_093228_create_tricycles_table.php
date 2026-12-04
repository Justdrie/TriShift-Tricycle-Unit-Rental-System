<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tricycles', function (Blueprint $table) {
            $table->id();

            $table->string('unit_number', 30)->unique();
            $table->string('plate_number', 30)->unique();
            $table->string('model', 80);

            $table->decimal('daily_rate', 10, 2);

            $table->enum('status', [
                'available',
                'assigned',
                'maintenance'
            ])->default('available');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tricycles');
    }
};