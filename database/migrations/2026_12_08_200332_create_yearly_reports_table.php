
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yearly_reports', function (Blueprint $table) {
            $table->id();

            // The year being archived, e.g. 2026.
            $table->unsignedSmallInteger('year')->unique();

            // Financial totals saved at year-end.
            $table->decimal('total_collections', 12, 2)->default(0);
            $table->decimal('total_maintenance_cost', 12, 2)->default(0);

            // Number of records included in the archive.
            $table->unsignedInteger('payment_count')->default(0);
            $table->unsignedInteger('maintenance_count')->default(0);

            // The date and time the year was officially closed.
            $table->timestamp('archived_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearly_reports');
    }
};
