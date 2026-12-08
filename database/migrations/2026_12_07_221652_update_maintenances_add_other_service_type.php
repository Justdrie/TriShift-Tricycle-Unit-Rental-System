
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE maintenances
            MODIFY service_type VARCHAR(50) NOT NULL
        ");

        Schema::table('maintenances', function (Blueprint $table) {
            $table->string('other_reason', 250)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('maintenances', function (Blueprint $table) {
            $table->dropColumn('other_reason');
        });

        DB::statement("
            ALTER TABLE maintenances
            MODIFY service_type ENUM(
                'oil_change',
                'repair',
                'inspection'
            ) NOT NULL
        ");
    }
};
