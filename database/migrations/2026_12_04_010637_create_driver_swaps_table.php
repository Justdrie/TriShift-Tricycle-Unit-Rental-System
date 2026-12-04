
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_swaps', function (Blueprint $table) {
            $table->id();

            $table->foreignId('assignment_id')
                ->constrained('assignments')
                ->restrictOnDelete();

            $table->foreignId('previous_driver_id')
                ->constrained('drivers')
                ->restrictOnDelete();

            $table->foreignId('replacement_driver_id')
                ->constrained('drivers')
                ->restrictOnDelete();

            $table->date('swap_date');
            $table->text('reason')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_swaps');
    }
};
