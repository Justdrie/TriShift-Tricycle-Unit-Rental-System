
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tricycle_id')
                ->constrained('tricycles')
                ->restrictOnDelete();

            $table->enum('service_type', [
                'oil_change',
                'repair',
                'inspection',
            ]);

            $table->date('service_date');

            $table->decimal('service_cost', 10, 2)
                ->default(0);

            $table->date('next_service_date')->nullable();

            $table->string('notes', 250)->nullable();

            $table->timestamps();

            $table->index('next_service_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
