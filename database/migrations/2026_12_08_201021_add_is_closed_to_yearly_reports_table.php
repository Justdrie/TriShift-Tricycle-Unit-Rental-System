
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yearly_reports', function (Blueprint $table) {
            $table->boolean('is_closed')
                ->default(true)
                ->after('maintenance_count');

            $table->timestamp('archived_at')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('yearly_reports', function (Blueprint $table) {
            $table->dropColumn('is_closed');

            // Keep archived_at nullable when rolling back.
        });
    }
};
